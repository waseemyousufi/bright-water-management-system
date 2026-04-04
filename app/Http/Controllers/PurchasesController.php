<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use App\Mail\PurchaseMail;
use App\Models\PaymentPurchase;
use App\Models\Product;
use App\Models\Unit;
use App\Models\ProductVariant;
use App\Models\product_warehouse;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnDetails;
use App\Models\Provider;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Warehouse;
use App\Models\User;
use App\Models\UserWarehouse;
use App\utils\helpers;
use Carbon\Carbon;
use Twilio\Rest\Client as Client_Twilio;
use \Nwidart\Modules\Facades\Module;
use App\Models\sms_gateway;
use DB;
use PDF;
use ArPHP\I18N\Arabic;
use App\Services\CurrencyService;
use App\Services\ProductService;
use Illuminate\Support\Facades\Log;
use App\Models\expiryProduct;
use App\Models\sales_purchase_expiryDate;
use App\Models\Currency;
use App\Models\MoneyAccount;
use Mpdf\Mpdf;



class PurchasesController extends BaseController
{

    //------------- Show ALL Purchases ----------\\

    public function index(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'view', Purchase::class);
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
        );
        $columns = array(
            0 => 'Ref',
            1 => 'statut',
            2 => 'provider_id',
            3 => 'payment_statut',
            4 => 'warehouse_id',
            5 => 'date',
        );
        $data = array();
        $total = 0;

        // Check If User Has Permission View  All Records
        $Purchases = Purchase::with('facture', 'provider', 'warehouse', 'details.product')
            ->where('deleted_at', '=', null)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            });

        //Multiple Filter
        $Filtred = $helpers->filter($Purchases, $columns, $param, $request)

            // Search With Multiple Param

            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('statut', 'LIKE', "%{$request->search}%")
                        ->orWhere('GrandTotal', $request->search)
                        ->orWhere('payment_statut', 'like', "$request->search")
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('provider', function ($q) use ($request) {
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
        $Purchases = $Filtred->offset($offSet)
            ->limit($perPage)
            ->orderBy($order, $dir)
            ->get();

        foreach ($Purchases as $Purchase) {
            $productNames = $Purchase->details
                ->map(function ($detail) {
                    return optional($detail->product)->name;
                })
                ->filter()
                ->unique()
                ->values()
                ->toArray();
            $totalQuantity = (float) $Purchase->details->sum('quantity');

            $item['id'] = $Purchase->id;
            $item['date'] = $Purchase->date;
            $item['Ref'] = $Purchase->Ref;
            $item['name'] = count($productNames) ? implode(', ', $productNames) : '---';
            $item['quantity'] = number_format($totalQuantity, 2, '.', '');
            $item['warehouse_name'] = $Purchase['warehouse']->name;
            $item['discount'] = $Purchase->discount;
            $item['shipping'] = $Purchase->shipping;
            $item['statut'] = $Purchase->statut;
            $item['provider_id'] = $Purchase['provider']->id;
            $item['provider_name'] = $Purchase['provider']->name;
            $item['provider_email'] = $Purchase['provider']->email;
            // $item['currency'] =  CurrencyService::getStoredCurrency($Purchase->currency_id);
            $item['provider_tele'] = $Purchase['provider']->phone;
            $item['provider_code'] = $Purchase['provider']->code;
            $item['provider_adr'] = $Purchase['provider']->adresse;

            $item['GrandTotal'] = number_format($Purchase->GrandTotal, 2, '.', '')   . ' ' . CurrencyService::getStoredCurrency($Purchase->currency_id);
            $item['paid_amount'] = number_format($Purchase->paid_amount, 2, '.', '')  . ' ' . CurrencyService::getStoredCurrency($Purchase->currency_id);
            $item['only_GrandTotal'] = number_format($Purchase->GrandTotal, 2, '.', '');
            $item['only_paid_amount'] = number_format($Purchase->paid_amount, 2, '.', '');
            $item['only_due'] = number_format($Purchase->GrandTotal - $Purchase->paid_amount, 2, '.', '');
            $item['due'] = (number_format($Purchase->GrandTotal - $Purchase->paid_amount, 2, '.', '')) . ' ' . CurrencyService::getStoredCurrency($Purchase->currency_id);
            $item['currency'] =CurrencyService::getStoredCurrency($Purchase->currency_id);
            $item['currency_id'] = $Purchase->currency_id;
            $item['payment_status'] = $Purchase->payment_statut;

            if (PurchaseReturn::where('purchase_id', $Purchase['id'])->where('deleted_at', '=', null)->exists()) {
                $PurchaseReturn = PurchaseReturn::where('purchase_id', $Purchase['id'])->where('deleted_at', '=', null)->first();
                $item['purchasereturn_id'] = $PurchaseReturn->id;
                $item['purchase_has_return'] = 'yes';
            } else {
                $item['purchase_has_return'] = 'no';
            }

            $data[] = $item;
        }

        $suppliers = provider::where('deleted_at', '=', null)->get(['id', 'name']);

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
            ->where('money_accounts.amount','>' , 0)
            ->whereNull('money_accounts.deleted_at')
                ->select('money_accounts.id', 'currencies.code' , 'currencies.rate' , 'money_accounts.amount', 'money_accounts.currency_id', DB::raw('CONCAT(money_accounts.name," (", currencies.code, ")") as name'))
                ->leftJoin('currencies', 'money_accounts.currency_id', '=', 'currencies.id') // Assuming 'currencies' is the table for the 'currency' relationship
                ->get();
    

        }
        else{

            $moneyAccount_id = DB::table('money_account_user')->where('user_id', $user_auth->id)->pluck('money_account_id')->toArray();


            $moneyAccounts = DB::table('money_accounts')
            ->where('money_accounts.amount','>' , 0)
            ->whereIn('money_accounts.id',$moneyAccount_id)
            ->whereNull('money_accounts.deleted_at')
                ->select('money_accounts.id', 'currencies.code' , 'currencies.rate' , 'money_accounts.amount', 'money_accounts.currency_id', DB::raw('CONCAT(money_accounts.name," (", currencies.code, ")") as name'))
                ->leftJoin('currencies', 'money_accounts.currency_id', '=', 'currencies.id') // Assuming 'currencies' is the table for the 'currency' relationship
                ->get();

        }



      



        return response()->json([
            'totalRows' => $totalRows,
            'purchases' => $data,
            'suppliers' => $suppliers,
            'warehouses' => $warehouses,
            'moneyAccounts'=>$moneyAccounts,
            'baseCurrency'=>Currency::where('base_currency','=', true)->first()->toArray(),

        ]);
    }

    //------ Store new Purchase -------------\\

    public function store(Request $request)
    {

        // dd($request->all());

        $this->authorizeForUser($request->user('api'), 'create', Purchase::class);

        request()->validate([
            'supplier_id' => 'required',
            'warehouse_id' => 'required',
        ]);

        \DB::transaction(function () use ($request) {
            $order = new Purchase;
            // dd($request->all());
            $order->date = $request->date;
            $order->Ref = $this->getNumberOrder();
            $order->provider_id = $request->supplier_id;
            $order->GrandTotal = $request->GrandTotal;
            $order->warehouse_id = $request->warehouse_id;
            $order->tax_rate = $request->tax_rate;
            $order->TaxNet = $request->TaxNet;
            // $order->currency_id = CurrencyService::getCurrentCurrency();
            $order->currency_id = $request->generalCurrencyId;
            $order->custom_bill_number = $request->customeBillNumber;
            $order->discount = $request->discount;
            $order->shipping = $request->shipping;
            $order->statut = $request->statut;
            $order->payment_statut = 'unpaid';
            $order->rate= Currency::find($request->generalCurrencyId)->rate;
            $order->notes = $request->notes;
            $order->user_id = Auth::user()->id;
            $order->save();

            $data = $request['details'];
            $ProductExpiryDate = [];
            $increment = 0;

            foreach ($data as $key => $value) {



               


                $unit = Unit::where('id', $value['purchase_unit_id'])->first();




                if ($value['check_expiry_date'] == 1) {
                    $isExpiryDateSet = PurchaseDetail::where([
                        'product_id' => $value['product_id'],
                        'is_expiry_date_set' => true,
                    ])->count() > 0 ? false : true;
                } else {
                    $isExpiryDateSet = false;
                }

                $orderDetails = [
                    'purchase_id' => $order->id,
                    'quantity' => $value['quantity'],
                    'cost' => $value['Net_cost'],
                    'purchase_unit_id' => $value['purchase_unit_id'],
                    'TaxNet' => $value['tax_percent'],
                    'tax_method' => $value['tax_method'],
                    'discount' => $value['DiscountNet'],
                    'discount_method' => $value['discount_Method'],
                    // 'expire_date' => $value['expiry_date'] ?? null,
                    'product_id' => $value['product_id'],
                    'product_variant_id' => $value['product_variant_id'],
                    'total' => $value['subtotal'],
                    'is_expiry_date_set' => $isExpiryDateSet,
                    'imei_number' => $value['imei_number'],

                    'created_at' => Carbon::now(),
                    'currency_id'=>$value['currency_id'],
                ];

                $orderDetails['net_cost_in_base_currency'] = CurrencyService::convertFromOneCurrencyToAnotherCurrency($value['Net_cost'],$value['currency_id'], Currency::where('base_currency','=', true)->first()->id);

                if ($order->statut == "received") {
                    if ($value['product_variant_id'] !== null) {
                        $product_warehouse = product_warehouse::where('deleted_at', '=', null)
                            ->where('warehouse_id', $order->warehouse_id)
                            ->where('product_id', $value['product_id'])
                            ->where('product_variant_id', $value['product_variant_id'])
                            ->first();

                        if ($unit && $product_warehouse) {
                            if ($unit->operator == '/') {
                                $product_warehouse->qte += $value['quantity'] / $unit->operator_value;
                            } else {
                                $product_warehouse->qte += $value['quantity'] * $unit->operator_value;
                            }

                            $product_warehouse->save();
                        }
                    } else {


                        $product_warehouse = product_warehouse::where('deleted_at', '=', null)
                            ->where('warehouse_id', $order->warehouse_id)
                            ->where('product_id', $value['product_id'])
                            ->first();

                        if ($unit && $product_warehouse) {
                            if ($unit->operator == '/') {
                                $product_warehouse->qte += $value['quantity'] / $unit->operator_value;
                            } else {
                                $product_warehouse->qte += $value['quantity'] * $unit->operator_value;
                            }
                            $product_warehouse->save();
                        }
                    }
                }
                $id = PurchaseDetail::insertGetId($orderDetails);

                $productToUpdate = Product::where('id', $value['product_id'])->first();

                if ($productToUpdate && $productToUpdate->is_expire_date && is_null($productToUpdate->expiry_date)  && is_null($productToUpdate->expiry_date_type)) {
                    try {
                        $productToUpdate->expiry_date = $value['ProductExpiryDate'] ?? $productToUpdate->expiry_date;
                        $productToUpdate->expiry_date_type = $value['currentLocale'] ?? $productToUpdate->expiry_date_type;
                        $productToUpdate->save();
                    } catch (\Exception $e) {
                        // Log or print the error for debugging
                        Log::error($e->getMessage());
                    }
                }


                if ($value['check_expiry_date'] == 1) {

                    $ProductExpiryDate[] = [
                        'purchase_details_id' => $id,
                        'product_id' => $value['product_id'],
                        'expiry_date' => $value['ProductExpiryDate'],
                        'expiry_date_type' => $value['currentLocale']
                    ];
                    $increment++;
                }


                $productAvgCost = ProductService::averageCost($value['product_id']);

                // dd($productAvgCost);
    
                  $productForAvg = Product::find($value['product_id']);
    
                  $productForAvg->averageCost = $productAvgCost;
                
                  $productForAvg->save();
                  
            }

            if ($increment > 0) {

                expiryProduct::insert($ProductExpiryDate);
            }




            //    Log::info($ids);
        }, 10);

        return response()->json(['success' => true, 'message' => 'Purchase Created !!']);
    }

    //--------- Update Purchase  -------------\\

    public function update(Request $request, $id)
    {

        // dd($request->all());
        // dd($request->all(),$request->generalCurrencyId);

        $this->authorizeForUser($request->user('api'), 'update', Purchase::class);

        request()->validate([
            'warehouse_id' => 'required',
            'supplier_id' => 'required',
        ]);

        \DB::transaction(function () use ($request, $id) {
            $role = Auth::user()->roles()->first();
            $view_records = Role::findOrFail($role->id)->inRole('record_view');
            $current_Purchase = Purchase::findOrFail($id);

            if (PurchaseReturn::where('purchase_id', $id)->where('deleted_at', '=', null)->exists()) {
                return response()->json(['success' => false, 'Return exist for the Transaction' => false], 403);
            } else {

                // Check If User Has Permission view All Records
                if (!$view_records) {
                    // Check If User->id === Purchase->id
                    $this->authorizeForUser($request->user('api'), 'check_record', $current_Purchase);
                }

                $old_purchase_details = PurchaseDetail::where('purchase_id', $id)->get();
                $new_purchase_details = $request['details'];
                $length = sizeof($new_purchase_details);

                // Get Ids for new Details
                $new_products_id = [];
                foreach ($new_purchase_details as $new_detail) {
                    $new_products_id[] = $new_detail['id'];
                }

                // Init Data with old Parametre
                $old_products_id = [];
                foreach ($old_purchase_details as $key => $value) {
                    $old_products_id[] = $value->id;

                    //check if detail has purchase_unit_id Or Null
                    if ($value['purchase_unit_id'] !== null) {
                        $unit = Unit::where('id', $value['purchase_unit_id'])->first();
                    } else {
                        $product_unit_purchase_id = Product::with('unitPurchase')
                            ->where('id', $value['product_id'])
                            ->first();
                        $unit = Unit::where('id', $product_unit_purchase_id['unitPurchase']->id)->first();
                    }

                    if ($value['purchase_unit_id'] !== null) {
                        if ($current_Purchase->statut == "received") {

                            if ($value['product_variant_id'] !== null) {
                                $product_warehouse = product_warehouse::where('deleted_at', '=', null)
                                    ->where('warehouse_id', $current_Purchase->warehouse_id)
                                    ->where('product_id', $value['product_id'])
                                    ->where('product_variant_id', $value['product_variant_id'])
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
                                $product_warehouse = product_warehouse::where('deleted_at', '=', null)
                                    ->where('warehouse_id', $current_Purchase->warehouse_id)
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

                        // Delete Detail
                        if (!in_array($old_products_id[$key], $new_products_id)) {
                            $PurchaseDetail = PurchaseDetail::findOrFail($value->id);
                            $PurchaseDetail->delete();
                        }
                    }
                }

                // Update Data with New request
                foreach ($new_purchase_details as $key => $prod_detail) {

 
                    if ($prod_detail['no_unit'] !== 0) {
                        $unit_prod = Unit::where('id', $prod_detail['purchase_unit_id'])->first();

                        if ($request['statut'] == "received") {

                            if ($prod_detail['product_variant_id'] !== null) {
                                $product_warehouse = product_warehouse::where('deleted_at', '=', null)
                                    ->where('warehouse_id', $request->warehouse_id)
                                    ->where('product_id', $prod_detail['product_id'])
                                    ->where('product_variant_id', $prod_detail['product_variant_id'])
                                    ->first();

                                if ($unit_prod && $product_warehouse) {
                                    if ($unit_prod->operator == '/') {
                                        $product_warehouse->qte += $prod_detail['quantity'] / $unit_prod->operator_value;
                                    } else {
                                        $product_warehouse->qte += $prod_detail['quantity'] * $unit_prod->operator_value;
                                    }

                                    $product_warehouse->save();
                                }
                            } else {
                                $product_warehouse = product_warehouse::where('deleted_at', '=', null)
                                    ->where('warehouse_id', $request->warehouse_id)
                                    ->where('product_id', $prod_detail['product_id'])
                                    ->first();

                                if ($unit_prod && $product_warehouse) {
                                    if ($unit_prod->operator == '/') {
                                        $product_warehouse->qte += $prod_detail['quantity'] / $unit_prod->operator_value;
                                    } else {
                                        $product_warehouse->qte += $prod_detail['quantity'] * $unit_prod->operator_value;
                                    }

                                    $product_warehouse->save();
                                }
                            }
                        }

                        $orderDetails['purchase_id'] = $id;
                        $orderDetails['cost'] = $prod_detail['Net_cost'];
                        $orderDetails['purchase_unit_id'] = $prod_detail['purchase_unit_id'];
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
                        $orderDetails['net_cost_in_base_currency'] = CurrencyService::convertFromOneCurrencyToAnotherCurrency($prod_detail['Net_cost'],$prod_detail['currency_id'], Currency::where('base_currency','=', true)->first()->id);


                        info($prod_detail['currency_id']);
                        // dd($prod_detail,  $prod_detail['currency_id'] ,$orderDetails['net_cost_in_base_currency']);
                        
                        if (!in_array($prod_detail['id'], $old_products_id)) {
                            PurchaseDetail::Create($orderDetails);
                            // dd('ok' ,$orderDetails);
                            info('ok');
                        } else {
                            // dd('no' , $orderDetails);
                            PurchaseDetail::where('id', $prod_detail['id'])->update($orderDetails);

                        }


                        if(Product::where(['id'=> $prod_detail['product_id'], 'is_expire_date'=> true])->exists()){

                            if ($prod_detail['check_expiry_date'] == 1) {
                                if (isset($prod_detail['is_date_changed'])) {

                                    $expiry_product_update =  ExpiryProduct::where([
                                        'purchase_details_id' => $prod_detail['id'],
                                        'product_id' => $prod_detail['product_id']
                                    ])->first();

                                    $expiry_product_update->expiry_date = $prod_detail['changeExpiry'];

                                    $expiry_product_update->save();

                                    if (PurchaseDetail::where('id', $prod_detail['id'])->first()->is_expiry_date_set) {

                                        $update_product = Product::where('id', $prod_detail['product_id'])->first();
                                        $update_product->expiry_date = $prod_detail['changeExpiry'];

                                        $update_product->save();
                                    }
                                }
                            }
                        }


                    }
                }

                $due = $request['GrandTotal'] - $current_Purchase->paid_amount;
                if ($due === 0.0 || $due < 0.0) {
                    $payment_statut = 'paid';
                } else if ($due != $request['GrandTotal']) {
                    $payment_statut = 'partial';
                } else if ($due == $request['GrandTotal']) {
                    $payment_statut = 'unpaid';
                }



                $current_Purchase->update([
                    'date' => $request['date'],
                    'provider_id' => $request['supplier_id'],
                    'warehouse_id' => $request['warehouse_id'],
                    'notes' => $request['notes'],
                    'tax_rate' => $request['tax_rate'],
                    'TaxNet' => $request['TaxNet'],
                    'discount' => $request['discount'],
                    'shipping' => $request['shipping'],
                    'statut' => $request['statut'],
                    'GrandTotal' => $request['GrandTotal'],
                    'payment_statut' => $payment_statut,
                    'currency_id'=> $request->generalCurrencyId,
                    'rate'=> Currency::find($request->generalCurrencyId)->rate,
                ]);
            }
        }, 10);

        return response()->json(['success' => true, 'message' => 'Purchase Updated !!']);
    }

    //------ Delete Purchase -------------\\

    public function destroy(Request $request, $id)
    {

        $this->authorizeForUser($request->user('api'), 'delete', Purchase::class);

        \DB::transaction(function () use ($id, $request) {

            $role = Auth::user()->roles()->first();
            $view_records = Role::findOrFail($role->id)->inRole('record_view');
            $current_Purchase = Purchase::findOrFail($id);
            $old_purchase_details = PurchaseDetail::where('purchase_id', $id)->get();

            if (PurchaseReturn::where('purchase_id', $id)->where('deleted_at', '=', null)->exists()) {
                return response()->json(['success' => false, 'Return exist for the Transaction' => false], 403);
            } else {

                // Check If User Has Permission view All Records
                if (!$view_records) {
                    // Check If User->id === current_Purchase->id
                    $this->authorizeForUser($request->user('api'), 'check_record', $current_Purchase);
                }

                foreach ($old_purchase_details as $key => $value) {


                    //check if detail has purchase_unit_id Or Null
                    if ($value['purchase_unit_id'] !== null) {
                        $unit = Unit::where('id', $value['purchase_unit_id'])->first();
                    } else {
                        $product_unit_purchase_id = Product::with('unitPurchase')
                            ->where('id', $value['product_id'])
                            ->first();
                        $unit = Unit::where('id', $product_unit_purchase_id['unitPurchase']->id)->first();
                    }

                    if ($current_Purchase->statut == "received") {

                        if ($value['product_variant_id'] !== null) {
                            $product_warehouse = product_warehouse::where('deleted_at', '=', null)
                                ->where('warehouse_id', $current_Purchase->warehouse_id)
                                ->where('product_id', $value['product_id'])
                                ->where('product_variant_id', $value['product_variant_id'])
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
                            $product_warehouse = product_warehouse::where('deleted_at', '=', null)
                                ->where('warehouse_id', $current_Purchase->warehouse_id)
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


                    if(Product::where(['id'=>$value['product_id'], 'is_expire_date'=>true])->exists()){

                        ExpiryProduct::where('purchase_details_id', $value['id'])
                            ->when(

                                ExpiryProduct::where('purchase_details_id', $value['id'])->exists(),
                                function ($query) {
                                    $query->delete();
                                }

                            );

                        // Delete from sales_purchase_expiryDate table
                        sales_purchase_expiryDate::where('purchase_detail_id', $value['id'])
                            ->when(

                                sales_purchase_expiryDate::where('purchase_detail_id', $value['id'])->exists(),
                                function ($query) {
                                    $query->delete();
                                }

                            );

                        if ($value['is_expiry_date_set']) {


                            Product::where('id', $value['product_id'])->update(['expiry_date' => null, 'expiry_date_type' => null]);

                            $new_purchase_details = DB::table('purchase_details')
                                ->join('expiry_products', 'expiry_products.purchase_details_id', '=', 'purchase_details.id')
                                ->where('purchase_details.is_expiry_date_set', false)
                                ->where('expiry_products.is_expired', false)
                                ->where('purchase_details.product_id', $value['product_id'])
                                ->select('purchase_details.id as purchase_id')
                                ->first();
                            // Use first() to retrieve the first matching record

                            if ($new_purchase_details) {


                                $updatedId = PurchaseDetail::find($new_purchase_details->purchase_id);
                                if ($updatedId) {
                                    $updatedId->is_expiry_date_set = true;
                                    $updatedId->save();
                                }
                            }
                        }
                    }

                    // Delete from ExpiryProduct table
                }

                $current_Purchase->details()->delete();
                
                $money_accounts_acounts_to_increment = PaymentPurchase::where('purchase_id', $current_Purchase->id)
                ->groupBy('money_account_id')
                ->select('money_account_id','currency_id', \DB::raw('SUM(montant) as total_amount'))
                ->get();
                
                foreach ($money_accounts_acounts_to_increment as $amount_increment){

                    MoneyAccount::find($amount_increment->money_account_id)->increment('amount',$amount_increment->total_amount);
                    // $amount_to_increment  = CurrencyService::convertFromOneCurrencyToAnotherCurrency($current_Purchase->paid_amount, $current_Purchase->currency_id );
                }
            
                $current_Purchase->update([
                    'deleted_at' => Carbon::now(),
                ]);
                

                PaymentPurchase::where('purchase_id', $id)->update([
                    'deleted_at' => Carbon::now(),
                ]);
            }
        }, 10);

        return response()->json(['success' => true, 'message' => 'Purchase Deleted !!']);
    }

    //-------------- Delete by selection  ---------------\\

    public function delete_by_selection(Request $request)
    {

        $this->authorizeForUser($request->user('api'), 'delete', Purchase::class);

        \DB::transaction(function () use ($request) {
            $role = Auth::user()->roles()->first();
            $view_records = Role::findOrFail($role->id)->inRole('record_view');
            $selectedIds = $request->selectedIds;

            foreach ($selectedIds as $purchase_id) {

                if (PurchaseReturn::where('purchase_id', $purchase_id)->where('deleted_at', '=', null)->exists()) {
                    return response()->json(['success' => false, 'Return exist for the Transaction' => false], 403);
                } else {

                    $current_Purchase = Purchase::findOrFail($purchase_id);
                    $old_purchase_details = PurchaseDetail::where('purchase_id', $purchase_id)->get();
                    // Check If User Has Permission view All Records
                    if (!$view_records) {
                        // Check If User->id === current_Purchase->id
                        $this->authorizeForUser($request->user('api'), 'check_record', $current_Purchase);
                    }
                    foreach ($old_purchase_details as $key => $value) {

                        //check if detail has purchase_unit_id Or Null
                        if ($value['purchase_unit_id'] !== null) {
                            $unit = Unit::where('id', $value['purchase_unit_id'])->first();
                        } else {
                            $product_unit_purchase_id = Product::with('unitPurchase')
                                ->where('id', $value['product_id'])
                                ->first();
                            $unit = Unit::where('id', $product_unit_purchase_id['unitPurchase']->id)->first();
                        }

                        if ($current_Purchase->statut == "received") {

                            if ($value['product_variant_id'] !== null) {
                                $product_warehouse = product_warehouse::where('deleted_at', '=', null)
                                    ->where('warehouse_id', $current_Purchase->warehouse_id)
                                    ->where('product_id', $value['product_id'])
                                    ->where('product_variant_id', $value['product_variant_id'])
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
                                $product_warehouse = product_warehouse::where('deleted_at', '=', null)
                                    ->where('warehouse_id', $current_Purchase->warehouse_id)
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

                        if(Product::where(['id' => $value['product_id'], 'is_expire_date'=> true])->exists()){

                            // Delete from ExpiryProduct table
                            ExpiryProduct::where('purchase_details_id', $value['id'])
                                ->when(

                                    ExpiryProduct::where('purchase_details_id', $value['id'])->exists(),
                                    function ($query) {
                                        $query->delete();
                                    }

                                );

                            // Delete from sales_purchase_expiryDate table
                            sales_purchase_expiryDate::where('purchase_detail_id', $value['id'])
                                ->when(

                                    sales_purchase_expiryDate::where('purchase_detail_id', $value['id'])->exists(),
                                    function ($query) {
                                        $query->delete();
                                    }

                                );

                            if ($value['is_expiry_date_set']) {


                                Product::where('id', $value['product_id'])->update(['expiry_date' => null, 'expiry_date_type' => null]);

                                $new_purchase_details = DB::table('purchase_details')
                                    ->join('expiry_products', 'expiry_products.purchase_details_id', '=', 'purchase_details.id')
                                    ->where('purchase_details.is_expiry_date_set', false)
                                    ->where('expiry_products.is_expired', false)
                                    ->where('purchase_details.product_id', $value['product_id'])
                                    ->select('purchase_details.id as purchase_id')
                                    ->first();
                                // Use first() to retrieve the first matching record

                                if ($new_purchase_details) {


                                    $updatedId = PurchaseDetail::find($new_purchase_details->purchase_id);
                                    if ($updatedId) {
                                        $updatedId->is_expiry_date_set = true;
                                        $updatedId->save();
                                    }
                                }
                            }
                        }

                    }

                    $current_Purchase->details()->delete();

                    $money_accounts_acounts_to_increment = PaymentPurchase::where('purchase_id', $current_Purchase->id)
                    ->groupBy('money_account_id')
                    ->select('money_account_id','currency_id', \DB::raw('SUM(montant) as total_amount'))
                    ->get();
                    
                    foreach ($money_accounts_acounts_to_increment as $amount_increment){
    
                        MoneyAccount::find($amount_increment->money_account_id)->increment('amount',$amount_increment->total_amount);
                        // $amount_to_increment  = CurrencyService::convertFromOneCurrencyToAnotherCurrency($current_Purchase->paid_amount, $current_Purchase->currency_id );
                    }
                    $current_Purchase->update([
                        'deleted_at' => Carbon::now(),
                    ]);

                    PaymentPurchase::where('purchase_id', $purchase_id)->update([
                        'deleted_at' => Carbon::now(),
                    ]);
                }
            }
        }, 10);
        return response()->json(['success' => true, 'message' => 'Purchase Deleted !!']);
    }

    //------------------------- Send Email

    public function Send_Email(Request $request)
    {

        $this->authorizeForUser($request->user('api'), 'view', Purchase::class);

        $purchase['id'] = $request->id;
        $purchase['Ref'] = $request->Ref;
        $settings = Setting::where('deleted_at', '=', null)->first();
        $purchase['company_name'] = $settings->CompanyName;

        $pdf = $this->Purchase_pdf($request, $purchase['id'], true);

        $this->Set_config_mail(); // Set_config_mail => BaseController
        $send_mail = Mail::to($request->to)->send(new PurchaseMail($purchase, $pdf));
        return $send_mail;
    }

    //---------------- Get Details Purchase -----------------\\

    public function show(Request $request, $id)
    {

        $this->authorizeForUser($request->user('api'), 'view', Purchase::class);
        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');
        $purchase = Purchase::with('details.product.unitPurchase')
            ->where('deleted_at', '=', null)
            ->findOrFail($id);


        $details = array();

        // Check If User Has Permission view All Records
        if (!$view_records) {
            // Check If User->id === purchase->id
            $this->authorizeForUser($request->user('api'), 'check_record', $purchase);
        }

        $purchase_data['Ref'] = $purchase->Ref;
        $purchase_data['date'] = $purchase->date;
        $purchase_data['statut'] = $purchase->statut;
        $purchase_data['note'] = $purchase->notes;
        $purchase_data['discount'] = $purchase->discount;
        $purchase_data['shipping'] = $purchase->shipping;
        $purchase_data['tax_rate'] = $purchase->tax_rate;
        $purchase_data['TaxNet'] = $purchase->TaxNet;
        $purchase_data['supplier_name'] = $purchase['provider']->name;
        $purchase_data['supplier_email'] = $purchase['provider']->email;
        $purchase_data['supplier_phone'] = $purchase['provider']->phone;
        $purchase_data['supplier_adr'] = $purchase['provider']->adresse;
        $purchase_data['supplier_tax'] = $purchase['provider']->tax_number;
        $purchase_data['warehouse'] = $purchase['warehouse']->name;
        $purchase_data['currency'] = CurrencyService::getStoredCurrency($purchase->currency_id);
        $purchase_data['customBillNumber'] = $purchase->custom_bill_number;
        $purchase_data['GrandTotal'] = number_format($purchase->GrandTotal, 2, '.', '');
        $purchase_data['paid_amount'] = number_format($purchase->paid_amount, 2, '.', '');
        $purchase_data['due'] = number_format($purchase_data['GrandTotal'] - $purchase_data['paid_amount'], 2, '.', '');
        $purchase_data['payment_status'] = $purchase->payment_statut;

        if (PurchaseReturn::where('purchase_id', $id)->where('deleted_at', '=', null)->exists()) {
            $PurchaseReturn = PurchaseReturn::where('purchase_id', $id)->where('deleted_at', '=', null)->first();
            $purchase_data['purchasereturn_id'] = $PurchaseReturn->id;
            $purchase_data['purchase_has_return'] = 'yes';
        } else {
            $purchase_data['purchase_has_return'] = 'no';
        }

        foreach ($purchase['details'] as $detail) {

            //-------check if detail has purchase_unit_id Or Null
            if ($detail->purchase_unit_id !== null) {
                $unit = Unit::where('id', $detail->purchase_unit_id)->first();
            } else {
                $product_unit_purchase_id = Product::with('unitPurchase')
                    ->where('id', $detail->product_id)
                    ->first();
                $unit = Unit::where('id', $product_unit_purchase_id['unitPurchase']->id)->first();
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
            $data['cost'] = $detail->cost;
            $data['unit_purchase'] = $unit->ShortName;

            if ($detail->discount_method == '2') {
                $data['DiscountNet'] = $detail->discount;
            } else {
                $data['DiscountNet'] = $detail->cost * $detail->discount / 100;
            }

            $tax_cost = $detail->TaxNet * (($detail->cost - $data['DiscountNet']) / 100);
            $data['Unit_cost'] = $detail->cost;
            $data['discount'] = $detail->discount;

            if ($detail->tax_method == '1') {

                $data['Net_cost'] = $detail->cost - $data['DiscountNet'];
                $data['taxe'] = $tax_cost;
            } else {
                $data['Net_cost'] = ($detail->cost - $data['DiscountNet']) / (($detail->TaxNet / 100) + 1);
                $data['taxe'] =  $detail->cost - $data['Net_cost']  - $data['DiscountNet'];
            }

            $data['is_imei'] = $detail['product']['is_imei'];
            $data['imei_number'] = $detail->imei_number;

            $details[] = $data;
        }

        $company = Setting::where('deleted_at', '=', null)->first();


        return response()->json([
            'details' => $details,
            'purchase' => $purchase_data,
            'company' => $company,
        ]);
    }

    //--------------- Get Payments of Purchase ----------------\\

    public function Get_Payments(Request $request, $id)
    {

        $this->authorizeForUser($request->user('api'), 'view', PaymentPurchase::class);
        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');
        $purchase = Purchase::findOrFail($id);

        // Check If User Has Permission view All Records
        if (!$view_records) {
            // Check If User->id === purchase->id
            $this->authorizeForUser($request->user('api'), 'check_record', $purchase);
        }

        $payments = PaymentPurchase::with('purchase')
            ->where('purchase_id', $id)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })->orderBy('id', 'DESC')->get();

        $due = $purchase->GrandTotal - $purchase->paid_amount;
        $currency = CurrencyService::getStoredCurrency($purchase->currency_id);


        return response()->json(['payments' => $payments, 'due' => $due, 'currency' => $currency]);
    }

    //--------------- Reference Number of Purchase ----------------\\

    public function getNumberOrder()
    {

        $last = DB::table('purchases')->latest('id')->first();

        if ($last) {
            $item = $last->Ref;
            $nwMsg = explode("_", $item);
            $inMsg = $nwMsg[1] + 1;
            $code = $nwMsg[0] . '_' . $inMsg;
        } else {
            $code = 'PR_1111';
        }
        return $code;
    }

    //----------------- purchase PDF -----------------\\

    public function Purchase_pdf(Request $request, $id, $returnRaw = false)
    {
        $details = array();
        $Purchase_data = Purchase::with('details.product.unitPurchase', 'provider')
            ->where('deleted_at', '=', null)
            ->findOrFail($id);

        $provider = $Purchase_data->provider;
        $purchase['supplier_name'] = optional($provider)->name ?? '';
        $purchase['supplier_phone'] = optional($provider)->phone ?? '';
        $purchase['supplier_adr'] = optional($provider)->adresse ?? '';
        $purchase['supplier_email'] = optional($provider)->email ?? '';
        $purchase['supplier_tax'] = optional($provider)->tax_number ?? '';
    
        $purchase['TaxNet'] = number_format($Purchase_data->TaxNet, 2, '.', '');
        $purchase['discount'] = number_format($Purchase_data->discount, 2, '.', '');
        $purchase['shipping'] = number_format($Purchase_data->shipping, 2, '.', '');
        $purchase['statut'] = $Purchase_data->statut;
        $purchase['Ref'] = $Purchase_data->Ref;
        $purchase['date'] = $Purchase_data->date;
        $purchase['GrandTotal'] = number_format($Purchase_data->GrandTotal, 2, '.', '');
        $purchase['paid_amount'] = number_format($Purchase_data->paid_amount, 2, '.', '');
        $purchase['due'] = number_format($purchase['GrandTotal'] - $purchase['paid_amount'], 2, '.', '');
        $purchase['payment_status'] = $Purchase_data->payment_statut;

        $purchaseCurrency = Currency::find($Purchase_data->currency_id);
        $symbol = $purchaseCurrency ? $purchaseCurrency->code : CurrencyService::getStoredCurrency($Purchase_data->currency_id);

        $detail_id = 0;
        foreach ($Purchase_data['details'] as $detail) {

            //-------check if detail has purchase_unit_id Or Null
            if ($detail->purchase_unit_id !== null) {
                $unit = Unit::where('id', $detail->purchase_unit_id)->first();
            } else {
                $product_unit_purchase_id = Product::with('unitPurchase')
                    ->where('id', $detail->product_id)
                    ->first();
                $unit = ($product_unit_purchase_id && $product_unit_purchase_id['unitPurchase'])
                    ? Unit::where('id', $product_unit_purchase_id['unitPurchase']->id)->first()
                    : null;
            }

            if ($detail->product_variant_id) {

                $productsVariants = ProductVariant::where('product_id', $detail->product_id)
                    ->where('id', $detail->product_variant_id)->first();

                $data['code'] = ($productsVariants ? $productsVariants->name . '-' : '') . ($detail['product']['code'] ?? '');
            } else {
                $data['code'] = $detail['product']['code'] ?? '';
            }

            $data['detail_id'] = $detail_id += 1;
            $data['quantity'] = number_format($detail->quantity, 2, '.', '');
            $data['total'] = number_format($detail->total, 2, '.', '');
            $data['name'] = $detail['product']['name'] ?? '';
            $detailCurrency = $detail->currency_id ? Currency::find($detail->currency_id) : null;
            $data['symbol'] = $detailCurrency ? $detailCurrency->code : $symbol;
            $data['unit_purchase'] = $unit ? $unit->ShortName : '';
            $data['cost'] = number_format($detail->cost, 2, '.', '');

            if ($detail->discount_method == '2') {
                $data['DiscountNet'] = number_format($detail->discount, 2, '.', '');
            } else {
                $data['DiscountNet'] = number_format($detail->cost * $detail->discount / 100, 2, '.', '');
            }

            $tax_cost =  $detail->TaxNet * (($detail->cost - $data['DiscountNet'] / 100));
            $data['Unit_cost'] = number_format($detail->cost, 2, '.', '');
            $data['discount'] = number_format($detail->discount, 2, '.', '');

            if ($detail->tax_method == '1') {

                $data['Net_cost'] = $detail->cost - $data['DiscountNet'];
                $data['taxe'] = number_format($tax_cost, 2, '.', '');
            } else {
                $data['Net_cost'] = ($detail->cost - $data['DiscountNet'] / (($detail->TaxNet / 100) + 1));
                $data['taxe'] = number_format($detail->cost - $data['Net_cost'] - $data['DiscountNet'], 2, '.', '');
            }

            $data['is_imei'] = $detail['product']['is_imei'] ?? 0;
            $data['imei_number'] = $detail->imei_number;

            $details[] = $data;
        }

        $settings = Setting::where('deleted_at', '=', null)->first();
        // $symbol = $helpers->Get_Currency_Code();

        $Html = view('pdf.purchase_pdf', [
            'symbol' => $symbol,
            'setting' => $settings,
            'purchase' => $purchase,
            'details' => $details,
        ])->render();

        // $arabic = new Arabic();
        // $p = $arabic->arIdentify($Html);

        // for ($i = count($p) - 1; $i >= 0; $i -= 2) {
        //     $utf8ar = $arabic->utf8Glyphs(substr($Html, $p[$i - 1], $p[$i] - $p[$i - 1]));
        //     $Html = substr_replace($Html, $utf8ar, $p[$i - 1], $p[$i] - $p[$i - 1]);
        // }

        // $pdf = PDF::loadHTML($Html);
        // return $pdf->download('purchase.pdf');

        if (class_exists(Mpdf::class)) {
            $mpdf = new Mpdf();
            $mpdf->WriteHTML($Html);
            $pdfContent = $mpdf->Output('', 'S');

            if ($returnRaw) {
                return $pdfContent;
            }

            return response($pdfContent, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="Purchase-' . $purchase['Ref'] . '.pdf"',
            ]);
        }

        // DomPDF needs GD for PNG images, so strip images when GD is unavailable.
        if (!extension_loaded('gd')) {
            $Html = preg_replace('/<img\\b[^>]*>/i', '', $Html);
        }

        $pdf = PDF::loadHTML($Html);
        if ($returnRaw) {
            return $pdf->output();
        }

        return $pdf->download('Purchase-' . $purchase['Ref'] . '.pdf');
    }

    //---------------- Show Form Create Purchase ---------------\\

    public function create(Request $request)
    {

        $this->authorizeForUser($request->user('api'), 'create', Purchase::class);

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

        $suppliers = Provider::where('deleted_at', '=', null)->get(['id', 'name', 'phone']);
        $currency_id = Currency::where('default_currency', '=', true)->first()->id;

        return response()->json([
            'warehouses' => $warehouses,
            'Warehouses' => $warehouses,
            'suppliers' => $suppliers,
            'currenices' => Currency::whereNull('deleted_at')->get(),
            'currency_id' => $currency_id,
            'is_expiryDate_set'=> Setting::first()->is_expiryDate_set,

        ]);
    }

    //-------------Show Form Edit Purchase-----------\\

    public function edit(Request $request, $id)
    {
        if (PurchaseReturn::where('purchase_id', $id)->where('deleted_at', '=', null)->exists()) {
            return response()->json(['success' => false, 'Return exist for the Transaction' => false], 403);
        } else {

            $this->authorizeForUser($request->user('api'), 'update', Purchase::class);
            $role = Auth::user()->roles()->first();
            $view_records = Role::findOrFail($role->id)->inRole('record_view');
            $Purchase_data = Purchase::with('details.product.unitPurchase')
                ->where('deleted_at', '=', null)
                ->findOrFail($id);
            $details = array();
            // Check If User Has Permission view All Records
            if (!$view_records) {
                // Check If User->id === Purchase->id
                $this->authorizeForUser($request->user('api'), 'check_record', $Purchase_data);
            }

            if ($Purchase_data->provider_id) {
                if (Provider::where('id', $Purchase_data->provider_id)->where('deleted_at', '=', null)->first()) {
                    $purchase['supplier_id'] = $Purchase_data->provider_id;
                } else {
                    $purchase['supplier_id'] = '';
                }
            } else {
                $purchase['supplier_id'] = '';
            }

            if ($Purchase_data->warehouse_id) {
                if (Warehouse::where('id', $Purchase_data->warehouse_id)->where('deleted_at', '=', null)->first()) {
                    $purchase['warehouse_id'] = $Purchase_data->warehouse_id;
                } else {
                    $purchase['warehouse_id'] = '';
                }
            } else {
                $purchase['warehouse_id'] = '';
            }

            $purchase['date'] = $Purchase_data->date;
            $purchase['tax_rate'] = $Purchase_data->tax_rate;
            $purchase['TaxNet'] = $Purchase_data->TaxNet;
            $purchase['discount'] = $Purchase_data->discount;
            $purchase['shipping'] = $Purchase_data->shipping;
            $purchase['statut'] = $Purchase_data->statut;
            $purchase['currency'] = CurrencyService::getStoredCurrency($Purchase_data->currency_id);
            $purchase['notes'] = $Purchase_data->notes;

            $currencies = Currency::all(); 
                $purchase_currency = $Purchase_data->currency_id;
               $onlyfilteredCurrency= array_filter($currencies->toArray(), function ($currency) use ($purchase_currency){
                    return $currency['id']==$purchase_currency;
                });

            $purchase['totalCurrencyId']= key($onlyfilteredCurrency);

            
            $detail_id = 0;
            foreach ($Purchase_data['details'] as $detail) {

                //-------check if detail has purchase_unit_id Or Null
                if ($detail->purchase_unit_id !== null) {
                    $unit = Unit::where('id', $detail->purchase_unit_id)->first();
                    $data['no_unit'] = 1;
                } else {
                    $product_unit_purchase_id = Product::with('unitPurchase')
                        ->where('id', $detail->product_id)
                        ->first();
                    $unit = Unit::where('id', $product_unit_purchase_id['unitPurchase']->id)->first();
                    $data['no_unit'] = 0;
                }

                $data['currency_id']=$detail->currency_id;


                if ($detail->product_variant_id) {
                    $item_product = product_warehouse::where('product_id', $detail->product_id)
                        ->where('deleted_at', '=', null)
                        ->where('product_variant_id', $detail->product_variant_id)
                        ->where('warehouse_id', $Purchase_data->warehouse_id)
                        ->first();

                    $productsVariants = ProductVariant::where('product_id', $detail->product_id)
                        ->where('id', $detail->product_variant_id)->first();

                    $item_product ? $data['del'] = 0 : $data['del'] = 1;
                    $data['code'] = $productsVariants->name . '-' . $detail['product']['code'];
                    $data['product_variant_id'] = $detail->product_variant_id;

                    if ($unit && $unit->operator == '/') {
                        $data['stock'] = $item_product ? $item_product->qte * $unit->operator_value : 0;
                    } else if ($unit && $unit->operator == '*') {
                        $data['stock'] = $item_product ? $item_product->qte / $unit->operator_value : 0;
                    } else {
                        $data['stock'] = 0;
                    }
                } else {
                    $item_product = product_warehouse::where('product_id', $detail->product_id)
                        ->where('deleted_at', '=', null)->where('product_variant_id', '=', null)
                        ->where('warehouse_id', $Purchase_data->warehouse_id)->first();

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
                $data['name'] = $detail['product']['name'];
                $expiry_product = ExpiryProduct::where('purchase_details_id', $detail->id)->where('product_id', $detail->product_id)->first();
                $data['check_expiry_date'] = $detail['product']['is_expire_date'];
                if ($data['check_expiry_date'] && $expiry_product) {

                    $data['check_expiry_date'] = $detail['product']['is_expire_date'];
                    $data['currentLocale'] = $expiry_product->expiry_date_type;
                    // if($data['currentLocale'])
                    $data['expiry_date'] = $expiry_product->expiry_date;


                    // Log::info($data['expiry_date']);
                }

                $data['formattedExpiryDate'] = Carbon::now();

                $data['detail_id'] = $detail_id += 1;
                $data['quantity'] = $detail->quantity;
                $data['product_id'] = $detail->product_id;
                $data['unitPurchase'] = $unit->ShortName;
                $data['purchase_unit_id'] = $unit->id;

                
                $detail_currency = $detail->currency_id;
               $filteredCurrency= array_filter($currencies->toArray(), function ($currency) use ($detail_currency){
                    return $currency['id']==$detail_currency;
                });

               

                $data['currentIndex'] = key($filteredCurrency);



                $data['is_imei'] = $detail['product']['is_imei'];
                $data['imei_number'] = $detail->imei_number;

                if ($detail->discount_method == '2') {
                    $data['DiscountNet'] = $detail->discount;
                } else {
                    // $data['DiscountNet'] = $detail->cost * $detail->discount / 100;
                    $data['DiscountNet'] = $detail->discount;
                }

                $tax_cost = $detail->TaxNet * (($detail->cost - $data['DiscountNet']) / 100);
                $data['Unit_cost'] = $detail->cost;
                $data['tax_percent'] = $detail->TaxNet;
                $data['tax_method'] = $detail->tax_method;
                $data['discount'] = $detail->discount;
                $data['discount_Method'] = $detail->discount_method;

                if ($detail->tax_method == '1') {
                    // $data['Net_cost'] = $detail->cost - $data['DiscountNet'];
                    $data['Net_cost'] = $detail->cost;
                    $data['taxe'] = $tax_cost;
                    $data['subtotal'] = ($data['Net_cost'] * $data['quantity']) + ($tax_cost * $data['quantity']);
                } else {
                    // $data['Net_cost'] = ($detail->cost - $data['DiscountNet']) / (($detail->TaxNet / 100) + 1);
                    $data['Net_cost'] = $detail->cost;
                    $data['taxe'] = $detail->cost - $data['Net_cost'] - $data['DiscountNet'];
                    $data['subtotal'] = ($data['Net_cost'] * $data['quantity']) + ($tax_cost * $data['quantity']);
                }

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

            $suppliers = Provider::where('deleted_at', '=', null)->get(['id', 'name', 'phone']);


            
            return response()->json([

                'details' => $details,
                'purchase' => $purchase,
                'suppliers' => $suppliers,
                'warehouses' => $warehouses,
                'currencies'=>$currencies,
                'is_expiryDate_set'=> Setting::first()->is_expiryDate_set,

            ]);
        }
    }

    //------------------ Send SMS ----------------------------------\\

    public function Send_SMS(Request $request)
    {
        $Purchase = Purchase::with('provider')->where('deleted_at', '=', null)->findOrFail($request->id);
        $settings = Setting::where('deleted_at', '=', null)->first();
        $gateway = sms_gateway::where('id', $settings->sms_gateway)
            ->where('deleted_at', '=', null)->first();

        $url = url('/api/purchase_pdf/' . $request->id);
        $receiverNumber = $Purchase['provider']->phone;
        $message = "Dear" . ' ' . $Purchase['provider']->name . " \n We are contacting you in regard to a purchase order #" . $Purchase->Ref . ' ' . $url . ' ' . "that has been created on your account. \n We look forward to conducting future business with you.";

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


    //------------------- get_Products_by_purchase -----------------\\

    public function get_Products_by_purchase(Request $request, $id)
    {

        $this->authorizeForUser($request->user('api'), 'create', PurchaseReturn::class);
        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');
        $Purchase_data = Purchase::with('details.product.unitPurchase')
            ->where('deleted_at', '=', null)
            ->findOrFail($id);

        $details = array();

        // Check If User Has Permission view All Records
        if (!$view_records) {
            // Check If User->id === Purchase->id
            $this->authorizeForUser($request->user('api'), 'check_record', $Purchase_data);
        }

        $Return_detail['supplier_id'] = $Purchase_data->provider_id;
        $Return_detail['warehouse_id'] = $Purchase_data->warehouse_id;
        $Return_detail['purchase_id'] = $Purchase_data->id;
        $Return_detail['tax_rate'] = 0;
        $Return_detail['TaxNet'] = 0;
        $Return_detail['discount'] = 0;
        $Return_detail['shipping'] = 0;
        $Return_detail['statut'] = "completed";
        $Return_detail['notes'] = "";

        $detail_id = 0;
        foreach ($Purchase_data['details'] as $detail) {

            //-------check if detail has purchase_unit_id Or Null
            if ($detail->purchase_unit_id !== null) {
                $unit = Unit::where('id', $detail->purchase_unit_id)->first();
                $data['no_unit'] = 1;
            } else {
                $product_unit_purchase_id = Product::with('unitPurchase')
                    ->where('id', $detail->product_id)
                    ->first();
                $unit = Unit::where('id', $product_unit_purchase_id['unitPurchase']->id)->first();
                $data['no_unit'] = 0;
            }

            if ($detail->product_variant_id) {
                $item_product = product_warehouse::where('product_id', $detail->product_id)
                    ->where('deleted_at', '=', null)
                    ->where('product_variant_id', $detail->product_variant_id)
                    ->where('warehouse_id', $Purchase_data->warehouse_id)
                    ->first();

                $productsVariants = ProductVariant::where('product_id', $detail->product_id)
                    ->where('id', $detail->product_variant_id)->first();

                $item_product ? $data['del'] = 0 : $data['del'] = 1;
                $data['code'] = $productsVariants->name . '-' . $detail['product']['code'];
                $data['product_variant_id'] = $detail->product_variant_id;

                if ($unit && $unit->operator == '/') {
                    $data['stock'] = $item_product ? $item_product->qte * $unit->operator_value : 0;
                } else if ($unit && $unit->operator == '*') {
                    $data['stock'] = $item_product ? $item_product->qte / $unit->operator_value : 0;
                } else {
                    $data['stock'] = 0;
                }
            } else {
                $item_product = product_warehouse::where('product_id', $detail->product_id)
                    ->where('deleted_at', '=', null)->where('product_variant_id', '=', null)
                    ->where('warehouse_id', $Purchase_data->warehouse_id)->first();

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
            $data['name'] = $detail['product']['name'];
            $data['detail_id'] = $detail_id += 1;
            $data['quantity'] = $detail->quantity;
            $data['purchase_quantity'] = $detail->quantity;
            $data['product_id'] = $detail->product_id;
            $data['unitPurchase'] = $unit->ShortName;
            $data['purchase_unit_id'] = $unit->id;

            $data['is_imei'] = $detail['product']['is_imei'];
            $data['imei_number'] = $detail->imei_number;

            if ($detail->discount_method == '2') {
                $data['DiscountNet'] = $detail->discount;
            } else {
                $data['DiscountNet'] = $detail->cost * $detail->discount / 100;
            }

            $tax_cost = $detail->TaxNet * (($detail->cost - $data['DiscountNet']) / 100);
            $data['Unit_cost'] = $detail->cost;
            $data['tax_percent'] = $detail->TaxNet;
            $data['tax_method'] = $detail->tax_method;
            $data['discount'] = $detail->discount;
            $data['discount_Method'] = $detail->discount_method;

            if ($detail->tax_method == '1') {
                $data['Net_cost'] = $detail->cost - $data['DiscountNet'];
                $data['taxe'] =  $tax_cost;
                $data['subtotal'] = ($data['Net_cost'] * $data['quantity']) + ($tax_cost * $data['quantity']);
            } else {
                $data['Net_cost'] = ($detail->cost - $data['DiscountNet']) / (($detail->TaxNet / 100) + 1);
                $data['taxe'] = $detail->cost - $data['Net_cost'] - $data['DiscountNet'];
                $data['subtotal'] = ($data['Net_cost'] * $data['quantity']) + ($tax_cost * $data['quantity']);
            }

            $details[] = $data;
        }

        return response()->json([
            'details' => $details,
            'purchase_return' => $Return_detail,
        ]);
    }
}


// if($total_purchased> $total_sold){

// // // curren purchase details id store to sale detials

// // }
// // if($total_purchased > $total_sold + $total_sale_qty){
// // // curren purchase details id store to sale detials


// // }

// if($total_purchased > $total_sold && $total_purchased > $total_sold + $total_sale_qty){
// // // curren purchase details id store to sale detials


// }
// if($total_purchased > $total_sold && $total_purchased < $total_sold + $total_sale_qty){
// //     // should check that $total_purchased be equal to $total_sold plus quentity that make it equal and reference the purchase_details to sale_detials, and set the is_set to false
// //     // the remaining quantity should be create another record to sale details and should found the oldest purchase details and set is set expire date to true, and set its id to sale details
// }
// if($total_purchased == $total_sold){

// //     // the current purchase_details is expiry set to false and the oldest purchase_detail is set expire date to true and set the it to sale details table
// }
// if($total_purchased == $total_sold + $total_sale_qty){
//     // should check that $total_purchased be equal to $total_sold plus quentity that make it equal and reference the purchase_details to sale_detials, and set the is_set to false
//     // the remaining quantity should be create another record to sale details and should found the oldest purchase details and set is set expire date to true, and set its id to sale details
// }

// if($total_purchased < $total_sold){

// }
