<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLoanPeoplePaymentReceivedsTable extends Migration
{
    public function up()
    {
        Schema::create('loan_people_payment_receiveds', function (Blueprint $table) {
            $table->id();
            $table->date('payment_date');
            $table->unsignedBigInteger('loan_people_id');
            $table->unsignedBigInteger('money_account_id');
            $table->decimal('amount', 20, 2)->unsigned();
            $table->text('details')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('loan_people_payment_receiveds');
    }
}
