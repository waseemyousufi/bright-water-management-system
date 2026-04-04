<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MoneyExchangeRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'from_account_id' => 'required|integer',
            'to_account_id' => 'required|integer',
            'from_account_amount' => 'required|numeric',
            'to_account_amount' => 'required|numeric',
        ];
    }

    protected function prepareForValidation()
    {
        $fromAccount = $this->input('fromAccount');
        $toAccount = $this->input('toAccount');

        $this->merge([
            'from_account_id' => $fromAccount['id'],
            'from_account_amount' => (float) $fromAccount['amount'],
            'to_account_id' => $toAccount['id'],
            'to_account_amount' => (float) $toAccount['amount'],
        ]);

        
        // Optionally, remove the original keys
        $this->request->remove('fromAccount');
        $this->request->remove('toAccount');
    }
}
