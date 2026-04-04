<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class providerPaymentReceived extends Model
{
    use HasFactory;
    protected $fillable = [
        "supplier_id",
        'date',
        "grandTotal",
        "notes",
        "money_account_id",
        "currency_id",
        'grandTotalInBaseCurrency',
        'notes'
    ];
}
