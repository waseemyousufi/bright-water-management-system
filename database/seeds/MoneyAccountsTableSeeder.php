<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class MoneyAccountsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        \App\Models\MoneyAccount::factory(10)->create();
    }
}
