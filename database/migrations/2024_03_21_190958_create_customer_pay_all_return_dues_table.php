<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCustomerPayAllReturnDuesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('customer_pay_all_return_dues', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->unsignedBigInteger('client_id');
            $table->decimal('amount', 20, 2)->unsigned();
            $table->unsignedBigInteger('currency_id');
            $table->unsignedBigInteger('money_account_id');
            $table->text('details')->nullable();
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
        Schema::dropIfExists('customer_pay_all_return_dues');
    }
}
