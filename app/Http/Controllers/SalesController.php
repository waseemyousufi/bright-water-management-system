<?php

namespace App\Http\Controllers;
    
use Twilio\Rest\Client as Client_Twilio;
use App\Mail\SaleMail;
use App\Models\Client;
use App\Models\Unit;
use App\Models\PaymentSale;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\product_warehouse;
use App\Models\Quotation;
use App\Models\Shipment;
use App\Models\sms_gateway;
use App\Models\Role;
use App\Models\SaleReturn;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\Setting;
use App\Models\PosSetting;
use App\Models\User;
use App\Models\UserWarehouse;
use App\Models\Warehouse;
use App\utils\helpers;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Stripe;
use App\Models\PaymentWithCreditCard;
use DB;
use PDF;
use ArPHP\I18N\Arabic;
use \Nwidart\Modules\Facades\Module;
use App\Services\CurrencyService;
use App\Models\PurchaseDetail;
use Illuminate\Support\Facades\Log;
use App\Models\expiryProduct;
use App\Models\sales_purchase_expiryDate;
use App\Models\MoneyAccount;
use App\Models\SystemBill;
use App\Models\Currency;


use Mpdf\Mpdf;


class SalesController extends BaseController
{

    //------------- GET ALL SALES -----------\\

    public function index(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'view', Sale::class);
        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');
        // How many items do you want to display.
        $perPage = $request->limit;

        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField;
        $dir = $request->SortType;
        $helpers = new helpers();
        // Filter fields With Params to retrieve
        $param = array(
            0 => 'like',
            1 => 'like',
            2 => '=',
            3 => 'like',
            4 => '=',
            5 => '=',
            6 => 'like',
        );
        $columns = array(
            0 => 'Ref',
            1 => 'statut',
            2 => 'client_id',
            3 => 'payment_statut',
            4 => 'warehouse_id',
            5 => 'date',
            6 => 'shipping_status',
        );
        $data = array();

