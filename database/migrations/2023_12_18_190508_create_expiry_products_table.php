<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateExpiryProductsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('expiry_products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_details_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->date('expiry_date')->nullable();
            $table->enum('expiry_date_type',['fa', 'en'])->nullable();
            $table->boolean('is_expired')->default(false);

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
        Schema::dropIfExists('expiry_products');
    }
}
