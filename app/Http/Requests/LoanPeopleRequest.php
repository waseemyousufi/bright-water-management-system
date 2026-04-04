<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoanPeopleRequest extends FormRequest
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
       $commonRules= [
            'name'=>'required',
            'type'=>'nullable|string',
            'currency_id'=>'required',
            'phone_number'=>'nullable',
            'email'=>'nullable',
        ];
        if($this->isUpdateRequest()){
            $commonRules = array_map(function($rule){
                return str_replace('required', 'sometimes', $rule);
            }, $commonRules);
        }
        return $commonRules;
    }

    public function prepareForValidation(){

        $loanPeople = $this->input('loanPeople', []);
        if (!is_array($loanPeople)) {
            $loanPeople = [];
        }

        if (!$this->isUpdateRequest()) {
            if (!array_key_exists('type', $loanPeople) || $loanPeople['type'] === null || $loanPeople['type'] === '') {
                $loanPeople['type'] = 'customer';
            }
        }
        // $this->merge([
        //     'name'=>$loanPeople['name'],
        //     'currency_id'=>$loanPeople['currency_id'],
        //     'phone_number'=>$loanPeople['phoneNumber'],
        //     'email'=>$loanPeople['email'],
        // ]);

        $this->merge($loanPeople);

    }

    public function isUpdateRequest(){
        return $this->getMethod() === "PUT";
    }


}
