<?php

namespace App\Repositories\Payments;

use App\Http\Resources\LoanPaymentReceivedResource;
use App\Http\Resources\LoanPaymentSentResource;
use App\Http\Resources\LoanPeopleResource;
use App\Http\Resources\MoneyAccountResource;
use App\Models\Client;
use App\Models\Currency;
use App\Models\Employee;
use App\Models\loanPeople;
use App\Models\LoanPeoplePaymentReceived;
use App\Models\LoanPeoplePaymentSent;
use App\Models\MoneyAccount;
use App\Models\Provider;
use App\Models\User;
use App\Services\CurrencyService;

class PaymentRepository implements PaymentRepositoryInterface
{

    protected $moneyAccount, $loanPeople, $loanPeoplePaymentSent, $loanPeoplePaymentReceived;
    public function __construct(MoneyAccount $moneyAccount, loanPeople $loanPeople, LoanPeoplePaymentSent $loanPeoplePaymentSent , LoanPeoplePaymentReceived $loanPeoplePaymentReceived)
    {
        $this->moneyAccount = $moneyAccount;
        $this->loanPeople = $loanPeople;
        $this->loanPeoplePaymentSent = $loanPeoplePaymentSent;
        $this->loanPeoplePaymentReceived = $loanPeoplePaymentReceived;
    }

