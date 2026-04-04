<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class loanPeople extends Model
{
    use HasFactory,SoftDeletes;
    protected $fillable = ['name', 'type', 'currency_id', 'phone_number', 'email'];

    public function currency(){
        return $this->belongsTo(Currency::class, 'currency_id');
    }

    public function loanPaymentSent(){
        return $this->hasMany(LoanPeoplePaymentSent::class, 'loan_people_id');
    }
    public function loanPaymentReceived(){
        return $this->hasMany(LoanPeoplePaymentReceived::class, 'loan_people_id');
    }
}
