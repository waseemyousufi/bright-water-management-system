<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCustomerPaymentReceivedsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('customer_payment_receiveds', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('money_account_id');
            $table->unsignedBigInteger('client_id');
            $table->unsignedBigInteger('currency_id');
            $table->decimal('grandTotal')->default(0);
            $table->decimal('grandTotalInBaseCurrency', 20, 16)->default(0);
            $table->text('notes')->nullable();
            $table->date('date');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('customer_payment_receiveds');
    }
}
