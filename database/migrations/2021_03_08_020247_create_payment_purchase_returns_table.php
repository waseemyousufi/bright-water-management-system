<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePaymentPurchaseReturnsTable extends Migration {

	/**
	 * Run the migrations.
	 *
	 * @return void
	 */
	public function up()
	{
		Schema::disableForeignKeyConstraints();
		Schema::create('payment_purchase_returns', function(Blueprint $table)
		{
			$table->engine = 'InnoDB';
			$table->integer('id', true);
			$table->integer('user_id')->index('user_id_payment_return_purchase');
			$table->date('date');
			$table->string('Ref', 192);
			$table->integer('purchase_return_id')->index('supplier_id_payment_return_purchase');
			$table->float('montant', 10, 0);
			$table->string('Reglement', 191);
			$table->text('notes')->nullable();
			$table->integer('currency_id');
    		$table->foreign('currency_id')->references('id')->on('currencies');
			$table->float('change', 10, 0)->default(0);
			$table->unsignedBigInteger('money_account_id')->nullable();
			$table->decimal('rate', 20, 8)->unsigned()->nullable();
			$table->decimal('Grand_Total_in_base_currency', 20, 2)->unsigned()->nullable();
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
		Schema::drop('payment_purchase_returns');
	}

}
