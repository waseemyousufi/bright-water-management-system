<?php

namespace App\Services;

use App\Models\AdjustmentDetail;
use App\Models\Product;
use App\Models\PurchaseDetail;
use App\Models\Unit;
use Illuminate\Http\Request;



class ProductService
{

    public static function unitCheck($unitId, $average_cost)
    {

        $unit = Unit::find($unitId);

        if (!$unit) {

            throw new \InvalidArgumentException("Unit with ID $unitId not found.");
        }

        return $unit->operator === "*"
            ? (float) $average_cost * (float) $unit->operator_value
            : (float) $average_cost / (float) $unit->operator_value;
    }


    public static function unitSaleCheck($totalQuantitySolds, $productId)
    {
        $totalQuantitySold = 0;
        foreach ($totalQuantitySolds as $totalQuantity) {

            $totalQuantitySold += self::unitSaleCheckObject($totalQuantity, $productId);
            // $totalQuantitySold += $total;

        }
        return $totalQuantitySold;
    }



    public static function unitSaleCheckObject($object, $productId)
    {
        $totalSold = 0;
        // if ($saleUnitId) {

        // $saleUnit = Unit::find($object->sale_unit_id);



        $wantedUnit = Unit::where('base_unit', '=', $object->sale_unit_id)->first();

        if ($wantedUnit) {
            if ($wantedUnit->operator == '/') {
                $totalSold += $object->quantity * $wantedUnit->operator_value;
            } else {
                $totalSold += $object->quantity / $wantedUnit->operator_value;
            }
        } else {
            $totalSold += $object->quantity;
        }
        // }
        return $totalSold;
    }

    public static function unitPurchaseCheck($totalQuantityPurchases)
    {
        $totalQuantity = 0;
        foreach ($totalQuantityPurchases as $totalQuantityPurchase) {

            $totalQuantity += self::unitPurchaseCheckObject($totalQuantityPurchase);
            // $totalQuantitySold += $total;

        }

        // dd($totalQuantity);
        return $totalQuantity;
    }



    public static function unitPurchaseCheckObject($object)
    {

        // $purchaseUnitId = Unit::find($object->purchase_unit_id);
        // dd($purchaseUnitId);
        $totalPurchased = 0;
        // if ($purchaseUnitId) {
        //     $purchaseUnitId = $purchaseUnitId->id;

        $wantedUnit = Unit::where('base_unit', '=', $object->purchase_unit_id)->first();
        if ($wantedUnit) {
            if ($wantedUnit->operator == '/') {
                $totalPurchased += $object->quantity * $wantedUnit->operator_value;
            } else {
                $totalPurchased += $object->quantity / $wantedUnit->operator_value;
            }
        } else {
            $totalPurchased += $object->quantity;
        }
        // }
        return $totalPurchased;
    }

    // Calculate the average cost of a product.
    public static function averageCost($product_id)
    {
        // Get the cost of the product from the products table
        $product = Product::find($product_id);
        // $product_cost = CurrencyService::getCalculatedCurrency($product->cost, $product->currency_id);
        // $product_cost = $product->net_cost_in_base_currency;
        // dd($product_cost);

        // Get the total cost and quantity for all purchases of the product
        $purchases = PurchaseDetail::join('purchases', 'purchases.id', '=', 'purchase_details.purchase_id')
        
            // ->when($request->warehouse_id, function ($query, $warehouseId) {
            //     return $query->where('purchases.warehouse_id', '=', $warehouseId);
            // })
            // ->where(function ($query) use ($request) {
            //     return $query->where('purchases.date', '<=', $request->to);
            // })
            ->where('product_id', $product_id)
            ->get();


        $purchase_cost = 0;
        $purchase_quantity = 0;

        foreach ($purchases as $purchase) {
            // $purchase_cost += $purchase->quantity * CurrencyService::getCalculatedCurrency($purchase->cost, $purchase['purchase']->currency_id);
            $purchase_cost += $purchase->quantity * $purchase->net_cost_in_base_currency;
            $purchase_quantity += $purchase->quantity;
        }


        // Get the total cost and quantity for all adjustments of the product
        $adjustments = AdjustmentDetail::
        
        // join('adjustments', 'adjustments.id', '=', 'adjustment_details.adjustment_id')
            // ->when($request->warehouse_id, function ($query, $warehouseId) {
            //     return $query->where('adjustments.warehouse_id', '=', $warehouseId);
            // })
            // ->where(function ($query) use ($request) {
            //     return $query->where('adjustments.date', '<=', $request->to);
            // })
            // ->
            where('product_id', $product_id)
            ->get();


        $adjustment_cost = 0;
        $adjustment_quantity = 0;
        foreach ($adjustments as $adjustment) {
            if ($adjustment->type == 'add') {
                $adjustment_cost += $adjustment->quantity * $purchase_cost;
                $adjustment_quantity += $adjustment->quantity;
            } else {
                $adjustment_cost -= $adjustment->quantity * $purchase_cost;
                $adjustment_quantity -= $adjustment->quantity;
            }
        }




        // Calculate the average cost
        $total_cost = $purchase_cost + $adjustment_cost;
        $total_quantity = $purchase_quantity + $adjustment_quantity;
        if ($total_quantity != 0) {

            $average_cost = $total_cost / $total_quantity;
        } else {
            $average_cost = $total_cost;
        }



        return $average_cost;
    }
}


            // $saleUnitId = Unit::find($totalQuantity->sale_unit_id);

    // if ($saleUnitId) {

            //     $wantedUnit = Unit::where('base_unit', '=', $saleUnitId)->first();
            //     if ($wantedUnit) {
            //         if ($wantedUnit->operator == '/') {
            //             $totalQuantitySold += $totalQuantity->quantity * $wantedUnit->operator_value;
            //         }
            //         else {
            //             $totalQuantitySold += $totalQuantity->quantity / $wantedUnit->operator_value;
            //         }
            //     }
            // }