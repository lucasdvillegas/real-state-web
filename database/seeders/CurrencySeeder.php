<?php

namespace Database\Seeders;

use App\Models\Currency;
use Illuminate\Database\Seeder;

class CurrencySeeder extends Seeder
{
    public function run(): void
    {
        $currencies = [
            'ARS' => 'Peso argentino',
            'USD' => 'Dólar estadounidense',
            'EUR' => 'Euro',
        ];

        foreach ($currencies as $code => $name) {
            Currency::updateOrCreate(['code' => $code], ['name' => $name]);
        }
    }
}
