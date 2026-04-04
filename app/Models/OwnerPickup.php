<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OwnerPickup extends Model
{
    use HasFactory;

    protected $fillable =['owner_id', 'amount', 'money_account_id'];


    public function Owner(){
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function MoneyAccount(){
        return $this->belongsTo(MoneyAccount::class, 'money_account_id');
    }

    
}
