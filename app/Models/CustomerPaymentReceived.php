<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class CustomerPaymentReceived extends Model
{
    use HasFactory;
    protected $fillable = [
        "client_id",
        'date',
        "grandTotal",
        "notes",
        "money_account_id",
        "currency_id",
        'grandTotalInBaseCurrency',
        'notes'
    ];
}
