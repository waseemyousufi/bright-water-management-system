<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterAmountPrecisionOnMoneyAccountsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('money_accounts') || !Schema::hasColumn('money_accounts', 'amount')) {
            return;
        }

        Schema::table('money_accounts', function (Blueprint $table) {
            $table->decimal('amount', 20, 2)->change();
        });
    }

    public function down()
    {
        if (!Schema::hasTable('money_accounts') || !Schema::hasColumn('money_accounts', 'amount')) {
            return;
        }

        Schema::table('money_accounts', function (Blueprint $table) {
            $table->decimal('amount', 8, 2)->change();
        });
    }
}
