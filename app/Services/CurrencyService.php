<?php

namespace App\Services;

use App\Models\CurrencyConverter;
use App\Models\Currency;
use App\Models\MoneyAccount;

class CurrencyService
{

    // ----------------------------------------------------------------
    public static function getCurrency($amount, $currency_id)
    {

        return  self::convertFromOneCurrencyToAnotherCurrency($amount, $currency_id, Currency::where('default_currency', '=', true)->first()->id);

        // if ($amount === null || !$amount) {
        //     return 0;
        // }

        // $currentCurrency = Currency::where('current_currency', true)->first();
        // $rate = ($currentCurrency && $currentCurrency->id == 1) ? 1 : $currentCurrency->rate ?? 1;

        // return (float) $amount * $rate;

    }



    // ----------------------------------------------------------------
    // public static function checkCurrency($amount)
    // {

    //     // check if the parameter are valid
    //     if ($amount != null && $amount) {
    //         // check if there is a currency available
    //         if (CurrencyConverter::count() > 0) {
    //             // get the rate of first available currency
    //             $currencyConverter = CurrencyConverter::first();
    //             $rate = $currencyConverter->rate;
    //         }
    //         // if there is not a currency available the set the rate 1
    //         else {

    //             $rate = 1;
    //         }

    //         // divide the amount by the rate and return the result
    //         $finalAmount = (float) $amount / $rate;

    //         return $finalAmount;
    //     } else {
    //         return $amount;
    //     }
    // }

    // public static function checkCurrency($amount)
    // {
    //     // Check if the parameter is valid
    //     if ($amount !== null && $amount) {
    //         // Check if there is a currency available
    //         if (CurrencyConverter::count() > 0) {
    //             // Get the rate of the first available currency
    //             $currencyConverter = CurrencyConverter::first();
    //             $rate = $currencyConverter->rate;
    //         }
    //         // If there is no currency available, set the rate to 1
    //         else {
    //             $rate = 1;
    //         }

    //         // Divide the amount by the rate
    //         $finalAmount = (float) $amount / $rate;

    //         // Round the result to the nearest integer using ceil
    //         $roundedAmount = ceil($finalAmount);

    //         return $roundedAmount;
    //     } else {
    //         return $amount;
    //     }
    // }


    // ----------------------------------------------------------------
    public static function getCurrentCurrency()
    {
        return Currency::where('default_currency', '=', true)->first()->id;
    }

    public static function getStoredCurrency($id)
    {
        return Currency::find($id)->code;
    }



    // ----------- - change all currency to dolor for reports ---------------------------------------------------- 
    public static function getCalculatedCurrency($amount, $currency_id)
    {


        return  self::convertFromOneCurrencyToAnotherCurrency($amount, $currency_id, Currency::where('default_currency', '=', true)->first()->id);


    }



    // public static function convertFromOneCurrencyToAnotherCurrency($amount, $fromCurrencyId, $toCurrencyId) {
    //     // Check if the amount is null or zero
    //     if ($amount === null || $amount === 0) {
    //         return 0;
    //     }


    //     // Fetch currency exchange rates from the database
    //     $fromRate = Currency::find($fromCurrencyId)->rate;
    //     $toRate = Currency::find($toCurrencyId)->rate;

    //     if ($fromRate !== null && $toRate !== null) {
    //         // Perform the conversion, considering USD as the base currency
    //         $convertedAmount = ($amount / $fromRate) * $toRate;

    //         return $convertedAmount;
    //     } else {
    //         // Handle cases where exchange rates are not available
    //         return 0;
    //     }
    // }

