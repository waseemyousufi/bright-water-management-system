<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MoneyAccount extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = ['name', 'amount', 'currency_id'];


    public function currency()
    {
        return $this->belongsTo('App\Models\Currency');
    }

    public function assignedUsers()
    {
        return $this->belongsToMany('App\Models\User');
    }


}
