<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEmployeesTable extends Migration {

	/**
	 * Run the migrations.
	 *
	 * @return void
	 */
	public function up()
	{
		Schema::disableForeignKeyConstraints();
		Schema::create('employees', function(Blueprint $table)
		{
			$table->engine = 'InnoDB';
			$table->integer('id', true);
			$table->string('firstname', 192);
			$table->string('lastname', 192);
			$table->string('username', 191);
			$table->string('email', 192)->nullable();
			$table->string('phone', 192)->nullable();
			$table->string('country', 192)->nullable();
			$table->string('city', 192)->nullable();
			$table->string('province', 192)->nullable();
			$table->string('zipcode', 192)->nullable();
			$table->string('address', 192)->nullable();
			$table->string('gender', 192);
			$table->string('resume', 192)->nullable();
			$table->string('avatar', 192)->nullable()->default('no_avatar.png');
			$table->string('document', 192)->nullable();
			$table->date('birth_date')->nullable();
			$table->date('joining_date')->nullable();
			$table->integer('company_id')->index('employees_company_id');
			$table->integer('department_id')->index('employees_department_id');
			$table->integer('designation_id')->index('employees_designation_id');
			$table->integer('office_shift_id')->index('employees_office_shift_id');
			$table->boolean('remaining_leave')->nullable()->default(0);
			$table->boolean('total_leave')->nullable()->default(0);
			$table->decimal('hourly_rate', 10)->nullable()->default(0.00);
			$table->decimal('basic_salary', 10)->nullable()->default(0.00);
			$table->string('employment_type', 192)->nullable()->default('full_time');
			$table->date('leaving_date')->nullable();
			$table->string('marital_status', 192)->nullable()->default('single');
			$table->string('facebook', 192)->nullable();
			$table->string('skype', 192)->nullable();
			$table->string('whatsapp', 192)->nullable();
			$table->string('twitter', 192)->nullable();
			$table->string('linkedin', 192)->nullable();
			$table->foreign('company_id', 'employees_company_id')->references('id')->on('companies')->onUpdate('RESTRICT')->onDelete('RESTRICT');
			$table->foreign('department_id', 'employees_department_id')->references('id')->on('departments')->onUpdate('RESTRICT')->onDelete('RESTRICT');
			$table->foreign('designation_id', 'employees_designation_id')->references('id')->on('designations')->onUpdate('RESTRICT')->onDelete('RESTRICT');
			$table->foreign('office_shift_id', 'employees_office_shift_id')->references('id')->on('office_shifts')->onUpdate('RESTRICT')->onDelete('RESTRICT');
			$table->timestamps(6);
			$table->softDeletes();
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
		Schema::drop('employees');
	}

}
