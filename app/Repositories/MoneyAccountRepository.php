<?php

namespace App\Repositories;

use App\Http\Resources\MoneyAccountResource;
use App\Models\Currency;
use App\Models\MoneyAccount;
use App\Models\MoneyExchange;
use App\Models\MoneyAccountTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class MoneyAccountRepository implements MoneyAccountRepositoryInterface
{
    private function accessibleMoneyAccountsModelQuery()
    {
        $user_auth = auth()->user();

        $query = MoneyAccount::query()->whereNull('deleted_at');

        if (!$user_auth->is_all_moneyAccounts) {
            $moneyAccount_id = DB::table('money_account_user')
                ->where('user_id', $user_auth->id)
                ->pluck('money_account_id')
                ->toArray();

            if (!empty($moneyAccount_id)) {
                $query->whereIn('id', $moneyAccount_id);
            }
        }

        return $query;
    }

    private function findAccessibleMoneyAccountOrFail(MoneyAccount $moneyAccount)
    {
        return $this->accessibleMoneyAccountsModelQuery()
            ->with('currency')
            ->findOrFail($moneyAccount->id);
    }

    private function formatTransactions($rows, $type, $direction, $source)
    {
        return $rows->map(function ($row) use ($type, $direction, $source) {
            return [
                'id' => $source . '-' . $row->id,
                'date' => $row->transaction_date,
                'type' => $type,
                'direction' => $direction,
                'reference' => $row->reference ?: '--',
                'party' => $row->party ?: '--',
                'details' => $row->details ?: '--',
                'amount' => (float) $row->amount,
                'currency' => $row->currency_code ?: '',
                'source' => $source,
                'sort_datetime' => $row->sort_datetime ?: $row->transaction_date,
            ];
        });
    }

    private function safeTransactionCollection(callable $callback, string $source)
    {
        try {
            $transactions = $callback();

            return $transactions instanceof \Illuminate\Support\Collection
                ? $transactions
                : collect($transactions);
        } catch (\Throwable $th) {
            Log::warning('Skipping money account transaction source.', [
                'source' => $source,
                'message' => $th->getMessage(),
            ]);

            return collect();
        }
    }

    private function buildBalanceSnapshotTransaction(MoneyAccount $moneyAccount)
    {
        $amount = (float) $moneyAccount->amount;

        if ($amount === 0.0) {
            return collect();
        }

        $transactionDate = optional($moneyAccount->created_at)->toDateString() ?: now()->toDateString();
        $sortDatetime = optional($moneyAccount->created_at)->format('Y-m-d H:i:s') ?: now()->format('Y-m-d H:i:s');

        return collect([
            [
                'id' => 'money_account-opening-' . $moneyAccount->id,
                'date' => $transactionDate,
                'type' => 'Opening Balance',
                'direction' => $amount >= 0 ? 'in' : 'out',
                'reference' => '#' . $moneyAccount->id,
                'party' => '--',
                'details' => 'Money account opening balance',
                'amount' => abs($amount),
                'currency' => optional($moneyAccount->currency)->code ?: '',
                'source' => 'money_account_opening',
                'sort_datetime' => $sortDatetime,
            ],
        ]);
    }

    private function getPaymentSalesTransactions($moneyAccountId)
    {
        $rows = DB::table('payment_sales')
            ->leftJoin('sales', 'payment_sales.sale_id', '=', 'sales.id')
            ->leftJoin('clients', 'sales.client_id', '=', 'clients.id')
            ->leftJoin('currencies', 'payment_sales.currency_id', '=', 'currencies.id')
            ->where('payment_sales.money_account_id', $moneyAccountId)
            ->whereNull('payment_sales.deleted_at')
            ->select(
                'payment_sales.id',
                'payment_sales.date as transaction_date',
                'payment_sales.created_at as sort_datetime',
                'payment_sales.Ref as reference',
                'clients.name as party',
                'payment_sales.notes as details',
                'payment_sales.montant as amount',
                'currencies.code as currency_code'
            )
            ->get();

        return $this->formatTransactions($rows, 'Sale Payment', 'in', 'payment_sale');
    }

    private function getPaymentPurchasesTransactions($moneyAccountId)
    {
        $rows = DB::table('payment_purchases')
            ->leftJoin('purchases', 'payment_purchases.purchase_id', '=', 'purchases.id')
            ->leftJoin('providers', 'purchases.provider_id', '=', 'providers.id')
            ->leftJoin('currencies', 'payment_purchases.currency_id', '=', 'currencies.id')
            ->where('payment_purchases.money_account_id', $moneyAccountId)
            ->whereNull('payment_purchases.deleted_at')
            ->select(
                'payment_purchases.id',
                'payment_purchases.date as transaction_date',
                'payment_purchases.created_at as sort_datetime',
                'payment_purchases.Ref as reference',
                'providers.name as party',
                'payment_purchases.notes as details',
                'payment_purchases.montant as amount',
                'currencies.code as currency_code'
            )
            ->get();

        return $this->formatTransactions($rows, 'Purchase Payment', 'out', 'payment_purchase');
    }

    private function getPaymentSaleReturnTransactions($moneyAccountId)
    {
        $rows = DB::table('payment_sale_returns')
            ->leftJoin('sale_returns', 'payment_sale_returns.sale_return_id', '=', 'sale_returns.id')
            ->leftJoin('clients', 'sale_returns.client_id', '=', 'clients.id')
            ->leftJoin('currencies', 'payment_sale_returns.currency_id', '=', 'currencies.id')
            ->where('payment_sale_returns.money_account_id', $moneyAccountId)
            ->whereNull('payment_sale_returns.deleted_at')
            ->select(
                'payment_sale_returns.id',
                'payment_sale_returns.date as transaction_date',
                'payment_sale_returns.created_at as sort_datetime',
                'payment_sale_returns.Ref as reference',
                'clients.name as party',
                'payment_sale_returns.notes as details',
                'payment_sale_returns.montant as amount',
                'currencies.code as currency_code'
            )
            ->get();

        return $this->formatTransactions($rows, 'Sale Return Payment', 'out', 'payment_sale_return');
    }

    private function getPaymentPurchaseReturnTransactions($moneyAccountId)
    {
        $rows = DB::table('payment_purchase_returns')
            ->leftJoin('purchase_returns', 'payment_purchase_returns.purchase_return_id', '=', 'purchase_returns.id')
            ->leftJoin('providers', 'purchase_returns.provider_id', '=', 'providers.id')
            ->leftJoin('currencies', 'payment_purchase_returns.currency_id', '=', 'currencies.id')
            ->where('payment_purchase_returns.money_account_id', $moneyAccountId)
            ->whereNull('payment_purchase_returns.deleted_at')
            ->select(
                'payment_purchase_returns.id',
                'payment_purchase_returns.date as transaction_date',
                'payment_purchase_returns.created_at as sort_datetime',
                'payment_purchase_returns.Ref as reference',
                'providers.name as party',
                'payment_purchase_returns.notes as details',
                'payment_purchase_returns.montant as amount',
                'currencies.code as currency_code'
            )
            ->get();

        return $this->formatTransactions($rows, 'Purchase Return Payment', 'in', 'payment_purchase_return');
    }

    private function getExpenseTransactions($moneyAccountId)
    {
        $rows = DB::table('expenses')
            ->leftJoin('expense_categories', 'expenses.expense_category_id', '=', 'expense_categories.id')
            ->leftJoin('currencies', 'expenses.currency_id', '=', 'currencies.id')
            ->where('expenses.money_account_id', $moneyAccountId)
            ->whereNull('expenses.deleted_at')
            ->select(
                'expenses.id',
                'expenses.date as transaction_date',
                'expenses.created_at as sort_datetime',
                'expenses.Ref as reference',
                'expense_categories.name as party',
                'expenses.details as details',
                'expenses.amount as amount',
                'currencies.code as currency_code'
            )
            ->get();

        return $this->formatTransactions($rows, 'Expense', 'out', 'expense');
    }

    private function getOwnerPickupTransactions($moneyAccountId)
    {
        $rows = DB::table('owner_pickups')
            ->leftJoin('owners', 'owner_pickups.owner_id', '=', 'owners.id')
            ->leftJoin('money_accounts', 'owner_pickups.money_account_id', '=', 'money_accounts.id')
            ->leftJoin('currencies', 'money_accounts.currency_id', '=', 'currencies.id')
            ->where('owner_pickups.money_account_id', $moneyAccountId)
            ->select(
                'owner_pickups.id',
                DB::raw('DATE(owner_pickups.created_at) as transaction_date'),
                'owner_pickups.created_at as sort_datetime',
                DB::raw("CONCAT('#', owner_pickups.id) as reference"),
                'owners.name as party',
                DB::raw("NULL as details"),
                'owner_pickups.amount as amount',
                'currencies.code as currency_code'
            )
            ->get();

        return $this->formatTransactions($rows, 'Owner Pickup', 'out', 'owner_pickup');
    }

    private function getCustomerPaymentTransactions($moneyAccountId)
    {
        $received = DB::table('customer_payment_receiveds')
            ->leftJoin('clients', 'customer_payment_receiveds.client_id', '=', 'clients.id')
            ->leftJoin('currencies', 'customer_payment_receiveds.currency_id', '=', 'currencies.id')
            ->where('customer_payment_receiveds.money_account_id', $moneyAccountId)
            ->whereNull('customer_payment_receiveds.deleted_at')
            ->select(
                'customer_payment_receiveds.id',
                'customer_payment_receiveds.date as transaction_date',
                'customer_payment_receiveds.created_at as sort_datetime',
                DB::raw("CONCAT('#', customer_payment_receiveds.id) as reference"),
                'clients.name as party',
                'customer_payment_receiveds.notes as details',
                'customer_payment_receiveds.grandTotal as amount',
                'currencies.code as currency_code'
            )
            ->get();

        $sent = DB::table('customer_paymentsents')
            ->leftJoin('clients', 'customer_paymentsents.client_id', '=', 'clients.id')
            ->leftJoin('currencies', 'customer_paymentsents.currency_id', '=', 'currencies.id')
            ->where('customer_paymentsents.money_account_id', $moneyAccountId)
            ->whereNull('customer_paymentsents.deleted_at')
            ->select(
                'customer_paymentsents.id',
                'customer_paymentsents.date as transaction_date',
                'customer_paymentsents.created_at as sort_datetime',
                DB::raw("CONCAT('#', customer_paymentsents.id) as reference"),
                'clients.name as party',
                'customer_paymentsents.notes as details',
                'customer_paymentsents.grandTotal as amount',
                'currencies.code as currency_code'
            )
            ->get();

        return $this->formatTransactions($received, 'Customer Payment Received', 'in', 'customer_payment_received')
            ->merge($this->formatTransactions($sent, 'Customer Payment Sent', 'out', 'customer_payment_sent'));
    }

    private function getProviderPaymentTransactions($moneyAccountId)
    {
        $received = DB::table('provider_payment_receiveds')
            ->leftJoin('providers', 'provider_payment_receiveds.supplier_id', '=', 'providers.id')
            ->leftJoin('currencies', 'provider_payment_receiveds.currency_id', '=', 'currencies.id')
            ->where('provider_payment_receiveds.money_account_id', $moneyAccountId)
            ->whereNull('provider_payment_receiveds.deleted_at')
            ->select(
                'provider_payment_receiveds.id',
                'provider_payment_receiveds.date as transaction_date',
                'provider_payment_receiveds.created_at as sort_datetime',
                DB::raw("CONCAT('#', provider_payment_receiveds.id) as reference"),
                'providers.name as party',
                'provider_payment_receiveds.notes as details',
                'provider_payment_receiveds.grandTotal as amount',
                'currencies.code as currency_code'
            )
            ->get();

        $sent = DB::table('provider_payment_sents')
            ->leftJoin('providers', 'provider_payment_sents.supplier_id', '=', 'providers.id')
            ->leftJoin('currencies', 'provider_payment_sents.currency_id', '=', 'currencies.id')
            ->where('provider_payment_sents.money_account_id', $moneyAccountId)
            ->whereNull('provider_payment_sents.deleted_at')
            ->select(
                'provider_payment_sents.id',
                'provider_payment_sents.date as transaction_date',
                'provider_payment_sents.created_at as sort_datetime',
                DB::raw("CONCAT('#', provider_payment_sents.id) as reference"),
                'providers.name as party',
                'provider_payment_sents.notes as details',
                'provider_payment_sents.grandTotal as amount',
                'currencies.code as currency_code'
            )
            ->get();

        return $this->formatTransactions($received, 'Provider Payment Received', 'in', 'provider_payment_received')
            ->merge($this->formatTransactions($sent, 'Provider Payment Sent', 'out', 'provider_payment_sent'));
    }

    private function getLoanPeopleTransactions($moneyAccountId)
    {
        $received = DB::table('loan_people_payment_receiveds')
            ->leftJoin('loan_people', 'loan_people_payment_receiveds.loan_people_id', '=', 'loan_people.id')
            ->leftJoin('money_accounts', 'loan_people_payment_receiveds.money_account_id', '=', 'money_accounts.id')
            ->leftJoin('currencies', 'money_accounts.currency_id', '=', 'currencies.id')
            ->where('loan_people_payment_receiveds.money_account_id', $moneyAccountId)
            ->whereNull('loan_people_payment_receiveds.deleted_at')
            ->select(
                'loan_people_payment_receiveds.id',
                'loan_people_payment_receiveds.payment_date as transaction_date',
                'loan_people_payment_receiveds.created_at as sort_datetime',
                DB::raw("CONCAT('#', loan_people_payment_receiveds.id) as reference"),
                'loan_people.name as party',
                'loan_people_payment_receiveds.details as details',
                'loan_people_payment_receiveds.amount as amount',
                'currencies.code as currency_code'
            )
            ->get();

        $sent = DB::table('loan_people_payment_sents')
            ->leftJoin('loan_people', 'loan_people_payment_sents.loan_people_id', '=', 'loan_people.id')
            ->leftJoin('money_accounts', 'loan_people_payment_sents.money_account_id', '=', 'money_accounts.id')
            ->leftJoin('currencies', 'money_accounts.currency_id', '=', 'currencies.id')
            ->where('loan_people_payment_sents.money_account_id', $moneyAccountId)
            ->whereNull('loan_people_payment_sents.deleted_at')
            ->select(
                'loan_people_payment_sents.id',
                'loan_people_payment_sents.payment_date as transaction_date',
                'loan_people_payment_sents.created_at as sort_datetime',
                DB::raw("CONCAT('#', loan_people_payment_sents.id) as reference"),
                'loan_people.name as party',
                'loan_people_payment_sents.details as details',
                'loan_people_payment_sents.amount as amount',
                'currencies.code as currency_code'
            )
            ->get();

        return $this->formatTransactions($received, 'Loan Payment Received', 'in', 'loan_payment_received')
            ->merge($this->formatTransactions($sent, 'Loan Payment Sent', 'out', 'loan_payment_sent'));
    }

    private function getMoneyExchangeTransactions($moneyAccountId)
    {
        $incoming = DB::table('money_exchanges')
            ->leftJoin('money_accounts as from_account', 'money_exchanges.from_account_id', '=', 'from_account.id')
            ->leftJoin('money_accounts as to_account', 'money_exchanges.to_account_id', '=', 'to_account.id')
            ->leftJoin('currencies', 'to_account.currency_id', '=', 'currencies.id')
            ->where('money_exchanges.to_account_id', $moneyAccountId)
            ->select(
                'money_exchanges.id',
                DB::raw('DATE(money_exchanges.created_at) as transaction_date'),
                'money_exchanges.created_at as sort_datetime',
                DB::raw("CONCAT('#', money_exchanges.id) as reference"),
                'from_account.name as party',
                DB::raw("NULL as details"),
                'money_exchanges.to_account_amount as amount',
                'currencies.code as currency_code'
            )
            ->get();

        $outgoing = DB::table('money_exchanges')
            ->leftJoin('money_accounts as from_account', 'money_exchanges.from_account_id', '=', 'from_account.id')
            ->leftJoin('money_accounts as to_account', 'money_exchanges.to_account_id', '=', 'to_account.id')
            ->leftJoin('currencies', 'from_account.currency_id', '=', 'currencies.id')
            ->where('money_exchanges.from_account_id', $moneyAccountId)
            ->select(
                'money_exchanges.id',
                DB::raw('DATE(money_exchanges.created_at) as transaction_date'),
                'money_exchanges.created_at as sort_datetime',
                DB::raw("CONCAT('#', money_exchanges.id) as reference"),
                'to_account.name as party',
                DB::raw("NULL as details"),
                'money_exchanges.from_account_amount as amount',
                'currencies.code as currency_code'
            )
            ->get();

        return $this->formatTransactions($incoming, 'Transfer In', 'in', 'money_exchange_in')
            ->merge($this->formatTransactions($outgoing, 'Transfer Out', 'out', 'money_exchange_out'));
    }

    private function getManualAdjustmentTransactions($moneyAccountId)
    {
        if (!Schema::hasTable('money_account_transactions')) {
            return collect();
        }

        $rows = DB::table('money_account_transactions')
            ->leftJoin('users', 'money_account_transactions.user_id', '=', 'users.id')
            ->leftJoin('currencies', 'money_account_transactions.currency_id', '=', 'currencies.id')
            ->where('money_account_transactions.money_account_id', $moneyAccountId)
            ->select(
                'money_account_transactions.id',
                'money_account_transactions.date as transaction_date',
                'money_account_transactions.created_at as sort_datetime',
                DB::raw("CONCAT('#', money_account_transactions.id) as reference"),
                'users.username as party',
                'money_account_transactions.details as details',
                'money_account_transactions.amount as amount',
                'money_account_transactions.type as adjustment_type',
                'currencies.code as currency_code'
            )
            ->get();

        return $rows->map(function ($row) {
            $type = $row->adjustment_type === 'opening_balance'
                ? 'Opening Balance'
                : ($row->adjustment_type === 'charge' ? 'Charge' : 'Withdraw');
            $direction = $row->adjustment_type === 'withdraw' ? 'out' : 'in';

            return [
                'id' => 'money_account_transaction-' . $row->id,
                'date' => $row->transaction_date,
                'type' => $type,
                'direction' => $direction,
                'reference' => $row->reference ?: '--',
                'party' => $row->party ?: '--',
                'details' => $row->details ?: '--',
                'amount' => (float) $row->amount,
                'currency' => $row->currency_code ?: '',
                'source' => 'money_account_transaction',
                'sort_datetime' => $row->sort_datetime ?: $row->transaction_date,
            ];
        });
    }

    public function getMoneyAccountDetails(MoneyAccount $moneyAccount)
    {
        $moneyAccount = $this->findAccessibleMoneyAccountOrFail($moneyAccount);

        $transactions = collect()
            ->merge($this->safeTransactionCollection(function () use ($moneyAccount) {
                return $this->getPaymentSalesTransactions($moneyAccount->id);
            }, 'payment_sales'))
            ->merge($this->safeTransactionCollection(function () use ($moneyAccount) {
                return $this->getPaymentPurchasesTransactions($moneyAccount->id);
            }, 'payment_purchases'))
            ->merge($this->safeTransactionCollection(function () use ($moneyAccount) {
                return $this->getPaymentSaleReturnTransactions($moneyAccount->id);
            }, 'payment_sale_returns'))
            ->merge($this->safeTransactionCollection(function () use ($moneyAccount) {
                return $this->getPaymentPurchaseReturnTransactions($moneyAccount->id);
            }, 'payment_purchase_returns'))
            ->merge($this->safeTransactionCollection(function () use ($moneyAccount) {
                return $this->getExpenseTransactions($moneyAccount->id);
            }, 'expenses'))
            ->merge($this->safeTransactionCollection(function () use ($moneyAccount) {
                return $this->getOwnerPickupTransactions($moneyAccount->id);
            }, 'owner_pickups'))
            ->merge($this->safeTransactionCollection(function () use ($moneyAccount) {
                return $this->getCustomerPaymentTransactions($moneyAccount->id);
            }, 'customer_payments'))
            ->merge($this->safeTransactionCollection(function () use ($moneyAccount) {
                return $this->getProviderPaymentTransactions($moneyAccount->id);
            }, 'provider_payments'))
            ->merge($this->safeTransactionCollection(function () use ($moneyAccount) {
                return $this->getLoanPeopleTransactions($moneyAccount->id);
            }, 'loan_people_payments'))
            ->merge($this->safeTransactionCollection(function () use ($moneyAccount) {
                return $this->getMoneyExchangeTransactions($moneyAccount->id);
            }, 'money_exchanges'))
            ->merge($this->safeTransactionCollection(function () use ($moneyAccount) {
                return $this->getManualAdjustmentTransactions($moneyAccount->id);
            }, 'money_account_transactions'));

        if ($transactions->isEmpty()) {
            $transactions = $this->buildBalanceSnapshotTransaction($moneyAccount);
        }

        $transactions = $transactions
            ->sortByDesc('sort_datetime')
            ->values()
            ->map(function ($transaction) {
                unset($transaction['sort_datetime']);

                return $transaction;
            });

        return [
            'account' => [
                'id' => $moneyAccount->id,
                'name' => $moneyAccount->name,
                'amount' => $moneyAccount->amount,
                'currency' => optional($moneyAccount->currency)->code,
                'currency_id' => $moneyAccount->currency_id,
            ],
            'transactions' => $transactions,
        ];
    }

    public function adjustMoneyAccount(MoneyAccount $moneyAccount, array $validated, string $type)
    {
        try {
            DB::beginTransaction();

            $moneyAccount = $this->findAccessibleMoneyAccountOrFail($moneyAccount);
            $amount = (float) $validated['amount'];

            if ($type === 'withdraw' && (float) $moneyAccount->amount < $amount) {
                DB::rollBack();

                return response()->json([
                    'message' => 'Withdraw amount exceeds the current balance.',
                ], 422);
            }

            if ($type === 'charge') {
                $moneyAccount->increment('amount', $amount);
            } else {
                $moneyAccount->decrement('amount', $amount);
            }

            if (Schema::hasTable('money_account_transactions')) {
                MoneyAccountTransaction::create([
                    'money_account_id' => $moneyAccount->id,
                    'currency_id' => $moneyAccount->currency_id,
                    'user_id' => auth()->id(),
                    'type' => $type,
                    'amount' => $amount,
                    'date' => $validated['date'],
                    'details' => $validated['details'] ?? null,
                ]);
            }

            $moneyAccount->refresh();
            $moneyAccount->load('currency');

            DB::commit();

            return response()->json([
                'message' => $type === 'charge'
                    ? 'Money account charged successfully.'
                    : 'Money account withdrawn successfully.',
                'account' => [
                    'id' => $moneyAccount->id,
                    'name' => $moneyAccount->name,
                    'amount' => $moneyAccount->amount,
                    'currency' => optional($moneyAccount->currency)->code,
                    'currency_id' => $moneyAccount->currency_id,
                ],
            ], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error($th);

            return response()->json([
                'message' => 'Failed to update the money account.',
            ], 500);
        }
    }

    public function getAllMoneyAccounts()
    {

        $user_auth = auth()->user();

        if($user_auth->is_all_moneyAccounts){
            $moneyAccounts = DB::table('money_accounts')
            // ->where('money_accounts.amount','>' , 0)
            ->whereNull('money_accounts.deleted_at')
                ->select('money_accounts.id', 'currencies.code as currency' , 'currencies.rate' , 'money_accounts.amount', 'money_accounts.currency_id', DB::raw('CONCAT(money_accounts.name," (", currencies.code, ")") as name'))
                ->leftJoin('currencies', 'money_accounts.currency_id', '=', 'currencies.id') // Assuming 'currencies' is the table for the 'currency' relationship
                ->get();
    

        }
        else{

            $moneyAccount_id = DB::table('money_account_user')->where('user_id', $user_auth->id)->pluck('money_account_id')->toArray();

            $moneyAccountsQuery = DB::table('money_accounts')
            // ->where('money_accounts.amount','>' , 0)
            ->whereNull('money_accounts.deleted_at');

            if (!empty($moneyAccount_id)) {
                $moneyAccountsQuery->whereIn('money_accounts.id',$moneyAccount_id);
            }

            $moneyAccounts = $moneyAccountsQuery
                ->select('money_accounts.id', 'currencies.code as currency' , 'currencies.rate' , 'money_accounts.amount', 'money_accounts.currency_id', DB::raw('CONCAT(money_accounts.name," (", currencies.code, ")") as name'))
                ->leftJoin('currencies', 'money_accounts.currency_id', '=', 'currencies.id') // Assuming 'currencies' is the table for the 'currency' relationship
                ->get();

        }


        // dd($moneyAccounts);
        return $moneyAccounts;
        // MoneyAccount::latest()->get();
    }

    public function getAllCurrencies()
    {
        return Currency::whereNull('deleted_at')->get();
    }

    public function storeMoneyAccount($newMoneyAccount): MoneyAccountResource
    {
        try {
            $moneyAccount = MoneyAccount::create($newMoneyAccount);

            if (Schema::hasTable('money_account_transactions') && (float) $moneyAccount->amount !== 0.0) {
                MoneyAccountTransaction::create([
                    'money_account_id' => $moneyAccount->id,
                    'currency_id' => $moneyAccount->currency_id,
                    'user_id' => auth()->id(),
                    'type' => 'opening_balance',
                    'amount' => abs((float) $moneyAccount->amount),
                    'date' => optional($moneyAccount->created_at)->toDateString() ?: now()->toDateString(),
                    'details' => 'Money account opening balance',
                ]);
            }

            return new MoneyAccountResource($moneyAccount->load('currency'));
        } catch (\Exception $e) {

            return $e->getMessage();
        }
    }
    public function updateMoneyAccount($updateMoneyAccout, MoneyAccount $moneyAccount): MoneyAccountResource
    {
        try {

            $moneyAccount->update($updateMoneyAccout);
            $moneyAccount->refresh();
            return new MoneyAccountResource($moneyAccount);
        } catch (\Throwable $th) {
            return $th->getMessage();
        }
    }

    public function deleteMoneyAccount(MoneyAccount $moneyAccount)
    {
        try {

            return $moneyAccount->delete();
        } catch (\Throwable $th) {

            return response()->json(array('message' => $th->getMessage()), 500);
        }
    }
    public function deleteMoneyAccountBySelection(array $selectedIds)
    {

        try {

            // Perform the deletion based on the selected IDs
            MoneyAccount::whereIn('id', $selectedIds)->delete();

            return response()->json(['message' => 'Selected money accounts deleted successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => $th->getMessage()], 500);
        }
    }

    public function storeMoneyExchange(array $validated)
    {

        try {
            DB::beginTransaction();
    
            // Your existing code...
    
            MoneyAccount::find($validated['from_account_id'])->decrement('amount', $validated['from_account_amount']);
            MoneyAccount::find($validated['to_account_id'])->increment('amount', $validated['to_account_amount']);
            MoneyExchange::create($validated);
    
            DB::commit();
    
            return response()->json([
                'message' => 'money exchange was successfully processed',
            ], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
    
            // Log the exception for debugging
            Log::error($th);
    
            return response()->json([
                'message' => 'Failed to process money exchange',
            ], 500);
            // Handle the exception or rethrow it based on your needs
        }
    }
}
