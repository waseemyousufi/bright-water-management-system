<?php

namespace App\Http\Controllers;

use App\Http\Requests\PayCashClientRequest;
use App\Models\Client;
use App\Models\Setting;
use App\utils\helpers;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use App\Models\SaleReturn;
use App\Models\PaymentSaleReturns;
use App\Models\Sale;
use App\Models\PaymentSale;
use App\Services\CurrencyService;
use DB;
use Illuminate\Http\Request;
use App\Models\Currency;
use App\Models\CustomerPayAllDue;
use App\Models\CustomerPayAllReturnDue;
use App\Models\CustomerPaymentReceived;
use App\Models\CustomerPaymentsent;
use App\Models\MoneyAccount;
use Stripe\Customer;

class ClientController extends BaseController
{

    //------------- Get ALL Customers -------------\\

    public function index(request $request)
    {
        $this->authorizeForUser($request->user('api'), 'view', Client::class);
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
        $clients = Client::where('deleted_at', '=', null);

        //Multiple Filter
        $Filtred = $helpers->filter($clients, $columns, $param, $request)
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
        $clients = $Filtred->offset($offSet)
            ->limit($perPage)
            ->orderBy($order, $dir)
            ->get();

        foreach ($clients as $client) {


            // payment sent and receive queries start here
            $clientPaymentSent =  DB::table('customer_paymentsents')
                ->join('currencies', 'currencies.id', '=', 'customer_paymentsents.currency_id')
                ->selectRaw('currency_id,currencies.code, SUM(grandTotal) as total_paid')
                ->where('client_id', $client->id)
                ->groupBy('currency_id')
                ->get();



            $clientPaymentReceived =  DB::table('customer_payment_receiveds')
                ->join('currencies', 'currencies.id', '=', 'customer_payment_receiveds.currency_id')
                ->selectRaw('currency_id,currencies.code, SUM(grandTotal) as total_paid')
                ->where('client_id', $client->id)
                ->groupBy('currency_id')
                ->get();



            $amount_Sent_Received = $clientPaymentSent->map(function ($item) use ($clientPaymentReceived) {
                $matchingItem = $clientPaymentReceived->firstWhere('currency_id', $item->currency_id);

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





            // payment sent and receive queries end here




            // $item['total_amount'] = DB::table('sales')
            //     ->where('deleted_at', '=', null)
            //     ->where('client_id', $client->id)
            //     ->sum('GrandTotal');

            // dd($totalsAmount);


            // merge_array_base_on_calculated_currency

            // $item['total_amount'] = $this->merge_array_base_on_calculated_currency($totalsAmount);


            // $item['total_paid'] = DB::table('sales')
            //     ->where('sales.deleted_at', '=', null)
            //     ->where('sales.client_id', $client->id)
            //     ->sum('paid_amount');



            $totalsAmount = DB::table('sales')
                ->join('currencies', 'currencies.id', '=', 'sales.currency_id')
                ->selectRaw('currency_id,currencies.code, SUM(GrandTotal) as total_paid')
                ->where('sales.deleted_at', '=', null)
                ->where('client_id', $client->id)
                ->groupBy('currency_id')
                ->get();



            $totalsPaidAmount = DB::table('sales')
                ->join('currencies', 'currencies.id', '=', 'sales.currency_id')
                ->selectRaw('currency_id,currencies.code, SUM(paid_amount) as total_paid')
                ->where('sales.deleted_at', '=', null)
                ->where('client_id', $client->id)
                ->groupBy('currency_id')
                ->get();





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


            $all_amount_due = $amount_due;
            // $resultString = $result->map(function ($item) {
            //     return $item->total_paid . ' ' . $item->code;
            // })->implode(' | ');



            // $item['total_paid'] = $this->merge_array_base_on_calculated_currency($totalsPaidAmount);

            // $item['due'] = $item['total_amount'] - $item['total_paid'];
            // $item['due'] = $amount_due;

            // $item['cash_balance'] = $amount_Sent_Received;

            // $item['due'] = $item['due'];

            $total_amount_return = DB::table('sale_returns')
                ->join('currencies', 'currencies.id', '=', 'sale_returns.currency_id')
                ->selectRaw('currency_id , currencies.code ,  SUM(GrandTotal) as total_paid')
                ->where('sale_returns.deleted_at', '=', null)
                ->where('client_id', $client->id)
                ->groupBy('currency_id')
                ->get();

            // ->where('deleted_at', '=', null)
            // ->where('client_id', $client->id)
            // ->sum('GrandTotal');
            // $item['total_amount_return'] = $item['total_amount_return'];
            // $item['total_amount_return'] = $this->merge_array_base_on_calculated_currency($item['total_amount_return']);



            $total_paid_return = DB::table('sale_returns')
                ->join('currencies', 'currencies.id', '=', 'sale_returns.currency_id')
                ->selectRaw('currency_id, currencies.code, SUM(paid_amount) as total_paid')
                ->where('sale_returns.deleted_at', '=', null)
                ->where('client_id', $client->id)
                ->groupBy('currency_id')
                ->get();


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
            $currencies = Currency::whereNull('deleted_at')->get();
            $totalAmountDue = [];

            // dd($amount_due);

            foreach ($currencies as $currency) {


                $matchingItemDue = $amount_due->firstWhere('currency_id', $currency->id);
                $matchingItemReceived = $amount_Sent_Received->firstWhere('currency_id', $currency->id);
                $matchingItemReturnDue = $amount_return_due->firstWhere('currency_id', $currency->id);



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



                $totalAmountDue[] = $totalAmount . ' ' . $currency->code;
            }


            $totalAmountDue =  implode(' | ', $totalAmountDue);



            $amount_due = $amount_due->map(function ($item) {
                return $item['amountWithoutCurrency'] . ' ' . $item['code'];
            })->implode(' | ');

            $amount_Sent_Received = $amount_Sent_Received->map(function ($item) {
                return $item['amountWithoutCurrency'] . ' ' . $item['code'];
            })->implode(' | ');

            $amount_return_due = $amount_return_due->map(function ($item) {
                return $item['amountWithoutCurrency'] . ' ' . $item['code'];
            })->implode(' | ');



            // ->where('sale_returns.deleted_at', '=', null)
            // ->where('sale_returns.client_id', $client->id)
            // ->sum('paid_amount');


            // $item['total_paid_return'] = $this->merge_array_base_on_calculated_currency($item['total_paid_return']); 

            // $item['total_paid_return'] = $item['total_paid_return'];

            //     dd($amount_due,
            //     $amount_Sent_Received,
            //     $amount_return_due,
            //    $totalAmountDue);
            // $item['return_Due'] = $item['total_amount_return'] - $item['total_paid_return'];
            $item['due'] = $amount_due;
            $item['cash_balance'] = $amount_Sent_Received;
            $item['return_Due'] = $amount_return_due;
            $item['total_amount_Due'] = $totalAmountDue;

            $item['id'] = $client->id;
            $item['name'] = $client->name;
            $item['phone'] = $client->phone;
            $item['tax_number'] = $client->tax_number;
            $item['code'] = $client->code;
            $item['email'] = $client->email;
            $item['country'] = $client->country;

            $item['city'] = $client->city;
            $item['adresse'] = $client->adresse;
            $item['amount_due'] = $all_amount_due;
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
            'clients' => $data,
            'company_info' => $company_info,
            'totalRows' => $totalRows,
            'currency' => $currency,
            'moneyAccounts'  => $moneyAccounts

        ]);
    }

    //------------- Store new Customer -------------\\

    public function store(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'create', Client::class);

        $this->validate(
            $request,
            [
                'name' => 'required',
            ]
        );

        Client::create([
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

    //------------- Update Customer -------------\\

    public function update(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'update', Client::class);

        $this->validate(
            $request,
            [
                'name' => 'required',
            ]
        );

        Client::whereId($id)->update([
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

    //------------- delete client -------------\\

    public function destroy(Request $request, $id)
    {

        $this->authorizeForUser($request->user('api'), 'delete', Client::class);
        if ($this->customerHasOpenBalance($id)) {
            return response()->json([
                'success' => false,
                'message' => 'Customer cannot be deleted because it still has due or payment balance.',
            ], 422);
        }
        // CustomerPaymentsent::where('client_id',$id)->first()->delete();
        // CustomerPaymentReceived::where('client_id',$id)->first()->delete();
        $customerPayAllDues = CustomerPayAllDue::where('id', $id)->get();
        foreach ($customerPayAllDues as $customerPayAllDue) {
            $customerPayAllDue->delete();
        }

        $customerPayAllDues = CustomerPayAllReturnDue::where('id', $id)->get();
        foreach ($customerPayAllDues as $customerPayAllDue) {
            $customerPayAllDue->delete();
        }

        $clientPayments =  CustomerPaymentsent::where('client_id', $id)->get();
        foreach ($clientPayments as $providerSent) {
            $providerSent->delete();
        }

        $clientPayments =  CustomerPaymentReceived::where('client_id', $id)->get();
        foreach ($clientPayments as $providerSent) {
            $providerSent->delete();
        }

        Client::whereId($id)->update([
            'deleted_at' => Carbon::now(),
        ]);
        return response()->json(['success' => true]);
    }

    //-------------- Delete by selection  ---------------\\

    public function delete_by_selection(Request $request)
    {

        // dd($request->all());
        $this->authorizeForUser($request->user('api'), 'delete', Client::class);
        $selectedIds = $request->selectedIds;

        foreach ($selectedIds as $Client_id) {
            if ($this->customerHasOpenBalance($Client_id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'One or more customers cannot be deleted because they still have due or payment balance.',
                ], 422);
            }
        }

        foreach ($selectedIds as $Client_id) {
            Client::whereId($Client_id)->update([
                'deleted_at' => Carbon::now(),
            ]);


            $customerPayAllDues = CustomerPayAllDue::where('id', $Client_id)->get();
            foreach ($customerPayAllDues as $customerPayAllDue) {
                $customerPayAllDue->delete();
            }

            $customerPayAllDues = CustomerPayAllReturnDue::where('id', $Client_id)->get();
            foreach ($customerPayAllDues as $customerPayAllDue) {
                $customerPayAllDue->delete();
            }

            $clientPayments =  CustomerPaymentsent::where('client_id', $Client_id)->get();
            foreach ($clientPayments as $providerSent) {
                $providerSent->delete();
            }

            $clientPayments =  CustomerPaymentReceived::where('client_id', $Client_id)->get();
            foreach ($clientPayments as $providerSent) {
                $providerSent->delete();
            }
        }
        return response()->json(['success' => true]);
    }


    //------------- get Number Order Customer -------------\\

    public function getNumberOrder()
    {
        $last = DB::table('clients')->latest('id')->first();

        if ($last) {
            $code = $last->code + 1;
        } else {
            $code = 1;
        }
        return $code;
    }

    //------------- Get Clients Without Paginate -------------\\

    public function Get_Clients_Without_Paginate()
    {
        $clients = Client::where('deleted_at', '=', null)->get(['id', 'name', 'phone']);
        return response()->json($clients);
    }



    // import clients
    public function import_clients(Request $request)
    {
        $file_upload = $request->file('clients');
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

            //-- Create New Client
            foreach ($data as $key => $value) {
                $input['name'] = $value['name'];

                $validator = Validator::make($input, $rules);
                if (!$validator->fails()) {

                    Client::create([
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




    // client pay due
    public function clients_pay_due(Request $request)
    {

        // dd($request->money_account_id);
        // dd($request->all());

        $this->authorizeForUser($request->user('api'), 'pay_due', Client::class);


        if ($request['payment']['amount'] > 0) {








            // sales unpaid amount check
            $client_sales_dues = Sale::where('deleted_at', '=', null)
                ->where([
                    ['payment_statut', '!=', 'paid'],
                    ['client_id', $request['payment']['client_id']],
                ]);


            $client_sales_currency_ids = $client_sales_dues->groupBy('currency_id')->pluck('currency_id');

            $default_currency_id = $request['payment']['currency_id'];
            $client_sales_currency_ids = $client_sales_currency_ids->sortBy(function ($currency_id) use ($default_currency_id) {
                return $currency_id == $default_currency_id ? 0 : 1;
            });


            $paid_amount_total = $request['payment']['amount'];





            foreach ($client_sales_currency_ids as $key => $client_currency) {

                $client_sales_due = Sale::where('deleted_at', '=', null)
                    ->where([
                        ['payment_statut', '!=', 'paid'],
                        ['client_id', $request['payment']['client_id']],
                        ['currency_id', $client_currency]
                    ])->get();

                foreach ($client_sales_due as $key => $client_sale) {
                    if ($paid_amount_total == 0)
                        break;

                    $due = $client_sale->GrandTotal  - $client_sale->paid_amount;


                    $paid_amount_total = CurrencyService::convertFromOneCurrencyToAnotherCurrency($paid_amount_total, $default_currency_id, $client_sale->currency_id);


                    if ($paid_amount_total >= $due) {
                        $amount = $due;
                        $payment_status = 'paid';
                    } else {
                        $amount = $paid_amount_total;
                        $payment_status = 'partial';
                    }

                    // $amountShouldIncrement = CurrencyService::convertFromOneCurrencyToAnotherCurrency($amount, $client_sale->currency_id,$request->account['currency_id']);

                    MoneyAccount::where('id',$request->money_account_id)->increment('amount', $amount);
                    //   function should be called here only
                    $incrementMoneyAccount =
                        CurrencyService::incrementMoneyAccount(
                            $amount,
                            $default_currency_id,
                            $client_sale->currency_id,
                            $request->money_account_id
                        );

                    $payment_sale = new PaymentSale();
                    $payment_sale->sale_id = $client_sale->id;
                    $payment_sale->Ref = app('App\Http\Controllers\PaymentSalesController')->getNumberOrder();
                    $payment_sale->date = Carbon::now();
                    // $payment_sale->Reglement = $request['Reglement'];
                    $payment_sale->Reglement = "Cash";
                    $payment_sale->montant = $amount;
                    $payment_sale->change = 0;
                    $payment_sale->currency_id = $client_sale->currency_id;
                    $payment_sale->notes = $request['payment']['notes'];
                    $payment_sale->user_id = Auth::user()->id;
                    $payment_sale->money_account_id = $incrementMoneyAccount['money_account_id'];
                    $payment_sale->rate = $incrementMoneyAccount['rate'];
                    $payment_sale->Grand_Total_in_base_currency = $incrementMoneyAccount['Grand_Total_in_base_currency'];
                    $payment_sale->save();
                    $client_sale->paid_amount += $amount;

                    // $client_sale->currency_id = Currency::where('default_currency',true)->first()->id;
                    $client_sale->payment_statut = $payment_status;
                    $client_sale->save();

                    $paid_amount_total -= $amount;
                }
            }
            //    Currency::where('default_currency','=', true)->first()->id;


            $payAllDue = new CustomerPayAllDue();
            $payAllDue->date = $request['payment']['date'];
            $payAllDue->client_id = $request['payment']['client_id'];
            $payAllDue->amount = $request['payment']['amount'];
            $payAllDue->currency_id = $request['payment']['currency_id'];
            $payAllDue->money_account_id = $request->money_account_id;
            $payAllDue->details = $request['payment']['notes'];
            $payAllDue->save();
        }





        return response()->json(['success' => true]);
    }

    // public function clients_pay_due(Request $request)
    // {

    //     // dd($request->all());
    //     // dd($request->notes);

    //     $this->authorizeForUser($request->user('api'), 'pay_due', Client::class);


    //     if ($request['payment']['amount'] > 0) {


    //         // sales unpaid amount check
    //         $client_sales_due = Sale::where('deleted_at', '=', null)
    //             ->where([
    //                 ['payment_statut', '!=', 'paid'],
    //                 ['client_id', $request['payment']['client_id']],
    //                 ['currency_id', $request['payment']['currency_id']]
    //             ])->get();



    //         $paid_amount_total = $request['payment']['amount'];

    //         $default_currency_id = $request['payment']['currency_id'];
    //         //    Currency::where('default_currency','=', true)->first()->id;
    //         foreach ($client_sales_due as $key => $client_sale) {
    //             if ($paid_amount_total == 0)
    //                 break;

    //             $due = $client_sale->GrandTotal  - $client_sale->paid_amount;


    //             // $paid_amount_total = CurrencyService::convertFromOneCurrencyToAnotherCurrency($paid_amount_total, $default_currency_id, $client_sale->currency_id);


    //             if ($paid_amount_total >= $due) {
    //                 $amount = $due;
    //                 $payment_status = 'paid';
    //             } else {
    //                 $amount = $paid_amount_total;
    //                 $payment_status = 'partial';
    //             }

    //             info($paid_amount_total);
    //             info($amount);
    //             //   function should be called here only
    //             $incrementMoneyAccount =
    //                 CurrencyService::incrementMoneyAccount(
    //                     $amount,
    //                     $default_currency_id,
    //                     $client_sale->currency_id,
    //                     $request->money_account_id
    //                 );

    //                 // dd($incrementMoneyAccount);

    //             $payment_sale = new PaymentSale();
    //             $payment_sale->sale_id = $client_sale->id;
    //             $payment_sale->Ref = app('App\Http\Controllers\PaymentSalesController')->getNumberOrder();
    //             $payment_sale->date = Carbon::now();
    //             // $payment_sale->Reglement = $request['Reglement'];
    //             $payment_sale->Reglement = "Cash";
    //             $payment_sale->montant = $amount;
    //             $payment_sale->change = 0;
    //             $payment_sale->currency_id = $client_sale->currency_id;
    //             $payment_sale->notes = $request['payment']['notes'];
    //             $payment_sale->user_id = Auth::user()->id;
    //             $payment_sale->money_account_id = $incrementMoneyAccount['money_account_id'];
    //             $payment_sale->rate = $incrementMoneyAccount['rate'];
    //             $payment_sale->Grand_Total_in_base_currency = $incrementMoneyAccount['Grand_Total_in_base_currency'];
    //             $payment_sale->save();
    //             $client_sale->paid_amount += $amount;

    //             // $client_sale->currency_id = Currency::where('default_currency',true)->first()->id;
    //             $client_sale->payment_statut = $payment_status;
    //             $client_sale->save();

    //             $paid_amount_total -= $amount;
    //         }


    //         $payAllDue = new CustomerPayAllDue();
    //         $payAllDue->date = $request['payment']['date'];
    //         $payAllDue->client_id = $request['payment']['client_id'];
    //         $payAllDue->amount = $request['payment']['amount'];
    //         $payAllDue->currency_id = $request['payment']['currency_id'];
    //         $payAllDue->money_account_id = $request->money_account_id;


    //         $payAllDue->details = $request['payment']['notes'];
    //         $payAllDue->save();
    //     }





    //     return response()->json(['success' => true]);
    // }
    //------------- clients_pay_sale_return_due -------------\\

    // public function pay_sale_return_due(Request $request)
    // {


    //     $this->authorizeForUser($request->user('api'), 'pay_sale_return_due', Client::class);

    //     if ($request['amount'] > 0) {
    //         $client_sell_return_due = SaleReturn::where('deleted_at', '=', null)
    //             ->where([
    //                 ['payment_statut', '!=', 'paid'],
    //                 ['client_id', $request->client_id]
    //             ])->get();



    //         $paid_amount_total = $request->amount;
    //         // $default_currency_id= Currency::where('default_currency','=', true)->first()->id;
    //         MoneyAccount::find($request->money_account_id)->decrement('amount', $paid_amount_total);
    //         // $default_currency_id = Currency::where('default_currency', '=', true)->first()->id;
    //         $default_currency_id = $request->currency_id;
    //         foreach ($client_sell_return_due as $key => $client_sale_return) {
    //             if ($paid_amount_total == 0)
    //                 break;
    //             $due = $client_sale_return->GrandTotal  - $client_sale_return->paid_amount;
    //             $paid_amount_total = CurrencyService::convertFromOneCurrencyToAnotherCurrency($paid_amount_total, $default_currency_id, $client_sale_return->currency_id);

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
    //                     $client_sale_return->currency_id,
    //                     $request->money_account_id
    //                 );


    //             $payment_sale_return = new PaymentSaleReturns();
    //             $payment_sale_return->sale_return_id = $client_sale_return->id;
    //             $payment_sale_return->Ref = app('App\Http\Controllers\PaymentSaleReturnsController')->getNumberOrder();
    //             $payment_sale_return->date = Carbon::now();
    //             // $payment_sale_return->Reglement = $request['Reglement'];
    //             $payment_sale_return->Reglement = 'Cash';
    //             $payment_sale_return->montant = $amount;
    //             $payment_sale_return->change = 0;

    //             $payment_sale_return->currency_id = $client_sale_return->currency_id;

    //             $payment_sale_return->notes = $request['notes'];
    //             $payment_sale_return->user_id = Auth::user()->id;
    //             $payment_sale_return->money_account_id = $decrementedMoneyAccount['money_account_id'];
    //             $payment_sale_return->rate = $decrementedMoneyAccount['rate'];
    //             $payment_sale_return->Grand_Total_in_base_currency = $decrementedMoneyAccount['Grand_Total_in_base_currency'];
    //             $payment_sale_return->save();


    //             $client_sale_return->paid_amount += $amount;
    //             $client_sale_return->payment_statut = $payment_status;
    //             $client_sale_return->save();

    //             $paid_amount_total -= $amount;
    //         }


    //         $payAllDue = new CustomerPayAllReturnDue();
    //         $payAllDue->date = Carbon::now();
    //         $payAllDue->client_id = $request->client_id;
    //         $payAllDue->amount = $request->amount;
    //         $payAllDue->currency_id = $request->currency_id;
    //         $payAllDue->money_account_id = $request->money_account_id;
    //         $payAllDue->details = $request->notes;
    //         $payAllDue->save();
    //     }

    //     return response()->json(['success' => true]);
    // }

    public function pay_sale_return_due(Request $request)
    {


        $this->authorizeForUser($request->user('api'), 'pay_sale_return_due', Client::class);

        if ($request['amount'] > 0) {
            $client_sell_return_due = SaleReturn::where('deleted_at', '=', null)
                ->where([
                    ['payment_statut', '!=', 'paid'],
                    ['client_id', $request->client_id]
                ]);

                
                $client_sales_currency_ids = $client_sell_return_due->groupBy('currency_id')->pluck('currency_id');

                $default_currency_id = $request->currency_id;
                $client_sales_currency_ids = $client_sales_currency_ids->sortBy(function ($currency_id) use ($default_currency_id) {
                    return $currency_id == $default_currency_id ? 0 : 1;
                });

            $paid_amount_total = $request->amount;
            // $default_currency_id= Currency::where('default_currency','=', true)->first()->id;
            // MoneyAccount::find($request->money_account_id)->decrement('amount', $paid_amount_total);
            // $default_currency_id = Currency::where('default_currency', '=', true)->first()->id;
            foreach ($client_sales_currency_ids as $key => $client_currency) {
                $client_sell_return_due = SaleReturn::where('deleted_at', '=', null)
                ->where([
                    ['payment_statut', '!=', 'paid'],
                    ['client_id', $request->client_id],
                    ['currency_id', $client_currency]
                ])->get();
                foreach ($client_sell_return_due as $key => $client_sale_return) {
                    if ($paid_amount_total == 0)
                        break;
                    $due = $client_sale_return->GrandTotal  - $client_sale_return->paid_amount;
                    $paid_amount_total = CurrencyService::convertFromOneCurrencyToAnotherCurrency($paid_amount_total, $default_currency_id, $client_sale_return->currency_id);
    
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
                            $client_sale_return->currency_id,
                            $request->money_account_id
                        );
    
    
                    $payment_sale_return = new PaymentSaleReturns();
                    $payment_sale_return->sale_return_id = $client_sale_return->id;
                    $payment_sale_return->Ref = app('App\Http\Controllers\PaymentSaleReturnsController')->getNumberOrder();
                    $payment_sale_return->date = Carbon::now();
                    // $payment_sale_return->Reglement = $request['Reglement'];
                    $payment_sale_return->Reglement = 'Cash';
                    $payment_sale_return->montant = $amount;
                    $payment_sale_return->change = 0;
    
                    $payment_sale_return->currency_id = $client_sale_return->currency_id;
    
                    $payment_sale_return->notes = $request['notes'];
                    $payment_sale_return->user_id = Auth::user()->id;
                    $payment_sale_return->money_account_id = $decrementedMoneyAccount['money_account_id'];
                    $payment_sale_return->rate = $decrementedMoneyAccount['rate'];
                    $payment_sale_return->Grand_Total_in_base_currency = $decrementedMoneyAccount['Grand_Total_in_base_currency'];
                    $payment_sale_return->save();
    
    
                    $client_sale_return->paid_amount += $amount;
                    $client_sale_return->payment_statut = $payment_status;
                    $client_sale_return->save();
    
                    $paid_amount_total -= $amount;
                }
            }


            $payAllDue = new CustomerPayAllReturnDue();
            $payAllDue->date = Carbon::now();
            $payAllDue->client_id = $request->client_id;
            $payAllDue->amount = $request->amount;
            $payAllDue->currency_id = $request->currency_id;
            $payAllDue->money_account_id = $request->money_account_id;
            $payAllDue->details = $request->notes;
            $payAllDue->save();
        }

        return response()->json(['success' => true]);
    }



    public function custmerPaymentSent(PayCashClientRequest $request)
    {

        $validatedData = $request->validated();

        $validatedData['grandTotalInBaseCurrency'] = CurrencyService::convertFromOneCurrencyToAnotherCurrency($validatedData['grandTotal'], $validatedData['currency_id'], Currency::where('base_currency', true)->first()->id);

        $customerPaymentSent = CustomerPaymentsent::create($validatedData);


        MoneyAccount::find($customerPaymentSent->money_account_id)->decrement('amount', $customerPaymentSent->grandTotal);

        return response()->json(['success' => true]);
    }


    public function custmerPaymentReceived(PayCashClientRequest $request)
    {


        $validatedData = $request->validated();
        $validatedData['grandTotalInBaseCurrency'] = CurrencyService::convertFromOneCurrencyToAnotherCurrency($validatedData['grandTotal'], $validatedData['currency_id'], Currency::where('base_currency', true)->first()->id);

        $customerPaymentReceived = CustomerPaymentReceived::create($validatedData);

        MoneyAccount::find($customerPaymentReceived->money_account_id)->increment('amount', $customerPaymentReceived->grandTotal);

        return response()->json(['success' => true]);
    }


    public function getAllPaidDue(Request $request, $id)
    {

        $customerPayAllDue = DB::table('customer_pay_all_dues')
            ->join('currencies', 'customer_pay_all_dues.currency_id', '=', 'currencies.id')
            ->join('money_accounts', 'customer_pay_all_dues.money_account_id', '=', 'money_accounts.id')
            ->join('clients', 'customer_pay_all_dues.client_id', '=', 'clients.id')
            ->where('clients.id', '=', $id)

            ->select('clients.name AS client_name', 'customer_pay_all_dues.date', 'customer_pay_all_dues.amount', 'money_accounts.name AS moneyAccountName', 'customer_pay_all_dues.details', 'currencies.code')
            ->get();

        $customerPayAllReturnDue = DB::table('customer_pay_all_return_dues')
            ->join('currencies', 'customer_pay_all_return_dues.currency_id', '=', 'currencies.id')
            ->join('money_accounts', 'customer_pay_all_return_dues.money_account_id', '=', 'money_accounts.id')
            ->join('clients', 'customer_pay_all_return_dues.client_id', '=', 'clients.id')
            ->where('clients.id', '=', $id)
            ->select('clients.name AS client_name', 'customer_pay_all_return_dues.date', 'customer_pay_all_return_dues.amount', 'money_accounts.name AS moneyAccountName', 'customer_pay_all_return_dues.details', 'currencies.code')
            ->get();


        return response()->json([
            'customerPayAllDue' => $customerPayAllDue,
            'customerPayAllReturnDue' => $customerPayAllReturnDue,
        ]);
    }



    public function getAllCustomerPaymentSentReceived(Request $request, $id)
    {

        $customerPayAllDue = DB::table('customer_paymentsents')
            ->join('currencies', 'customer_paymentsents.currency_id', '=', 'currencies.id')
            ->join('money_accounts', 'customer_paymentsents.money_account_id', '=', 'money_accounts.id')
            ->join('clients', 'customer_paymentsents.client_id', '=', 'clients.id')
            ->where('clients.id', '=', $id)

            ->select('clients.name AS client_name', 'customer_paymentsents.date', 'customer_paymentsents.grandTotal AS amount', 'money_accounts.name AS moneyAccountName', 'customer_paymentsents.notes as details', 'currencies.code')
            ->get();

        $customerPayAllReturnDue = DB::table('customer_payment_receiveds')
            ->join('currencies', 'customer_payment_receiveds.currency_id', '=', 'currencies.id')
            ->join('money_accounts', 'customer_payment_receiveds.money_account_id', '=', 'money_accounts.id')
            ->join('clients', 'customer_payment_receiveds.client_id', '=', 'clients.id')
            ->where('clients.id', '=', $id)
            ->select('clients.name AS client_name', 'customer_payment_receiveds.date', 'customer_payment_receiveds.grandTotal AS amount', 'money_accounts.name AS moneyAccountName', 'customer_payment_receiveds.notes as details', 'currencies.code')
            ->get();


        return response()->json([
            'customerPayAllDue' => $customerPayAllDue,
            'customerPayAllReturnDue' => $customerPayAllReturnDue,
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

    private function customerHasOpenBalance($clientId): bool
    {
        $hasSalesDue = Sale::whereNull('deleted_at')
            ->where('client_id', $clientId)
            ->whereColumn('GrandTotal', '>', 'paid_amount')
            ->exists();

        $hasSaleReturnDue = SaleReturn::whereNull('deleted_at')
            ->where('client_id', $clientId)
            ->whereColumn('GrandTotal', '>', 'paid_amount')
            ->exists();

        $paymentSent = (float) CustomerPaymentsent::where('client_id', $clientId)
            ->sum('grandTotalInBaseCurrency');

        $paymentReceived = (float) CustomerPaymentReceived::where('client_id', $clientId)
            ->sum('grandTotalInBaseCurrency');

        $hasCashBalance = abs($paymentSent - $paymentReceived) > 0.0001;

        return $hasSalesDue || $hasSaleReturnDue || $hasCashBalance;
    }
}
