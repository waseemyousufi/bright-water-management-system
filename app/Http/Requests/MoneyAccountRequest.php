<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MoneyAccountRequest extends FormRequest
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
            'name' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0',
            'currency_id' => 'required|integer',
        ];

        if ($this->isUpdateRequest()) {
            $commonRules = array_map(function ($rule) {
                return str_replace('required', 'sometimes', $rule);
            }, $commonRules);
        }

        return $commonRules;
    }

     // Custom method to check if it's an update request
     private function isUpdateRequest()
     {
         return $this->getMethod() === 'PUT';
     }
}
