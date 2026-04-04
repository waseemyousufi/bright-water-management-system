<?php

namespace App\Services;

use App\Models\CurrencyConverter;

class CheckCurrencyService

{
    public static function checkCurrency($amount)
    {

        // check if the parameter are valid
        if ($amount != null && $amount) {
            // check if there is a currency available
            if (CurrencyConverter::count() > 0) {
                // get the rate of first available currency
                $currencyConverter = CurrencyConverter::first();
                $rate = $currencyConverter->rate;
            }
            // if there is not a currency available the set the rate 1
            else {

                $rate = 1;
            }

            // divide the amount by the rate and return the result
            $finalAmount = (float) $amount / $rate;

            return $finalAmount;
        } else {
            return $amount;
        }
    }
}
