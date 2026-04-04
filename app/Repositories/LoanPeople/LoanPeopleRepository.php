<?php

namespace App\Repositories\LoanPeople;


use App\Http\Resources\CurrencyResource;
use App\Http\Resources\LoanPeopleResource;
use App\Models\Client;
use App\Models\Currency;
use App\Models\Employee;
use App\Models\loanPeople;
use App\Models\Provider;
use App\Models\User;
use App\Repositories\LoanPeople\LoanPeopleRepositoryInterface;
use DB;

class LoanPeopleRepository implements LoanPeopleRepositoryInterface{


    public function getAllLoans(){


        // Fetch all loan people with their payments sent and received
    $loanPeople = LoanPeople::with(['loanPaymentSent', 'loanPaymentReceived'])
        ->whereNull('deleted_at')
        ->get();

        // dd($loanPeople);

    // Prepare data for all loan people
    $allLoanPeople = $loanPeople->map(function ($person) {
        // Calculate the total amount sent and received
        $totalSent = $person->loanPaymentSent->sum('amount');
        $totalReceived = $person->loanPaymentReceived->sum('amount');
        
        // Calculate the balance
        $balance = $totalSent - $totalReceived;
        
        // Determine the currency code
        $currencyCode = $person->currency->code;

        // Prepare data for the person
        return [
            'id' => $person->id,
            'balance' => $balance,
            'name' => $person->name,
            'type' => $person->type ?: 'customer',
            'phone_number' => $person->phone_number,
            'email' => $person->email,
            'currency' => $currencyCode,
            'currency_id'=>$person->currency_id,
        ];
    });

        $customerNames = Client::query()
            ->whereNotNull('name')
            ->pluck('name')
            ->map(function ($name) {
                return trim((string) $name);
            })
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        $userNames = User::query()
            ->get(['firstname', 'lastname', 'username'])
            ->map(function ($user) {
                $fullName = trim(($user->firstname ?? '') . ' ' . ($user->lastname ?? ''));
                if ($fullName !== '') {
                    return $fullName;
                }
                return trim((string) ($user->username ?? ''));
            })
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        $employeeNames = Employee::query()
            ->get(['firstname', 'lastname', 'username'])
            ->map(function ($employee) {
                $fullName = trim(($employee->firstname ?? '') . ' ' . ($employee->lastname ?? ''));
                if ($fullName !== '') {
                    return $fullName;
                }
                return trim((string) ($employee->username ?? ''));
            })
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        $supplierNames = Provider::query()
            ->whereNotNull('name')
            ->pluck('name')
            ->map(function ($name) {
                return trim((string) $name);
            })
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        return  [
            'loanPeople'=> $allLoanPeople,
            'currencies'=> CurrencyResource::collection(Currency::latest()->get()),
            'peopleSuggestions' => [
                'customer' => $customerNames,
                'user' => $userNames,
                'employee' => $employeeNames,
                'supplier' => $supplierNames,
            ],
         ]; 


    }

    public function storeLoanPeople($loanPeople){

        try {
            return new LoanPeopleResource(loanPeople::create($loanPeople));  
            //code...
        } catch (\Throwable $th) {
            //throw $th;
            return $th->getMessage();
        }


    }

    public function updateLoanPeople($upComingRequest, loanPeople $loanPeople){
        try {
            //code...
            $loanPeople->update($upComingRequest);
            $loanPeople->refresh();
            return new LoanPeopleResource($loanPeople);
        } catch (\Throwable $th) {
            //throw $th;
            return $th->getMessage();
        }
        

    }
    public function destroyLoanPeople(loanPeople $loanPeople){

        try {
            //code...
            $loanPeople->delete();
        } catch (\Throwable $th) {
            throw $th;
        }



    }

    public function destroyLoanPeopleBySelection(array $selectedIds){

        try {
            //code...
            foreach($selectedIds as $id){
                $loanPeople = loanPeople::find($id);
                $loanPeople->delete();
                
            }
        } catch (\Throwable $th) {
            throw $th;
        }



    }

}
