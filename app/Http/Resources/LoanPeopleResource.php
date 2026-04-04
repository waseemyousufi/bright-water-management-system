<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class LoanPeopleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        // return parent::toArray($request);
        return [
            'id'=>$this->id,
            'name'=>$this->name,
            'type'=>$this->type,
            'currency'=> optional($this->currency)->code,
            'currency_id'=>$this->currency_id,
            'phoneNumber'=>$this->phone_number,
            'email'=>$this->email,
        ];
    }
}
