<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddTypeToLoanPeopleTable extends Migration
{
    public function up()
    {
        Schema::table('loan_people', function (Blueprint $table) {
            $table->string('type')->default('customer')->after('name');
        });

        DB::table('loan_people')
            ->whereNull('type')
            ->orWhere('type', '')
            ->update(['type' => 'customer']);
    }

    public function down()
    {
        Schema::table('loan_people', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
}
