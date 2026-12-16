<?php

namespace App\Services;

use App\Models\Property;
use App\Models\PropertyImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Administra las imágenes de un inmueble en el disco público y en la tabla property_images.
 *
 * Responsabilidades:
 * - Guardar archivos nuevos en storage/app/public/properties/{id}.
 * - Crear, actualizar y eliminar registros de property_images.
 * - Mantener una única imagen principal (is_primary).
 * - Devolver las rutas afectadas para que el controller pueda limpiar el disco
 *   si una transacción falla.
 */
class PropertyImageService
{
    /**
     * Asocia las imágenes a un inmueble recién creado.
     * Si el índice de la principal no es válido, usa la primera imagen.
     *
     * @param  array<string, mixed>  $data
     */
    public function createForNewProperty(Property $property, Request $request, array $data): void
    {
        $newImages = $this->storeNewImages(
            $property,
            $this->uploadedFiles($request),
            $this->newImageAlts($data),
        );

        if ($newImages === []) {
            return;
        }

        $primaryIndex = $this->primaryNewIndex($data) ?? 0;
        $primaryImage = $newImages[$primaryIndex] ?? $newImages[0];
        $primaryImage->update(['is_primary' => true]);
    }

    /**
     * Sincroniza las imágenes de un inmueble existente.
     *
     * Devuelve las rutas agregadas y quitadas para que el controller limpie el
     * disco en el momento correcto: las nuevas se borran si la transacción falla
     * y las quitadas se eliminan recién cuando la transacción confirma.
     *
     * @param  array<string, mixed>  $data
     * @return array{added: list<string>, removed: list<string>}
     */
    public function syncForExistingProperty(Property $property, Request $request, array $data): array
    {
        // 1) Imágenes existentes que el formulario decidió conservar y sus nuevos alt.
        $existing = $this->syncExistingImages($property, $this->existingImagesInput($data));

        // 2) Imágenes nuevas subidas en esta edición.
        $newImages = $this->storeNewImages(
            $property,
            $this->uploadedFiles($request),
            $this->newImageAlts($data),
        );

        // 3) Definimos cuál será la única imagen principal.
        $primaryImageId = $this->choosePrimaryImageId(
            $data,
            $existing['kept_ids'],
            $newImages,
            $existing['previous_primary_id'],
        );

        if ($primaryImageId !== null) {
            $property->images()->whereKey($primaryImageId)->update(['is_primary' => true]);
        }

        return [
            'added' => array_map(
                fn (PropertyImage $image) => $image->path,
                $newImages,
            ),
            'removed' => $existing['removed_paths'],
        ];
    }

    /**
     * Elimina del disco público los archivos indicados.
     *
     * @param  array<int, string>  $paths
     */
    public function deleteFiles(array $paths): void
    {
        if ($paths !== []) {
            Storage::disk('public')->delete($paths);
        }
    }

    /**
     * Elimina la carpeta completa de imágenes de un inmueble.
     * Se usa al borrar el inmueble o si falla su creación.
     */
    public function deleteAll(Property $property): void
    {
        Storage::disk('public')->deleteDirectory($this->imageDirectory($property));
    }

    /**
     * Guarda cada archivo en storage/app/public/properties/{id} y crea su registro.
     *
     * Si falla la creación de una imagen a mitad de camino, borra los archivos
     * que ya se habían guardado en el disco y relanza la excepción original.
     *
     * @param  array<int, mixed>  $files
     * @param  array<int, mixed>  $alts
     * @return list<PropertyImage>
     */
    private function storeNewImages(Property $property, array $files, array $alts): array
    {
        /** @var list<string> $storedPaths */
        $storedPaths = [];
        /** @var list<PropertyImage> $images */
        $images = [];

        try {
            foreach ($files as $index => $file) {
                // store() genera un nombre aleatorio y devuelve la ruta relativa
                // dentro del disco indicado. El archivo queda en el disco "public".
                $path = $file->store($this->imageDirectory($property), 'public');
                $storedPaths[] = $path;

                $images[] = $property->images()->create([
                    'path' => $path,
                    'alt' => $this->normalizeAlt($alts[$index] ?? null),
                    'is_primary' => false,
                ]);
            }
        } catch (Throwable $exception) {
            $this->deleteFiles($storedPaths);

            throw $exception;
        }

        return $images;
    }

