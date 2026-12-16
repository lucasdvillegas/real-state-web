<?php

namespace Database\Seeders;

use App\Models\PropertyStatus;
use Illuminate\Database\Seeder;

class PropertyStatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            ['code' => 'disponible', 'name' => 'Disponible', 'operation_type_code' => null],
            ['code' => 'reservado', 'name' => 'Reservado', 'operation_type_code' => null],
            ['code' => 'vendido', 'name' => 'Vendido', 'operation_type_code' => 'venta'],
            ['code' => 'alquilado', 'name' => 'Alquilado', 'operation_type_code' => 'alquiler'],
        ];

        foreach ($statuses as $status) {
            PropertyStatus::updateOrCreate(['code' => $status['code']], $status);
        }
    }
}
