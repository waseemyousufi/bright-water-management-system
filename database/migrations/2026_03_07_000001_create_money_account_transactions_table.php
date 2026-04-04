<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMoneyAccountTransactionsTable extends Migration
{
    public function up()
    {
        Schema::create('money_account_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('money_account_id');
            $table->unsignedBigInteger('currency_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('type', 50);
            $table->decimal('amount', 20, 2)->unsigned();
            $table->date('date');
            $table->text('details')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('money_account_transactions');
    }
}
