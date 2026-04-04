<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

class MoneyAccountCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'data' => $this->collection->map(function ($moneyAccount) {
                return [
                    'id' => $moneyAccount->id,
                    'account_name' => $moneyAccount->name,
                    'account_amount' => $moneyAccount->amount,
                    'currency' => $moneyAccount->currency_id,
                    // Add other columns as needed
                ];
            })->toArray(),
        ];
    }
}
