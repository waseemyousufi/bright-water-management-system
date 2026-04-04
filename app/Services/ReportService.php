<?php

namespace App\Services;


class ReportService {



    public static function loopOverIt($datas, $quantityFlag=false) {
        $totalOutput = 0;
        $quantity = 0;
    
        foreach ($datas as $data) {
            $totalOutput += CurrencyService::getCalculatedCurrency($data->output, $data->currency_id);
            if ($quantityFlag) {
                $quantity += $data->quantity;
            }
        }
    
        if ($quantityFlag) {
            return [
                'outputs' => $totalOutput,
                'quantity' => $quantity
            ];
        } else {
            return $totalOutput;
        }
    }
    



}