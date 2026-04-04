<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MoneyAccountTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'money_account_id',
        'currency_id',
        'user_id',
        'type',
        'amount',
        'date',
        'details',
    ];
}
