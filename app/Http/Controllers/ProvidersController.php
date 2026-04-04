<?php

namespace App\Http\Controllers;

use App\Http\Requests\PayCashProviderRequest;
use App\Models\Currency;
use App\Models\Provider;
use App\Models\Setting;
use App\utils\helpers;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Models\Purchase;
use App\Models\PaymentPurchase;
use App\Models\PurchaseReturn;
use App\Models\PaymentPurchaseReturns;
use App\Models\providerPaymentReceived;
use App\Models\providerPaymentSent;
use Illuminate\Support\Facades\Auth;
use DB;
use Illuminate\Http\Request;
use App\Services\CurrencyService;
use App\Models\MoneyAccount;
use App\Models\ProviderPayAllDue;
use App\Models\ProviderPayAllReturnDue;

class ProvidersController extends BaseController
{

    //----------- Get ALL Suppliers-------\\

    public function index(request $request)
    {
        $this->authorizeForUser($request->user('api'), 'view', Provider::class);

        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField;
        $dir = $request->SortType;
        $helpers = new helpers();
        // Filter fields With Params to retrieve
        $columns = array(0 => 'name', 1 => 'code', 2 => 'phone', 3 => 'email');
        $param = array(0 => 'like', 1 => 'like', 2 => 'like', 3 => 'like');
        $data = array();

        $providers = Provider::where('deleted_at', '=', null);

        //Multiple Filter
        $Filtred = $helpers->filter($providers, $columns, $param, $request)
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('name', 'LIKE', "%{$request->search}%")
                        ->orWhere('code', 'LIKE', "%{$request->search}%")
                        ->orWhere('phone', 'LIKE', "%{$request->search}%")
                        ->orWhere('email', 'LIKE', "%{$request->search}%");
                });
            });
        $totalRows = $Filtred->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $providers = $Filtred->offset($offSet)
            ->limit($perPage)
            ->orderBy($order, $dir)
            ->get();

        foreach ($providers as $provider) {

            // payment sent and receive queries start here
            $providerPaymentSent =  DB::table('provider_payment_sents')
                ->join('currencies', 'currencies.id', '=', 'provider_payment_sents.currency_id')
                ->selectRaw('currency_id,currencies.code, SUM(grandTotal) as total_paid')
                ->where('supplier_id', $provider->id)
                ->groupBy('currency_id')
                ->get();


            // dd($clientPaymentSent);

            $providerPaymentReceived =  DB::table('provider_payment_receiveds')
                ->join('currencies', 'currencies.id', '=', 'provider_payment_receiveds.currency_id')
                ->selectRaw('currency_id,currencies.code, SUM(grandTotal) as total_paid')
                ->where('supplier_id', $provider->id)
                ->groupBy('currency_id')
                ->get();


            // dd($providerPaymentSent, $providerPaymentReceived);
            $amount_Sent_Received = $providerPaymentReceived->map(function ($item) use ($providerPaymentSent) {
                $matchingItem = $providerPaymentSent->firstWhere('currency_id', $item->currency_id);

                if ($matchingItem) {
                    $item->total_paid -= $matchingItem->total_paid;
                }



                return
                    [

                        'amountWithoutCurrency' => $item->total_paid,
                        'currency_id' => $item->currency_id,
                        'code' => $item->code,


                    ];
            });






            // ->implode(' | ')
            // payment sent and receive queries end here




            // $item['total_amount'] = DB::table('purchases')
            //     ->where('deleted_at', '=', null)
            //     ->where('provider_id', $provider->id)
            //     ->sum('GrandTotal');

            $totalsAmount = DB::table('purchases')
                ->join('currencies', 'currencies.id', '=', 'purchases.currency_id')
                ->selectRaw('currency_id,currencies.code, SUM(GrandTotal) as total_paid')
                ->where('purchases.deleted_at', '=', null)
                ->where('provider_id', $provider->id)
                ->groupBy('currency_id')
                ->get();

            // $item['total_amount'] = $this->merge_array_base_on_calculated_currency($totalsAmount);


            // $item['total_paid'] = DB::table('purchases')
            //     ->where('deleted_at', '=', null)
            //     ->where('provider_id', $provider->id)
            //     ->sum('paid_amount');

            $totalsPaidAmount = DB::table('purchases')
                ->join('currencies', 'currencies.id', '=', 'purchases.currency_id')
                ->selectRaw('currency_id,currencies.code, SUM(paid_amount) as total_paid')
                ->where('purchases.deleted_at', '=', null)
                ->where('provider_id', $provider->id)
                ->groupBy('currency_id')
                ->get();


            // $item['total_paid'] = $this->merge_array_base_on_calculated_currency($totalsPaidAmount);

            $amount_due = $totalsAmount->map(function ($item) use ($totalsPaidAmount) {
                $matchingItem = $totalsPaidAmount->firstWhere('currency_id', $item->currency_id);

                if ($matchingItem) {
                    $item->total_paid -= $matchingItem->total_paid;
                }

                return
                    [


                        'amountWithoutCurrency' => $item->total_paid,
                        'currency_id' => $item->currency_id,
                        'code' => $item->code,


                    ];
            });
            // ->implode(' | ');

            // $item['due'] = $item['total_amount'] - $item['total_paid'];









            // $item['due'] = $item['due'];

            $total_amount_return = DB::table('purchase_returns')
                ->join('currencies', 'currencies.id', '=', 'purchase_returns.currency_id')
                ->selectRaw('currency_id,currencies.code, SUM(GrandTotal) as total_paid')
                ->where('purchase_returns.deleted_at', '=', null)
                ->where('provider_id', $provider->id)
                ->groupBy('currency_id')
                ->get();

            $total_paid_return = DB::table('purchase_returns')
                ->join('currencies', 'currencies.id', '=', 'purchase_returns.currency_id')

                ->selectRaw('currency_id,currencies.code, SUM(paid_amount) as total_paid')
                ->where('purchase_returns.deleted_at', '=', null)
                ->where('provider_id', $provider->id)
                ->groupBy('currency_id')
                ->get();

            // $item['total_paid_return'] = $this->merge_array_base_on_calculated_currency($item['total_paid_return']);

            // $item['total_paid_return'] = $item['total_paid_return'];

            $amount_return_due = $total_amount_return->map(function ($item) use ($total_paid_return) {
                $matchingItem = $total_paid_return->firstWhere('currency_id', $item->currency_id);

                if ($matchingItem) {
                    $item->total_paid -= $matchingItem->total_paid;
                }

                return
                    [


                        'amountWithoutCurrency' => $item->total_paid,
                        'currency_id' => $item->currency_id,
                        'code' => $item->code,


                    ];
            });
            // ->implode(' | ')
            // dd($amount_return_due);
            // now i want to calculate the total due start here

            // $totalAmountDue = $amount_Sent_Received->map(function ($item) use ($amount_due, $amount_return_due) {

            //     $matchingItem = $amount_due->firstWhere('currency_id', $item['currency_id']);

            //     if ($matchingItem) {
            //         $item['amountWithoutCurrency'] += $matchingItem['amountWithoutCurrency'];
            //     }

            //     // Subtract additional amounts from $amount_return_due
            //     $matchingSubtractItem = $amount_return_due->firstWhere('currency_id', $item['currency_id']);

            //     if ($matchingSubtractItem) {
            //         $item['amountWithoutCurrency'] -= $matchingSubtractItem['amountWithoutCurrency'];
            //     }

            //     return $item['amountWithoutCurrency'] . ' ' . $item['code'];
            // })->implode(' | ');

            $currencies = Currency::whereNull('deleted_at')->get();
            $totalAmountDue = [];

            foreach ($currencies as $currency) {


                $matchingItemDue = $amount_due->firstWhere('currency_id', $currency->id);
                $matchingItemReceived = $amount_Sent_Received->firstWhere('currency_id', $currency->id);
                $matchingItemReturnDue = $amount_return_due->firstWhere('currency_id', $currency->id);




                // dump(
                //     $matchingItemDue,
                //     $matchingItemReceived,
                //     $matchingItemReturnDue
                // );

                // dump(
                //     $amount_due,
                //     $amount_Sent_Received,
                //     $amount_return_due
                // );


                // die();
                // if ($matchingItemDue || $matchingItemReceived || $matchingItemReturnDue) {
                $totalAmount = 0;

                if ($matchingItemDue != null) {
                    $totalAmount += $matchingItemDue['amountWithoutCurrency'];
                }

                if ($matchingItemReceived != null) {
                    $totalAmount += $matchingItemReceived['amountWithoutCurrency'];
                }

                if ($matchingItemReturnDue != null) {
                    $totalAmount -= $matchingItemReturnDue['amountWithoutCurrency'];
                }

                // dd($totalAmount);

                $totalAmountDue[] = $totalAmount . ' ' . $currency->code;
                // info($totalAmountDue);
                // }
                // info($totalAmount);
            }

            // $totalAmountDue = $totalAmountDue->implode(' | ');
            $totalAmountDue =  implode(' | ', $totalAmountDue);


            // now i want to calculate the total due end here
            //    dd($amount_due , $amount_due[0]['amountWithCurrency']);
            // dd($amount_Sent_Received, $amount_due, $totalAmountDue , $amount_return_due);

            $amount_due = $amount_due->map(function ($item) {
                return $item['amountWithoutCurrency'] . ' ' . $item['code'];
            })->implode(' | ');

            $amount_Sent_Received = $amount_Sent_Received->map(function ($item) {
                return $item['amountWithoutCurrency'] . ' ' . $item['code'];
            })->implode(' | ');

            $amount_return_due = $amount_return_due->map(function ($item) {
                return $item['amountWithoutCurrency'] . ' ' . $item['code'];
            })->implode(' | ');




            // $item['return_Due'] = $item['total_amount_return'] - $item['total_paid_return'];
            $item['due'] = $amount_due;
            $item['cash_balance'] = $amount_Sent_Received;
            $item['return_Due'] = $amount_return_due;
            $item['total_amount_Due'] = $totalAmountDue;

            $item['id'] = $provider->id;
            $item['name'] = $provider->name;
            $item['phone'] = $provider->phone;
            $item['tax_number'] = $provider->tax_number;
            $item['code'] = $provider->code;
            $item['email'] = $provider->email;
            $item['country'] = $provider->country;
            $item['city'] = $provider->city;
            // dd();
            // if(Purchase::where('provider_id', $provider->id)->count()>0){

            //     $item['currency'] = CurrencyService::getStoredCurrency(Purchase::where('provider_id', $provider->id)->first()->currency_id);
            // }
            // $item['currency']='';

            $item['adresse'] = $provider->adresse;
            $data[] = $item;
        }

        $company_info = Setting::where('deleted_at', '=', null)->first();

        $currency = Currency::where('default_currency', '=', true)->first()->code;

        // $moneyAccounts = DB::table('money_accounts')
        //     ->whereNull('money_accounts.deleted_at')
        //     // ->where('.money_accounts.amount', '>', 0)
        //     ->select('money_accounts.id', 'currencies.code', 'currencies.rate', 'money_accounts.amount', 'money_accounts.currency_id', DB::raw('CONCAT(money_accounts.name," (", currencies.code, ")") as name'))
        //     ->leftJoin('currencies', 'money_accounts.currency_id', '=', 'currencies.id') // Assuming 'currencies' is the table for the 'currency' relationship
        //     ->get();

        
        $user_auth = auth()->user();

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
            'providers' => $data,
            'company_info' => $company_info,
            'totalRows' => $totalRows,
            'currency' => $currency,
            'moneyAccounts'  => $moneyAccounts
        ]);
    }

    //----------- Store new Supplier -------\\

    public function store(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'create', Provider::class);

        request()->validate([
            'name' => 'required',
        ]);
        Provider::create([
            'name' => $request['name'],
            'code' => $this->getNumberOrder(),
            'adresse' => $request['adresse'],
            'phone' => $request['phone'],
            'email' => $request['email'],
            'country' => $request['country'],
            'city' => $request['city'],
            'tax_number' => $request['tax_number'],
        ]);
        return response()->json(['success' => true]);
    }

    //------------ function show -----------\\

    public function show($id)
    {
        //

    }

    //----------- Update Supplier-------\\

    public function update(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'update', Provider::class);

        request()->validate([
            'name' => 'required',
        ]);

        Provider::whereId($id)->update([
            'name' => $request['name'],
            'adresse' => $request['adresse'],
            'phone' => $request['phone'],
            'email' => $request['email'],
            'country' => $request['country'],
            'city' => $request['city'],
            'tax_number' => $request['tax_number'],
        ]);
        return response()->json(['success' => true]);
    }

    //----------- Remdeleteove Provider-------\\

    public function destroy(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'delete', Provider::class);
        if ($this->providerHasOpenBalance($id)) {
            return response()->json([
                'success' => false,
                'message' => 'Supplier cannot be deleted because it still has due or payment balance.',
            ], 422);
        }


        $providerPayAllDues = ProviderPayAllDue::where('id', $id)->get();
        foreach ($providerPayAllDues as $providerPayAllDue) {
            $providerPayAllDue->delete();
        }

        $providerPayAllDues = ProviderPayAllReturnDue::where('id', $id)->get();
        foreach ($providerPayAllDues as $providerPayAllDue) {
            $providerPayAllDue->delete();
        }


        $providerSents =  providerPaymentSent::where('supplier_id', $id)->get();
        foreach ($providerSents as $providerSent) {
            $providerSent->delete();
        }

        $providerSents =  providerPaymentReceived::where('supplier_id', $id)->get();
        foreach ($providerSents as $providerSent) {
            $providerSent->delete();
        }


        Provider::whereId($id)
            ->update([
                'deleted_at' => Carbon::now(),
            ]);
        return response()->json(['success' => true]);
    }

    //-------------- Delete by selection  ---------------\\

    public function delete_by_selection(Request $request)
    {

        $this->authorizeForUser($request->user('api'), 'delete', Provider::class);

        $selectedIds = $request->selectedIds;
        foreach ($selectedIds as $Provider_id) {
            if ($this->providerHasOpenBalance($Provider_id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'One or more suppliers cannot be deleted because they still have due or payment balance.',
                ], 422);
            }
        }

        foreach ($selectedIds as $Provider_id) {
            Provider::whereId($Provider_id)->update([
                'deleted_at' => Carbon::now(),
            ]);

            $providerPayAllDues = ProviderPayAllDue::where('id', $Provider_id)->get();
            foreach ($providerPayAllDues as $providerPayAllDue) {
                $providerPayAllDue->delete();
            }
            $providerPayAllDues = ProviderPayAllReturnDue::where('id', $Provider_id)->get();
            foreach ($providerPayAllDues as $providerPayAllDue) {
                $providerPayAllDue->delete();
            }

            $providerSents =  providerPaymentSent::where('supplier_id', $Provider_id)->get();
            foreach ($providerSents as $providerSent) {
                $providerSent->delete();
            }

            $providerSents =  providerPaymentReceived::where('supplier_id', $Provider_id)->get();
            foreach ($providerSents as $providerSent) {
                $providerSent->delete();
            }
        }
        return response()->json(['success' => true]);
    }


    //----------- get Number Order Of Suppliers-------\\

    public function getNumberOrder()
    {

        $last = DB::table('providers')->latest('id')->first();

        if ($last) {
            $code = $last->code + 1;
        } else {
            $code = 1;
        }
        return $code;
    }

    // import providers
    public function import_providers(Request $request)
    {
        $file_upload = $request->file('providers');
        $ext = pathinfo($file_upload->getClientOriginalName(), PATHINFO_EXTENSION);
        if ($ext != 'csv') {
            return response()->json([
                'msg' => 'must be in csv format',
                'status' => false,
            ]);
        } else {
            $data = array();
            $rowcount = 0;
            if (($handle = fopen($file_upload, "r")) !== false) {
                $max_line_length = defined('MAX_LINE_LENGTH') ? MAX_LINE_LENGTH : 10000;
                $header = fgetcsv($handle, $max_line_length);
                $header_colcount = count($header);
                while (($row = fgetcsv($handle, $max_line_length)) !== false) {
                    $row_colcount = count($row);
                    if ($row_colcount == $header_colcount) {
                        $entry = array_combine($header, $row);
                        $data[] = $entry;
                    } else {
                        return null;
                    }
                    $rowcount++;
                }
                fclose($handle);
            } else {
                return null;
            }

            $rules = array('name' => 'required');

            //-- Create New Provider
            foreach ($data as $key => $value) {

                $input['name'] = $value['name'];

                $validator = Validator::make($input, $rules);
                if (!$validator->fails()) {

                    Provider::create([
                        'name' => $value['name'],
                        'code' => $this->getNumberOrder(),
                        'adresse' => $value['adresse'] == '' ? null : $value['adresse'],
                        'phone' => $value['phone'] == '' ? null : $value['phone'],
                        'email' => $value['email'] == '' ? null : $value['email'],
                        'country' => $value['country'] == '' ? null : $value['country'],
                        'city' => $value['city'] == '' ? null : $value['city'],
                        'tax_number' => $value['tax_number'] == '' ? null : $value['tax_number'],
                    ]);
                }
            }

            return response()->json([
                'status' => true,
            ], 200);
        }
    }


    //------------- pay_supplier_due -------------\\

    // public function pay_supplier_due(Request $request)

    // {



    //     $this->authorizeForUser($request->user('api'), 'pay_supplier_due', Provider::class);

    //     if ($request['amount'] > 0) {
    //         $provider_purchases_due = Purchase::where('deleted_at', '=', null)
    //             ->where([
    //                 ['payment_statut', '!=', 'paid'],
    //                 ['provider_id', $request->provider_id]
    //             ])->get();

    //         $paid_amount_total = $request->amount;

    //         // MoneyAccount::find($request->money_account_id)->decrement('amount', $paid_amount_total);
    //         // $default_currency_id = Currency::where('default_currency', '=', true)->first()->id;
    //         $default_currency_id = $request->currency_id;



    //         foreach ($provider_purchases_due as $key => $provider_purchase) {
    //             if ($paid_amount_total == 0)
    //                 break;

    //             $due = $provider_purchase->GrandTotal - $provider_purchase->paid_amount;
    //             $paid_amount_total = CurrencyService::convertFromOneCurrencyToAnotherCurrency($paid_amount_total, $default_currency_id, $provider_purchase->currency_id);

    //             // dd($due,$paid_amount_total);

    //             if ($paid_amount_total >= $due) {

    //                 $amount = $due;
    //                 $payment_status = 'paid';
    //             } else {

    //                 $amount = $paid_amount_total;
    //                 $payment_status = 'partial';
    //             }

    //             //   function should be called here only
    //             $decrementedMoneyAccount =
    //                 CurrencyService::decrementMoneyAccount(
    //                     $amount,
    //                     $default_currency_id,
    //                     $provider_purchase->currency_id,
    //                     $request->money_account_id
    //                 );

    //             $payment_purchase = new PaymentPurchase();
    //             $payment_purchase->purchase_id = $provider_purchase->id;
    //             $payment_purchase->Ref = app('App\Http\Controllers\PaymentPurchasesController')->getNumberOrder();
    //             $payment_purchase->date = Carbon::now();
    //             // $payment_purchase->Reglement = $request['Reglement'];
    //             $payment_purchase->Reglement = 'Cash';
    //             $payment_purchase->montant = $amount;
    //             $payment_purchase->change = 0;
    //             $payment_purchase->currency_id = $provider_purchase->currency_id;
    //             $payment_purchase->notes = $request['notes'];
    //             $payment_purchase->user_id = Auth::user()->id;
    //             $payment_purchase->money_account_id = $decrementedMoneyAccount['money_account_id'];
    //             $payment_purchase->rate = $decrementedMoneyAccount['rate'];
    //             $payment_purchase->Grand_Total_in_base_currency = $decrementedMoneyAccount['Grand_Total_in_base_currency'];
    //             $payment_purchase->save();

    //             $provider_purchase->paid_amount += $amount;
    //             $provider_purchase->payment_statut = $payment_status;
    //             $provider_purchase->save();

    //             $paid_amount_total -= $amount;
    //         }

    //         $providerPayAllDue = new ProviderPayAllDue();
    //         $providerPayAllDue->date = Carbon::now();
    //         $providerPayAllDue->provider_id = $request->provider_id;
    //         $providerPayAllDue->amount = $request->amount;
    //         $providerPayAllDue->currency_id = $request->currency_id;
    //         $providerPayAllDue->money_account_id = $request->money_account_id;
    //         $providerPayAllDue->details = $request->notes;
    //         $providerPayAllDue->save();
    //     }

    //     return response()->json(['success' => true]);
    // }

    public function pay_supplier_due(Request $request)

    {



        $this->authorizeForUser($request->user('api'), 'pay_supplier_due', Provider::class);

        if ($request['amount'] > 0) {
            $provider_purchases_due = Purchase::where('deleted_at', '=', null)
                ->where([
                    ['payment_statut', '!=', 'paid'],
                    ['provider_id', $request->provider_id]
                ]);

            $paid_amount_total = $request->amount;

            // MoneyAccount::find($request->money_account_id)->decrement('amount', $paid_amount_total);
            // $default_currency_id = Currency::where('default_currency', '=', true)->first()->id;
            $default_currency_id = $request->currency_id;

            $provider_purchase_currency_ids = $provider_purchases_due->groupBy('currency_id')->pluck('currency_id');

            $provider_purchase_currency_ids = $provider_purchase_currency_ids->sortBy(function ($currency_id) use ($default_currency_id) {
                return $currency_id == $default_currency_id ? 0 : 1;
            });

            foreach ($provider_purchase_currency_ids as $key => $provider_currency) {

                $provider_purchases_dues = Purchase::where('deleted_at', '=', null)
                    ->where([
                        ['payment_statut', '!=', 'paid'],
                        ['provider_id', $request->provider_id],
                        ['currency_id', $provider_currency]
                    ])->get();

                foreach ($provider_purchases_dues as $key => $provider_purchase) {
                    if ($paid_amount_total == 0)
                        break;

                    $due = $provider_purchase->GrandTotal - $provider_purchase->paid_amount;
                    $paid_amount_total = CurrencyService::convertFromOneCurrencyToAnotherCurrency($paid_amount_total, $default_currency_id, $provider_purchase->currency_id);

                    // dd($due,$paid_amount_total);

                    if ($paid_amount_total >= $due) {

                        $amount = $due;
                        $payment_status = 'paid';
                    } else {

                        $amount = $paid_amount_total;
                        $payment_status = 'partial';
                    }

                    //   function should be called here only
                    $decrementedMoneyAccount =
                        CurrencyService::decrementMoneyAccount(
                            $amount,
                            $default_currency_id,
                            $provider_purchase->currency_id,
                            $request->money_account_id
                        );

                    $payment_purchase = new PaymentPurchase();
                    $payment_purchase->purchase_id = $provider_purchase->id;
                    $payment_purchase->Ref = app('App\Http\Controllers\PaymentPurchasesController')->getNumberOrder();
                    $payment_purchase->date = Carbon::now();
                    // $payment_purchase->Reglement = $request['Reglement'];
                    $payment_purchase->Reglement = 'Cash';
                    $payment_purchase->montant = $amount;
                    $payment_purchase->change = 0;
                    $payment_purchase->currency_id = $provider_purchase->currency_id;
                    $payment_purchase->notes = $request['notes'];
                    $payment_purchase->user_id = Auth::user()->id;
                    $payment_purchase->money_account_id = $decrementedMoneyAccount['money_account_id'];
                    $payment_purchase->rate = $decrementedMoneyAccount['rate'];
                    $payment_purchase->Grand_Total_in_base_currency = $decrementedMoneyAccount['Grand_Total_in_base_currency'];
                    $payment_purchase->save();

                    $provider_purchase->paid_amount += $amount;
                    $provider_purchase->payment_statut = $payment_status;
                    $provider_purchase->save();

                    $paid_amount_total -= $amount;
                }
            }



            $providerPayAllDue = new ProviderPayAllDue();
            $providerPayAllDue->date = Carbon::now();
            $providerPayAllDue->provider_id = $request->provider_id;
            $providerPayAllDue->amount = $request->amount;
            $providerPayAllDue->currency_id = $request->currency_id;
            $providerPayAllDue->money_account_id = $request->money_account_id;
            $providerPayAllDue->details = $request->notes;
            $providerPayAllDue->save();
        }

        return response()->json(['success' => true]);
    }
    //------------- pay_purchase_return_due -------------\\

    // public function pay_purchase_return_due(Request $request)
    // {

    //     // dd($request->all());
    //     $this->authorizeForUser($request->user('api'), 'pay_purchase_return_due', Provider::class);

    //     if ($request['amount'] > 0) {
    //         $supplier_purchase_return_due = PurchaseReturn::where('deleted_at', '=', null)
    //             ->where([
    //                 ['payment_statut', '!=', 'paid'],
    //                 ['provider_id', $request->provider_id]
    //             ])->get();

    //         $paid_amount_total = $request->amount;

    //         MoneyAccount::find($request->money_account_id)->increment('amount', $paid_amount_total);

    //         // $default_currency_id = Currency::where('default_currency', '=', true)->first()->id;
    //         $default_currency_id = $request->currency_id;
    //         foreach ($supplier_purchase_return_due as $key => $supplier_purchase_return) {
    //             if ($paid_amount_total == 0)
    //                 break;
    //             $due = $supplier_purchase_return->GrandTotal  - $supplier_purchase_return->paid_amount;
    //             $paid_amount_total = CurrencyService::convertFromOneCurrencyToAnotherCurrency($paid_amount_total, $default_currency_id, $supplier_purchase_return->currency_id);

    //             if ($paid_amount_total >= $due) {
    //                 $amount = $due;
    //                 $payment_status = 'paid';
    //             } else {
    //                 $amount = $paid_amount_total;
    //                 $payment_status = 'partial';
    //             }

    //             //   function should be called here only
    //             $incrementMoneyAccount =
    //                 CurrencyService::incrementMoneyAccount(
    //                     $amount,
    //                     $default_currency_id,
    //                     $supplier_purchase_return->currency_id,
    //                     $request->money_account_id
    //                 );

    //             $payment_purchase_return = new PaymentPurchaseReturns();
    //             $payment_purchase_return->purchase_return_id = $supplier_purchase_return->id;
    //             $payment_purchase_return->Ref = app('App\Http\Controllers\PaymentPurchaseReturnsController')->getNumberOrder();
    //             $payment_purchase_return->date = Carbon::now();
    //             // $payment_purchase_return->Reglement = $request['Reglement'];
    //             $payment_purchase_return->Reglement = 'Cash';
    //             $payment_purchase_return->montant = $amount;
    //             $payment_purchase_return->change = 0;
    //             $payment_purchase_return->currency_id = $supplier_purchase_return->currency_id;

    //             $payment_purchase_return->notes = $request['notes'];
    //             $payment_purchase_return->user_id = Auth::user()->id;
    //             // $payment_purchase_return->money_account_id = $request->money_account_id;
    //             $payment_purchase_return->money_account_id = $incrementMoneyAccount['money_account_id'];
    //             $payment_purchase_return->rate = $incrementMoneyAccount['rate'];
    //             $payment_purchase_return->Grand_Total_in_base_currency = $incrementMoneyAccount['Grand_Total_in_base_currency'];
    //             $payment_purchase_return->save();

    //             $supplier_purchase_return->paid_amount += $amount;
    //             $supplier_purchase_return->payment_statut = $payment_status;
    //             $supplier_purchase_return->save();

    //             $paid_amount_total -= $amount;
    //         }


    //         $providerPayAllDue = new ProviderPayAllReturnDue();
    //         $providerPayAllDue->date = Carbon::now();
    //         $providerPayAllDue->provider_id = $request->provider_id;
    //         $providerPayAllDue->amount = $request->amount;
    //         $providerPayAllDue->currency_id = $request->currency_id;
    //         $providerPayAllDue->money_account_id = $request->money_account_id;
    //         $providerPayAllDue->details = $request->notes;
    //         $providerPayAllDue->save();
    //     }

    //     return response()->json(['success' => true]);
    // }

    public function pay_purchase_return_due(Request $request)
    {

        // dd($request->all());
        $this->authorizeForUser($request->user('api'), 'pay_purchase_return_due', Provider::class);

        if ($request['amount'] > 0) {
            $supplier_purchase_return_due = PurchaseReturn::where('deleted_at', '=', null)
                ->where([
                    ['payment_statut', '!=', 'paid'],
                    ['provider_id', $request->provider_id]
                ]);

            $default_currency_id = $request->currency_id;
            $paid_amount_total = $request->amount;


            $provider_purchase_currency_ids = $supplier_purchase_return_due->groupBy('currency_id')->pluck('currency_id');

            $provider_purchase_currency_ids = $provider_purchase_currency_ids->sortBy(function ($currency_id) use ($default_currency_id) {
                return $currency_id == $default_currency_id ? 0 : 1;
            });
            // MoneyAccount::find($request->money_account_id)->increment('amount', $paid_amount_total);

            // $default_currency_id = Currency::where('default_currency', '=', true)->first()->id;

            foreach ($provider_purchase_currency_ids as $key => $provider_currency) {
                $supplier_purchase_return_due = PurchaseReturn::where('deleted_at', '=', null)
                    ->where([
                        ['payment_statut', '!=', 'paid'],
                        ['provider_id', $request->provider_id],
                        ['currency_id', $provider_currency]
                    ])->get();


                foreach ($supplier_purchase_return_due as $key => $supplier_purchase_return) {
                    if ($paid_amount_total == 0)
                        break;
                    $due = $supplier_purchase_return->GrandTotal  - $supplier_purchase_return->paid_amount;
                    $paid_amount_total = CurrencyService::convertFromOneCurrencyToAnotherCurrency($paid_amount_total, $default_currency_id, $supplier_purchase_return->currency_id);

                    if ($paid_amount_total >= $due) {
                        $amount = $due;
                        $payment_status = 'paid';
                    } else {
                        $amount = $paid_amount_total;
                        $payment_status = 'partial';
                    }

                    //   function should be called here only
                    // $incrementMoneyAccount =
                    //     CurrencyService::incrementMoneyAccount(
                    //         $amount,
                    //         $default_currency_id,
                    //         $supplier_purchase_return->currency_id,
                    //         $request->money_account_id
                    //     );


                    $amountShouldIncrement = CurrencyService::convertFromOneCurrencyToAnotherCurrency(
                        $amount,
                        $supplier_purchase_return->currency_id,
                        $default_currency_id
                    );

                    MoneyAccount::where('id', $request->money_account_id)->increment('amount', $amountShouldIncrement);

                    $incrementMoneyAccount = CurrencyService::incrementMoneyAccount(
                        $amount,
                        $supplier_purchase_return->currency_id,
                        $default_currency_id,
                        $request->money_account_id
                    );


                    $payment_purchase_return = new PaymentPurchaseReturns();
                    $payment_purchase_return->purchase_return_id = $supplier_purchase_return->id;
                    $payment_purchase_return->Ref = app('App\Http\Controllers\PaymentPurchaseReturnsController')->getNumberOrder();
                    $payment_purchase_return->date = Carbon::now();
                    // $payment_purchase_return->Reglement = $request['Reglement'];
                    $payment_purchase_return->Reglement = 'Cash';
                    $payment_purchase_return->montant = $amount;
                    $payment_purchase_return->change = 0;
                    $payment_purchase_return->currency_id = $supplier_purchase_return->currency_id;

                    $payment_purchase_return->notes = $request['notes'];
                    $payment_purchase_return->user_id = Auth::user()->id;
                    // $payment_purchase_return->money_account_id = $request->money_account_id;
                    $payment_purchase_return->money_account_id = $incrementMoneyAccount['money_account_id'];
                    $payment_purchase_return->rate = $incrementMoneyAccount['rate'];
                    $payment_purchase_return->Grand_Total_in_base_currency = $incrementMoneyAccount['Grand_Total_in_base_currency'];
                    $payment_purchase_return->save();

                    $supplier_purchase_return->paid_amount += $amount;
                    $supplier_purchase_return->payment_statut = $payment_status;
                    $supplier_purchase_return->save();

                    $paid_amount_total -= $amount;
                }
            }


            $providerPayAllDue = new ProviderPayAllReturnDue();
            $providerPayAllDue->date = Carbon::now();
            $providerPayAllDue->provider_id = $request->provider_id;
            $providerPayAllDue->amount = $request->amount;
            $providerPayAllDue->currency_id = $request->currency_id;
            $providerPayAllDue->money_account_id = $request->money_account_id;
            $providerPayAllDue->details = $request->notes;
            $providerPayAllDue->save();
        }

        return response()->json(['success' => true]);
    }



    // -------------------------------- provider payment sent ----------------------------------------
    public function providerPaymentSent(PayCashProviderRequest $request)
    {


        $validatedData = $request->validated();

        $validatedData['grandTotalInBaseCurrency'] = CurrencyService::convertFromOneCurrencyToAnotherCurrency($validatedData['grandTotal'], $validatedData['currency_id'], Currency::where('base_currency', true)->first()->id);


        $providerPaymentSent = providerPaymentSent::create($validatedData);

        MoneyAccount::find($providerPaymentSent->money_account_id)->decrement('amount', $providerPaymentSent->grandTotal);

        return response()->json(['success' => true]);
    }


    // -----==--=----------------------- provider payment received -----------------------------------------

    public function providerPaymentReceived(PayCashProviderRequest $request)
    {

        $validatedData = $request->validated();

        $validatedData['grandTotalInBaseCurrency'] = CurrencyService::convertFromOneCurrencyToAnotherCurrency($validatedData['grandTotal'], $validatedData['currency_id'], Currency::where('base_currency', true)->first()->id);


        $providerPaymentReceived = providerPaymentReceived::create($validatedData);

        MoneyAccount::find($providerPaymentReceived->money_account_id)->increment('amount', $providerPaymentReceived->grandTotal);

        return response()->json(['success' => true]);
    }
    // ---------------------------------------------------------------



    public function getAllPaidProviderDue(Request $request, $id)
    {

        $providerPayAllDue = DB::table('provider_pay_all_dues')
            ->join('currencies', 'provider_pay_all_dues.currency_id', '=', 'currencies.id')
            ->join('money_accounts', 'provider_pay_all_dues.money_account_id', '=', 'money_accounts.id')
            ->join('providers', 'provider_pay_all_dues.provider_id', '=', 'providers.id')
            ->where('providers.id', '=', $id)
            ->select('providers.name AS client_name', 'provider_pay_all_dues.date', 'provider_pay_all_dues.amount', 'money_accounts.name AS moneyAccountName', 'provider_pay_all_dues.details', 'currencies.code')
            ->get();

        $providerPayAllReturnDue = DB::table('provider_pay_all_return_dues')
            ->join('currencies', 'provider_pay_all_return_dues.currency_id', '=', 'currencies.id')
            ->join('money_accounts', 'provider_pay_all_return_dues.money_account_id', '=', 'money_accounts.id')
            ->join('providers', 'provider_pay_all_return_dues.provider_id', '=', 'providers.id')
            ->where('providers.id', '=', $id)
            ->select('providers.name AS client_name', 'provider_pay_all_return_dues.date', 'provider_pay_all_return_dues.amount', 'money_accounts.name AS moneyAccountName', 'provider_pay_all_return_dues.details', 'currencies.code')
            ->get();


        return response()->json([
            'providerPayAllDue' => $providerPayAllDue,
            'providerPayAllReturnDue' => $providerPayAllReturnDue,
        ]);
    }

    public function getAllProviderPaymentSentReceived(Request $request, $id)
    {

        $providerPayAllDue = DB::table('provider_payment_sents')
            ->join('currencies', 'provider_payment_sents.currency_id', '=', 'currencies.id')
            ->join('money_accounts', 'provider_payment_sents.money_account_id', '=', 'money_accounts.id')
            ->join('providers', 'provider_payment_sents.supplier_id', '=', 'providers.id')
            ->where('providers.id', '=', $id)

            ->select('providers.name AS client_name', 'provider_payment_sents.date', 'provider_payment_sents.grandTotal AS amount', 'money_accounts.name AS moneyAccountName', 'provider_payment_sents.notes as details', 'currencies.code')
            ->get();

        $providerPayAllReturnDue = DB::table('provider_payment_receiveds')
            ->join('currencies', 'provider_payment_receiveds.currency_id', '=', 'currencies.id')
            ->join('money_accounts', 'provider_payment_receiveds.money_account_id', '=', 'money_accounts.id')
            ->join('providers', 'provider_payment_receiveds.supplier_id', '=', 'providers.id')
            ->where('providers.id', '=', $id)
            ->select('providers.name AS client_name', 'provider_payment_receiveds.date', 'provider_payment_receiveds.grandTotal AS amount', 'money_accounts.name AS moneyAccountName', 'provider_payment_receiveds.notes as details', 'currencies.code')
            ->get();


        return response()->json([
            'providerPayAllDue' => $providerPayAllDue,
            'providerPayAllReturnDue' => $providerPayAllReturnDue,
        ]);
    }




    public function merge_array_base_on_calculated_currency($values)
    {
        $final_amount = 0;
        foreach ($values as $value) {

            $final_amount += CurrencyService::getCalculatedCurrency($value->total_paid, $value->currency_id);
        }

        return $final_amount;
    }

    private function providerHasOpenBalance($providerId): bool
    {
        $hasPurchaseDue = Purchase::whereNull('deleted_at')
            ->where('provider_id', $providerId)
            ->whereColumn('GrandTotal', '>', 'paid_amount')
            ->exists();

        $hasPurchaseReturnDue = PurchaseReturn::whereNull('deleted_at')
            ->where('provider_id', $providerId)
            ->whereColumn('GrandTotal', '>', 'paid_amount')
            ->exists();

        $paymentSent = (float) providerPaymentSent::where('supplier_id', $providerId)
            ->sum('grandTotalInBaseCurrency');

        $paymentReceived = (float) providerPaymentReceived::where('supplier_id', $providerId)
            ->sum('grandTotalInBaseCurrency');

        $hasCashBalance = abs($paymentReceived - $paymentSent) > 0.0001;

        return $hasPurchaseDue || $hasPurchaseReturnDue || $hasCashBalance;
    }

    // --------------------------------------------------------------------
}