    public static function convertFromOneCurrencyToAnotherCurrency($amount, $fromCurrencyId, $toCurrencyId)
    {
        // Check if the amount is null or zero
        if ($amount === null || $amount === 0) {
            return 0;
        }

        // Fetch currency exchange rates from the database
        $fromRate = Currency::find($fromCurrencyId)->rate;

        $toRate = Currency::find($toCurrencyId)->rate;

        if ($fromRate !== null && $toRate !== null) {
            // Perform the conversion, considering USD as the base currency
            $convertedAmount = ($amount / $fromRate) * $toRate;

            // Round the result to 2 decimal places using ceil
            // $roundedAmount = $convertedAmount * 100 / 100;

            return $convertedAmount;
        } else {
            // Handle cases where exchange rates are not available
            return 0;
        }
    }





    //   $moneyAccount->rate=Currency::find($purchase->currency_id)->rate;
    //   add Grand_Total_in_base_currency	as well 

    public static function decrementMoneyAccount($amount, $fromCurrencyId, $toCurrencyId, $moneyAccountId)
    {

        $moneyAccount = MoneyAccount::find($moneyAccountId);
        if ($fromCurrencyId != $toCurrencyId) {

            $amount = self::convertFromOneCurrencyToAnotherCurrency($amount, $fromCurrencyId, $toCurrencyId);
        }


        $moneyAccount->decrement('amount', $amount);


        $amountInBaseCurrency = self::convertFromOneCurrencyToAnotherCurrency($amount,$toCurrencyId, Currency::where('base_currency', true)->first()->id);
        

        return [
            'money_account_id' => $moneyAccount->id,
            'Grand_Total_in_base_currency' => $amountInBaseCurrency,
            'rate' => Currency::find($fromCurrencyId)->rate,
        ];
    }

    public static function incrementMoneyAccount($amount, $fromCurrencyId, $toCurrencyId, $moneyAccountId)
    {

        $moneyAccount = MoneyAccount::find($moneyAccountId);
        if ($fromCurrencyId != $toCurrencyId) {

            $amount = self::convertFromOneCurrencyToAnotherCurrency($amount, $fromCurrencyId, $toCurrencyId);
        }


        // $moneyAccount->increment('amount', $amount);

        // dd($amount);

        $amountInBaseCurrency = self::convertFromOneCurrencyToAnotherCurrency($amount,$toCurrencyId, Currency::where('base_currency', true)->first()->id);
        


    

        return [
            'money_account_id' => $moneyAccount->id,
            'Grand_Total_in_base_currency' => $amountInBaseCurrency,
            'rate' => Currency::find($fromCurrencyId)->rate,
        ];
    }


    public static function convertfromBillCurrencyToBaseCurrency($amount,$fromCurrencyId){
       $baseCurrency= Currency::where('base_currency', true)->first();
       $fromCurrency = Currency::find($fromCurrencyId);

       $amountInBaseCurrency = self::convertFromOneToAnotherCurrency($amount,$fromCurrency, $baseCurrency);

       return $amountInBaseCurrency;
        
    }

    public static function convertfromBaseCurrencyToDefaultCurrency($amount){

        $baseCurrency= Currency::where('base_currency', true)->first();
        $defaultCurrency = Currency::where('default_currency', '=', true)->first();

       $amountInBaseCurrency = self::convertFromOneToAnotherCurrency($amount,$baseCurrency, $defaultCurrency);

       return $amountInBaseCurrency;
    
    }

    public static function convertFromOneToAnotherCurrency($amount, $fromCurrency, $toCurrency){

        if ($amount === null || $amount === 0) {
            return 0;
        }

        // Fetch currency exchange rates from the database
        $fromRate = $fromCurrency->rate;

        $toRate = $toCurrency->rate;

        if ($fromRate !== null && $toRate !== null) {
            // Perform the conversion, considering USD as the base currency
            $convertedAmount = ($amount / $fromRate) * $toRate;

            // Round the result to 2 decimal places using ceil
            // $roundedAmount = ($convertedAmount * 100) / 100;

            return $convertedAmount;
        } else {
            // Handle cases where exchange rates are not available
            return 0;
        }

    }



    

}
