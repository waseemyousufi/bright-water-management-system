<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSalesPurchaseExpiryDatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('sales_purchase_expiry_dates', function (Blueprint $table) {

            $table->id();
            $table->unsignedBigInteger('sale_detail_id')->nullable();
            $table->unsignedBigInteger('purchase_detail_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->float('quantity', 10, 0);
            $table->unsignedBigInteger('sale_unit_id');
            $table->timestamps();



        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('sales_purchase_expiry_dates');
    }
}
