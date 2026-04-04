<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LoanPeoplePaymentReceived extends Model
{
    use HasFactory , SoftDeletes;

    protected $fillable = [
        'payment_date',
        'loan_people_id',
        'money_account_id',
        'amount',
        'details'
    ];


    public function currency()
    {
        return $this->belongsTo(Currency::class, 'currency_id');
    }

    public function loanPeople()
    {
        return $this->belongsTo(loanPeople::class, 'loan_people_id');
    }

    public function moneyAccount()
    {
        return $this->belongsTo(MoneyAccount::class, 'money_account_id');
    }
}
