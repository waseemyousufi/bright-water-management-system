<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSettingsTable extends Migration {

	/**
	 * Run the migrations.
	 *
	 * @return void
	 */
	public function up()
	{
		Schema::disableForeignKeyConstraints();
		Schema::create('settings', function(Blueprint $table)
		{
			$table->engine = 'InnoDB';
			$table->integer('id', true);
			$table->string('email', 191);
			$table->integer('currency_id')->nullable()->index('currency_id');
			$table->string('CompanyName');
			$table->string('CompanyPhone');
			$table->string('CompanyAdress');
			$table->string('logo', 191)->nullable();
			// $table->boolean('is_default_currency_set')->nullable();
			$table->string('footer', 192)->default('Inventra ERP');
			$table->string('developed_by', 192)->default('Inventra ERP');
			$table->integer('client_id')->nullable()->index('client_id');
			$table->integer('warehouse_id')->nullable()->index('warehouse_id');
			$table->foreign('client_id', 'settings_client_id')->references('id')->on('clients')->onUpdate('RESTRICT')->onDelete('RESTRICT');
			$table->foreign('warehouse_id', 'settings_warehouse_id')->references('id')->on('warehouses')->onUpdate('RESTRICT')->onDelete('RESTRICT');
			$table->string('default_language', 192)->default('en');
			$table->integer('sms_gateway')->nullable()->default(1);
			$table->boolean('is_invoice_footer')->default(0);
			$table->string('invoice_footer', 192)->nullable();
			$table->boolean('is_expiryDate_set')->default(false);
			$table->timestamps(6);
			$table->softDeletes();
		});
		Schema::enableForeignKeyConstraints();

}


	/**
	 * Reverse the migrations.
	 *
	 * @return void
	 */
	public function down()
	{
		Schema::drop('settings');
	}

}
