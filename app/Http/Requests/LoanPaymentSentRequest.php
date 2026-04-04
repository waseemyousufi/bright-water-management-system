<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoanPaymentSentRequest extends FormRequest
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


  
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $commonRules = [
            'payment_date' => 'required',
            'loan_people_id' => 'required',
            'money_account_id' => 'required',
            'amount' => 'required',
            'details'=>'nullable'

        ];

        if($this->isUpdateRequest()){
            $commonRules = array_map(function($rule){
                return str_replace('required', 'sometimes', $rule);
            }, $commonRules);
        }
        return $commonRules;
    }

    public function prepareForValidation()
    {
        $loanPayment = $this->input('loan');
        $this->merge([
            'payment_date' => $loanPayment['date'],
            'loan_people_id' => $loanPayment['loanPeople'],
            'money_account_id' => $loanPayment['account_id'],
            'amount' => $loanPayment['amount'],
            'details'=> $loanPayment['detail']
            // details


        ]);
    }

    public function isUpdateRequest(){
        return $this->getMethod() === "PUT";
    }
}
