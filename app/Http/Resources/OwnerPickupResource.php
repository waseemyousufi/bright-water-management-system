<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class OwnerPickupResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'id'=>$this->id,
            'owner_name' => $this->Owner->name,
            'owner_id'=>$this->Owner->id,
            'account_name'=> $this->MoneyAccount->name,
            'account_id'=>$this->MoneyAccount->id,
            'currency' => $this->MoneyAccount->currency->code,
            'amount' =>$this->amount
        ];
    }
}
