<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Insert some stuff
        DB::table('settings')->insert(
            array(
                'id' => 1,
                'email' => 'support@inventraerp.com',
                'currency_id' => 1,
                'client_id' => 1,
                'sms_gateway' => 1,
                'is_invoice_footer' => 0,
                'invoice_footer' => Null,
                'warehouse_id' => Null,
                'CompanyName' => 'Inventra ERP',
                'CompanyPhone' => '+93730130230',
                'CompanyAdress' => 'karte-4 kabul, afghanistan',
                'footer' => 'Inventra ERP',
                'developed_by' => 'Inventra ERP',
                'logo' => 'logo-default.png',
            )
        );

        DB::table('units')->insert(
            array(
                'id' => 1,
                'name' => 'Piece',
                'shortName' => 'Piece',
            )
        );

        DB::table('categories')->insert(
            array(
                'id' => 1,
                'code' => '01',
                'name' => 'Default Category',
            )
        );
    }
}
