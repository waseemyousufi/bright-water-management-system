<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CurrencySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Insert some stuff
        DB::table('currencies')->insert(
            array(
                [
                    'id'     => 1,
                    'code'   => 'USD',
                    'name'   => 'US Dollar',
                    'symbol' => '$',
                    'default_currency' => true,
                    'current_currency' => true,
                    'base_currency' =>true,

                    'rate'=>1

                ],
                [

                    'id'     => 2,
                    'code'   => 'AFN',
                    'name'   => 'Afghani',
                    'symbol' => '؋',
                    'default_currency' => false,
                    'base_currency' =>false,
                    'current_currency' => false,


                    'rate'=>70

                ],
                [
                    'id'     => 3,
                    'code'   => 'PKR',
                    'name'   => 'rupees',
                    'symbol' => 'Rs',
                    'default_currency' => false,
                    'base_currency' =>false,
                    'current_currency' => false,
                    'rate' => 200

                ],
                // [

                //     'id'     => 4,
                //     'code'   => 'IRR',
                //     'name'   => 'rial',
                //     'symbol' => '﷼',
                //     'current_currency' => false,
                //     'default_currency' => false,
                // ]
            ),



        );
    }
}