        // Check If User Has Permission View  All Records
        $Sales = Sale::with('facture', 'client', 'warehouse', 'user')
            ->where('deleted_at', '=', null)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            });


        //Multiple Filter
        $Filtred = $helpers->filter($Sales, $columns, $param, $request)
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
                            ->orWhere('custom_bill_number' , 'LIKE', "%{$request->search}%")
                        ->orWhere('statut', 'LIKE', "%{$request->search}%")
                        ->orWhere('GrandTotal', $request->search)
                        ->orWhere('payment_statut', 'like', "%{$request->search}%")
                        ->orWhere('shipping_status', 'like', "%{$request->search}%")
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('client', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('warehouse', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });

        $totalRows = $Filtred->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }

        $Sales = $Filtred->offset($offSet)
            ->limit($perPage)
            ->orderBy($order, $dir)
            ->get();

        foreach ($Sales as $Sale) {

            $item['id'] = $Sale['id'];
            $item['date'] = $Sale['date'];
            $item['Ref'] = $Sale['Ref'];
            $item['created_by'] = $Sale['user']->username;
            $item['statut'] = $Sale['statut'];
            $item['shipping_status'] =  $Sale['shipping_status'];
            $item['discount'] =  $Sale['discount'] . ' ' . CurrencyService::getStoredCurrency($Sale['currency_id']);
            $item['shipping'] = $Sale['shipping'] . ' ' . CurrencyService::getStoredCurrency($Sale['currency_id']);;
            $item['warehouse_name'] = $Sale['warehouse']['name'];
            $item['client_id'] = $Sale['client']['id'];
            $item['currency'] = CurrencyService::getStoredCurrency($Sale['currency_id']);
            $item['currency_id'] = $Sale['currency_id'];
            $item['currency_rate']= Currency::where('id', '=', $Sale['currency_id'])->first()->rate;


            $item['client_name'] = $Sale['client']['name'];
            $item['client_email'] = $Sale['client']['email'];
            $item['client_tele'] = $Sale['client']['phone'];
            $item['client_code'] = $Sale['client']['code'];

            $item['custom_bill_number'] = $Sale['custom_bill_number'];
            $item['client_adr'] = $Sale['client']['adresse'];
            $item['GrandTotal'] = number_format($Sale['GrandTotal'], 2, '.', '') . ' ' . CurrencyService::getStoredCurrency($Sale['currency_id']);
            $item['paid_amount'] = number_format($Sale['paid_amount'], 2, '.', '') . ' ' . CurrencyService::getStoredCurrency($Sale['currency_id']);
            $item['due'] = number_format($Sale['GrandTotal'] - $Sale['paid_amount'], 2, '.', '') . ' ' . CurrencyService::getStoredCurrency($Sale['currency_id']);
            // ----------------------------------------------------------------
            $item['only_GrandTotal'] = number_format($Sale['GrandTotal'], 2, '.', '');
            $item['only_paid_amount'] = number_format($Sale['paid_amount'], 2, '.', '');
            $item['only_due'] = number_format($Sale['GrandTotal'] - $Sale['paid_amount'], 2, '.', '');

            $item['payment_status'] = $Sale['payment_statut'];

            if (SaleReturn::where('sale_id', $Sale['id'])->where('deleted_at', '=', null)->exists()) {
                $sellReturn = SaleReturn::where('sale_id', $Sale['id'])->where('deleted_at', '=', null)->first();
                $item['salereturn_id'] = $sellReturn->id;
                $item['sale_has_return'] = 'yes';
            } else {
                $item['sale_has_return'] = 'no';
            }

            $data[] = $item;
        }

        $stripe_key = config('app.STRIPE_KEY');
        $customers = client::where('deleted_at', '=', null)->get(['id', 'name']);

        //get warehouses assigned to user
        $user_auth = auth()->user();
        if ($user_auth->is_all_warehouses) {
            $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
        } else {
            $warehouses_id = UserWarehouse::where('user_id', $user_auth->id)->pluck('warehouse_id')->toArray();
            if (empty($warehouses_id)) {
                $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
            } else {
                $warehouses = Warehouse::where('deleted_at', '=', null)->whereIn('id', $warehouses_id)->get(['id', 'name']);
            }
        }


        if($user_auth->is_all_moneyAccounts){
            $moneyAccounts = DB::table('money_accounts')
            // ->where('money_accounts.amount','>' , 0)
            ->whereNull('money_accounts.deleted_at')
                ->select('money_accounts.id', 'currencies.code' , 'currencies.rate' , 'money_accounts.amount', 'money_accounts.currency_id', DB::raw('CONCAT(money_accounts.name," (", currencies.code, ")") as name'))
                ->leftJoin('currencies', 'money_accounts.currency_id', '=', 'currencies.id') // Assuming 'currencies' is the table for the 'currency' relationship
                ->get();
    

        }
        else{

            $moneyAccount_id = DB::table('money_account_user')->where('user_id', $user_auth->id)->pluck('money_account_id')->toArray();


            $moneyAccounts = DB::table('money_accounts')
            // ->where('money_accounts.amount','>' , 0)
            ->whereIn('money_accounts.id',$moneyAccount_id)
            ->whereNull('money_accounts.deleted_at')
                ->select('money_accounts.id', 'currencies.code' , 'currencies.rate' , 'money_accounts.amount', 'money_accounts.currency_id', DB::raw('CONCAT(money_accounts.name," (", currencies.code, ")") as name'))
                ->leftJoin('currencies', 'money_accounts.currency_id', '=', 'currencies.id') // Assuming 'currencies' is the table for the 'currency' relationship
                ->get();

        }


        return response()->json([
            'stripe_key' => $stripe_key,
            'totalRows' => $totalRows,
            'sales' => $data,
            'customers' => $customers,
            'warehouses' => $warehouses,
            'moneyAccounts' => $moneyAccounts,
            'baseCurrency' => Currency::where('base_currency', '=', true)->first()->toArray(),

        ]);
    }

    //------------- STORE NEW SALE-----------\\

    public function store(Request $request)
    {






        $this->authorizeForUser($request->user('api'), 'create', Sale::class);

        request()->validate([
            'client_id' => 'required',
            'warehouse_id' => 'required',
        ]);

        $baseCurrency = Currency::where('base_currency', '=', true)->first();
        $fallbackCurrency = Currency::where('default_currency', true)->first();
        if (!$fallbackCurrency) {
            $fallbackCurrency = Currency::whereNull('deleted_at')->first();
        }
        $requestCurrencyId = $request->generalCurrencyId ? $request->generalCurrencyId : ($fallbackCurrency ? $fallbackCurrency->id : null);

        \DB::transaction(function () use ($request, $baseCurrency, $fallbackCurrency, $requestCurrencyId) {
            $helpers = new helpers();
            $order = new Sale;

            $order->is_pos = 0;
            $order->date = $request->date;
            $order->Ref = $this->getNumberOrder();
            $order->client_id = $request->client_id;
            $order->GrandTotal = $request->GrandTotal;
            $order->warehouse_id = $request->warehouse_id;
            $order->tax_rate = $request->tax_rate;
            $order->TaxNet = $request->TaxNet;
            $order->discount = $request->discount;
            $order->shipping =  $request->shipping;
            $order->statut = $request->statut;
            $order->custom_bill_number = $request->customeBillNumber;
            $order->payment_statut = 'unpaid';
            $order->notes = $request->notes;
            $orderCurrency = $requestCurrencyId ? Currency::find($requestCurrencyId) : null;
            if (!$orderCurrency && $fallbackCurrency) {
                $orderCurrency = $fallbackCurrency;
            }
            $order->currency_id = $orderCurrency ? $orderCurrency->id : $request->generalCurrencyId;
            $order->user_id = Auth::user()->id;
            $order->rate = $orderCurrency ? $orderCurrency->rate : 1;

            $order->save();
          

            $data = $request['details'];

            foreach ($data as $key => $value) {



                $unit = Unit::where('id', $value['sale_unit_id'])->first();
                if (!$unit) {
                    $productForUnit = Product::with(['unitSale', 'unit'])
                        ->where('id', $value['product_id'])
                        ->first();
                    if ($productForUnit) {
                        $unit = $productForUnit->unitSale ?: $productForUnit->unit;
                    }
                }



                //====================================================================================================================

                // if (Product::where('id', $value['product_id'])->first()->is_expire_date == true) {

                //     $product = Product::where([
                //         'id' => $value['product_id'],
                //         'is_expire_date' => true
                //     ])->first();


                //     $purchased_goods = PurchaseDetail::where(

                //         [
                //             'product_id' => $value['product_id'],
                //             'is_expiry_date_set' => true
                //         ]
                //     )->first(['id', 'purchase_unit_id', 'quantity']);


                //     $total_purchased = 0;
                //     $units = Unit::where('id', $purchased_goods->purchase_unit_id)->first();
                //     $total_purchased = $purchased_goods->quantity;
                //     if ($units && $units->id != $product->unit_id) {
                //         $total_purchased = $purchased_goods->quantity * $units->operator_value;
                //     }
                //     $exact_total_purchased = $total_purchased;


                //     $sales_goods = sales_purchase_expiryDate::where(
                //         [
                //             'product_id' => $product->id,
                //             'purchase_detail_id' => $purchased_goods->id
                //         ]
                //     )->get(['sale_unit_id', 'quantity']);

                //     $total_sold_quanities = 0;

                //     if ($sales_goods) {

                //         $total_sold = [];

                //         foreach ($sales_goods as $sale) {



                //             $total_sold[] = $sale->quantity;
                //         }


                //         $total_sold_quanities = array_sum($total_sold);
                //     }




                //     $total_sale_qty = $value['quantity'];
                //     if ($unit && $unit->id != $product->unit_id) {
                //         $total_sale_qty = $value['quantity'] / $unit->operator_value;
                //     }

                //     if ($total_purchased > $total_sold_quanities || $total_purchased < $total_sold_quanities) {

                //         if ($total_purchased > ($total_sold_quanities + $total_sale_qty)) {



                //             $sold_products[] = $this->get_sales_purchase_expiry($purchased_goods->id, $product->id, $total_sale_qty, $product->unit_id);
                //             // $sold_products[] = $this->get_sales_purchase_expiry($purchased_goods->id,$product->id,$total_sale_qty,$value['sale_unit_id']);
                //             // $orderDetails[] = $this->get_order_details($request, $value, $order->id, $total_sale_qty, $purchased_goods->id);


                //         }


                //         if ($total_purchased <= ($total_sold_quanities + $total_sale_qty)) {


                //             // dd($total_purchased , $total_sold_quanities , $total_sale_qty);
                //             // $all_sales_qty= $total_sold_quanities + $total_sale_qty;
                //             // remaining should be re calculate


                //             $remaining_quantities = $total_sold_quanities + $total_sale_qty;


                //             $increment = 0;


                //             // $exact_quantity = $total_sold_quanities + $total_sale_qty - $total_purchased;
                //             // dd("remaining", $remaining_quantities, 'quantity same',$quantity_same_to_total_purchased,'total purchased',$total_purchased);


                //             while (true) {



                //                 if ($remaining_quantities <= $total_purchased) {

                //                     if ($total_purchased == ($total_sold_quanities + $total_sale_qty)) {

                //                         $remaining_quantities = $total_sale_qty;
                //                     }


                //                     break;
                //                 }




                //                 // $orderDetails[] =
                //                 // $this->get_order_details($request, $value, $order->id,$total_purchased, $purchased_goods->id);
                //                 // dd($total_purchased);
                //                 $difference = abs($total_purchased - $total_sold_quanities);
                //                 $sold_products[] = $this->get_sales_purchase_expiry($purchased_goods->id, $value['product_id'], $difference, $product->unit_id);
                //                 // $sold_products[]= $this->get_sales_purchase_expiry($purchased_goods->id, $value['product_id'], $total_purchased,$value['sale_unit_id']);
                //                 ExpiryProduct::where('purchase_details_id', $purchased_goods->id)->update(['is_expired' => true]);


                //                 $previous_purchase_detail_expiry_date = PurchaseDetail::where('product_id', $value['product_id'])
                //                     ->where('is_expiry_date_set', true)
                //                     ->where('id', $purchased_goods->id)
                //                     ->first();


                //                 if ($previous_purchase_detail_expiry_date) {

                //                     $previous_purchase_detail_expiry_date->is_expiry_date_set = false;
                //                     // $previous_purchase_detail_expiry_date->is_it_expired = true;
                //                     $previous_purchase_detail_expiry_date->save(); // Use save() to update the record

                //                 }



                //                 $this->manipulate_data($value['product_id']);
                //                 $remaining_quantities = $remaining_quantities  -  $total_purchased;

                //                 $purchased_goods = PurchaseDetail::where(
                //                     [
                //                         'product_id' => $value['product_id'],
                //                         'is_expiry_date_set' => true
                //                     ]
                //                 )->first(['id', 'purchase_unit_id', 'quantity']);

                //                 if ($purchased_goods) {

                //                     $units = Unit::where('id', $purchased_goods->purchase_unit_id)->first();
                //                     $total_purchased = $purchased_goods->quantity;


                //                     if ($units && $units->id != $product->unit_id) {
                //                         $total_purchased = $purchased_goods->quantity * $units->operator_value;
                //                     }
                //                 }


                //                 $increment++;
                //             }


                //             // find the purchase id of product
                //             $updatedPurchasedDetail = PurchaseDetail::where(
                //                 [
                //                     'product_id' => $value['product_id'],
                //                     'is_expiry_date_set' => true
                //                 ]
                //             )->first(['id', 'purchase_unit_id', 'quantity']);





                //             $sold_products[] =

                //                 // $this->get_sales_purchase_expiry($updatedPurchasedDetail->id,$value['product_id'], $remaining_quantities, $value['sale_unit_id']);
                //                 $this->get_sales_purchase_expiry($updatedPurchasedDetail->id, $value['product_id'], $remaining_quantities, $product->unit_id);


                //             if ($exact_total_purchased == ($total_sold_quanities + $total_sale_qty)) {

                //                 $previous_purchase_detail_expiry_date = PurchaseDetail::where('product_id', $value['product_id'])
                //                     ->where('is_expiry_date_set', true)
                //                     // ->where('id', $purchased_goods->id)
                //                     ->first();



                //                 if ($previous_purchase_detail_expiry_date) {


                //                     $previous_purchase_detail_expiry_date->is_expiry_date_set = false;
                //                     $previous_purchase_detail_expiry_date->save(); // Use save() to update the record


                //                 }

                //                 ExpiryProduct::where('purchase_details_id', $purchased_goods->id)->update(['is_expired' => true]);
                //                 $this->manipulate_data($value['product_id']);
                //             }
                //         }
                //     } elseif ($exact_total_purchased == $total_sold_quanities) {
                //         $updatedId = $this->manipulate_data($value, $purchased_goods->id,  $product->id);

                //         // code here .........

                //         // $orderDetails[] = $this->get_order_details($request, $value, $order->id,$total_sale_qty, $updatedId );
                //         // $sold_products[] = $this->get_sales_purchase_expiry($updatedId, $value['product_id'], $total_sale_qty, $value['sale_unit_id']);
                //         $sold_products[] = $this->get_sales_purchase_expiry($updatedId, $value['product_id'], $total_sale_qty, $product->unit_id);
                //     }
                // }
                // else {
                $orderDetails = [
                    'date' => $request->date,
                    'sale_id' => $order->id,
                    'sale_unit_id' =>  $value['sale_unit_id'],
                    'quantity' => $value['quantity'],
                    'price' => $value['Net_price'],
                    'TaxNet' => $value['tax_percent'],
                    'tax_method' => $value['tax_method'],
                    'discount' => $value['DiscountNet'],
                    'discount_method' => $value['discount_Method'],
                    'product_id' => $value['product_id'],
                    'product_variant_id' => $value['product_variant_id'],
                    'total' => $value['subtotal'],
                    'imei_number' => $value['imei_number'],
                    'purchase_details_id' => null,
                    'currency_id' => $value['currency_id'],
                ];
                $baseCurrencyId = $baseCurrency ? $baseCurrency->id : ($orderCurrency ? $orderCurrency->id : null);
                if ($baseCurrencyId) {
                    $orderDetails['total_in_base_currency'] = CurrencyService::convertFromOneCurrencyToAnotherCurrency($value['subtotal'], $value['currency_id'], $baseCurrencyId);
                } else {
                    $orderDetails['total_in_base_currency'] = $value['subtotal'];
                }

                $order_sales_id = SaleDetail::insertGetId($orderDetails);

                // if (Product::where(
                //     [
                //         'id' => $value['product_id'],
                //         'is_expire_date' => true,
                //     ]
                // )->exists()) {
                //     $sold_products = array_map(function ($sold) use ($order_sales_id, $value) {
                //         if ($sold['product_id'] == $value['product_id']) {
                //             $sold['sale_detail_id'] = $order_sales_id;
                //         }
                //         return $sold;
                //     }, $sold_products);
                // }


                // dd($sold_products);

                // dd($order_sales_id,$orderDetails, $sold_products);
                // $sold_products, $sold_products[],
                // }



                //====================================================================================================================



                if ($order->statut == "completed" && $unit) {
                    $operatorValue = (float) $unit->operator_value;
                    if ($operatorValue <= 0) {
                        $operatorValue = 1;
                    }
                    if ($value['product_variant_id'] !== null) {
                        $product_warehouse = product_warehouse::where('deleted_at', '=', null)
                            ->where('warehouse_id', $order->warehouse_id)
                            ->where('product_id', $value['product_id'])
                            ->where('product_variant_id', $value['product_variant_id'])
                            ->first();

                        if ($product_warehouse) {
                            if ($unit->operator == '/') {
                                $product_warehouse->qte -= $value['quantity'] / $operatorValue;
                            } else {
                                $product_warehouse->qte -= $value['quantity'] * $operatorValue;
                            }
                            $product_warehouse->save();
                        }
                    } else {
                        $product_warehouse = product_warehouse::where('deleted_at', '=', null)
                            ->where('warehouse_id', $order->warehouse_id)
                            ->where('product_id', $value['product_id'])
                            ->first();

                        if ($product_warehouse) {
                            if ($unit->operator == '/') {
                                $product_warehouse->qte -= $value['quantity'] / $operatorValue;
                            } else {
                                $product_warehouse->qte -= $value['quantity'] * $operatorValue;
                            }
                            $product_warehouse->save();
                        }
                    }
                }
            }

            // foreach ($orderDetails as $orderDetail) {
            // }

            // dd($sold_products);
            // SaleDetail::insert($orderDetails);
            // if (Product::where(
            //     [
            //         'id' => $value['product_id'],
            //         'is_expire_date' => true,
            //     ]
            // )->exists()) {

            //     sales_purchase_expiryDate::insert($sold_products);
            // }

            $role = Auth::user()->roles()->first();
            $view_records = Role::findOrFail($role->id)->inRole('record_view');

            if ($request->payment['status'] != 'pending') {
                $sale = Sale::findOrFail($order->id);
                // Check If User Has Permission view All Records
                if (!$view_records) {
                    // Check If User->id === sale->id
                    $this->authorizeForUser($request->user('api'), 'check_record', $sale);
                }


                try {
                    $accountId = null;
                    $accountCurrencyId = null;
                    if (is_array($request->account)) {
                        $accountId = $request->account['id'] ?? null;
                        $accountCurrencyId = $request->account['currency_id'] ?? null;
                    }
                    if (!$accountId && $request->account_id) {
                        $accountId = $request->account_id;
                    }
                    if (!$accountId && isset($request->payment) && is_array($request->payment)) {
                        $accountId = $request->payment['account_id'] ?? $accountId;
                    }
                    if (!$accountCurrencyId && $accountId) {
                        $moneyAccount = MoneyAccount::find($accountId);
                        if ($moneyAccount) {
                            $accountCurrencyId = $moneyAccount->currency_id;
                        }
                    }
                    if (!$accountCurrencyId) {
                        $accountCurrencyId = $sale->currency_id;
                    }

                    $amountShouldIncrement = CurrencyService::convertFromOneCurrencyToAnotherCurrency(
                        $request->amount,
                        $sale->currency_id,
                        $accountCurrencyId
                    );

                    if ($accountId) {
                        MoneyAccount::where('id', $accountId)->increment('amount', $amountShouldIncrement);
                    }
                    if ($request->exchangeAmount > 0) {
        
                        // $amountShouldIncrement = $request->received_amount - ($order->GrandTotal - $order->paid_amount);
        
                        // MoneyAccount::where('id', $request->account['id'])->increment('amount', $amountShouldIncrement);
                        if ($request->exchangeMoneyAccount_id) {
                            MoneyAccount::where('id', $request->exchangeMoneyAccount_id)->decrement('amount', $request->exchangeAmount);
                        }
                    }
        


                    $total_paid = $sale->paid_amount + $request['amount'];
                    $due = $sale->GrandTotal - $total_paid;

                    if ($due === 0.0 || $due < 0.0) {
                        $payment_statut = 'paid';
                    } else if ($due != $sale->GrandTotal) {
                        $payment_statut = 'partial';
                    } else if ($due == $sale->GrandTotal) {
                        $payment_statut = 'unpaid';
                    }

                    if ($request['amount'] > 0) {
                        if ($request->payment['Reglement'] == 'credit card') {
                            $Client = Client::whereId($request->client_id)->first();
                            Stripe\Stripe::setApiKey(config('app.STRIPE_SECRET'));

                            $PaymentWithCreditCard = PaymentWithCreditCard::where('customer_id', $request->client_id)->first();
                            if (!$PaymentWithCreditCard) {
                                // Create a Customer
                                $customer = \Stripe\Customer::create([
                                    'source' => $request->token,
                                    'email' => $Client->email,
                                ]);

                                // Charge the Customer instead of the card:
                                $charge = \Stripe\Charge::create([
                                    'amount' => $request['amount'] * 100,
                                    'currency' => 'usd',
                                    'customer' => $customer->id,
                                ]);
                                $PaymentCard['customer_stripe_id'] =  $customer->id;
                            } else {
                                $customer_id = $PaymentWithCreditCard->customer_stripe_id;
                                $charge = \Stripe\Charge::create([
                                    'amount' => $request['amount'] * 100,
                                    'currency' => 'usd',
                                    'customer' => $customer_id,
                                ]);
                                $PaymentCard['customer_stripe_id'] =  $customer_id;
                            }

                            $PaymentSale = new PaymentSale();
                            $PaymentSale->sale_id = $order->id;
                            $PaymentSale->Ref = app('App\Http\Controllers\PaymentSalesController')->getNumberOrder();
                            $PaymentSale->date = Carbon::now();
                            $PaymentSale->Reglement = $request->payment['Reglement'];
                            $PaymentSale->montant = $request['amount'];
                            $PaymentSale->change = $request['change'];
                            // $PaymentSale->currency_id = CurrencyService::getCurrentCurrency();
                            $PaymentSale->currency_id = $order->currency_id;

                            $PaymentSale->user_id = Auth::user()->id;
                            $PaymentSale->save();

                            $sale->update([
                                'paid_amount' => $total_paid,
                                'payment_statut' => $payment_statut,
                            ]);

                            $PaymentCard['customer_id'] = $request->client_id;
                            $PaymentCard['payment_id'] = $PaymentSale->id;
                            $PaymentCard['charge_id'] = $charge->id;
                            PaymentWithCreditCard::create($PaymentCard);

                            // Paying Method Cash
                        } else {

                            // dd($request->account, $request->account['currency_id'],
                            // $request->account['id']);
                            $incrementedMoneyAccount =
                                CurrencyService::incrementMoneyAccount(
                                    $request['amount'],
                                    $order->currency_id,
                                    $accountCurrencyId,
                                    $accountId
                                );

                            // dd($incrementedMoneyAccount);

                            PaymentSale::create([
                                'sale_id' => $order->id,
                                'Ref' => app('App\Http\Controllers\PaymentSalesController')->getNumberOrder(),
                                'date' => Carbon::now(),
                                'Reglement' => $request->payment['Reglement'],
                                'montant' => $request['amount'],
                                'change' => $request['change'],
                                'currency_id' => $order->currency_id,
                                //  CurrencyService::getCurrentCurrency(),
                                'user_id' => Auth::user()->id,
                                'money_account_id' => $incrementedMoneyAccount['money_account_id'],
                                'Grand_Total_in_base_currency' => $incrementedMoneyAccount['Grand_Total_in_base_currency'],
                                'rate' => $incrementedMoneyAccount['rate'],
                            ]);

                            $sale->update([
                                'paid_amount' => $total_paid,
                                'payment_statut' => $payment_statut,
                            ]);
                        }
                    }
                } catch (Exception $e) {
                    return response()->json(['message' => $e->getMessage()], 500);
                }
            }
        }, 10);

        return response()->json(['success' => true]);
    }


    //------------- UPDATE SALE -----------

    public function update(Request $request, $id)
    {

        // dd($request->all());
        $this->authorizeForUser($request->user('api'), 'update', Sale::class);

        request()->validate([
            'warehouse_id' => 'required',
            'client_id' => 'required',
        ]);

        \DB::transaction(function () use ($request, $id) {

            $role = Auth::user()->roles()->first();
            $view_records = Role::findOrFail($role->id)->inRole('record_view');
            $current_Sale = Sale::findOrFail($id);

            if (SaleReturn::where('sale_id', $id)->where('deleted_at', '=', null)->exists()) {
                return response()->json(['success' => false, 'Return exist for the Transaction' => false], 403);
            } else {
                // Check If User Has Permission view All Records
                if (!$view_records) {
                    // Check If User->id === Sale->id
                    $this->authorizeForUser($request->user('api'), 'check_record', $current_Sale);
                }
                $old_sale_details = SaleDetail::where('sale_id', $id)->get();
                $new_sale_details = $request['details'];
                $length = sizeof($new_sale_details);

                // Get Ids for new Details
                $new_products_id = [];
                foreach ($new_sale_details as $new_detail) {
                    $new_products_id[] = $new_detail['id'];
                }

                // Init Data with old Parametre
                $old_products_id = [];

                foreach ($old_sale_details as $key => $value) {




                    // dd($sales_data);


                    $old_products_id[] = $value->id;

                    //check if detail has sale_unit_id Or Null
                    if ($value['sale_unit_id'] !== null) {
                        $old_unit = Unit::where('id', $value['sale_unit_id'])->first();
                    } else {
                        $product_unit_sale_id = Product::with('unitSale')
                            ->where('id', $value['product_id'])
                            ->first();
                        $old_unit = Unit::where('id', $product_unit_sale_id['unitSale']->id)->first();
                    }

                    if ($value['sale_unit_id'] !== null) {
                        if ($current_Sale->statut == "completed") {

                            if ($value['product_variant_id'] !== null) {
                                $product_warehouse = product_warehouse::where('deleted_at', '=', null)
                                    ->where('warehouse_id', $current_Sale->warehouse_id)
                                    ->where('product_id', $value['product_id'])
                                    ->where('product_variant_id', $value['product_variant_id'])
                                    ->first();

                                if ($product_warehouse) {
                                    if ($old_unit->operator == '/') {
                                        $product_warehouse->qte += $value['quantity'] / $old_unit->operator_value;
                                    } else {
                                        $product_warehouse->qte += $value['quantity'] * $old_unit->operator_value;
                                    }
                                    $product_warehouse->save();
                                }
                            } else {
                                $product_warehouse = product_warehouse::where('deleted_at', '=', null)
                                    ->where('warehouse_id', $current_Sale->warehouse_id)
                                    ->where('product_id', $value['product_id'])
                                    ->first();
                                if ($product_warehouse) {
                                    if ($old_unit->operator == '/') {
                                        $product_warehouse->qte += $value['quantity'] / $old_unit->operator_value;
                                    } else {
                                        $product_warehouse->qte += $value['quantity'] * $old_unit->operator_value;
                                    }
                                    $product_warehouse->save();
                                }
                            }
                        }
                        // Delete Detail
                        if (!in_array($old_products_id[$key], $new_products_id)) {
                            $SaleDetail = SaleDetail::findOrFail($value->id);
                            $SaleDetail->delete();
                        }
                    }
                }

                // Update Data with New request
                $sold_products = [];
                foreach ($new_sale_details as $prd => $prod_detail) {

                    // =======================-----------------------------============================================================================
                    $unit = Unit::where('id', $value['sale_unit_id'])->first();

                    // if (Product::where('id', $value['product_id'])->first()->is_expire_date == true) {

                    //     $product = Product::where([
                    //         'id' => $value['product_id'],
                    //         'is_expire_date' => true
                    //     ])->first();


                    //     $purchased_goods = PurchaseDetail::where(

                    //         [
                    //             'product_id' => $value['product_id'],
                    //             'is_expiry_date_set' => true
                    //         ]
                    //     )->first(['id', 'purchase_unit_id', 'quantity']);




                    //     if (is_null($purchased_goods)) {


                    //         $total_sale_qty = $prod_detail['quantity'];
                    //         if ($unit && $unit->id != $product->unit_id) {
                    //             $total_sale_qty = $value['quantity'] / $unit->operator_value;
                    //         }

                    //         $sales_goods =
                    //             sales_purchase_expiryDate::where(
                    //                 [
                    //                     'sale_detail_id' => $prod_detail['id'],
                    //                 ]
                    //             )->first();

                    //         $sales_goods->quantity = $total_sale_qty;

                    //         $sales_goods->save();
                    //         ExpiryProduct::where('purchase_details_id', $sales_goods->purchase_detail_id)->update([
                    //             'is_expired' => false,
                    //         ]);

                    //         PurchaseDetail::where('id', $sales_goods->purchase_detail_id)->update(['is_expiry_date_set' => true]);
                    //     } else {

                    //         $total_purchased = 0;
                    //         $units = Unit::where('id', $purchased_goods->purchase_unit_id)->first();
                    //         $total_purchased = $purchased_goods->quantity;
                    //         if ($units && $units->id != $product->unit_id) {
                    //             $total_purchased = $purchased_goods->quantity * $units->operator_value;
                    //         }
                    //         $exact_total_purchased = $total_purchased;

                    //         // $sales_goods = SaleDetail::where(
                    //         //     [
                    //         //         'product_id'=> $product->id,
                    //         //         'purchase_details_id' => $purchased_goods->id
                    //         //     ])->get(['sale_unit_id','quantity']);

                    //         $sales_goods =
                    //             sales_purchase_expiryDate::where(
                    //                 [
                    //                     'product_id' => $product->id,
                    //                     'purchase_detail_id' => $purchased_goods->id
                    //                 ]
                    //             )->get(['sale_unit_id', 'quantity']);
                    //         // dd($sales_goods);

                    //         $total_sold_quanities = 0;

                    //         if ($sales_goods) {

                    //             $total_sold = [];

                    //             foreach ($sales_goods as $sale) {



                    //                 $total_sold[] = $sale->quantity;
                    //             }

                    //             Log::info($total_sold);

                    //             $total_sold_quanities = array_sum($total_sold);
                    //         }




                    //         $total_sale_qty = $prod_detail['quantity'];
                    //         if ($unit && $unit->id != $product->unit_id) {
                    //             $total_sale_qty = $value['quantity'] / $unit->operator_value;
                    //         }



                    //         // dd($total_sale_qty);

                    //         if ($total_sale_qty > 0 && $total_sale_qty > $total_sold_quanities) {

                    //             $total_sale_qty = $total_sale_qty - $total_sold_quanities;

                    //             if ($total_purchased > $total_sold_quanities || $total_purchased < $total_sold_quanities) {

                    //                 if ($total_purchased > ($total_sold_quanities + $total_sale_qty)) {



                    //                     $sold_products[] = $this->get_sales_purchase_expiry($purchased_goods->id, $product->id, $total_sale_qty, $product->unit_id);
                    //                 }


                    //                 if ($total_purchased <= ($total_sold_quanities + $total_sale_qty)) {



                    //                     $remaining_quantities = $total_sold_quanities + $total_sale_qty;


                    //                     $increment = 0;


                    //                     while (true) {



                    //                         if ($remaining_quantities <= $total_purchased) {

                    //                             if ($total_purchased == ($total_sold_quanities + $total_sale_qty)) {

                    //                                 $remaining_quantities = $total_sale_qty;
                    //                             }


                    //                             break;
                    //                         }




                    //                         $difference = abs($total_purchased - $total_sold_quanities);

                    //                         $sold_products[] = $this->get_sales_purchase_expiry($purchased_goods->id, $value['product_id'], $difference, $product->unit_id);
                    //                         ExpiryProduct::where('purchase_details_id', $purchased_goods->id)->update(['is_expired' => true]);


                    //                         $previous_purchase_detail_expiry_date = PurchaseDetail::where('product_id', $value['product_id'])
                    //                             ->where('is_expiry_date_set', true)
                    //                             ->where('id', $purchased_goods->id)
                    //                             ->first();


                    //                         if ($previous_purchase_detail_expiry_date) {

                    //                             $previous_purchase_detail_expiry_date->is_expiry_date_set = false;
                    //                             // $previous_purchase_detail_expiry_date->is_it_expired = true;
                    //                             $previous_purchase_detail_expiry_date->save(); // Use save() to update the record

                    //                         }


                    //                         $this->manipulate_data($value['product_id']);
                    //                         $remaining_quantities = $remaining_quantities  -  $total_purchased;

                    //                         $purchased_goods = PurchaseDetail::where(
                    //                             [
                    //                                 'product_id' => $value['product_id'],
                    //                                 'is_expiry_date_set' => true
                    //                             ]
                    //                         )->first(['id', 'purchase_unit_id', 'quantity']);

                    //                         if ($purchased_goods) {

                    //                             $units = Unit::where('id', $purchased_goods->purchase_unit_id)->first();
                    //                             $total_purchased = $purchased_goods->quantity;


                    //                             if ($units && $units->id != $product->unit_id) {
                    //                                 $total_purchased = $purchased_goods->quantity * $units->operator_value;
                    //                             }
                    //                         }


                    //                         $increment++;
                    //                     }


                    //                     // find the purchase id of product
                    //                     $updatedPurchasedDetail = PurchaseDetail::where(
                    //                         [
                    //                             'product_id' => $value['product_id'],
                    //                             'is_expiry_date_set' => true
                    //                         ]
                    //                     )->first(['id', 'purchase_unit_id', 'quantity']);




                    //                     $sold_products[] =

                    //                         // $this->get_sales_purchase_expiry($updatedPurchasedDetail->id,$value['product_id'], $remaining_quantities, $value['sale_unit_id']);
                    //                         $this->get_sales_purchase_expiry($updatedPurchasedDetail->id, $value['product_id'], $remaining_quantities, $product->unit_id);


                    //                     if ($exact_total_purchased == ($total_sold_quanities + $total_sale_qty)) {

                    //                         $previous_purchase_detail_expiry_date = PurchaseDetail::where('product_id', $value['product_id'])
                    //                             ->where('is_expiry_date_set', true)
                    //                             // ->where('id', $purchased_goods->id)
                    //                             ->first();



                    //                         if ($previous_purchase_detail_expiry_date) {


                    //                             $previous_purchase_detail_expiry_date->is_expiry_date_set = false;
                    //                             $previous_purchase_detail_expiry_date->save(); // Use save() to update the record


                    //                         }

                    //                         ExpiryProduct::where('purchase_details_id', $purchased_goods->id)->update(['is_expired' => true]);
                    //                         $this->manipulate_data($value['product_id']);
                    //                     }
                    //                 }

                    //                 $sold_products =
                    //                     array_map(function ($sold)
                    //                     use ($prod_detail) {
                    //                         if ($sold['product_id'] == $prod_detail['product_id']) {
                    //                             $sold['sale_detail_id'] = $prod_detail['id'];
                    //                         }
                    //                         return $sold;
                    //                     }, $sold_products);
                    //             } elseif ($exact_total_purchased == $total_sold_quanities) {
                    //                 $updatedId = $this->manipulate_data($value, $purchased_goods->id,  $product->id);

                    //                 $sold_products[] = $this->get_sales_purchase_expiry($updatedId, $value['product_id'], $total_sale_qty, $product->unit_id);
                    //             }
                    //         } elseif ($total_sale_qty < $total_sold_quanities) {
                    //             $sales_goods =
                    //                 sales_purchase_expiryDate::where(
                    //                     [
                    //                         'sale_detail_id' => $prod_detail['id'],
                    //                     ]
                    //                 )->first();

                    //             $sales_goods->decrement('quantity', ($total_sold_quanities - $total_sale_qty));
                    //             ExpiryProduct::where('purchase_details_id', $sales_goods->purchase_detail_id)->update([
                    //                 'is_expired' => false,
                    //             ]);
                    //         }
                    //     }
                    // }

                    // ======================-----------------------------============================================================================


                    if ($prod_detail['no_unit'] !== 0) {
                        $unit_prod = Unit::where('id', $prod_detail['sale_unit_id'])->first();

                        if ($request['statut'] == "completed") {

                            if ($prod_detail['product_variant_id'] !== null) {
                                $product_warehouse = product_warehouse::where('deleted_at', '=', null)
                                    ->where('warehouse_id', $request->warehouse_id)
                                    ->where('product_id', $prod_detail['product_id'])
                                    ->where('product_variant_id', $prod_detail['product_variant_id'])
                                    ->first();

                                if ($product_warehouse) {
                                    if ($unit_prod->operator == '/') {
                                        $product_warehouse->qte -= $prod_detail['quantity'] / $unit_prod->operator_value;
                                    } else {
                                        $product_warehouse->qte -= $prod_detail['quantity'] * $unit_prod->operator_value;
                                    }
                                    $product_warehouse->save();
                                }
                            } else {
                                $product_warehouse = product_warehouse::where('deleted_at', '=', null)
                                    ->where('warehouse_id', $request->warehouse_id)
                                    ->where('product_id', $prod_detail['product_id'])
                                    ->first();

                                if ($product_warehouse) {
                                    if ($unit_prod->operator == '/') {
                                        $product_warehouse->qte -= $prod_detail['quantity'] / $unit_prod->operator_value;
                                    } else {
                                        $product_warehouse->qte -= $prod_detail['quantity'] * $unit_prod->operator_value;
                                    }
                                    $product_warehouse->save();
                                }
                            }
                        }

                        $orderDetails['sale_id'] = $id;
                        $orderDetails['date'] = $request['date'];
                        $orderDetails['price'] = $prod_detail['Net_price'];
                        // $orderDetails['price'] = $prod_detail['Unit_price'];
                        $orderDetails['sale_unit_id'] = $prod_detail['sale_unit_id'];
                        $orderDetails['TaxNet'] = $prod_detail['tax_percent'];
                        $orderDetails['tax_method'] = $prod_detail['tax_method'];
                        $orderDetails['discount'] = $prod_detail['DiscountNet'];
                        $orderDetails['discount_method'] = $prod_detail['discount_Method'];
                        $orderDetails['quantity'] = $prod_detail['quantity'];
                        $orderDetails['product_id'] = $prod_detail['product_id'];
                        $orderDetails['product_variant_id'] = $prod_detail['product_variant_id'];
                        $orderDetails['total'] = $prod_detail['subtotal'];
                        $orderDetails['imei_number'] = $prod_detail['imei_number'];
                        $orderDetails['currency_id'] = $prod_detail['currency_id'];

                        if (!in_array($prod_detail['id'], $old_products_id)) {
                            $orderDetails['date'] = Carbon::now();
                            $orderDetails['sale_unit_id'] = $unit_prod ? $unit_prod->id : Null;
                            SaleDetail::Create($orderDetails);
                        } else {
                            SaleDetail::where('id', $prod_detail['id'])->update($orderDetails);
                        }
                    }
                }

                // dd($sold_products);


                sales_purchase_expiryDate::insert($sold_products);
                $due = $request['GrandTotal'] - $current_Sale->paid_amount;
                if ($due === 0.0 || $due < 0.0) {
                    $payment_statut = 'paid';
                } else if ($due != $request['GrandTotal']) {
                    $payment_statut = 'partial';
                } else if ($due == $request['GrandTotal']) {
                    $payment_statut = 'unpaid';
                }

                $current_Sale->update([
                    'date' => $request['date'],
                    'client_id' => $request['client_id'],
                    'warehouse_id' => $request['warehouse_id'],
                    'notes' => $request['notes'],
                    'statut' => $request['statut'],
                    'tax_rate' => $request['tax_rate'],
                    'TaxNet' => $request['TaxNet'],
                    'discount' => $request['discount'],
                    'shipping' => $request['shipping'],
                    'GrandTotal' => $request['GrandTotal'],
                    'payment_statut' => $payment_statut,
                    'currency_id' => $request->generalCurrencyId,
                    'rate' => Currency::find($request->generalCurrencyId)->rate,
                ]);
            }
        }, 10);

        return response()->json(['success' => true]);
    }

    //------------- Remove SALE BY ID -----------\\

    public function destroy(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'delete', Sale::class);

        \DB::transaction(function () use ($id, $request) {
            $role = Auth::user()->roles()->first();
            $view_records = Role::findOrFail($role->id)->inRole('record_view');
            $current_Sale = Sale::findOrFail($id);
            $old_sale_details = SaleDetail::where('sale_id', $id)->get();
            $shipment_data =  Shipment::where('sale_id', $id)->first();

            if (SaleReturn::where('sale_id', $id)->where('deleted_at', '=', null)->exists()) {
                return response()->json(['success' => false, 'Return exist for the Transaction' => false], 403);
            } else {

                // Check If User Has Permission view All Records
                if (!$view_records) {
                    // Check If User->id === Sale->id
                    $this->authorizeForUser($request->user('api'), 'check_record', $current_Sale);
                }
                foreach ($old_sale_details as $key => $value) {

                    //check if detail has sale_unit_id Or Null
                    if ($value['sale_unit_id'] !== null) {
                        $old_unit = Unit::where('id', $value['sale_unit_id'])->first();
                    } else {
                        $product_unit_sale_id = Product::with('unitSale')
                            ->where('id', $value['product_id'])
                            ->first();
                        $old_unit = Unit::where('id', $product_unit_sale_id['unitSale']->id)->first();
                    }

                    if ($current_Sale->statut == "completed") {

                        if ($value['product_variant_id'] !== null) {
                            $product_warehouse = product_warehouse::where('deleted_at', '=', null)
                                ->where('warehouse_id', $current_Sale->warehouse_id)
                                ->where('product_id', $value['product_id'])
                                ->where('product_variant_id', $value['product_variant_id'])
                                ->first();

                            if ($product_warehouse) {
                                if ($old_unit->operator == '/') {
                                    $product_warehouse->qte += $value['quantity'] / $old_unit->operator_value;
                                } else {
                                    $product_warehouse->qte += $value['quantity'] * $old_unit->operator_value;
                                }
                                $product_warehouse->save();
                            }
                        } else {
                            $product_warehouse = product_warehouse::where('deleted_at', '=', null)
                                ->where('warehouse_id', $current_Sale->warehouse_id)
                                ->where('product_id', $value['product_id'])
                                ->first();
                            if ($product_warehouse) {
                                if ($old_unit->operator == '/') {
                                    $product_warehouse->qte += $value['quantity'] / $old_unit->operator_value;
                                } else {
                                    $product_warehouse->qte += $value['quantity'] * $old_unit->operator_value;
                                }
                                $product_warehouse->save();
                            }
                        }
                    }


                    // if (Product::where(['id' => $value['product_id'], 'is_expire_date' => true])->exists()) {

                    //     // Retrieve the sales purchase expiry record
                    //     $salesPurchaseExpiry = sales_purchase_expiryDate::where('sale_detail_id', $value['id'])->first();

                    //     if ($salesPurchaseExpiry) {
                    //         // Update ExpiryProduct records based on the sales purchase expiry details
                    //         ExpiryProduct::where('purchase_details_id', $salesPurchaseExpiry->purchase_details_id)
                    //             ->when(ExpiryProduct::where('purchase_details_id', $salesPurchaseExpiry->purchase_details_id)->exists(), function ($query) {
                    //                 $query->update(['is_expired' => false]);
                    //             });

                    //         // Delete the sales purchase expiry record
                    //         $salesPurchaseExpiry->delete();
                    //     }
                    // }
                }

                if ($shipment_data) {
                    $shipment_data->delete();
                }
                $current_Sale->details()->delete();

                $money_accounts_acounts_to_increment = PaymentSale::where('sale_id', $current_Sale->id)
                    ->groupBy('money_account_id')
                    ->select('money_account_id', 'currency_id', \DB::raw('SUM(montant) as total_amount'))
                    ->get();

                foreach ($money_accounts_acounts_to_increment as $amount_increment) {

                    MoneyAccount::find($amount_increment->money_account_id)->decrement('amount', $amount_increment->total_amount);
                    // $amount_to_increment  = CurrencyService::convertFromOneCurrencyToAnotherCurrency($current_Purchase->paid_amount, $current_Purchase->currency_id );
                }
                $current_Sale->update([
                    'deleted_at' => Carbon::now(),
                    'shipping_status' => NULL,
                ]);


                $Payment_Sale_data = PaymentSale::where('sale_id', $id)->get();
                foreach ($Payment_Sale_data as $Payment_Sale) {
                    if ($Payment_Sale->Reglement == 'credit card') {
                        $PaymentWithCreditCard = PaymentWithCreditCard::where('payment_id', $Payment_Sale->id)->first();
                        if ($PaymentWithCreditCard) {
                            $PaymentWithCreditCard->delete();
                        }
                    }
                    $Payment_Sale->delete();
                }
            }
        }, 10);

        return response()->json(['success' => true]);
    }

    //-------------- Delete by selection  ---------------\\

    public function delete_by_selection(Request $request)
    {

        $this->authorizeForUser($request->user('api'), 'delete', Sale::class);

        \DB::transaction(function () use ($request) {
            $role = Auth::user()->roles()->first();
            $view_records = Role::findOrFail($role->id)->inRole('record_view');
            $selectedIds = $request->selectedIds;
            foreach ($selectedIds as $sale_id) {

                if (SaleReturn::where('sale_id', $sale_id)->where('deleted_at', '=', null)->exists()) {
                    return response()->json(['success' => false, 'Return exist for the Transaction' => false], 403);
                } else {
                    $current_Sale = Sale::findOrFail($sale_id);
                    $old_sale_details = SaleDetail::where('sale_id', $sale_id)->get();
                    $shipment_data =  Shipment::where('sale_id', $sale_id)->first();

                    // Check If User Has Permission view All Records
                    if (!$view_records) {
                        // Check If User->id === current_Sale->id
                        $this->authorizeForUser($request->user('api'), 'check_record', $current_Sale);
                    }
                    foreach ($old_sale_details as $key => $value) {

                        //check if detail has sale_unit_id Or Null
                        if ($value['sale_unit_id'] !== null) {
                            $old_unit = Unit::where('id', $value['sale_unit_id'])->first();
                        } else {
                            $product_unit_sale_id = Product::with('unitSale')
                                ->where('id', $value['product_id'])
                                ->first();
                            $old_unit = Unit::where('id', $product_unit_sale_id['unitSale']->id)->first();
                        }

                        if ($current_Sale->statut == "completed") {

                            if ($value['product_variant_id'] !== null) {
                                $product_warehouse = product_warehouse::where('deleted_at', '=', null)
                                    ->where('warehouse_id', $current_Sale->warehouse_id)
                                    ->where('product_id', $value['product_id'])
                                    ->where('product_variant_id', $value['product_variant_id'])
                                    ->first();

                                if ($product_warehouse) {
                                    if ($old_unit->operator == '/') {
                                        $product_warehouse->qte += $value['quantity'] / $old_unit->operator_value;
                                    } else {
                                        $product_warehouse->qte += $value['quantity'] * $old_unit->operator_value;
                                    }
                                    $product_warehouse->save();
                                }
                            } else {
                                $product_warehouse = product_warehouse::where('deleted_at', '=', null)
                                    ->where('warehouse_id', $current_Sale->warehouse_id)
                                    ->where('product_id', $value['product_id'])
                                    ->first();
                                if ($product_warehouse) {
                                    if ($old_unit->operator == '/') {
                                        $product_warehouse->qte += $value['quantity'] / $old_unit->operator_value;
                                    } else {
                                        $product_warehouse->qte += $value['quantity'] * $old_unit->operator_value;
                                    }
                                    $product_warehouse->save();
                                }
                            }
                        }

                        // if (Product::where(['id' => $value['product_id'], 'is_expire_date' => true])->exists()) {

                        //     // Retrieve the sales purchase expiry record
                        //     $salesPurchaseExpiry = sales_purchase_expiryDate::where('sale_detail_id', $value['id'])->first();

                        //     if ($salesPurchaseExpiry) {
                        //         // Update ExpiryProduct records based on the sales purchase expiry details
                        //         ExpiryProduct::where('purchase_details_id', $salesPurchaseExpiry->purchase_details_id)
                        //             ->when(ExpiryProduct::where('purchase_details_id', $salesPurchaseExpiry->purchase_details_id)->exists(), function ($query) {
                        //                 $query->update(['is_expired' => false]);
                        //             });

                        //         // Delete the sales purchase expiry record
                        //         $salesPurchaseExpiry->delete();
                        //     }
                        // }
                    }

                    if ($shipment_data) {
                        $shipment_data->delete();
                    }

                    $current_Sale->details()->delete();

                    $money_accounts_acounts_to_increment = PaymentSale::where('sale_id', $current_Sale->id)
                        ->groupBy('money_account_id')
                        ->select('money_account_id', 'currency_id', \DB::raw('SUM(montant) as total_amount'))
                        ->get();

                    foreach ($money_accounts_acounts_to_increment as $amount_increment) {

                        MoneyAccount::find($amount_increment->money_account_id)->decrement('amount', $amount_increment->total_amount);
                        // $amount_to_increment  = CurrencyService::convertFromOneCurrencyToAnotherCurrency($current_Purchase->paid_amount, $current_Purchase->currency_id );
                    }

                    $current_Sale->update([
                        'deleted_at' => Carbon::now(),
                        'shipping_status' => NULL,
                    ]);


                    $Payment_Sale_data = PaymentSale::where('sale_id', $sale_id)->get();
                    foreach ($Payment_Sale_data as $Payment_Sale) {
                        if ($Payment_Sale->Reglement == 'credit card') {
                            $PaymentWithCreditCard = PaymentWithCreditCard::where('payment_id', $Payment_Sale->id)->first();
                            if ($PaymentWithCreditCard) {
                                $PaymentWithCreditCard->delete();
                            }
                        }
                        $Payment_Sale->delete();
                    }
                }
            }
        }, 10);

        return response()->json(['success' => true]);
    }


    //---------------- Get Details Sale-----------------\\

    public function show(Request $request, $id)
    {

        $this->authorizeForUser($request->user('api'), 'view', Sale::class);
        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');
        $sale_data = Sale::with('details.product.unitSale')
            ->where('deleted_at', '=', null)
            ->findOrFail($id);

        $details = array();

        // Check If User Has Permission view All Records
        if (!$view_records) {
            // Check If User->id === sale->id
            $this->authorizeForUser($request->user('api'), 'check_record', $sale_data);
        }

        $sale_details['Ref'] = $sale_data->Ref;
        $sale_details['date'] = $sale_data->date;
        $sale_details['note'] = $sale_data->notes;
        $sale_details['statut'] = $sale_data->statut;
        $sale_details['warehouse'] = $sale_data['warehouse']->name;
        $sale_details['discount'] = $sale_data->discount;
        $sale_details['shipping'] = $sale_data->shipping;
        $sale_details['tax_rate'] = $sale_data->tax_rate;
        $sale_details['TaxNet'] = $sale_data->TaxNet;
        $sale_details['currency'] = CurrencyService::getStoredCurrency($sale_data->currency_id);
        $sale_details['client_name'] = $sale_data['client']->name;
        $sale_details['client_phone'] = $sale_data['client']->phone;
        $sale_details['client_adr'] = $sale_data['client']->adresse;

        $sale_details['client_email'] = $sale_data['client']->email;
        $sale_details['client_tax'] = $sale_data['client']->tax_number;
        $sale_details['GrandTotal'] = number_format($sale_data->GrandTotal, 2, '.', '');
        $sale_details['paid_amount'] = number_format($sale_data->paid_amount, 2, '.', '');
        $sale_details['due'] = number_format($sale_details['GrandTotal'] - $sale_details['paid_amount'], 2, '.', '');
        $sale_details['payment_status'] = $sale_data->payment_statut;
        $sale_details['customeBillNumber'] = $sale_data->custom_bill_number;

        if (SaleReturn::where('sale_id', $id)->where('deleted_at', '=', null)->exists()) {
            $sellReturn = SaleReturn::where('sale_id', $id)->where('deleted_at', '=', null)->first();
            $sale_details['salereturn_id'] = $sellReturn->id;
            $sale_details['sale_has_return'] = 'yes';
        } else {
            $sale_details['sale_has_return'] = 'no';
        }

        foreach ($sale_data['details'] as $detail) {

            //check if detail has sale_unit_id Or Null
            if ($detail->sale_unit_id !== null) {
                $unit = Unit::where('id', $detail->sale_unit_id)->first();
            } else {
                $product_unit_sale_id = Product::with('unitSale')
                    ->where('id', $detail->product_id)
                    ->first();
                $unit = Unit::where('id', $product_unit_sale_id['unitSale']->id)->first();
            }

            if ($detail->product_variant_id) {

                $productsVariants = ProductVariant::where('product_id', $detail->product_id)
                    ->where('id', $detail->product_variant_id)->first();

                $data['code'] = $productsVariants->name . '-' . $detail['product']['code'];
            } else {
                $data['code'] = $detail['product']['code'];
            }

            $data['currency'] = Currency::find($detail->currency_id)->code;
            $data['quantity'] = $detail->quantity;
            $data['total'] = $detail->total;
            $data['name'] = $detail['product']['name'];
            $data['price'] = $detail->price;
            $data['unit_sale'] = $unit->ShortName;

            if ($detail->discount_method == '2') {
                $data['DiscountNet'] = $detail->discount;
            } else {
                $data['DiscountNet'] = $detail->price * $detail->discount / 100;
            }

            $tax_price = $detail->TaxNet * (($detail->price - $data['DiscountNet']) / 100);
            $data['Unit_price'] = $detail->price;
            $data['discount'] = $detail->discount;

            if ($detail->tax_method == '1') {
                $data['Net_price'] = $detail->price - $data['DiscountNet'];
                $data['taxe'] = $tax_price;
            } else {
                $data['Net_price'] = ($detail->price - $data['DiscountNet']) / (($detail->TaxNet / 100) + 1);
                $data['taxe'] = $detail->price - $data['Net_price'] - $data['DiscountNet'];
            }

            $data['is_imei'] = $detail['product']['is_imei'];
            $data['imei_number'] = $detail->imei_number;

            $details[] = $data;
        }

        $company = Setting::where('deleted_at', '=', null)->first();

        return response()->json([
            'details' => $details,
            'sale' => $sale_details,
            'company' => $company,
        ]);
    }

    //-------------- Print Invoice ---------------\\

    public function Print_Invoice_POS(Request $request, $id)
    {

        // dd($request->all()); //
        $helpers = new helpers();
        $details = array();

        $sale = Sale::with('details.product.unitSale')
            ->where('deleted_at', '=', null)
            ->findOrFail($id);


        $saleAmounts = DB::table('sale_details')->join('currencies', 'sale_details.currency_id', '=', 'currencies.id')->where('sale_details.sale_id', '=', $sale->id)->select(DB::raw('SUM(sale_details.total) AS total'), 'currencies.code as code')->groupBy('sale_details.currency_id')->get();

        $item['id'] = $sale->id;
        $item['Ref'] = $sale->Ref;
        $item['date'] = $sale->date;
        $item['discount'] = $sale->discount;
        $item['shipping'] = $sale->shipping;
        $item['taxe'] =   $sale->TaxNet;
        $item['tax_rate'] = $sale->tax_rate;
        $item['client_name'] = $sale['client']->name;
        $item['client_phone'] = $sale['client']->phone;
        $item['client_address'] = $sale['client']->adresse;
        $item['currency'] = Currency::where('id', $sale->currency_id)->first()->code;


        $item['GrandTotal'] = $sale->GrandTotal;
        $item['paid_amount'] = $sale->paid_amount;
        $item['currentDue'] = (float) $sale->GrandTotal - (float) $sale->paid_amount;


        // $total_remained_due = Sale::where([
        //     'client_id' => $sale->client_id,
        //     'warehouse_id' => $sale->warehouse_id,
        //     'deleted_at' => null,
        // ])->whereIn('payment_statut', ['partial', 'unpaid'])
        //     ->sum(DB::raw('GrandTotal - paid_amount'));


        // =================================================================================================

        // total remained due start here =============================
        $totalsAmount = DB::table('sales')
            ->join('currencies', 'currencies.id', '=', 'sales.currency_id')
            ->selectRaw('currency_id,currencies.code, SUM(GrandTotal) as total_paid')
            ->where('sales.deleted_at', '=', null)
            ->where('client_id', $sale->client_id)
            ->groupBy('currency_id')
            ->get();



        $totalsPaidAmount = DB::table('sales')
            ->join('currencies', 'currencies.id', '=', 'sales.currency_id')
            ->selectRaw('currency_id,currencies.code, SUM(paid_amount) as total_paid')
            ->where('sales.deleted_at', '=', null)
            ->where('client_id', $sale->client_id)
            ->groupBy('currency_id')
            ->get();





        $total_remained_due = $totalsAmount->map(function ($singleItem) use ($totalsPaidAmount) {
            $matchingItem = $totalsPaidAmount->firstWhere('currency_id', $singleItem->currency_id);

            if ($matchingItem) {
                $singleItem->total_paid -= $matchingItem->total_paid;
            }

            return
                [


                    'amountWithoutCurrency' => $singleItem->total_paid,
                    'currency_id' => $singleItem->currency_id,
                    'code' => $singleItem->code,


                ];
        });



        // dd($sale->client_id);

        $clientPaymentSent =  DB::table('customer_paymentsents')
            ->join('currencies', 'currencies.id', '=', 'customer_paymentsents.currency_id')
            ->selectRaw('currency_id,currencies.code, SUM(grandTotal) as total_paid')
            ->where('client_id', $sale->client_id)
            ->groupBy('currency_id')
            ->get();



        $clientPaymentReceived =  DB::table('customer_payment_receiveds')
            ->join('currencies', 'currencies.id', '=', 'customer_payment_receiveds.currency_id')
            ->selectRaw('currency_id,currencies.code, SUM(grandTotal) as total_paid')
            ->where('client_id', $sale->client_id)
            ->groupBy('currency_id')
            ->get();



        $amount_Sent_Received = $clientPaymentSent->map(function ($singleItem) use ($clientPaymentReceived) {
            $matchingItem = $clientPaymentReceived->firstWhere('currency_id', $singleItem->currency_id);

            if ($matchingItem) {
                $singleItem->total_paid -= $matchingItem->total_paid;
            }



            return
                [

                    'amountWithoutCurrency' => $singleItem->total_paid,
                    'currency_id' => $singleItem->currency_id,
                    'code' => $singleItem->code,


                ];
        });

        $currencies = Currency::whereNull('deleted_at')->get();

        // dd($amount_due);

        $totalAmountDue = [];
        foreach ($currencies as $currency) {


            $matchingItemDue = $total_remained_due->firstWhere('currency_id', $currency->id);
            $matchingItemReceived = $amount_Sent_Received->firstWhere('currency_id', $currency->id);
            // $matchingItemReturnDue = $amount_return_due->firstWhere('currency_id', $currency->id);



            $totalAmount = 0;

            if ($matchingItemDue != null) {
                $totalAmount += $matchingItemDue['amountWithoutCurrency'];
            }

            if ($matchingItemReceived != null) {
                $totalAmount += $matchingItemReceived['amountWithoutCurrency'];
            }

            // if ($matchingItemReturnDue != null) {
            //     $totalAmount -= $matchingItemReturnDue['amountWithoutCurrency'];
            // }
            if ($totalAmount > 0) {

                $currencyTotal = [
                    'amount' => $totalAmount,
                    'code' => $currency->code,
                    'currency_id' => $currency->id
                ];

                // Append the currency total to the $totalAmountDue array
                $totalAmountDue[] = $currencyTotal;
            }
        }


        // total Previous Due start here

        // $previousDue = implode(' | ', array_map(function ($singleItem) {
        //     return $singleItem['amount'] . ' ' . $singleItem['code'];
        // }, $totalAmountDue));

        $previousDue = '';

        foreach ($totalAmountDue as $singleItem) {


            if ($singleItem['currency_id'] == $sale->currency_id) {
                $singleItem['amount'] -= ($sale->GrandTotal - $sale->paid_amount);
            }
            $previousDue .= $singleItem['amount'] . ' ' . $singleItem['code'] . ' | ';
        }

        // Remove the trailing pipe character and space
        $previousDue = rtrim($previousDue, '| ');


        $saleAmountsTotal = '';
        foreach ($saleAmounts as $saleAmount) {

            $saleAmountsTotal .= $saleAmount->total . '' . $saleAmount->code . '    ';
        }

        // $saleAmountsTotal = rtrim($saleAmountsTotal, '| ');
        // dd($saleAmountsTotal);


        // total previous Due end here


        // total due start here

        $total_clientDue = '';

        foreach ($totalAmountDue as $singleItem) {


            // if($singleItem['currency_id'] == $sale->currency_id){
            //     $singleItem['amount'] += ($sale->GrandTotal - $sale->paid_amount); 

            // }
            $total_clientDue .= $singleItem['amount'] . ' ' . $singleItem['code'] . ' | ';
        }

        // Remove the trailing pipe character and space
        $total_clientDue = rtrim($total_clientDue, '| ');


        // total due end here



        // dd($total_clientDue, $previousDue);





        // =================================================================================================


        // $currencies = Currency::whereNull('deleted_at')->get();
        foreach ($sale['details'] as $detail) {


            //check if detail has sale_unit_id Or Null
            if ($detail->sale_unit_id !== null) {
                $unit = Unit::where('id', $detail->sale_unit_id)->first();
            } else {
                $product_unit_sale_id = Product::with('unitSale')
                    ->where('id', $detail->product_id)
                    ->first();
                $unit = Unit::where('id', $product_unit_sale_id['unitSale']->id)->first();
            }

            if ($detail->product_variant_id) {

                $productsVariants = ProductVariant::where('product_id', $detail->product_id)
                    ->where('id', $detail->product_variant_id)->first();

                $data['code'] = $productsVariants->name . '-' . $detail['product']['code'];
                $data['name'] = $productsVariants->name . '-' . $detail['product']['name'];
            } else {
                $data['code'] = $detail['product']['code'];
                $data['name'] = $detail['product']['name'];
            }


            $data['currency'] = Currency::where('id', $detail->currency_id)->first()->code;
            $data['quantity'] = $detail->quantity;
            $data['total'] = $detail->total;
            $data['unit_sale'] = $unit->ShortName;

            $data['is_imei'] = $detail['product']['is_imei'];
            $data['imei_number'] = $detail->imei_number;


            $detail_currency = $detail->currency_id;
            $filteredCurrency = array_filter($currencies->toArray(), function ($currency) use ($detail_currency) {
                return $currency['id'] == $detail_currency;
            });

            $data['currentIndex'] = key($filteredCurrency);

            $details[] = $data;
        }

        $payments = PaymentSale::with('sale')
            ->where('sale_id', $id)
            ->orderBy('id', 'DESC')
            ->get();

        $settings = Setting::where('deleted_at', '=', null)->first();
        $pos_settings = PosSetting::where('deleted_at', '=', null)->first();
        $symbol = $helpers->Get_Currency_Code();



        $system_bill = SystemBill::all();


        return response()->json([
            'symbol' => $symbol,
            'payments' => $payments,
            'setting' => $settings,
            'pos_settings' => $pos_settings,
            'sale' => $item,
            'details' => $details,
            'systemBill' => $system_bill->count() > 0 ? $system_bill[0] : 0,
            'total_previous_due' => $previousDue,
            'total_client_due' => $total_clientDue,
            'saleAmountsTotal' => $saleAmountsTotal
        ]);
    }

    //------------- GET PAYMENTS SALE -----------\\

    public function Payments_Sale(Request $request, $id)
    {

        $this->authorizeForUser($request->user('api'), 'view', PaymentSale::class);
        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');
        $Sale = Sale::findOrFail($id);

        // Check If User Has Permission view All Records
        if (!$view_records) {
            // Check If User->id === Sale->id
            $this->authorizeForUser($request->user('api'), 'check_record', $Sale);
        }

        $payments = PaymentSale::with('sale')
            ->where('sale_id', $id)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })->orderBy('id', 'DESC')->get();

        // $due = CurrencyService::getCurrency($Sale->GrandTotal - $Sale->paid_amount);
        $due = $Sale->GrandTotal - $Sale->paid_amount;
        $currency = CurrencyService::getStoredCurrency($Sale->currency_id);


        return response()->json(['payments' => $payments, 'due' => $due, 'payment_currency' => $currency]);
    }

    //------------- Reference Number Order SALE -----------\\

    public function getNumberOrder()
    {

        $last = DB::table('sales')->latest('id')->first();

        if ($last) {
            $item = $last->Ref;
            $nwMsg = explode("_", $item);
            $inMsg = $nwMsg[1] + 1;
            $code = $nwMsg[0] . '_' . $inMsg;
        } else {
            $code = 'SL_1111';
        }
        return $code;
    }

    //------------- SALE PDF -----------\\

    public function Sale_PDF(Request $request, $id, $returnRaw = false)
    {

        $details = array();
        // $helpers = new helpers();
        $sale_data = Sale::with('details.product.unitSale')
            ->where('deleted_at', '=', null)
            ->findOrFail($id);

        $sale['client_name'] = $sale_data['client']->name;
        $sale['client_phone'] = $sale_data['client']->phone;
        $sale['client_adr'] = $sale_data['client']->adresse;
        $sale['client_email'] = $sale_data['client']->email;
        $sale['client_tax'] = $sale_data['client']->tax_number;
        $sale['TaxNet'] = number_format($sale_data->TaxNet, 2, '.', '');
        $sale['discount'] = number_format($sale_data->discount, 2, '.', '');
        $sale['shipping'] = number_format($sale_data->shipping, 2, '.', '');
        $sale['statut'] = $sale_data->statut;
        $sale['Ref'] = $sale_data->Ref;
        $sale['currency'] = CurrencyService::getStoredCurrency($sale_data->currency_id);

        $sale['date'] = $sale_data->date;
        $sale['GrandTotal'] = number_format($sale_data->GrandTotal, 2, '.', '');
        $sale['paid_amount'] = number_format($sale_data->paid_amount, 2, '.', '');
        $sale['due'] = number_format($sale['GrandTotal'] - $sale['paid_amount'], 2, '.', '');
        $sale['payment_status'] = $sale_data->payment_statut;

        $detail_id = 0;
        foreach ($sale_data['details'] as $detail) {

            //check if detail has sale_unit_id Or Null
            if ($detail->sale_unit_id !== null) {
                $unit = Unit::where('id', $detail->sale_unit_id)->first();
            } else {
                $product_unit_sale_id = Product::with('unitSale')
                    ->where('id', $detail->product_id)
                    ->first();
                $unit = Unit::where('id', $product_unit_sale_id['unitSale']->id)->first();
            }

            if ($detail->product_variant_id) {

                $productsVariants = ProductVariant::where('product_id', $detail->product_id)
                    ->where('id', $detail->product_variant_id)->first();

                $data['code'] = $productsVariants->name . '-' . $detail['product']['code'];
            } else {
                $data['code'] = $detail['product']['code'];
            }

            $data['detail_id'] = $detail_id += 1;
            $data['quantity'] = number_format($detail->quantity, 2, '.', '');
            $data['total'] = number_format($detail->total, 2, '.', '');
            $data['name'] = $detail['product']['name'];
            $data['unitSale'] = $unit->ShortName;
            $data['price'] = number_format($detail->price, 2, '.', '');

            if ($detail->discount_method == '2') {
                $data['DiscountNet'] = number_format($detail->discount, 2, '.', '');
            } else {
                $data['DiscountNet'] = number_format($detail->price * $detail->discount / 100, 2, '.', '');
            }

            $data['symbol'] = Currency::where('id', '=', $detail->currency_id)->first()->code;

            $tax_price = $detail->TaxNet * (($detail->price - $data['DiscountNet']) / 100);
            $data['Unit_price'] = number_format($detail->price, 2, '.', '');
            $data['discount'] = number_format($detail->discount, 2, '.', '');

            if ($detail->tax_method == '1') {
                $data['Net_price'] = $detail->price - $data['DiscountNet'];
                $data['taxe'] = number_format($tax_price, 2, '.', '');
            } else {
                $data['Net_price'] = ($detail->price - $data['DiscountNet']) / (($detail->TaxNet / 100) + 1);
                $data['taxe'] = number_format($detail->price - $data['Net_price'] - $data['DiscountNet'], 2, '.', '');
            }

            $data['is_imei'] = $detail['product']['is_imei'];
            $data['imei_number'] = $detail->imei_number;

            $details[] = $data;
        }
        $settings = Setting::where('deleted_at', '=', null)->first();
        // $symbol = $helpers->Get_Currency_Code();
        $symbol = Currency::where('id', '=', $sale_data->currency_id)->first()->code;

        $Html = view('pdf.sale_pdf', [
            'symbol' => $symbol,
            'setting' => $settings,
            'sale' => $sale,
            'details' => $details,
        ])->render();

        if (class_exists(Mpdf::class)) {
            $mpdf = new Mpdf();
            $mpdf->WriteHTML($Html);
            $pdfContent = $mpdf->Output('sale.pdf', 'S');

            if ($returnRaw) {
                return $pdfContent;
            }

            return response($pdfContent, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="Sale-' . $sale['Ref'] . '.pdf"',
            ]);
        }

        if (!extension_loaded('gd')) {
            $Html = preg_replace('/<img\\b[^>]*>/i', '', $Html);
        }

        $pdf = PDF::loadHTML($Html);

        if ($returnRaw) {
            return $pdf->output();
        }

        return $pdf->download('Sale-' . $sale['Ref'] . '.pdf');

        // $arabic = new Arabic();
        // $p = $arabic->arIdentify($Html);

        // // dd('ok');
        // for ($i = count($p) - 1; $i >= 0; $i -= 2) {
        //     $utf8ar = $arabic->utf8Glyphs(substr($Html, $p[$i - 1], $p[$i] - $p[$i - 1]));
        //     $Html = substr_replace($Html, $utf8ar, $p[$i - 1], $p[$i] - $p[$i - 1]);
        // }

        // $pdf = PDF::loadHTML($Html);
        // return $pdf->download('sale.pdf');
    }

    //----------------Show Form Create Sale ---------------\\

    public function create(Request $request)
    {

        $this->authorizeForUser($request->user('api'), 'create', Sale::class);

        //get warehouses assigned to user
        $user_auth = auth()->user();
        if ($user_auth->is_all_warehouses) {
            $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
        } else {
            $warehouses_id = UserWarehouse::where('user_id', $user_auth->id)->pluck('warehouse_id')->toArray();
            if (empty($warehouses_id)) {
                $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
            } else {
                $warehouses = Warehouse::where('deleted_at', '=', null)->whereIn('id', $warehouses_id)->get(['id', 'name']);
            }
        }

        

        if($user_auth->is_all_moneyAccounts){
            $moneyAccounts = DB::table('money_accounts')
            // ->where('money_accounts.amount','>' , 0)
            ->whereNull('money_accounts.deleted_at')
                ->select('money_accounts.id', 'currencies.code' , 'currencies.rate' , 'money_accounts.amount', 'money_accounts.currency_id', DB::raw('CONCAT(money_accounts.name," (", currencies.code, ")") as name'))
                ->leftJoin('currencies', 'money_accounts.currency_id', '=', 'currencies.id') // Assuming 'currencies' is the table for the 'currency' relationship
                ->get();
    

        }
        else{

            $moneyAccount_id = DB::table('money_account_user')->where('user_id', $user_auth->id)->pluck('money_account_id')->toArray();


            $moneyAccounts = DB::table('money_accounts')
            // ->where('money_accounts.amount','>' , 0)
            ->whereIn('money_accounts.id',$moneyAccount_id)
            ->whereNull('money_accounts.deleted_at')
                ->select('money_accounts.id', 'currencies.code' , 'currencies.rate' , 'money_accounts.amount', 'money_accounts.currency_id', DB::raw('CONCAT(money_accounts.name," (", currencies.code, ")") as name'))
                ->leftJoin('currencies', 'money_accounts.currency_id', '=', 'currencies.id') // Assuming 'currencies' is the table for the 'currency' relationship
                ->get();

        }


        $clients = Client::where('deleted_at', '=', null)->get(['id', 'name', 'phone']);
        $stripe_key = config('app.STRIPE_KEY');
        $currencies = Currency::whereNull('deleted_at')->get();
        $defaultCurrency = Currency::where('default_currency', true)->first();
        if (!$defaultCurrency) {
            $defaultCurrency = $currencies->first();
        }

        // $moneyAccounts = DB::table('money_accounts')
        //     ->whereNull('money_accounts.deleted_at')
        //     ->where('money_accounts.amount', '>', 0)
        //     ->select('money_accounts.id', 'currencies.code', 'currencies.rate', 'money_accounts.amount', 'money_accounts.currency_id', DB::raw('CONCAT(money_accounts.name," (", currencies.code, ")") as name'))
        //     ->leftJoin('currencies', 'money_accounts.currency_id', '=', 'currencies.id') // Assuming 'currencies' is the table for the 'currency' relationship
        //     ->get();

        return response()->json([
            'currencies' => $currencies,
            'stripe_key' => $stripe_key,
            'clients' => $clients,
            'warehouses' => $warehouses,
            'Warehouses' => $warehouses,
            'currency_id' => $defaultCurrency ? $defaultCurrency->id : null,
            'moneyAccounts' => $moneyAccounts
        ]);
    }

    //------------- Show Form Edit Sale -----------\\

    public function edit(Request $request, $id)
    {
        // dd($request->all(), $id);
        if (SaleReturn::where('sale_id', $id)->where('deleted_at', '=', null)->exists()) {
            return response()->json(['success' => false, 'Return exist for the Transaction' => false], 403);
        } else {
            $this->authorizeForUser($request->user('api'), 'update', Sale::class);
            $role = Auth::user()->roles()->first();
            $view_records = Role::findOrFail($role->id)->inRole('record_view');
            $Sale_data = Sale::with('details.product.unitSale')
                ->where('deleted_at', '=', null)
                ->findOrFail($id);
            $details = array();
            // Check If User Has Permission view All Records
            if (!$view_records) {
                // Check If User->id === sale->id
                $this->authorizeForUser($request->user('api'), 'check_record', $Sale_data);
            }

            if ($Sale_data->client_id) {
                if (Client::where('id', $Sale_data->client_id)
                    ->where('deleted_at', '=', null)
                    ->first()
                ) {
                    $sale['client_id'] = $Sale_data->client_id;
                } else {
                    $sale['client_id'] = '';
                }
            } else {
                $sale['client_id'] = '';
            }


            if ($Sale_data->warehouse_id) {
                if (Warehouse::where('id', $Sale_data->warehouse_id)
                    ->where('deleted_at', '=', null)
                    ->first()
                ) {
                    $sale['warehouse_id'] = $Sale_data->warehouse_id;
                } else {
                    $sale['warehouse_id'] = '';
                }
            } else {
                $sale['warehouse_id'] = '';
            }

            $sale['date'] = $Sale_data->date;
            $sale['tax_rate'] = $Sale_data->tax_rate;
            $sale['TaxNet'] = $Sale_data->TaxNet;
            $sale['discount'] = $Sale_data->discount;
            $sale['shipping'] = $Sale_data->shipping;
            $sale['currency'] = CurrencyService::getStoredCurrency($Sale_data->currency_id);

            $sale['statut'] = $Sale_data->statut;
            $sale['notes'] = $Sale_data->notes;

            $currencies = Currency::all();
            $Sale_currency = $Sale_data->currency_id;
            $onlyfilteredCurrency = array_filter($currencies->toArray(), function ($currency) use ($Sale_currency) {
                return $currency['id'] == $Sale_currency;
            });

            $sale['totalCurrencyId'] = key($onlyfilteredCurrency);


            $detail_id = 0;
            foreach ($Sale_data['details'] as $detail) {

                //check if detail has sale_unit_id Or Null
                if ($detail->sale_unit_id !== null) {
                    $unit = Unit::where('id', $detail->sale_unit_id)->first();
                    $data['no_unit'] = 1;
                } else {
                    $product_unit_sale_id = Product::with('unitSale')
                        ->where('id', $detail->product_id)
                        ->first();
                    $unit = Unit::where('id', $product_unit_sale_id['unitSale']->id)->first();
                    $data['no_unit'] = 0;
                }

                $data['currency_id'] = $detail->currency_id;
                if ($detail->product_variant_id) {
                    $item_product = product_warehouse::where('product_id', $detail->product_id)
                        ->where('deleted_at', '=', null)
                        ->where('product_variant_id', $detail->product_variant_id)
                        ->where('warehouse_id', $Sale_data->warehouse_id)
                        ->first();

                    $productsVariants = ProductVariant::where('product_id', $detail->product_id)
                        ->where('id', $detail->product_variant_id)->first();

                    $item_product ? $data['del'] = 0 : $data['del'] = 1;
                    $data['product_variant_id'] = $detail->product_variant_id;
                    $data['code'] = $productsVariants->name . '-' . $detail['product']['code'];

                    if ($unit && $unit->operator == '/') {
                        $data['stock'] = $item_product ? $item_product->qte * $unit->operator_value : 0;
                    } else if ($unit && $unit->operator == '*') {
                        $data['stock'] = $item_product ? $item_product->qte / $unit->operator_value : 0;
                    } else {
                        $data['stock'] = 0;
                    }
                } else {
                    $item_product = product_warehouse::where('product_id', $detail->product_id)
                        ->where('deleted_at', '=', null)->where('warehouse_id', $Sale_data->warehouse_id)
                        ->where('product_variant_id', '=', null)->first();

                    $item_product ? $data['del'] = 0 : $data['del'] = 1;
                    $data['product_variant_id'] = null;
                    $data['code'] = $detail['product']['code'];

                    if ($unit && $unit->operator == '/') {
                        $data['stock'] = $item_product ? $item_product->qte * $unit->operator_value : 0;
                    } else if ($unit && $unit->operator == '*') {
                        $data['stock'] = $item_product ? $item_product->qte / $unit->operator_value : 0;
                    } else {
                        $data['stock'] = 0;
                    }
                }

                $data['id'] = $detail->id;
                $data['detail_id'] = $detail_id += 1;
                $data['product_id'] = $detail->product_id;
                $data['total'] = $detail->total;
                $data['name'] = $detail['product']['name'];
                $data['quantity'] = $detail->quantity;
                $data['qte_copy'] = $detail->quantity;
                $data['etat'] = 'current';
                $data['unitSale'] = $unit->ShortName;
                $data['sale_unit_id'] = $unit->id;


                $detail_currency = $detail->currency_id;
                $filteredCurrency = array_filter($currencies->toArray(), function ($currency) use ($detail_currency) {
                    return $currency['id'] == $detail_currency;
                });



                $data['currentIndex'] = key($filteredCurrency);

                $data['is_imei'] = $detail['product']['is_imei'];
                $data['imei_number'] = $detail->imei_number;

                if ($detail->discount_method == '2') {
                    $data['DiscountNet'] = $detail->discount;
                } else {
                    // $data['DiscountNet'] = $detail->price * $detail->discount / 100;
                    $data['DiscountNet'] = $detail->discount;
                }

                $tax_price = $detail->TaxNet * (($detail->price - $data['DiscountNet']) / 100);
                $data['Unit_price'] = $detail->price;
                $data['fix_price'] = $detail['product']['price'];
                $data['tax_percent'] = $detail->TaxNet;
                $data['tax_method'] = $detail->tax_method;
                $data['discount'] = $detail->discount;
                $data['discount_Method'] = $detail->discount_method;

                if ($detail->tax_method == '1') {
                    // $data['Net_price'] = $detail->price - $data['DiscountNet'];
                    $data['Net_price'] = $detail->price;
                    $data['taxe'] = $tax_price;
                    $data['subtotal'] = ($data['Net_price'] * $data['quantity']) + ($tax_price * $data['quantity']);
                } else {
                    // $data['Net_price'] = ($detail->price - $data['DiscountNet']) / (($detail->TaxNet / 100) + 1);
                    $data['Net_price'] = $detail->price;
                    $data['taxe'] = $detail->price - $data['Net_price'] - $data['DiscountNet'];
                    $data['subtotal'] = ($data['Net_price'] * $data['quantity']) + ($tax_price * $data['quantity']);
                }

                // unit select start here
                $selected_unit_id = Product::where('id', $detail->product_id)->first()->unit_id;

                $selectedUnits = Unit::where('id', '=', $selected_unit_id)->orWhere('base_unit', '=', $selected_unit_id)->get();
                // $relatedUnits = [];
                $relatedUnits = [];

                foreach ($selectedUnits as $unit) {
                    $selectedUnitdata = [
                        'id' => $unit->id,
                        'unit_name' => $unit->name,
                        'base_unit' => $unit->base_unit,
                        'operator' => $unit->operator,
                        'operator_value' => $unit->operator_value,
                    ];

                    $relatedUnits[] = $selectedUnitdata;
                }

                // Convert the array to an array of objects
                $data['currentUnits'] = json_decode(json_encode($relatedUnits));

                // unit select end here


                $details[] = $data;
            }

            //get warehouses assigned to user
            $user_auth = auth()->user();
            if ($user_auth->is_all_warehouses) {
                $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
            } else {
                $warehouses_id = UserWarehouse::where('user_id', $user_auth->id)->pluck('warehouse_id')->toArray();
                $warehouses = Warehouse::where('deleted_at', '=', null)->whereIn('id', $warehouses_id)->get(['id', 'name']);
            }

            $clients = Client::where('deleted_at', '=', null)->get(['id', 'name', 'phone']);

            return response()->json([
                'details' => $details,
                'sale' => $sale,
                'clients' => $clients,
                'warehouses' => $warehouses,
                'currencies' => $currencies,

            ]);
        }
    }


    //------------- SEND SALE TO EMAIL -----------\\

    public function Send_Email(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'view', Sale::class);

        $sale['id'] = $request->id;
        $sale['Ref'] = $request->Ref;
        $settings = Setting::where('deleted_at', '=', null)->first();
        $sale['company_name'] = $settings->CompanyName;
        $pdf = $this->Sale_PDF($request, $sale['id'], true);
        $this->Set_config_mail(); // Set_config_mail => BaseController
        $mail = Mail::to($request->to)->send(new SaleMail($sale, $pdf));
        return $mail;
    }

    //------------- Show Form Convert To Sale -----------\\

    public function Elemens_Change_To_Sale(Request $request, $id)
    {

        $this->authorizeForUser($request->user('api'), 'update', Quotation::class);
        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');
        $Quotation = Quotation::with('details.product.unitSale')
            ->where('deleted_at', '=', null)
            ->findOrFail($id);
        $details = array();
        // Check If User Has Permission view All Records
        if (!$view_records) {
            // Check If User->id === Quotation->id
            $this->authorizeForUser($request->user('api'), 'check_record', $Quotation);
        }

        if ($Quotation->client_id) {
            if (Client::where('id', $Quotation->client_id)
                ->where('deleted_at', '=', null)
                ->first()
            ) {
                $sale['client_id'] = $Quotation->client_id;
            } else {
                $sale['client_id'] = '';
            }
        } else {
            $sale['client_id'] = '';
        }

        if ($Quotation->warehouse_id) {
            if (Warehouse::where('id', $Quotation->warehouse_id)
                ->where('deleted_at', '=', null)
                ->first()
            ) {
                $sale['warehouse_id'] = $Quotation->warehouse_id;
            } else {
                $sale['warehouse_id'] = '';
            }
        } else {
            $sale['warehouse_id'] = '';
        }

        $sale['date'] = $Quotation->date;
        $sale['TaxNet'] = $Quotation->TaxNet;
        $sale['tax_rate'] = $Quotation->tax_rate;
        $sale['discount'] = $Quotation->discount;
        $sale['shipping'] = $Quotation->shipping;
        $sale['statut'] = 'pending';
        $sale['currency'] = CurrencyService::getStoredCurrency($Quotation->currency_id);
        $sale['notes'] = $Quotation->notes;

        $detail_id = 0;
        foreach ($Quotation['details'] as $detail) {

            //check if detail has sale_unit_id Or Null
            if ($detail->sale_unit_id !== null) {
                $unit = Unit::where('id', $detail->sale_unit_id)->first();

                if ($detail->product_variant_id) {
                    $item_product = product_warehouse::where('product_id', $detail->product_id)
                        ->where('product_variant_id', $detail->product_variant_id)
                        ->where('warehouse_id', $Quotation->warehouse_id)
                        ->where('deleted_at', '=', null)
                        ->first();
                    $productsVariants = ProductVariant::where('product_id', $detail->product_id)
                        ->where('id', $detail->product_variant_id)->where('deleted_at', null)->first();

                    $item_product ? $data['del'] = 0 : $data['del'] = 1;
                    $data['product_variant_id'] = $detail->product_variant_id;
                    $data['code'] = $productsVariants->name . '-' . $detail['product']['code'];

                    if ($unit && $unit->operator == '/') {
                        $data['stock'] = $item_product ? $item_product->qte / $unit->operator_value : 0;
                    } else if ($unit && $unit->operator == '*') {
                        $data['stock'] = $item_product ? $item_product->qte * $unit->operator_value : 0;
                    } else {
                        $data['stock'] = 0;
                    }
                } else {
                    $item_product = product_warehouse::where('product_id', $detail->product_id)
                        ->where('warehouse_id', $Quotation->warehouse_id)
                        ->where('product_variant_id', '=', null)
                        ->where('deleted_at', '=', null)
                        ->first();

                    $item_product ? $data['del'] = 0 : $data['del'] = 1;
                    $data['product_variant_id'] = null;
                    $data['code'] = $detail['product']['code'];

                    if ($unit && $unit->operator == '/') {
                        $data['stock'] = $item_product ? $item_product->qte * $unit->operator_value : 0;
                    } else if ($unit && $unit->operator == '*') {
                        $data['stock'] = $item_product ? $item_product->qte / $unit->operator_value : 0;
                    } else {
                        $data['stock'] = 0;
                    }
                }

                $data['id'] = $id;
                $data['detail_id'] = $detail_id += 1;
                $data['quantity'] = $detail->quantity;
                $data['product_id'] = $detail->product_id;
                $data['total'] = $detail->total;
                $data['name'] = $detail['product']['name'];
                $data['etat'] = 'current';
                $data['qte_copy'] = $detail->quantity;
                $data['unitSale'] = $unit->ShortName;
                $data['sale_unit_id'] = $unit->id;

                $data['is_imei'] = $detail['product']['is_imei'];
                $data['imei_number'] = $detail->imei_number;

                if ($detail->discount_method == '2') {
                    $data['DiscountNet'] = $detail->discount;
                } else {
                    $data['DiscountNet'] = $detail->price * $detail->discount / 100;
                }
                $tax_price = $detail->TaxNet * (($detail->price - $data['DiscountNet']) / 100);
                $data['Unit_price'] = $detail->price;
                $data['tax_percent'] = $detail->TaxNet;
                $data['tax_method'] = $detail->tax_method;
                $data['discount'] = $detail->discount;
                $data['discount_Method'] = $detail->discount_method;

                if ($detail->tax_method == '1') {
                    $data['Net_price'] = $detail->price - $data['DiscountNet'];
                    $data['taxe'] = $tax_price;
                    $data['subtotal'] = ($data['Net_price'] * $data['quantity']) + ($tax_price * $data['quantity']);
                } else {
                    $data['Net_price'] = ($detail->price - $data['DiscountNet']) / (($detail->TaxNet / 100) + 1);
                    $data['taxe'] = $detail->price - $data['Net_price'] - $data['DiscountNet'];
                    $data['subtotal'] = ($data['Net_price'] * $data['quantity']) + ($tax_price * $data['quantity']);
                }

                $details[] = $data;
            }
        }

        //get warehouses assigned to user
        $user_auth = auth()->user();
        if ($user_auth->is_all_warehouses) {
            $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
        } else {
            $warehouses_id = UserWarehouse::where('user_id', $user_auth->id)->pluck('warehouse_id')->toArray();
            $warehouses = Warehouse::where('deleted_at', '=', null)->whereIn('id', $warehouses_id)->get(['id', 'name']);
        }

        $clients = Client::where('deleted_at', '=', null)->get(['id', 'name']);

        return response()->json([
            'details' => $details,
            'sale' => $sale,
            'clients' => $clients,
            'warehouses' => $warehouses,
        ]);
    }

    //-------------------Sms Notifications -----------------\\

    public function Send_SMS(Request $request)
    {
        $sale = Sale::with('client')->where('deleted_at', '=', null)->findOrFail($request->id);
        $settings = Setting::where('deleted_at', '=', null)->first();
        $gateway = sms_gateway::where('id', $settings->sms_gateway)
            ->where('deleted_at', '=', null)->first();

        $url = url('/api/sale_pdf/' . $request->id);
        $receiverNumber = $sale['client']->phone;
        $message = "Dear" . ' ' . $sale['client']->name . " \n We are contacting you in regard to a invoice #" . $sale->Ref . ' ' . $url . ' ' . "that has been created on your account. \n We look forward to conducting future business with you.";

        //twilio
        if ($gateway->title == "twilio") {
            try {

                $account_sid = env("TWILIO_SID");
                $auth_token = env("TWILIO_TOKEN");
                $twilio_number = env("TWILIO_FROM");

                $client = new Client_Twilio($account_sid, $auth_token);
                $client->messages->create($receiverNumber, [
                    'from' => $twilio_number,
                    'body' => $message
                ]);
            } catch (Exception $e) {
                return response()->json(['message' => $e->getMessage()], 500);
            }
            //nexmo
        } elseif ($gateway->title == "nexmo") {
            try {

                $basic  = new \Nexmo\Client\Credentials\Basic(env("NEXMO_KEY"), env("NEXMO_SECRET"));
                $client = new \Nexmo\Client($basic);
                $nexmo_from = env("NEXMO_FROM");

                $message = $client->message()->send([
                    'to' => $receiverNumber,
                    'from' => $nexmo_from,
                    'text' => $message
                ]);
            } catch (Exception $e) {
                return response()->json(['message' => $e->getMessage()], 500);
            }
        }
    }



    //------------------- get_Products_by_sale -----------------\\

    public function get_Products_by_sale(Request $request, $id)
    {

        $this->authorizeForUser($request->user('api'), 'create', SaleReturn::class);
        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');
        $SaleReturn = Sale::with('details.product.unitSale')
            ->where('deleted_at', '=', null)
            ->findOrFail($id);

        $details = array();

        // Check If User Has Permission view All Records
        if (!$view_records) {
            // Check If User->id === SaleReturn->id
            $this->authorizeForUser($request->user('api'), 'check_record', $SaleReturn);
        }

        $Return_detail['client_id'] = $SaleReturn->client_id;
        $Return_detail['warehouse_id'] = $SaleReturn->warehouse_id;
        $Return_detail['sale_id'] = $SaleReturn->id;
        $Return_detail['tax_rate'] = 0;
        $Return_detail['TaxNet'] = 0;
        $Return_detail['discount'] = 0;
        $Return_detail['shipping'] = 0;
        $Return_detail['currency'] = CurrencyService::getStoredCurrency($SaleReturn->currency_id);
        $Return_detail['statut'] = "received";
        $Return_detail['notes'] = "";

        $detail_id = 0;
        foreach ($SaleReturn['details'] as $detail) {

            //check if detail has sale_unit_id Or Null
            if ($detail->sale_unit_id !== null) {
                $unit = Unit::where('id', $detail->sale_unit_id)->first();
                $data['no_unit'] = 1;
            } else {
                $product_unit_sale_id = Product::with('unitSale')
                    ->where('id', $detail->product_id)
                    ->first();
                $unit = Unit::where('id', $product_unit_sale_id['unitSale']->id)->first();
                $data['no_unit'] = 0;
            }

            if ($detail->product_variant_id) {
                $item_product = product_warehouse::where('product_id', $detail->product_id)
                    ->where('product_variant_id', $detail->product_variant_id)
                    ->where('deleted_at', '=', null)
                    ->where('warehouse_id', $SaleReturn->warehouse_id)
                    ->first();

                $productsVariants = ProductVariant::where('product_id', $detail->product_id)
                    ->where('id', $detail->product_variant_id)->first();

                $item_product ? $data['del'] = 0 : $data['del'] = 1;
                $data['product_variant_id'] = $detail->product_variant_id;
                $data['code'] = $productsVariants->name . '-' . $detail['product']['code'];

                if ($unit && $unit->operator == '/') {
                    $data['stock'] = $item_product ? $item_product->qte * $unit->operator_value : 0;
                } else if ($unit && $unit->operator == '*') {
                    $data['stock'] = $item_product ? $item_product->qte / $unit->operator_value : 0;
                } else {
                    $data['stock'] = 0;
                }
            } else {
                $item_product = product_warehouse::where('product_id', $detail->product_id)
                    ->where('warehouse_id', $SaleReturn->warehouse_id)
                    ->where('deleted_at', '=', null)->where('product_variant_id', '=', null)
                    ->first();

                $item_product ? $data['del'] = 0 : $data['del'] = 1;
                $data['product_variant_id'] = null;
                $data['code'] = $detail['product']['code'];

                if ($unit && $unit->operator == '/') {
                    $data['stock'] = $item_product ? $item_product->qte * $unit->operator_value : 0;
                } else if ($unit && $unit->operator == '*') {
                    $data['stock'] = $item_product ? $item_product->qte / $unit->operator_value : 0;
                } else {
                    $data['stock'] = 0;
                }
            }

            $data['id'] = $detail->id;
            $data['detail_id'] = $detail_id += 1;
            $data['quantity'] = $detail->quantity;
            $data['sale_quantity'] = $detail->quantity;
            $data['product_id'] = $detail->product_id;
            $data['name'] = $detail['product']['name'];
            $data['unitSale'] = $unit->ShortName;
            $data['sale_unit_id'] = $unit->id;
            $data['is_imei'] = $detail['product']['is_imei'];
            $data['imei_number'] = $detail->imei_number;

            if ($detail->discount_method == '2') {
                $data['DiscountNet'] = $detail->discount;
            } else {
                $data['DiscountNet'] = $detail->price * $detail->discount / 100;
            }

            $tax_price = $detail->TaxNet * (($detail->price - $data['DiscountNet']) / 100);
            $data['Unit_price'] = $detail->price;
            $data['tax_percent'] = $detail->TaxNet;
            $data['tax_method'] = $detail->tax_method;
            $data['discount'] = $detail->discount;
            $data['discount_Method'] = $detail->discount_method;

            if ($detail->tax_method == '1') {

                $data['Net_price'] = $detail->price - $data['DiscountNet'];
                $data['taxe'] = $tax_price;
                $data['subtotal'] = ($data['Net_price'] * $data['quantity']) + ($tax_price * $data['quantity']);
            } else {
                $data['Net_price'] = ($detail->price - $data['DiscountNet']) / (($detail->TaxNet / 100) + 1);
                $data['taxe'] = $detail->price - $data['Net_price'] - $data['DiscountNet'];
                $data['subtotal'] = ($data['Net_price'] * $data['quantity']) + ($tax_price * $data['quantity']);
            }

            $details[] = $data;
        }


        return response()->json([
            'details' => $details,
            'sale_return' => $Return_detail,
        ]);
    }

    public function get_sales_purchase_expiry($purchaseDetailId, $productId, $quantity, $saleUnitId)
    {

        return [

            'purchase_detail_id' => $purchaseDetailId,
            'product_id' => $productId,
            'quantity' => $quantity,
            'sale_unit_id' => $saleUnitId,

        ];
    }



    public function manipulate_data($productId)
    {

        // dd($productId);
        $new_purchase_details = DB::table('purchase_details')
            ->join('expiry_products', 'expiry_products.purchase_details_id', '=', 'purchase_details.id')
            ->where('purchase_details.is_expiry_date_set', false)
            // ->where('expiry_products.is_expired', false)
            ->where('purchase_details.product_id', $productId)
            ->select('purchase_details.id as purchase_id')
            ->first();

        // dd($new_purchase_details);
        // Use first() to retrieve the first matching record

        if ($new_purchase_details) {


            $updatedId = PurchaseDetail::find($new_purchase_details->purchase_id);
            if ($updatedId) {
                $updatedId->is_expiry_date_set = true;
                $updatedId->save();
            }

            $expiryProduct = ExpiryProduct::where(
                [
                    'product_id' => $productId,
                    'purchase_details_id' => $updatedId->id,
                    'is_expired' => false
                ]
            )->first();



            Product::where('id', $productId)->update([
                'expiry_date' => $expiryProduct->expiry_date ?? null,
                'expiry_date_type' => $expiryProduct->expiry_date_type ?? null
            ]);

            return $updatedId->id;
        }
    }
}
