@extends('layouts.site')

@section('title', 'Propiedades')

@section('content')
    {{-- Header --}}
    <section class="site-container pt-10 lg:pt-16">
        <p class="eyebrow">Propiedades</p>

        <h1 class="mt-4 max-w-4xl text-[clamp(2.5rem,6.5vw,5rem)] leading-[0.95] font-semibold tracking-[-0.04em]">
            Explorá las propiedades disponibles
        </h1>
    </section>

    {{-- Filters --}}
    <form
        method="GET"
        action="{{ route('site.properties.index') }}"
        data-filter-form
        class="site-container mt-10 lg:mt-12"
    >
        <div class="flex flex-col gap-5 border-y border-line py-5 lg:flex-row lg:items-center lg:justify-between">
            <fieldset class="min-w-0">
                <legend class="sr-only">Operación</legend>

                <div class="flex flex-wrap items-center gap-2">
                    <label class="pill cursor-pointer px-4 py-2 text-sm transition-colors has-[:checked]:border-ink has-[:checked]:bg-ink has-[:checked]:text-surface has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2">
                        <input
                            type="radio"
                            name="operacion"
                            value=""
                            data-filter
                            @checked(! $filters['operacion'])
                            class="sr-only"
                        >
                        Todas
                    </label>

                    @foreach ($operationTypes as $operationType)
                        <label class="pill cursor-pointer px-4 py-2 text-sm transition-colors has-[:checked]:border-ink has-[:checked]:bg-ink has-[:checked]:text-surface has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2">
                            <input
                                type="radio"
                                name="operacion"
                                value="{{ $operationType->code }}"
                                data-filter
                                @checked($filters['operacion'] === $operationType->code)
                                class="sr-only"
                            >
                            {{ $operationType->name }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div class="flex flex-wrap items-center gap-3">
                <div class="relative">
                    <label for="tipo" class="sr-only">Tipo de propiedad</label>
                    <select
                        id="tipo"
                        name="tipo"
                        data-filter
                        class="appearance-none rounded-full border border-ink/15 bg-surface py-2 pr-10 pl-4 text-sm transition-colors hover:border-ink/40 focus-visible:ring-2 focus-visible:ring-ink/40 focus-visible:ring-offset-2 focus-visible:ring-offset-surface focus-visible:outline-none"
                    >
                        <option value="">Todos los tipos</option>
                        @foreach ($propertyTypes as $propertyType)
                            <option value="{{ $propertyType->code }}" @selected($filters['tipo'] === $propertyType->code)>
                                {{ $propertyType->name }}
                            </option>
                        @endforeach
                    </select>

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="pointer-events-none absolute top-1/2 right-4 size-4 -translate-y-1/2 text-ink-muted" aria-hidden="true">
                        <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>

                <button type="submit" class="btn">Filtrar</button>

                <a
                    href="{{ route('site.properties.index') }}"
                    data-listing-link
                    data-clear-filters
                    class="{{ array_filter($filters) ? '' : 'hidden' }} text-sm text-ink-muted underline underline-offset-4 transition-colors hover:text-ink"
                >
                    Limpiar
                </a>
            </div>
        </div>
    </form>

    {{-- Results --}}
    <section id="property-results" aria-live="polite" class="site-container mt-10 lg:mt-12">
        <x-site.property-results :properties="$properties" />
    </section>
@endsection