    private function normalizeNameCollection($names)
    {
        return collect($names)
            ->map(function ($name) {
                return trim((string) $name);
            })
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    private function getPeopleSuggestions()
    {
        $customerNames = Client::query()
            ->whereNotNull('name')
            ->pluck('name');

        $supplierNames = Provider::query()
            ->whereNotNull('name')
            ->pluck('name');

        $userNames = User::query()
            ->get(['firstname', 'lastname', 'username'])
            ->map(function ($user) {
                $fullName = trim(($user->firstname ?? '') . ' ' . ($user->lastname ?? ''));

                if ($fullName !== '') {
                    return $fullName;
                }

                return trim((string) ($user->username ?? ''));
            });

        $employeeNames = Employee::query()
            ->get(['firstname', 'lastname', 'username'])
            ->map(function ($employee) {
                $fullName = trim(($employee->firstname ?? '') . ' ' . ($employee->lastname ?? ''));

                if ($fullName !== '') {
                    return $fullName;
                }

                return trim((string) ($employee->username ?? ''));
            });

        return [
            'customer' => $this->normalizeNameCollection($customerNames),
            'supplier' => $this->normalizeNameCollection($supplierNames),
            'user' => $this->normalizeNameCollection($userNames),
            'employee' => $this->normalizeNameCollection($employeeNames),
        ];
    }

    private function formatPersonName($firstName, $lastName, $fallback)
    {
        $fullName = trim(($firstName ?? '') . ' ' . ($lastName ?? ''));
        if ($fullName !== '') {
            return $fullName;
        }

        return trim((string) ($fallback ?? ''));
    }

    private function getPeopleByType()
    {
        $customers = Client::query()
            ->whereNull('deleted_at')
            ->get(['id', 'name', 'phone', 'email'])
            ->map(function ($client) {
                $name = trim((string) ($client->name ?? ''));
                if ($name === '') {
                    return null;
                }

                return [
                    'id' => 'customer:' . $client->id,
                    'name' => $name,
                    'phone' => $client->phone,
                    'email' => $client->email,
                    'type' => 'customer',
                ];
            })
            ->filter()
            ->values()
            ->all();

        $suppliers = Provider::query()
            ->whereNull('deleted_at')
            ->get(['id', 'name', 'phone', 'email'])
            ->map(function ($provider) {
                $name = trim((string) ($provider->name ?? ''));
                if ($name === '') {
                    return null;
                }

                return [
                    'id' => 'supplier:' . $provider->id,
                    'name' => $name,
                    'phone' => $provider->phone,
                    'email' => $provider->email,
                    'type' => 'supplier',
                ];
            })
            ->filter()
            ->values()
            ->all();

        $users = User::query()
            ->whereNull('deleted_at')
            ->get(['id', 'firstname', 'lastname', 'username', 'phone', 'email'])
            ->map(function ($user) {
                $name = $this->formatPersonName(
                    $user->firstname,
                    $user->lastname,
                    $user->username
                );
                if ($name === '') {
                    return null;
                }

                return [
                    'id' => 'user:' . $user->id,
                    'name' => $name,
                    'phone' => $user->phone,
                    'email' => $user->email,
                    'type' => 'user',
                ];
            })
            ->filter()
            ->values()
            ->all();

        $employees = Employee::query()
            ->whereNull('deleted_at')
            ->whereNull('leaving_date')
            ->get(['id', 'firstname', 'lastname', 'username', 'phone', 'email'])
            ->map(function ($employee) {
                $name = $this->formatPersonName(
                    $employee->firstname,
                    $employee->lastname,
                    $employee->username
                );
                if ($name === '') {
                    return null;
                }

                return [
                    'id' => 'employee:' . $employee->id,
                    'name' => $name,
                    'phone' => $employee->phone,
                    'email' => $employee->email,
                    'type' => 'employee',
                ];
            })
            ->filter()
            ->values()
            ->all();

        return [
            'customer' => $customers,
            'supplier' => $suppliers,
            'user' => $users,
            'employee' => $employees,
        ];
    }

    private function getDefaultCurrencyId()
    {
        $currency = Currency::where('default_currency', true)->first();
        if (!$currency) {
            $currency = Currency::first();
        }

        return $currency ? $currency->id : null;
    }

    private function resolveExternalPersonByType($type, $sourceId)
    {
        $normalizedType = strtolower(trim((string) $type));
        $normalizedId = trim((string) $sourceId);

        if ($normalizedId === '') {
            return null;
        }

        if ($normalizedType === 'customer') {
            $client = Client::query()
                ->whereNull('deleted_at')
                ->find($normalizedId);

            if (!$client) {
                return null;
            }

            return [
                'name' => trim((string) ($client->name ?? '')),
                'phone' => $client->phone,
                'email' => $client->email,
            ];
        }

        if ($normalizedType === 'supplier') {
            $provider = Provider::query()
                ->whereNull('deleted_at')
                ->find($normalizedId);

            if (!$provider) {
                return null;
            }

            return [
                'name' => trim((string) ($provider->name ?? '')),
                'phone' => $provider->phone,
                'email' => $provider->email,
            ];
        }

        if ($normalizedType === 'user') {
            $user = User::query()
                ->whereNull('deleted_at')
                ->find($normalizedId);

            if (!$user) {
                return null;
            }

            return [
                'name' => $this->formatPersonName(
                    $user->firstname,
                    $user->lastname,
                    $user->username
                ),
                'phone' => $user->phone,
                'email' => $user->email,
            ];
        }

        if ($normalizedType === 'employee') {
            $employee = Employee::query()
                ->whereNull('deleted_at')
                ->whereNull('leaving_date')
                ->find($normalizedId);

            if (!$employee) {
                return null;
            }

            return [
                'name' => $this->formatPersonName(
                    $employee->firstname,
                    $employee->lastname,
                    $employee->username
                ),
                'phone' => $employee->phone,
                'email' => $employee->email,
            ];
        }

        return null;
    }

    private function resolveLoanPerson($loanPersonId)
    {
        if ($loanPersonId === null || $loanPersonId === '') {
            return null;
        }

        $existing = $this->loanPeople->find($loanPersonId);
        if ($existing) {
            return $existing;
        }

        if (!is_string($loanPersonId) || strpos($loanPersonId, ':') === false) {
            return null;
        }

        [$type, $sourceId] = explode(':', $loanPersonId, 2);
        $type = strtolower(trim((string) $type));

        if (!in_array($type, ['customer', 'supplier', 'user', 'employee'], true)) {
            return null;
        }

        $source = $this->resolveExternalPersonByType($type, $sourceId);
        if (!$source) {
            return null;
        }

        $name = trim((string) ($source['name'] ?? ''));
        if ($name === '') {
            return null;
        }

        $existingByName = $this->loanPeople
            ->where('type', $type)
            ->whereRaw('LOWER(name) = ?', [strtolower($name)])
            ->first();

        if ($existingByName) {
            return $existingByName;
        }

        $currencyId = $this->getDefaultCurrencyId();
        if (!$currencyId) {
            return null;
        }

        return $this->loanPeople->create([
            'name' => $name,
            'type' => $type,
            'currency_id' => $currencyId,
            'phone_number' => $source['phone'] ?? null,
            'email' => $source['email'] ?? null,
        ]);
    }

    public function getAllPayment()
    {

        return [
            'paymentSent' => LoanPaymentSentResource::collection(LoanPeoplePaymentSent::with('currency')->get()),
            'paymentReceived' => LoanPaymentReceivedResource::collection(LoanPeoplePaymentReceived::with('currency')->get()),
            'loanPeople' => LoanPeopleResource::collection($this->loanPeople->latest()->get()),
            'moneyAccounts' => MoneyAccountResource::collection($this->moneyAccount->latest()->get()),
            'peopleSuggestions' => $this->getPeopleSuggestions(),
            'peopleByType' => $this->getPeopleByType(),

        ];
    }
    public function storePaymentSent($upcommingPaymentSent): LoanPaymentSentResource
    {
        try {
            $foundLoanPeople = $this->resolveLoanPerson($upcommingPaymentSent['loan_people_id']);
            if (!$foundLoanPeople) {
                throw new \Exception('Loan person not found.');
            }
            $upcommingPaymentSent['loan_people_id'] = $foundLoanPeople->id;
            $foundMoneyAccount = $this->moneyAccount->find($upcommingPaymentSent['money_account_id']);
            $foundMoneyAccount->decrement('amount', $upcommingPaymentSent['amount']);
            if ($foundLoanPeople->currency_id != $foundMoneyAccount->currency_id) {

                $upcommingPaymentSent['amount'] =  CurrencyService::convertFromOneCurrencyToAnotherCurrency($upcommingPaymentSent['amount'], $foundMoneyAccount->currency_id, $foundLoanPeople->currency_id);
            }

            return new LoanPaymentSentResource(LoanPeoplePaymentSent::create($upcommingPaymentSent));
        } catch (\Throwable $th) {
            throw $th;
        }
    }
    public function updatePaymentSent($upcommingPaymentSent, LoanPeoplePaymentSent $paymentSent): LoanPaymentSentResource
    {
        try {
            //code...
            $foundLoanPeople = $this->resolveLoanPerson($upcommingPaymentSent['loan_people_id']);
            if (!$foundLoanPeople) {
                throw new \Exception('Loan person not found.');
            }
            $upcommingPaymentSent['loan_people_id'] = $foundLoanPeople->id;
            $foundMoneyAccount = $this->moneyAccount->find($upcommingPaymentSent['money_account_id']);
            if ($upcommingPaymentSent['amount'] > $paymentSent->amount) {


                $upcommingPaymentSentAmount  = $upcommingPaymentSent['amount'] - $paymentSent->amount;
                if ($foundLoanPeople->currency_id != $foundMoneyAccount->currency_id) {

                    $upcommingPaymentSentAmount =  CurrencyService::convertFromOneCurrencyToAnotherCurrency($upcommingPaymentSentAmount, $foundMoneyAccount->currency_id, $foundLoanPeople->currency_id);
                }

                $foundMoneyAccount->decrement('amount', $upcommingPaymentSentAmount);
            } else if ($upcommingPaymentSent['amount'] < $paymentSent->amount) {


                $upcommingPaymentSentAmount  = $paymentSent->amount - $upcommingPaymentSent['amount'];

                if ($foundLoanPeople->currency_id != $foundMoneyAccount->currency_id) {

                    $upcommingPaymentSentAmount =  CurrencyService::convertFromOneCurrencyToAnotherCurrency($upcommingPaymentSentAmount, $foundMoneyAccount->currency_id, $foundLoanPeople->currency_id);
                }

                $foundMoneyAccount->increment('amount', $upcommingPaymentSentAmount);
            }



            $paymentSent->update($upcommingPaymentSent);
            $paymentSent->refresh();
            return new LoanPaymentSentResource($paymentSent);
        } catch (\Throwable $th) {
            throw $th;
        }
    }
    public function destroyPaymentSent(LoanPeoplePaymentSent $paymentSent)
    {

        try {
            $foundLoanPeople = $this->loanPeople->find($paymentSent['loan_people_id']);
            $foundMoneyAccount = $this->moneyAccount->find($paymentSent['money_account_id']);
            //code...
            $paymentSent->delete();

            if ($foundLoanPeople->currency_id != $foundMoneyAccount->currency_id) {

                $paymentSent['amount'] =  CurrencyService::convertFromOneCurrencyToAnotherCurrency($paymentSent['amount'],  $foundLoanPeople->currency_id, $foundMoneyAccount->currency_id);
            }

            $foundMoneyAccount->increment('amount', $paymentSent['amount']);
            return response()->json(['message' => 'Selected money accounts deleted successfully'], 200);

        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function destroyMultipleSelectionPaymentSent(array $selectedIds)
    {
        try {

            foreach ($selectedIds as $id) {
                $foundLoanPeoplePaymentSent  = $this->loanPeoplePaymentSent->find($id);
                $foundLoanPeople = $this->loanPeople->find($foundLoanPeoplePaymentSent->loan_people_id);
                $foundMoneyAccount = $this->moneyAccount->find($foundLoanPeoplePaymentSent->money_account_id);
                //code...

                $foundLoanPeoplePaymentSent->delete();

                $amountToBeRemoved = $foundLoanPeoplePaymentSent->amount;
                if ($foundLoanPeople->currency_id != $foundMoneyAccount->currency_id) {

                    $amountToBeRemoved =  CurrencyService::convertFromOneCurrencyToAnotherCurrency($foundLoanPeoplePaymentSent->amount,  $foundLoanPeople->currency_id, $foundMoneyAccount->currency_id);
                }

                $foundMoneyAccount->increment('amount', $amountToBeRemoved);
            }
            // Perform the deletion based on the selected IDs
            // LoanPeoplePaymentSent::whereIn('id', $selectedIds)->delete();

            return response()->json(['message' => 'Selected money accounts deleted successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => $th->getMessage()], 500);
        }
    }


    // ------================================================================--------------------================================================================


    public function storePaymentReceived($upcommingPaymentReceived): LoanPaymentReceivedResource
    {

        try {
            $foundLoanPeople = $this->resolveLoanPerson($upcommingPaymentReceived['loan_people_id']);
            if (!$foundLoanPeople) {
                throw new \Exception('Loan person not found.');
            }
            $upcommingPaymentReceived['loan_people_id'] = $foundLoanPeople->id;
            $foundMoneyAccount = $this->moneyAccount->find($upcommingPaymentReceived['money_account_id']);
            $foundMoneyAccount->increment('amount', $upcommingPaymentReceived['amount']);
            if ($foundLoanPeople->currency_id != $foundMoneyAccount->currency_id) {

                $upcommingPaymentReceived['amount'] =  CurrencyService::convertFromOneCurrencyToAnotherCurrency($upcommingPaymentReceived['amount'], $foundMoneyAccount->currency_id, $foundLoanPeople->currency_id);
            }

            return new LoanPaymentReceivedResource(LoanPeoplePaymentReceived::create($upcommingPaymentReceived));
        } catch (\Throwable $th) {
            throw $th;
        }
    }
    public function updatePaymentReceived($upcommingPaymentReceived, LoanPeoplePaymentReceived $paymentReceived): LoanPaymentReceivedResource
    {

        try {
            $foundLoanPeople = $this->resolveLoanPerson($upcommingPaymentReceived['loan_people_id']);
            if (!$foundLoanPeople) {
                throw new \Exception('Loan person not found.');
            }
            $upcommingPaymentReceived['loan_people_id'] = $foundLoanPeople->id;
            $foundMoneyAccount = $this->moneyAccount->find($upcommingPaymentReceived['money_account_id']);
            if ($upcommingPaymentReceived['amount'] > $paymentReceived->amount) {


                $upcommingPaymentReceivedAmount  = $upcommingPaymentReceived['amount'] - $paymentReceived->amount;
                if ($foundLoanPeople->currency_id != $foundMoneyAccount->currency_id) {

                    $upcommingPaymentReceivedAmount =  CurrencyService::convertFromOneCurrencyToAnotherCurrency($upcommingPaymentReceivedAmount, $foundMoneyAccount->currency_id, $foundLoanPeople->currency_id);
                }

                $foundMoneyAccount->increment('amount', $upcommingPaymentReceivedAmount);
            } else if ($upcommingPaymentReceived['amount'] < $paymentReceived->amount) {


                $upcommingPaymentReceivedAmount  = $paymentReceived->amount - $upcommingPaymentReceived['amount'];

                if ($foundLoanPeople->currency_id != $foundMoneyAccount->currency_id) {

                    $upcommingPaymentReceivedAmount =  CurrencyService::convertFromOneCurrencyToAnotherCurrency($upcommingPaymentReceivedAmount, $foundMoneyAccount->currency_id, $foundLoanPeople->currency_id);
                }

                $foundMoneyAccount->decrement('amount', $upcommingPaymentReceivedAmount);
            }
            $paymentReceived->update($upcommingPaymentReceived);
            $paymentReceived->refresh();
            return new LoanpaymentReceivedResource($paymentReceived);
        } catch (\Throwable $th) {
            throw $th;
        }
    }
    public function destroyPaymentReceived(LoanPeoplePaymentReceived $paymentReceived)
    {

        try {
            $foundLoanPeople = $this->loanPeople->find($paymentReceived['loan_people_id']);
            $foundMoneyAccount = $this->moneyAccount->find($paymentReceived['money_account_id']);
            //code...
            $paymentReceived->delete();

            if ($foundLoanPeople->currency_id != $foundMoneyAccount->currency_id) {

                $paymentReceived['amount'] =  CurrencyService::convertFromOneCurrencyToAnotherCurrency($paymentReceived['amount'],  $foundLoanPeople->currency_id, $foundMoneyAccount->currency_id);
            }

            $foundMoneyAccount->decrement('amount', $paymentReceived['amount']);
            return response()->json(['message' => 'Selected money accounts deleted successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => $th->getMessage()], 500);
        }
    }
    public function destroyMultipleSelectionPaymentReceived(array $selectedIds)
    {

        try {

            foreach ($selectedIds as $id) {
                
                $foundLoanPeoplePaymentReceived  = $this->loanPeoplePaymentReceived->find($id);
                $foundLoanPeople = $this->loanPeople->find($foundLoanPeoplePaymentReceived->loan_people_id);
                $foundMoneyAccount = $this->moneyAccount->find($foundLoanPeoplePaymentReceived->money_account_id);
                //code...

                $foundLoanPeoplePaymentReceived->delete();

                $amountToBeRemoved = $foundLoanPeoplePaymentReceived->amount;
                if ($foundLoanPeople->currency_id != $foundMoneyAccount->currency_id) {

                    $amountToBeRemoved =  CurrencyService::convertFromOneCurrencyToAnotherCurrency($foundLoanPeoplePaymentReceived->amount,  $foundLoanPeople->currency_id, $foundMoneyAccount->currency_id);
                }

                $foundMoneyAccount->decrement('amount', $amountToBeRemoved);
            }
            // Perform the deletion based on the selected IDs
            // LoanPeoplePaymentSent::whereIn('id', $selectedIds)->delete();

            return response()->json(['message' => 'Selected money accounts deleted successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => $th->getMessage()], 500);
        }

    }
}
