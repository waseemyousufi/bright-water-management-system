<?php

namespace App\Repositories;

use App\Models\MoneyAccount;

interface MoneyAccountRepositoryInterface{
    public function getAllMoneyAccounts();

    public function getAllCurrencies();
    public function storeMoneyAccount($newMoneyAccount);
    public function updateMoneyAccount($updateMoneyAccout ,MoneyAccount $moneyAccount);
    public function deleteMoneyAccount(MoneyAccount $moneyAccount);
    public function deleteMoneyAccountBySelection(array $array);

    public function storeMoneyExchange(array $array);
    public function getMoneyAccountDetails(MoneyAccount $moneyAccount);
    public function adjustMoneyAccount(MoneyAccount $moneyAccount, array $validated, string $type);
    
}
