<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserWarehouse;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Client;
use App\Models\PaymentSale;
use App\Models\Product;
use App\Models\Setting;
use App\Models\PosSetting;
use App\Models\ProductVariant;
use App\Models\product_warehouse;
use App\Models\PaymentWithCreditCard;
use App\Models\Role;
use App\Models\Sale;
use App\Models\Unit;
use App\Models\SaleDetail;
use App\Models\SystemBill;
use App\Models\Warehouse;
use App\Services\CurrencyService;
use App\utils\helpers;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB as FacadesDB;
use Illuminate\Support\Facades\DB;
use App\Models\sales_purchase_expiryDate;
use App\Models\PurchaseDetail;
use App\Models\ExpiryProduct;
use App\Models\Currency;
use App\Models\MoneyAccount;

use Stripe;

class PosController extends BaseController
{

    //------------ Create New  POS --------------\\

    public function CreatePOS(Request $request)
    {

        // dd($request->all());

     


        $this->authorizeForUser($request->user('api'), 'Sales_pos', Sale::class);

        request()->validate([
            'client_id' => 'required',
            'warehouse_id' => 'required',
            'payment.amount' => 'required',
        ]);

        // $total_remained_due = Sale::where([
        //     'client_id' => $request->input('client_id'),
        //     'warehouse_id' => $request->input('warehouse_id'),
        //     'deleted_at' => null,
        // ])->whereIn('payment_statut', ['partial', 'unpaid'])
        //     ->sum(DB::raw('GrandTotal - paid_amount'));

       
        // });
        // dd($totalAmountDue);

        // total remained due end here =================================================================

        // $totalAmountDue[] = $totalAmount . ' ' . $currency->code;
        $item = \DB::transaction(function () use ($request) {

            $helpers = new helpers();
            $role = Auth::user()->roles()->first();
            $view_records = Role::findOrFail($role->id)->inRole('record_view');
            $order = new Sale;

            $order->is_pos = 1;
            $order->date = Carbon::now();
            $order->Ref = app('App\Http\Controllers\SalesController')->getNumberOrder();
            $order->client_id = $request->client_id;
            $order->warehouse_id = $request->warehouse_id;
            $order->tax_rate = $request->tax_rate;
            $order->TaxNet = $request->TaxNet;
            $order->discount = $request->discount;
            $order->shipping = $request->shipping;
            $order->currency_id = $request->generalCurrencyId;
            
            $order->custom_bill_number = $request->customeBillNumber;

            $order->GrandTotal = $request->GrandTotal;
            $order->notes = $request->notes;
            $order->statut = 'completed';
            $order->payment_statut = 'unpaid';
            $order->user_id = Auth::user()->id;
            $order->rate = Currency::find($request->generalCurrencyId)->rate;
            $order->save();

            $amountShouldIncrement = CurrencyService::convertFromOneCurrencyToAnotherCurrency($request->received_amount, $order->currency_id, $request->moneyAccount['currency_id']); 
            // $request->received_amount -($order->GrandTotal - $order->paid_amount);
            MoneyAccount::where('id',$request->moneyAccount['id'])->increment('amount', $amountShouldIncrement);
            if($request->exchangeAmount > 0){

    
                MoneyAccount::where('id',$request->exchangeMoneyAccount_id)->decrement('amount', $request->exchangeAmount);
            }

            $data = $request['details'];
            foreach ($data as $key => $value) {

                $unit = Unit::where('id', $value['sale_unit_id'])
                    ->first();



                //====================================================================================================================

                if (Product::where('id', $value['product_id'])->first()->is_expire_date == true) {

                    $product = Product::where([
                        'id' => $value['product_id'],
                        'is_expire_date' => true
                    ])->first();


                    $purchased_goods = PurchaseDetail::where(

                        [
                            'product_id' => $value['product_id'],
                            'is_expiry_date_set' => true
                        ]
                    )->first(['id', 'purchase_unit_id', 'quantity']);


                    $total_purchased = 0;
                    $units = Unit::where('id', $purchased_goods->purchase_unit_id)->first();
                    $total_purchased = $purchased_goods->quantity;
                    if ($units && $units->id != $product->unit_id) {
                        $total_purchased = $purchased_goods->quantity * $units->operator_value;
                    }
                    $exact_total_purchased = $total_purchased;


                    $sales_goods = sales_purchase_expiryDate::where(
                        [
                            'product_id' => $product->id,
                            'purchase_detail_id' => $purchased_goods->id
                        ]
                    )->get(['sale_unit_id', 'quantity']);

                    $total_sold_quanities = 0;

                    if ($sales_goods) {

                        $total_sold = [];

                        foreach ($sales_goods as $sale) {



                            $total_sold[] = $sale->quantity;
                        }


                        $total_sold_quanities = array_sum($total_sold);
                    }




                    $total_sale_qty = $value['quantity'];
                    if ($unit && $unit->id != $product->unit_id) {
                        $total_sale_qty = $value['quantity'] / $unit->operator_value;
                    }

                    if ($total_purchased > $total_sold_quanities || $total_purchased < $total_sold_quanities) {

                        if ($total_purchased > ($total_sold_quanities + $total_sale_qty)) {



                            $sold_products[] = $this->get_sales_purchase_expiry($purchased_goods->id, $product->id, $total_sale_qty, $product->unit_id);
                            // $sold_products[] = $this->get_sales_purchase_expiry($purchased_goods->id,$product->id,$total_sale_qty,$value['sale_unit_id']);
                            // $orderDetails[] = $this->get_order_details($request, $value, $order->id, $total_sale_qty, $purchased_goods->id);


                        }


                        if ($total_purchased <= ($total_sold_quanities + $total_sale_qty)) {


                            // dd($total_purchased , $total_sold_quanities , $total_sale_qty);
                            // $all_sales_qty= $total_sold_quanities + $total_sale_qty;
                            // remaining should be re calculate


                            $remaining_quantities = $total_sold_quanities + $total_sale_qty;


                            $increment = 0;


                            // $exact_quantity = $total_sold_quanities + $total_sale_qty - $total_purchased;
                            // dd("remaining", $remaining_quantities, 'quantity same',$quantity_same_to_total_purchased,'total purchased',$total_purchased);


                            while (true) {



                                if ($remaining_quantities <= $total_purchased) {

                                    if ($total_purchased == ($total_sold_quanities + $total_sale_qty)) {

                                        $remaining_quantities = $total_sale_qty;
                                    }


                                    break;
                                }




                                // $orderDetails[] =
                                // $this->get_order_details($request, $value, $order->id,$total_purchased, $purchased_goods->id);
                                // dd($total_purchased);
                                $difference = abs($total_purchased - $total_sold_quanities);
                                $sold_products[] = $this->get_sales_purchase_expiry($purchased_goods->id, $value['product_id'], $difference, $product->unit_id);
                                // $sold_products[]= $this->get_sales_purchase_expiry($purchased_goods->id, $value['product_id'], $total_purchased,$value['sale_unit_id']);
                                ExpiryProduct::where('purchase_details_id', $purchased_goods->id)->update(['is_expired' => true]);


                                $previous_purchase_detail_expiry_date = PurchaseDetail::where('product_id', $value['product_id'])
                                    ->where('is_expiry_date_set', true)
                                    ->where('id', $purchased_goods->id)
                                    ->first();


                                if ($previous_purchase_detail_expiry_date) {

                                    $previous_purchase_detail_expiry_date->is_expiry_date_set = false;
                                    // $previous_purchase_detail_expiry_date->is_it_expired = true;
                                    $previous_purchase_detail_expiry_date->save(); // Use save() to update the record

                                }


                                $this->manipulate_data($value['product_id']);
                                $remaining_quantities = $remaining_quantities  -  $total_purchased;

                                $purchased_goods = PurchaseDetail::where(
                                    [
                                        'product_id' => $value['product_id'],
                                        'is_expiry_date_set' => true
                                    ]
                                )->first(['id', 'purchase_unit_id', 'quantity']);

                                if ($purchased_goods) {

                                    $units = Unit::where('id', $purchased_goods->purchase_unit_id)->first();
                                    $total_purchased = $purchased_goods->quantity;


                                    if ($units && $units->id != $product->unit_id) {
                                        $total_purchased = $purchased_goods->quantity * $units->operator_value;
                                    }
                                }


                                $increment++;
                            }


                            // find the purchase id of product
                            $updatedPurchasedDetail = PurchaseDetail::where(
                                [
                                    'product_id' => $value['product_id'],
                                    'is_expiry_date_set' => true
                                ]
                            )->first(['id', 'purchase_unit_id', 'quantity']);




                            $sold_products[] =

                                // $this->get_sales_purchase_expiry($updatedPurchasedDetail->id,$value['product_id'], $remaining_quantities, $value['sale_unit_id']);
                                $this->get_sales_purchase_expiry($updatedPurchasedDetail->id, $value['product_id'], $remaining_quantities, $product->unit_id);


                            if ($exact_total_purchased == ($total_sold_quanities + $total_sale_qty)) {

                                $previous_purchase_detail_expiry_date = PurchaseDetail::where('product_id', $value['product_id'])
                                    ->where('is_expiry_date_set', true)
                                    // ->where('id', $purchased_goods->id)
                                    ->first();



                                if ($previous_purchase_detail_expiry_date) {


                                    $previous_purchase_detail_expiry_date->is_expiry_date_set = false;
                                    $previous_purchase_detail_expiry_date->save(); // Use save() to update the record

                                }

                                ExpiryProduct::where('purchase_details_id', $purchased_goods->id)->update(['is_expired' => true]);
                                $this->manipulate_data($value['product_id']);
                            }
                        }
                    } elseif ($exact_total_purchased == $total_sold_quanities) {
                        $updatedId = $this->manipulate_data($value, $purchased_goods->id,  $product->id);

                        // code here .........

                        // $orderDetails[] = $this->get_order_details($request, $value, $order->id,$total_sale_qty, $updatedId );
                        // $sold_products[] = $this->get_sales_purchase_expiry($updatedId, $value['product_id'], $total_sale_qty, $value['sale_unit_id']);
                        $sold_products[] = $this->get_sales_purchase_expiry($updatedId, $value['product_id'], $total_sale_qty, $product->unit_id);
                    }
                }
                // else {
                $orderDetails = [
                    'date' => Carbon::now(),
                    'sale_id' => $order->id,
                    'sale_unit_id' =>  $value['sale_unit_id'],
                    'quantity' => $value['quantity'],
                    'price' => $value['Net_price'],
                    'TaxNet' => $value['tax_percent'],
                    'tax_method' => $value['tax_method'],
                    'discount' => $value['discount'],
                    'discount_method' => $value['discount_Method'],
                    'product_id' => $value['product_id'],
                    'product_variant_id' => $value['product_variant_id'],
                    'total' => $value['subtotal'],
                    'imei_number' => $value['imei_number'],
                    'purchase_details_id' => null,
                    'currency_id' => $value['currency_id'],
                ];

                $order_sales_id = SaleDetail::insertGetId($orderDetails);


                if (Product::where(
                    [
                        'id' => $value['product_id'],
                        'is_expire_date' => true,
                    ]
                )->exists()) {

                    $sold_products = array_map(function ($sold) use ($order_sales_id, $value) {
                        if ($sold['product_id'] == $value['product_id']) {
                            $sold['sale_detail_id'] = $order_sales_id;
                        }
                        return $sold;
                    }, $sold_products);
                }
                // dd($sold_products);

                // dd($order_sales_id,$orderDetails, $sold_products);
                // $sold_products, $sold_products[],
                // }



                //====================================================================================================================


                if ($value['product_variant_id'] !== null) {
                    $product_warehouse = product_warehouse::where('warehouse_id', $order->warehouse_id)
                        ->where('product_id', $value['product_id'])->where('product_variant_id', $value['product_variant_id'])
                        ->first();

                    if ($unit && $product_warehouse) {
                        if ($unit->operator == '/') {
                            $product_warehouse->qte -= $value['quantity'] / $unit->operator_value;
                        } else {
                            $product_warehouse->qte -= $value['quantity'] * $unit->operator_value;
                        }
                        $product_warehouse->save();
                    }
                } else {

                    $product_warehouse = product_warehouse::where('warehouse_id', $order->warehouse_id)
                        ->where('product_id', $value['product_id'])
                        ->first();
                    if ($unit && $product_warehouse) {
                        if ($unit->operator == '/') {
                            $product_warehouse->qte -= $value['quantity'] / $unit->operator_value;
                        } else {
                            $product_warehouse->qte -= $value['quantity'] * $unit->operator_value;
                        }
                        $product_warehouse->save();
                    }
                }
            }

            // SaleDetail::insert($orderDetails);
            if (Product::where(
                [
                    'id' => $value['product_id'],
                    'is_expire_date' => true,
                ]
            )->exists()) {

                sales_purchase_expiryDate::insert($sold_products);
            }


            $sale = Sale::findOrFail($order->id);
            // Check If User Has Permission view All Records
            if (!$view_records) {
                // Check If User->id === sale->id
                $this->authorizeForUser($request->user('api'), 'check_record', $sale);
            }

            try {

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

                            $PaymentCard['customer_stripe_id'] = $customer->id;
                        } else {
                            $customer_id = $PaymentWithCreditCard->customer_stripe_id;
                            $charge = \Stripe\Charge::create([
                                'amount' => $request['amount'] * 100,
                                'currency' => 'usd',
                                'customer' => $customer_id,
                            ]);
                            $PaymentCard['customer_stripe_id'] = $customer_id;
                        }

                        $PaymentSale = new PaymentSale();
                        $PaymentSale->sale_id = $order->id;
                        $PaymentSale->Ref = app('App\Http\Controllers\PaymentSalesController')->getNumberOrder();
                        $PaymentSale->date = Carbon::now();
                        $PaymentSale->Reglement = $request->payment['Reglement'];
                        $PaymentSale->montant = $request['amount'];
                        $PaymentSale->change = $request['change'];
                        $PaymentSale->notes = $request->payment['notes'];
                        $PaymentSale->currency_id = $sale->currency_id;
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


                        $incrementedMoneyAccount =
                            CurrencyService::incrementMoneyAccount(
                                $request['amount'],
                                $order->currency_id,
                                $request->moneyAccount['currency_id'],
                                $request->moneyAccount['id']
                            );

                        PaymentSale::create([
                            'sale_id' => $order->id,
                            'Ref' => app('App\Http\Controllers\PaymentSalesController')->getNumberOrder(),
                            'date' => Carbon::now(),
                            'Reglement' => $request->payment['Reglement'],
                            'montant' => $request['amount'],
                            'change' => $request['change'],
                            'notes' => $request->payment['notes'],
                            'currency_id' => $sale->currency_id,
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

            return $order->id;
        }, 10);

        return response()->json(['success' => true, 'id' => $item]);
    }


    //------------ Get Products--------------\\

    public function GetProductsByParametre(request $request)
    {
        $this->authorizeForUser($request->user('api'), 'Sales_pos', Sale::class);
        // How many items do you want to display.
        $perPage = 8;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = array();

        $product_warehouse_data = product_warehouse::where('warehouse_id', $request->warehouse_id)
            ->with('product', 'product.unitSale')
            ->where('deleted_at', '=', null)
            ->where(function ($query) use ($request) {
                return $query->whereHas('product', function ($q) use ($request) {
                    $q->where('not_selling', '=', 0);
                })
                    // ->where(function ($query) use ($request) {
                    //     if ($request->stock == '1') {
                    //         return $query->where('qte', '>', 0);
                    //     }
                    // });
                    ->where(function ($query) use ($request) {
                        if ($request->stock == '1') {
                            // return $query->where('qte', '>', 0);
                            //!added by haroon
                            return $query;
                        }
                    });
            })

            // Filter
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('category_id'), function ($query) use ($request) {
                    return $query->whereHas('product', function ($q) use ($request) {
                        $q->where('category_id', '=', $request->category_id);
                    });
                });
            })
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('brand_id'), function ($query) use ($request) {
                    return $query->whereHas('product', function ($q) use ($request) {
                        $q->where('brand_id', '=', $request->brand_id);
                    });
                });
            });

        $totalRows = $product_warehouse_data->count();

        $product_warehouse_data = $product_warehouse_data
            ->offset($offSet)
            ->limit(8)
            ->get();

        foreach ($product_warehouse_data as $product_warehouse) {
            if ($product_warehouse->product_variant_id) {
                $productsVariants = ProductVariant::where('product_id', $product_warehouse->product_id)
                    ->where('id', $product_warehouse->product_variant_id)
                    ->where('deleted_at', null)
                    ->first();

                $item['product_variant_id'] = $product_warehouse->product_variant_id;
                $item['Variant'] = $productsVariants->name;
                $item['code'] = $productsVariants->name . '-' . $product_warehouse['product']->code;
            } else if ($product_warehouse->product_variant_id === null) {
                $item['product_variant_id'] = null;
                $item['Variant'] = null;
                $item['code'] = $product_warehouse['product']->code;
            }
            $item['id'] = $product_warehouse->product_id;
            $item['barcode'] = $product_warehouse['product']->code;
            $item['name'] = $product_warehouse['product']->name;
            $firstimage = explode(',', $product_warehouse['product']->image);
            $item['image'] = $firstimage[0];

            if ($product_warehouse['product']['unitSale']->operator == '/') {
                $item['qte_sale'] = $product_warehouse->qte * $product_warehouse['product']['unitSale']->operator_value;

                $price = CurrencyService::getCurrency($product_warehouse['product']->price, $product_warehouse['product']->currency_id) / $product_warehouse['product']['unitSale']->operator_value;
            } else {
                $item['qte_sale'] = $product_warehouse->qte / $product_warehouse['product']['unitSale']->operator_value;
                $price = CurrencyService::getCurrency($product_warehouse['product']->price,  $product_warehouse['product']->currency_id) * $product_warehouse['product']['unitSale']->operator_value;
            }

            $item['unitSale'] = $product_warehouse['product']['unitSale']->ShortName;
            $item['qte'] = $product_warehouse->qte;

            $item['currency'] = CurrencyService::getStoredCurrency($product_warehouse['product']->currency_id);

            if ($product_warehouse['product']->TaxNet !== 0.0) {

                //Exclusive
                if ($product_warehouse['product']->tax_method == '1') {
                    $tax_price = $price * CurrencyService::getCurrency($product_warehouse['product']->TaxNet / 100, $product_warehouse['product']->currency_id);

                    $item['Net_price'] = $price + $tax_price;

                    // Inxclusive
                } else {
                    $item['Net_price'] = $price;
                }
            } else {
                $item['Net_price'] = $price;
            }

            $data[] = $item;
        }

        return response()->json([
            'products' => $data,
            'totalRows' => $totalRows,
        ]);
    }

    //--------------------- Get Element POS ------------------------\\

    public function GetELementPos(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'Sales_pos', Sale::class);
        $clients = Client::where('deleted_at', '=', null)->get(['id', 'name']);
        $settings = Setting::where('deleted_at', '=', null)->first();

        //get warehouses assigned to user
        $user_auth = auth()->user();
        if ($user_auth->is_all_warehouses) {
            $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);

            if ($settings->warehouse_id) {
                if (Warehouse::where('id', $settings->warehouse_id)->where('deleted_at', '=', null)->first()) {
                    $defaultWarehouse = $settings->warehouse_id;
                } else {
                    $defaultWarehouse = '';
                }
            } else {
                $defaultWarehouse = '';
            }
        } else {
            $warehouses_id = UserWarehouse::where('user_id', $user_auth->id)->pluck('warehouse_id')->toArray();
            if (empty($warehouses_id)) {
                $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
                $warehouses_id = $warehouses->pluck('id')->toArray();
            } else {
                $warehouses = Warehouse::where('deleted_at', '=', null)->whereIn('id', $warehouses_id)->get(['id', 'name']);
            }

            if ($settings->warehouse_id) {
                if (Warehouse::where('id', $settings->warehouse_id)->whereIn('id', $warehouses_id)->where('deleted_at', '=', null)->first()) {
                    $defaultWarehouse = $settings->warehouse_id;
                } else {
                    $defaultWarehouse = '';
                }
            } else {
                $defaultWarehouse = '';
            }
        }





        if ($settings->client_id) {
            if (Client::where('id', $settings->client_id)->where('deleted_at', '=', null)->first()) {
                $defaultClient = $settings->client_id;
            } else {
                $defaultClient = '';
            }
        } else {
            $defaultClient = '';
        }
        $categories = Category::where('deleted_at', '=', null)->get(['id', 'name']);
        $brands = Brand::where('deleted_at', '=', null)->get();
        $stripe_key = config('app.STRIPE_KEY');

        $system_bill = SystemBill::all();

        // $moneyAccounts = DB::table('money_accounts')
        // ->where('money_accounts.amount','>' , 0)
        //     ->whereNull('money_accounts.deleted_at')
        //     ->leftJoin('currencies', 'money_accounts.currency_id', '=', 'currencies.id') // Assuming 'currencies' is the table for the 'currency' relationship
        //     ->select('money_accounts.id', 'money_accounts.amount','currencies.rate', 'money_accounts.currency_id', DB::raw('CONCAT(money_accounts.name," (", currencies.code, ")") as name'))
        //     ->get();
        if($user_auth->is_all_moneyAccounts){
            $moneyAccounts = DB::table('money_accounts')
            ->whereNull('money_accounts.deleted_at')
                ->select('money_accounts.id', 'currencies.code' , 'currencies.rate' , 'money_accounts.amount', 'money_accounts.currency_id', DB::raw('CONCAT(money_accounts.name," (", currencies.code, ")") as name'))
                ->leftJoin('currencies', 'money_accounts.currency_id', '=', 'currencies.id') // Assuming 'currencies' is the table for the 'currency' relationship
                ->get();
    

        }
        else{

            $moneyAccount_id = DB::table('money_account_user')->where('user_id', $user_auth->id)->pluck('money_account_id')->toArray();


            $moneyAccountsQuery = DB::table('money_accounts')
            ->whereNull('money_accounts.deleted_at');

            if (!empty($moneyAccount_id)) {
                $moneyAccountsQuery->whereIn('money_accounts.id',$moneyAccount_id);
            }

            $moneyAccounts = $moneyAccountsQuery
                ->select('money_accounts.id', 'currencies.code' , 'currencies.rate' , 'money_accounts.amount', 'money_accounts.currency_id', DB::raw('CONCAT(money_accounts.name," (", currencies.code, ")") as name'))
                ->leftJoin('currencies', 'money_accounts.currency_id', '=', 'currencies.id') // Assuming 'currencies' is the table for the 'currency' relationship
                ->get();

        }


        return response()->json([
            'stripe_key' => $stripe_key,
            'brands' => $brands,
            'defaultWarehouse' => $defaultWarehouse,
            'defaultClient' => $defaultClient,
            'clients' => $clients,
            'warehouses' => $warehouses,
            'Warehouses' => $warehouses,
            'categories' => $categories,
            'systemBill' => $system_bill->count() > 0 ? $system_bill[0] : 0,
            'currency_id' => Currency::where('default_currency', true)->first()->id,
            'moneyAccounts' => $moneyAccounts,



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

        $new_purchase_details = DB::table('purchase_details')
            ->join('expiry_products', 'expiry_products.purchase_details_id', '=', 'purchase_details.id')
            ->where('purchase_details.is_expiry_date_set', false)
            ->where('purchase_details.product_id', $productId)
            ->select('purchase_details.id as purchase_id')
            ->first();
            // Use first() to retrieve the first matching record
            // ->where('expiry_products.is_expired', false)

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
