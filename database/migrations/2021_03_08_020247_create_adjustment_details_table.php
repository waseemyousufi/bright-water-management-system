<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAdjustmentDetailsTable extends Migration {

	/**
	 * Run the migrations.
	 *
	 * @return void
	 */
	public function up()
	{
		Schema::disableForeignKeyConstraints();
		Schema::create('adjustment_details', function(Blueprint $table)
		{
			$table->engine = 'InnoDB';
			$table->integer('id', true);
			$table->integer('product_id')->index('adjust_product_id');
			$table->integer('adjustment_id')->index('adjust_adjustment_id');
			$table->integer('product_variant_id')->nullable()->index('adjust_product_variant');
			$table->float('quantity', 10, 0);
			$table->string('type', 192);
			$table->foreign('adjustment_id', 'adjust_adjustment_id')->references('id')->on('adjustments')->onUpdate('RESTRICT')->onDelete('RESTRICT');
			$table->foreign('product_id', 'adjust_product_id')->references('id')->on('products')->onUpdate('RESTRICT')->onDelete('RESTRICT');
			$table->foreign('product_variant_id', 'adjust_product_variant')->references('id')->on('product_variants')->onUpdate('RESTRICT')->onDelete('RESTRICT');
			$table->timestamps(6);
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
		Schema::drop('adjustment_details');
	}

}
