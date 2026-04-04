<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMoneyExchangesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('money_exchanges', function (Blueprint $table) {
            $table->id();

            // foreign account references
            $table->unsignedBigInteger('from_account_id');
            $table->unsignedBigInteger('to_account_id');

            // amounts: use decimal with precision and mark unsigned.
            // Adjust precision/scale as needed for your application (here: 20 digits, 2 decimals)
            $table->decimal('from_account_amount', 20, 2)->unsigned();
            $table->decimal('to_account_amount', 20, 2)->unsigned();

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
        Schema::dropIfExists('money_exchanges');
    }
}
