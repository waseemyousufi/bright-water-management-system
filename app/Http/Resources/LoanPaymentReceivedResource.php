<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class LoanPaymentReceivedResource extends JsonResource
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
            'id' => $this->id,
            'payment_date' => $this->payment_date,
            'loan_people' => optional($this->loanPeople)->name,
            'loan_people_id' => $this->loan_people_id,
            'money_account' => optional($this->moneyAccount)->name,
            'money_account_id' => $this->money_account_id,
            'amount' => $this->amount,

            'details' => $this->details
        ];
    }
}