    /**
     * Procesa las imágenes que ya estaban guardadas en la base de datos:
     * - Las que no vienen en el formulario se eliminan de la base y su ruta se
     *   devuelve para borrar el archivo del disco cuando la transacción confirme.
     * - Las que se conservan actualizan su alt y quedan con is_primary = false
     *   temporalmente; luego choosePrimaryImageId() elige la principal definitiva.
     *
     * También devuelve el id de la principal anterior para conservarla si sigue
     * existiendo y el usuario no eligió otra imagen principal.
     *
     * @param  array<int, array<string, mixed>>  $existingInput
     * @return array{kept_ids: list<int>, removed_paths: list<string>, previous_primary_id: int|null}
     */
    private function syncExistingImages(Property $property, array $existingInput): array
    {
        $currentImages = $property->images()->orderBy('id')->get();
        $keptIds = array_keys($existingInput);
        $removedPaths = [];
        $previousPrimaryId = null;

        foreach ($currentImages as $image) {
            if ($image->is_primary) {
                $previousPrimaryId = $image->id;
            }
        }

        foreach ($currentImages as $image) {
            if (! in_array($image->id, $keptIds, true)) {
                $removedPaths[] = $image->path;
                $image->delete();

                continue;
            }

            $image->update([
                'alt' => $this->normalizeAlt($existingInput[$image->id]['alt'] ?? null),
                'is_primary' => false,
            ]);
        }

        return [
            'kept_ids' => $keptIds,
            'removed_paths' => $removedPaths,
            'previous_primary_id' => $previousPrimaryId,
        ];
    }

    /**
     * Elige qué imagen será la principal después de una edición.
     *
     * Prioridad:
     * 1. Una imagen existente elegida explícitamente en el formulario.
     * 2. Una imagen nueva elegida explícitamente (por su índice de subida).
     * 3. La imagen principal anterior, si no fue eliminada.
     * 4. La primera imagen existente conservada.
     * 5. La primera imagen nueva.
     *
     * @param  array<string, mixed>  $data
     * @param  list<int>  $keptIds
     * @param  list<PropertyImage>  $newImages
     */
    private function choosePrimaryImageId(
        array $data,
        array $keptIds,
        array $newImages,
        ?int $previousPrimaryId,
    ): ?int {
        $primaryExistingId = isset($data['primary_existing_id'])
            ? (int) $data['primary_existing_id']
            : null;

        if ($primaryExistingId !== null && in_array($primaryExistingId, $keptIds, true)) {
            return $primaryExistingId;
        }

        $newPrimaryIndex = $this->primaryNewIndex($data);

        if ($newPrimaryIndex !== null && isset($newImages[$newPrimaryIndex])) {
            return $newImages[$newPrimaryIndex]->id;
        }

        if ($previousPrimaryId !== null && in_array($previousPrimaryId, $keptIds, true)) {
            return $previousPrimaryId;
        }

        return $keptIds[0] ?? $newImages[0]->id ?? null;
    }

    /**
     * Convierte las imágenes existentes que vienen del formulario en un mapa
     * [id => fila]. Trabajar con un mapa por id permite buscar el alt de una
     * imagen por su id sin recorrer el array repetidamente.
     *
     * @param  array<string, mixed>  $data
     * @return array<int, array<string, mixed>>
     */
    private function existingImagesInput(array $data): array
    {
        $input = [];

        foreach ((array) ($data['existing_images'] ?? []) as $row) {
            if (is_array($row) && isset($row['id'])) {
                $input[(int) $row['id']] = $row;
            }
        }

        return $input;
    }

    /**
     * Devuelve el índice de la imagen nueva elegida como principal, si existe.
     * null significa "no se indicó un índice".
     *
     * @param  array<string, mixed>  $data
     */
    private function primaryNewIndex(array $data): ?int
    {
        return isset($data['primary_new_index']) ? (int) $data['primary_new_index'] : null;
    }

    /**
     * Normaliza el texto alternativo de una imagen: un string vacío o con solo
     * espacios se guarda como null en la base de datos.
     */
    private function normalizeAlt(mixed $alt): ?string
    {
        return is_string($alt) && trim($alt) !== '' ? trim($alt) : null;
    }

    /**
     * Obtiene los archivos de imagen nuevos enviados por el formulario.
     *
     * @return array<int, mixed>
     */
    private function uploadedFiles(Request $request): array
    {
        return array_values((array) $request->file('images', []));
    }

    /**
     * Obtiene los textos alternativos de las imágenes nuevas, en el mismo orden
     * en que se subieron los archivos.
     *
     * @param  array<string, mixed>  $data
     * @return array<int, mixed>
     */
    private function newImageAlts(array $data): array
    {
        return array_values((array) ($data['new_image_alts'] ?? []));
    }

    /**
     * Carpeta del disco público donde se guardan las imágenes de un inmueble.
     * Se agrupan por id para poder eliminar la carpeta completa al borrar el inmueble.
     */
    private function imageDirectory(Property $property): string
    {
        return 'properties/'.$property->id;
    }
}
