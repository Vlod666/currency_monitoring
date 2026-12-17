<?php

namespace Database\Seeders;

use App\Modules\Currency\Models\Currency;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CurrencySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $currencies = [
            ['abbreviation' => 'USD', 'code' => '840', 'name' => 'Доллар США', 'scale' => 1],
            ['abbreviation' => 'EUR', 'code' => '978', 'name' => 'Евро', 'scale' => 1],
            ['abbreviation' => 'RUB', 'code' => '643', 'name' => 'Российских рублей', 'scale' => 100],
        ];

        foreach ($currencies as $currency) {
            Currency::create($currency);
        }
    }
}
