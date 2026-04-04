<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PayCashProviderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }


    public function prepareForValidation(){

        $payment_cash = $this->input('payment_cash');

        $this->merge([
            "supplier_id" => $payment_cash['supplier_id'],
            'date' => $payment_cash['date'],
            "grandTotal" => $payment_cash['amount'],
            "notes" => $payment_cash['notes'],
            "money_account_id" => $payment_cash['account_id'],
            "currency_id" => $payment_cash['currency_id'],
        ]);

    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            "supplier_id" => 'required',
            'date' => "required",
            "grandTotal" => "required",
            "notes" => "nullable",
            "money_account_id" => 'required',
            "currency_id" => 'required'
        ];
    }
}
