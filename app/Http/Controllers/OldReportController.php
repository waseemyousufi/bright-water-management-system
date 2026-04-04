<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Expense;
use App\Models\Unit;
use App\Models\PaymentPurchase;
use App\Models\PaymentPurchaseReturns;
use App\Models\PaymentSale;
use App\Models\PaymentSaleReturns;
use App\Models\Product;
use App\Models\Transfer;
use App\Models\TransferDetail;
use App\Models\Adjustment;
use App\Models\AdjustmentDetail;
use App\Models\ProductVariant;
use App\Models\product_warehouse;
use App\Models\Provider;
use App\Models\Purchase;
use App\Models\Setting;
use App\Models\PurchaseDetail;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnDetails;
use App\Models\Quotation;
use App\Models\QuotationDetail;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\SaleReturn;
use App\Models\SaleReturnDetails;
use App\Models\User;
use App\Models\UserWarehouse;
use App\Models\Warehouse;
use App\utils\helpers;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use DB;
use App\Services\ProductService;
use App\Services\CurrencyService;
use App\Models\Currency;
use App\Models\MoneyAccount;


use Illuminate\Support\Facades\Log;
use App\Models\sales_purchase_expiryDate;

class ReportController extends BaseController
{


    //----------- Get Last 5 Sales --------------\\

    public function Get_last_Sales()
    {

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $Sales = Sale::with('details', 'client', 'facture')->where('deleted_at', '=', null)
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();

        foreach ($Sales as $Sale) {

            $item['Ref'] = $Sale['Ref'];
            $item['statut'] = $Sale['statut'];
            $item['client_name'] = $Sale['client']['name'];
            $item['GrandTotal'] = CurrencyService::getCurrency($Sale['GrandTotal'], $Sale['currency_id']);
            $item['paid_amount'] = CurrencyService::getCurrency($Sale['paid_amount'], $Sale['currency_id']);
            $item['due'] = CurrencyService::getCurrency($Sale['GrandTotal'] - $Sale['paid_amount'], $Sale['currency_id']);
            $item['payment_status'] = $Sale['payment_statut'];

            $data[] = $item;
        }

        return response()->json($data);
    }


    //----------------- Customers Report -----------------------\\

    public function Client_Report(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_customers', Client::class);

        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField;
        $dir = $request->SortType;
        $data = array();

        $clients = Client::where('deleted_at', '=', null)
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('name', 'LIKE', "%{$request->search}%")
                        ->orWhere('code', 'LIKE', "%{$request->search}%")
                        ->orWhere('phone', 'LIKE', "%{$request->search}%");
                });
            });

        $totalRows = $clients->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $clients = $clients->offset($offSet)
            ->limit($perPage)
            ->orderBy($order, $dir)
            ->get();

        $totalAmount = 0;
        $totalPaid = 0;
        $totalSaleDue = 0;
        $totalSaleReturnDue = 0;

        $default_currency = Currency::where('default_currency', '=', true)->first();
        foreach ($clients as $client) {

            $item['total_sales'] = DB::table('sales')
                ->where('deleted_at', '=', null)
                ->where('client_id', $client->id)
                ->count();


            $total_amounts = DB::table('sales')
                ->where('sales.deleted_at', '=', null)
                ->where('client_id', $client->id)
                ->join('currencies as source_currency', 'sales.currency_id', '=', 'source_currency.id')
                ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
                ->select(

                    DB::raw('ROUND(SUM(GrandTotal  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
                )
                ->first();


            $item['total_amount'] = $total_amounts->total;


            // ----------------------------------------------------------------


            $total_paids = DB::table('sales')
                ->where('sales.deleted_at', '=', null)
                ->where('client_id', $client->id)
                ->join('currencies as source_currency', 'sales.currency_id', '=', 'source_currency.id')
                ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
                ->select(

                    DB::raw('ROUND(SUM(paid_amount  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
                )
                ->first();


            $item['total_paid'] = $total_paids->total;
            // $item['total_paid'] =  $this->getTheCalculatedCurrencyAmount($total_paids);

            $item['due'] = $item['total_amount'] - $item['total_paid'];

            // ----------------------------------------------------------------

            $total_amount_returns = DB::table('sale_returns')
                ->where('sale_returns.deleted_at', '=', null)
                ->where('client_id', $client->id)
                ->join('currencies as source_currency', 'sale_returns.currency_id', '=', 'source_currency.id')
                ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
                ->select(

                    DB::raw('ROUND(SUM(GrandTotal  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
                )
                ->first();



            $item['total_amount_return'] = $total_amount_returns->total;





            // ----------------------------------------------------------------


            $total_paid_returns = DB::table('sale_returns')
                ->where('sale_returns.deleted_at', '=', null)
                ->where('sale_returns.client_id', $client->id)
                ->join('currencies as source_currency', 'sale_returns.currency_id', '=', 'source_currency.id')
                ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
                ->select(

                    DB::raw('ROUND(SUM(paid_amount  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
                )
                ->first();

            $item['total_paid_return'] = $total_paid_returns->total;

            // --------------------------------------------------------------------


            // $totalSaleDue +=

            $item['return_Due'] = $item['total_amount_return'] - $item['total_paid_return'];
            $totalAmount += $item['total_amount'];
            $totalPaid += $item['total_paid'];
            $totalSaleDue += $item['due'];
            $totalSaleReturnDue += $item['return_Due'];

            $item['return_Due'] .= ' ' .  $default_currency->code;
            $item['total_paid_return'] .= ' ' .  $default_currency->code;
            $item['total_amount_return'] .= ' ' .  $default_currency->code;
            $item['total_amount'] .=  ' ' . $default_currency->code;
            $item['total_paid'] .=  ' ' . $default_currency->code;
            $item['due'] .=  ' ' . $default_currency->code;



            $item['name'] = $client->name;
            $item['phone'] = $client->phone;
            $item['code'] = $client->code;
            $item['id'] = $client->id;

            $data[] = $item;
        }



        return response()->json([
            'report' => $data,
            'totalRows' => $totalRows,
            'totalAmount' => $totalAmount . ' ' .  $default_currency->code,
            'totalPaid' => $totalPaid . ' ' .  $default_currency->code,
            'totalSaleDue' => $totalSaleDue . ' ' .  $default_currency->code,
            'totalSaleReturnDue' => $totalSaleReturnDue . ' ' .  $default_currency->code,
        ]);
    }

    //----------------- Customers Report By ID-----------------------\\

    public function Client_Report_detail(request $request, $id)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_customers', Client::class);

        $default_currency = Currency::where('default_currency', '=', true)->first();

        $client = Client::where('deleted_at', '=', null)->findOrFail($id);

        $data['total_sales'] = DB::table('sales')->where('deleted_at', '=', null)->where('client_id', $id)->count();



        $total_Grand_amount = DB::table('sales')
            ->where('sales.deleted_at', '=', null)
            ->where('client_id', $client->id)
            ->join('currencies as source_currency', 'sales.currency_id', '=', 'source_currency.id')
            ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
            ->select(

                DB::raw('ROUND(SUM(GrandTotal  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
            )
            ->first();

        $data['total_amount'] = $total_Grand_amount->total;


        $total_paids = DB::table('sales')
            ->where('sales.deleted_at', '=', null)
            ->where('client_id', $client->id)
            ->join('currencies as source_currency', 'sales.currency_id', '=', 'source_currency.id')
            ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
            ->select(

                DB::raw('ROUND(SUM(paid_amount  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
            )
            ->first();

        $data['total_paid'] = $total_paids->total;

        $data['due'] = $data['total_amount'] - $data['total_paid'];

        $data['total_amount'] .= ' ' . $default_currency->code;
        $data['total_paid'] .= ' ' . $default_currency->code;
        $data['due'] .= ' ' . $default_currency->code;



        return response()->json(['report' => $data]);
    }

    //----------------- Provider Report By ID-----------------------\\

    public function Provider_Report_detail(request $request, $id)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_suppliers', Provider::class);

        $provider = Provider::where('deleted_at', '=', null)->findOrFail($id);

        $data['total_purchase'] = DB::table('purchases')->where('deleted_at', '=', null)->where('provider_id', $id)->count();

        $default_currency = Currency::where('default_currency', '=', true)->first();




        $total_Grand_amount = DB::table('purchases')
            ->where('purchases.deleted_at', '=', null)
            ->where('provider_id', $id)
            ->join('currencies as source_currency', 'purchases.currency_id', '=', 'source_currency.id')
            ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
            ->select(

                DB::raw('ROUND(SUM(GrandTotal  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
            )
            ->first();

        $data['total_amount'] = $total_Grand_amount->total;

        // --------------------------------------------------------------------


        $total_Grand_paid = DB::table('purchases')
            ->where('purchases.deleted_at', '=', null)
            ->where('provider_id', $id)
            ->join('currencies as source_currency', 'purchases.currency_id', '=', 'source_currency.id')
            ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
            ->select(

                DB::raw('ROUND(SUM(paid_amount / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
            )
            ->first();


        $data['total_paid'] = $total_Grand_paid->total;




        $data['due'] = $data['total_amount'] - $data['total_paid'];
        $data['total_amount'] .= ' ' . $default_currency->code;
        $data['total_paid'] .= ' ' . $default_currency->code;
        $data['due'] .= ' ' . $default_currency->code;

        return response()->json(['report' => $data]);
    }

    //-------------------- Get Sales By Clients -------------\\

    public function Sales_Client(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_customers', Client::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $sales = Sale::where('deleted_at', '=', null)->with('client', 'warehouse')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->where('client_id', $request->id)
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('statut', 'LIKE', "%{$request->search}%")
                        ->orWhere('payment_statut', 'like', "%{$request->search}%")
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('warehouse', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('client', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });

        $totalRows = $sales->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $sales = $sales->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        $data = [];
        foreach ($sales as $sale) {
            $item['id'] = $sale->id;
            $item['date'] = $sale->date;
            $item['Ref'] = $sale->Ref;
            $item['warehouse_name'] = $sale['warehouse']->name;
            $item['client_name'] = $sale['client']->name;
            $item['statut'] = $sale->statut;

            $item['GrandTotal'] = $sale->GrandTotal . ' ' . CurrencyService::getStoredCurrency($sale->currency_id);

            $item['paid_amount'] = $sale->paid_amount . ' ' . CurrencyService::getStoredCurrency($sale->currency_id);

            $item['due'] = $sale->GrandTotal - $sale->paid_amount . ' ' . CurrencyService::getStoredCurrency($sale->currency_id);

            $item['payment_status'] = $sale->payment_statut;

            $item['shipping_status'] = $sale->shipping_status;

            $data[] = $item;
        }
        return response()->json([
            'totalRows' => $totalRows,
            'sales' => $data,
        ]);
    }

    //-------------------- Get Payments By Clients -------------\\

    public function Payments_Client(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_customers', Client::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $payments = DB::table('payment_sales')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('payment_sales.user_id', '=', Auth::user()->id);
                }
            })
            ->where('payment_sales.deleted_at', '=', null)
            ->leftJoin('currencies', 'payment_sales.currency_id', '=', 'currencies.id') // Left join with currencies table
            ->join('sales', 'payment_sales.sale_id', '=', 'sales.id')
            ->where('sales.client_id', $request->id)
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('payment_sales.Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('payment_sales.date', 'LIKE', "%{$request->search}%")
                        ->orWhere('payment_sales.Reglement', 'LIKE', "%{$request->search}%");
                });
            })
            ->select(
                'payment_sales.date',
                'payment_sales.Ref AS Ref',
                'sales.Ref AS Sale_Ref',
                'payment_sales.Reglement',
                'payment_sales.montant',
                DB::raw('CONCAT(payment_sales.montant, " ", currencies.code) AS montant'), // Concatenate montant and currency

            );



        $totalRows = $payments->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $payments = $payments->offset($offSet)
            ->limit($perPage)
            ->orderBy('payment_sales.id', 'desc')
            ->get();

        return response()->json([
            'payments' => $payments,
            'totalRows' => $totalRows,
        ]);
    }

    //-------------------- Get Quotations By Clients -------------\\

    public function Quotations_Client(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_customers', Client::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');
        $data = array();

        $Quotations = Quotation::with('client', 'warehouse')
            ->where('deleted_at', '=', null)
            ->where('client_id', $request->id)
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            //Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('statut', 'LIKE', "%{$request->search}%")
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('warehouse', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('client', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });

        $totalRows = $Quotations->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $Quotations = $Quotations->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($Quotations as $Quotation) {

            $item['id'] = $Quotation->id;
            $item['date'] = $Quotation->date;
            $item['Ref'] = $Quotation->Ref;
            $item['statut'] = $Quotation->statut;
            $item['warehouse_name'] = $Quotation['warehouse']->name;
            $item['client_name'] = $Quotation['client']->name;
            $item['GrandTotal'] = CurrencyService::getCurrency($Quotation->GrandTotal, $Quotation->currency_id);

            $data[] = $item;
        }

        return response()->json([
            'quotations' => $data,
            'totalRows' => $totalRows,
        ]);
    }

    //-------------------- Get Returns By Client -------------\\

    public function Returns_Client(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_customers', Client::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = array();

        //  Check If User Has Permission Show All Records
        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $SaleReturn = SaleReturn::where('deleted_at', '=', null)->with('sale', 'client', 'warehouse')
            ->where('client_id', $request->id)
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('statut', 'LIKE', "%{$request->search}%")
                        ->orWhere('payment_statut', 'like', "$request->search")
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('client', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('sale', function ($q) use ($request) {
                                $q->where('Ref', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('warehouse', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });

        $totalRows = $SaleReturn->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $SaleReturn = $SaleReturn->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($SaleReturn as $Sale_Return) {
            $item['id'] = $Sale_Return->id;
            $item['Ref'] = $Sale_Return->Ref;
            $item['statut'] = $Sale_Return->statut;
            $item['client_name'] = $Sale_Return['client']->name;
            $item['sale_ref'] = $Sale_Return['sale'] ? $Sale_Return['sale']->Ref : '---';
            $item['sale_id'] = $Sale_Return['sale'] ? $Sale_Return['sale']->id : NULL;
            $item['warehouse_name'] = $Sale_Return['warehouse']->name;
            $item['GrandTotal'] = $Sale_Return->GrandTotal . ' ' . CurrencyService::getStoredCurrency($Sale_Return->currency_id);
            $item['paid_amount'] = $Sale_Return->paid_amount . ' ' . CurrencyService::getStoredCurrency($Sale_Return->currency_id);
            $item['due'] = $Sale_Return->GrandTotal - $Sale_Return->paid_amount . ' ' . CurrencyService::getStoredCurrency($Sale_Return->currency_id);
            $item['payment_status'] = $Sale_Return->payment_statut;

            $data[] = $item;
        }

        return response()->json([
            'totalRows' => $totalRows,
            'returns_customer' => $data,
        ]);
    }



    //------------- Show Report Purchases ----------\\

    public function Report_Purchases(request $request)
    {
        $this->authorizeForUser($request->user('api'), 'ReportPurchases', Purchase::class);

        $default_currency = Currency::where('default_currency', '=', true)->first();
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
        );
        $columns = array(
            0 => 'Ref',
            1 => 'statut',
            2 => 'provider_id',
            3 => 'payment_statut',
            4 => 'warehouse_id',
        );
        $data = array();
        $total = 0;

        $Purchases = Purchase::select('purchases.*')
            ->with('facture', 'provider', 'warehouse')
            ->join('providers', 'purchases.provider_id', '=', 'providers.id')
            ->where('purchases.deleted_at', '=', null)
            ->whereBetween('purchases.date', array($request->from, $request->to));

        //  Check If User Has Permission Show All Records
        $Purchases = $helpers->Show_Records($Purchases);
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
            ->orderBy('purchases.' . $order, $dir)
            ->get();

        $totalAmount = 0;
        $totalDue = 0;
        $totalPaid = 0;
        foreach ($Purchases as $Purchase) {

            $item['id'] = $Purchase->id;
            $item['date'] = $Purchase->date;
            $item['Ref'] = $Purchase->Ref;
            $item['warehouse_name'] = $Purchase['warehouse']->name;
            $item['discount'] = $Purchase->discount;
            $item['shipping'] = $Purchase->shipping;
            $item['statut'] = $Purchase->statut;
            $item['provider_name'] = $Purchase['provider']->name;
            $item['provider_email'] = $Purchase['provider']->email;
            $item['provider_tele'] = $Purchase['provider']->phone;
            $item['provider_code'] = $Purchase['provider']->code;
            $item['provider_adr'] = $Purchase['provider']->adresse;
            $item['GrandTotal'] = $Purchase['GrandTotal'] . ' ' . CurrencyService::getStoredCurrency($Purchase->currency_id);
            $item['paid_amount'] = $Purchase['paid_amount'] . ' ' . CurrencyService::getStoredCurrency($Purchase->currency_id);
            $item['due'] = $Purchase['GrandTotal'] - $Purchase['paid_amount'] . ' ' . CurrencyService::getStoredCurrency($Purchase->currency_id);
            $item['payment_status'] = $Purchase['payment_statut'];

            $totalAmount += CurrencyService::getCalculatedCurrency($Purchase['GrandTotal'], $Purchase->currency_id);
            $totalDue += CurrencyService::getCalculatedCurrency($Purchase['GrandTotal'] - $Purchase['paid_amount'], $Purchase->currency_id);
            $totalPaid += CurrencyService::getCalculatedCurrency($Purchase['paid_amount'], $Purchase->currency_id);

            $data[] = $item;
        }

        $suppliers = provider::where('deleted_at', '=', null)->get(['id', 'name']);

        //get warehouses assigned to user
        $user_auth = auth()->user();
        if ($user_auth->is_all_warehouses) {
            $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
        } else {
            $warehouses_id = UserWarehouse::where('user_id', $user_auth->id)->pluck('warehouse_id')->toArray();
            $warehouses = Warehouse::where('deleted_at', '=', null)->whereIn('id', $warehouses_id)->get(['id', 'name']);
        }

        return response()->json([
            'totalRows' => $totalRows,
            'purchases' => $data,
            'suppliers' => $suppliers,
            'warehouses' => $warehouses,
            'totalAmount' => $totalAmount . ' ' . $default_currency->code,
            'totalDue' => $totalDue . ' ' . $default_currency->code,
            'totalPaid' => $totalPaid . ' ' . $default_currency->code,
        ]);
    }

    //------------- Show Report SALES -----------\\

    public function Report_Sales(request $request)
    {
        $this->authorizeForUser($request->user('api'), 'Reports_sales', Sale::class);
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
        );
        $columns = array(
            0 => 'Ref',
            1 => 'statut',
            2 => 'client_id',
            3 => 'payment_statut',
            4 => 'warehouse_id',
        );

        $data = array();

        $Sales = Sale::select('sales.*')
            ->with('facture', 'client', 'warehouse')
            ->join('clients', 'sales.client_id', '=', 'clients.id')
            ->where('sales.deleted_at', '=', null)
            ->whereBetween('sales.date', array($request->from, $request->to));

        //  Check If User Has Permission Show All Records
        $Sales = $helpers->Show_Records($Sales);
        //Multiple Filter
        $Filtred = $helpers->filter($Sales, $columns, $param, $request)
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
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
            ->orderBy('sales.' . $order, $dir)
            ->get();

        $totalSales = 0;
        $totalDue = 0;
        $totalPaid = 0;
        foreach ($Sales as $Sale) {

            $item['id'] = $Sale['id'];
            $item['date'] = $Sale['date'];
            $item['Ref'] = $Sale['Ref'];
            $item['statut'] = $Sale['statut'];
            $item['discount'] = $Sale['discount'];
            $item['shipping'] = $Sale['shipping'];
            $item['warehouse_name'] = $Sale['warehouse']['name'];
            $item['client_name'] = $Sale['client']['name'];
            $item['client_email'] = $Sale['client']['email'];
            $item['client_tele'] = $Sale['client']['phone'];
            $item['client_code'] = $Sale['client']['code'];
            $item['client_adr'] = $Sale['client']['adresse'];
            $item['GrandTotal'] = $Sale['GrandTotal'] . ' ' . CurrencyService::getStoredCurrency($Sale->currency_id);
            $item['paid_amount'] = $Sale['paid_amount'] . ' ' . CurrencyService::getStoredCurrency($Sale->currency_id);
            $item['due'] = $Sale['GrandTotal'] - $Sale['paid_amount'] . ' ' . CurrencyService::getStoredCurrency($Sale->currency_id);
            $item['payment_status'] = $Sale['payment_statut'];

            $totalSales += CurrencyService::getCalculatedCurrency($Sale['GrandTotal'], $Sale->currency_id);
            $totalDue += CurrencyService::getCalculatedCurrency($Sale['GrandTotal'] - $Sale['paid_amount'], $Sale->currency_id);
            $totalPaid += CurrencyService::getCalculatedCurrency($Sale['paid_amount'], $Sale->currency_id);

            $data[] = $item;
        }

        $customers = client::where('deleted_at', '=', null)->get(['id', 'name']);

        //get warehouses assigned to user
        $user_auth = auth()->user();
        if ($user_auth->is_all_warehouses) {
            $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
        } else {
            $warehouses_id = UserWarehouse::where('user_id', $user_auth->id)->pluck('warehouse_id')->toArray();
            $warehouses = Warehouse::where('deleted_at', '=', null)->whereIn('id', $warehouses_id)->get(['id', 'name']);
        }

        $default_currency = Currency::where('default_currency', '=', true)->first();

        return response()->json(
            [
                'totalRows' => $totalRows,
                'sales' => $data,
                'customers' => $customers,
                'warehouses' => $warehouses,
                'totalSales' => $totalSales . ' ' . $default_currency->code,
                'totalDue' => $totalDue . ' ' . $default_currency->code,
                'totalPaid' => $totalPaid . ' ' . $default_currency->code,


            ]
        );
    }

    //----------------- Providers Report -----------------------\\

    public function Providers_Report(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_suppliers', Provider::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField;
        $dir = $request->SortType;
        $data = array();

        $providers = Provider::where('deleted_at', '=', null)
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('name', 'LIKE', "%{$request->search}%")
                        ->orWhere('code', 'LIKE', "%{$request->search}%")
                        ->orWhere('phone', 'LIKE', "%{$request->search}%");
                });
            });

        $totalRows = $providers->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $providers = $providers->offset($offSet)
            ->limit($perPage)
            ->orderBy($order, $dir)
            ->get();



        $totalAmount = 0;
        $totalPaid = 0;
        $totalPurchaseDue = 0;
        $totalPurchaseReturnDue = 0;
        $default_currency = Currency::where('default_currency', '=', true)->first();
        foreach ($providers as $provider) {
            $item['total_purchase'] = DB::table('purchases')
                ->where('deleted_at', '=', null)
                ->where('provider_id', $provider->id)
                ->count();



            $total_amounts = DB::table('purchases')
                ->where('purchases.deleted_at', '=', null)
                ->where('provider_id', $provider->id)
                ->join('currencies as source_currency', 'purchases.currency_id', '=', 'source_currency.id')
                ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
                ->select(

                    DB::raw('ROUND(SUM(GrandTotal  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
                )
                ->first();

            $item['total_amount'] = $total_amounts->total;
            // ----------------------------------------------------------------





            $total_paids = DB::table('purchases')
                ->where('purchases.deleted_at', '=', null)
                ->where('purchases.provider_id', $provider->id)
                ->join('currencies as source_currency', 'purchases.currency_id', '=', 'source_currency.id')
                ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
                ->select(

                    DB::raw('ROUND(SUM(paid_amount  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
                )
                ->first();

            $item['total_paid'] = $total_paids->total;

            $item['due'] = $item['total_amount'] - $item['total_paid'];




            $total_amount_returns = DB::table('purchase_returns')
                ->where('purchase_returns.deleted_at', '=', null)
                ->where('provider_id', $provider->id)
                ->join('currencies as source_currency', 'purchase_returns.currency_id', '=', 'source_currency.id')
                ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
                ->select(

                    DB::raw('ROUND(SUM(GrandTotal  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
                )
                ->first();

            $item['total_amount_return'] = $total_amount_returns->total;
            // ----------------------------------------------------------------




            $total_paid_returns = DB::table('purchase_returns')
                ->where('purchase_returns.deleted_at', '=', null)
                ->where('provider_id', $provider->id)
                ->join('currencies as source_currency', 'purchase_returns.currency_id', '=', 'source_currency.id')
                ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
                ->select(

                    DB::raw('ROUND(SUM(paid_amount  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
                )
                ->first();

            $item['total_paid_return'] = $total_paid_returns->total;
            // --------------------------------------------------------------------

            $item['return_Due'] = $item['total_amount_return'] - $item['total_paid_return'];

            $totalAmount += $item['total_amount'];
            $totalPaid += $item['total_paid'];
            $totalPurchaseDue += $item['due'];
            $totalPurchaseReturnDue += $item['return_Due'];


            $item['return_Due'] .= ' ' .  $default_currency->code;
            $item['total_paid_return'] .= ' ' .  $default_currency->code;
            $item['total_amount_return'] .= ' ' .  $default_currency->code;
            $item['total_amount'] .=  ' ' . $default_currency->code;
            $item['total_paid'] .=  ' ' . $default_currency->code;
            $item['due'] .=  ' ' . $default_currency->code;



            $item['id'] = $provider->id;
            $item['name'] = $provider->name;
            $item['phone'] = $provider->phone;
            $item['code'] = $provider->code;

            $data[] = $item;
        }

        return response()->json([
            'report' => $data,
            'totalRows' => $totalRows,
            'totalAmount' => $totalAmount . ' ' . $default_currency->code,
            'totalPaid' => $totalPaid . ' ' . $default_currency->code,
            'totalPurchaseDue' => $totalPurchaseDue . ' ' . $default_currency->code,
            'totalPurchaseReturnDue' => $totalPurchaseReturnDue . ' ' . $default_currency->code
        ]);
    }

    //-------------------- Get Purchases By Provider -------------\\

    public function Purchases_Provider(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_suppliers', Provider::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = array();

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $purchases = Purchase::where('deleted_at', '=', null)
            ->with('provider', 'warehouse')
            ->where('provider_id', $request->id)
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('statut', 'LIKE', "%{$request->search}%")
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

        $totalRows = $purchases->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $purchases = $purchases->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($purchases as $purchase) {
            $item['id'] = $purchase->id;
            $item['Ref'] = $purchase->Ref;
            $item['warehouse_name'] = $purchase['warehouse']->name;
            $item['provider_name'] = $purchase['provider']->name;
            $item['statut'] = $purchase->statut;
            $item['GrandTotal'] = $purchase->GrandTotal . ' ' . CurrencyService::getStoredCurrency($purchase->currency_id);
            $item['paid_amount'] = $purchase->paid_amount . ' ' . CurrencyService::getStoredCurrency($purchase->currency_id);
            $item['due'] = $purchase->GrandTotal - $purchase->paid_amount . ' ' . CurrencyService::getStoredCurrency($purchase->currency_id);
            $item['payment_status'] = $purchase->payment_statut;

            $data[] = $item;
        }

        return response()->json([
            'totalRows' => $totalRows,
            'purchases' => $data,
        ]);
    }

    //-------------------- Get Payments By Provider -------------\\

    public function Payments_Provider(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_suppliers', Provider::class);

        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = array();

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $payments = DB::table('payment_purchases')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->where('payment_purchases.deleted_at', '=', null)
            ->leftJoin('currencies', 'payment_purchases.currency_id', '=', 'currencies.id') // Left join with currencies table
            ->join('purchases', 'payment_purchases.purchase_id', '=', 'purchases.id')
            ->where('purchases.provider_id', $request->id)
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('payment_purchases.Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('payment_purchases.date', 'LIKE', "%{$request->search}%")
                        ->orWhere('payment_purchases.Reglement', 'LIKE', "%{$request->search}%");
                });
            })
            ->select(
                'payment_purchases.date',
                'payment_purchases.Ref AS Ref',
                'purchases.Ref AS purchase_Ref',
                'payment_purchases.Reglement',
                'payment_purchases.montant',
                DB::raw('CONCAT(payment_purchases.montant, " ", currencies.code) AS montant'), // Concatenate montant and currency

            );

        $totalRows = $payments->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $payments = $payments->offset($offSet)
            ->limit($perPage)
            ->orderBy('payment_purchases.id', 'desc')
            ->get();

        return response()->json([
            'payments' => $payments,
            'totalRows' => $totalRows,
        ]);
    }

    //-------------------- Get Returns By Providers -------------\\

    public function Returns_Provider(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_suppliers', Provider::class);

        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = array();

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $PurchaseReturn = PurchaseReturn::where('deleted_at', '=', null)
            ->with('purchase', 'provider', 'warehouse')
            ->where('provider_id', $request->id)
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('statut', 'LIKE', "%{$request->search}%")
                        ->orWhere('payment_statut', 'like', "$request->search")
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('provider', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('purchase', function ($q) use ($request) {
                                $q->where('Ref', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('warehouse', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });

        $totalRows = $PurchaseReturn->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $PurchaseReturn = $PurchaseReturn->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($PurchaseReturn as $Purchase_Return) {
            $item['id'] = $Purchase_Return->id;
            $item['Ref'] = $Purchase_Return->Ref;
            $item['statut'] = $Purchase_Return->statut;
            $item['purchase_ref'] = $Purchase_Return['purchase'] ? $Purchase_Return['purchase']->Ref : '---';
            $item['purchase_id'] = $Purchase_Return['purchase'] ? $Purchase_Return['purchase']->id : NULL;
            $item['provider_name'] = $Purchase_Return['provider']->name;
            $item['warehouse_name'] = $Purchase_Return['warehouse']->name;
            $item['GrandTotal'] = $Purchase_Return->GrandTotal . ' ' . CurrencyService::getStoredCurrency($Purchase_Return->currency_id);
            $item['paid_amount'] = $Purchase_Return->paid_amount . ' ' . CurrencyService::getStoredCurrency($Purchase_Return->currency_id);
            $item['due'] = $Purchase_Return->GrandTotal - $Purchase_Return->paid_amount . ' ' . CurrencyService::getStoredCurrency($Purchase_Return->currency_id);
            $item['payment_status'] = $Purchase_Return->payment_statut;

            $data[] = $item;
        }

        return response()->json([
            'totalRows' => $totalRows,
            'returns_supplier' => $data,
        ]);
    }

    //-------------------- Top 5 Suppliers -------------\\

    public function ToProviders(Request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_suppliers', Provider::class);

        $results = DB::table('purchases')->where('purchases.deleted_at', '=', null)
            ->join('providers', 'purchases.provider_id', '=', 'providers.id')
            ->select(DB::raw('providers.name'), DB::raw('count(*) as count'))
            ->groupBy('providers.name')
            ->orderBy('count', 'desc')
            ->take(5)
            ->get();

        $data = [];
        $providers = [];
        foreach ($results as $result) {
            $providers[] = $result->name;
            $data[] = $result->count;
        }
        $data[] = 0;
        return response()->json(['providers' => $providers, 'data' => $data]);
    }

    //----------------- Warehouse Report By ID-----------------------\\

    public function Warehouse_Report(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'WarehouseStock', Product::class);

        $data['sales'] = Sale::where('deleted_at', '=', null)
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('warehouse_id'), function ($query) use ($request) {
                    return $query->where('warehouse_id', $request->warehouse_id);
                });
            })->count();

        $data['purchases'] = Purchase::where('deleted_at', '=', null)
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('warehouse_id'), function ($query) use ($request) {
                    return $query->where('warehouse_id', $request->warehouse_id);
                });
            })->count();

        $data['ReturnPurchase'] = PurchaseReturn::where('deleted_at', '=', null)
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('warehouse_id'), function ($query) use ($request) {
                    return $query->where('warehouse_id', $request->warehouse_id);
                });
            })->count();

        $data['ReturnSale'] = SaleReturn::where('deleted_at', '=', null)
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('warehouse_id'), function ($query) use ($request) {
                    return $query->where('warehouse_id', $request->warehouse_id);
                });
            })->count();

        //get warehouses assigned to user
        $user_auth = auth()->user();
        if ($user_auth->is_all_warehouses) {
            $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
        } else {
            $warehouses_id = UserWarehouse::where('user_id', $user_auth->id)->pluck('warehouse_id')->toArray();
            $warehouses = Warehouse::where('deleted_at', '=', null)->whereIn('id', $warehouses_id)->get(['id', 'name']);
        }

        return response()->json([
            'data' => $data,
            'warehouses' => $warehouses,
        ], 200);
    }

    //-------------------- Get Sales By Warehouse -------------\\

    public function Sales_Warehouse(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'WarehouseStock', Product::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = [];

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $sales = Sale::where('deleted_at', '=', null)->with('client', 'warehouse')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('warehouse_id'), function ($query) use ($request) {
                    return $query->where('warehouse_id', $request->warehouse_id);
                });
            })
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('statut', 'LIKE', "%{$request->search}%")
                        ->orWhere('GrandTotal', $request->search)
                        ->orWhere('payment_statut', 'like', "$request->search")
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('client', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });

        $totalRows = $sales->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $sales = $sales->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($sales as $sale) {
            $item['id'] = $sale->id;
            $item['date'] = $sale->date;
            $item['Ref'] = $sale->Ref;
            $item['client_name'] = $sale['client']->name;
            $item['warehouse_name'] = $sale['warehouse']->name;
            $item['statut'] = $sale->statut;
            $item['GrandTotal'] = $sale->GrandTotal . ' ' . CurrencyService::getStoredCurrency($sale->currency_id);
            $item['paid_amount'] = $sale->paid_amount . ' ' . CurrencyService::getStoredCurrency($sale->currency_id);
            $item['due'] = $sale->GrandTotal - $sale->paid_amount . ' ' . CurrencyService::getStoredCurrency($sale->currency_id);
            $item['payment_status'] = $sale->payment_statut;
            $item['shipping_status'] = $sale->shipping_status;

            $data[] = $item;
        }
        return response()->json([
            'totalRows' => $totalRows,
            'sales' => $data,
        ]);
    }

    //-------------------- Get Quotations By Warehouse -------------\\

    public function Quotations_Warehouse(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'WarehouseStock', Product::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = [];

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $Quotations = Quotation::where('deleted_at', '=', null)
            ->with('client', 'warehouse')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('warehouse_id'), function ($query) use ($request) {
                    return $query->where('warehouse_id', $request->warehouse_id);
                });
            })
            //Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('statut', 'LIKE', "%{$request->search}%")
                        ->orWhere('GrandTotal', $request->search)
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('client', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });
        $totalRows = $Quotations->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $Quotations = $Quotations->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($Quotations as $Quotation) {
            $item['id'] = $Quotation->id;
            $item['date'] = $Quotation->date;
            $item['Ref'] = $Quotation->Ref;
            $item['warehouse_name'] = $Quotation['warehouse']->name;
            $item['client_name'] = $Quotation['client']->name;
            $item['statut'] = $Quotation->statut;
            $item['GrandTotal'] = CurrencyService::getCurrency($Quotation->GrandTotal, $Quotation->currency_id);

            $data[] = $item;
        }

        return response()->json([
            'quotations' => $data,
            'totalRows' => $totalRows,
        ]);
    }

    //-------------------- Get Returns Sale By Warehouse -------------\\

    public function Returns_Sale_Warehouse(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'WarehouseStock', Product::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = array();

        //  Check If User Has Permission Show All Records
        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $SaleReturn = SaleReturn::where('deleted_at', '=', null)
            ->with('sale', 'client', 'warehouse')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('warehouse_id'), function ($query) use ($request) {
                    return $query->where('warehouse_id', $request->warehouse_id);
                });
            })
            //Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('statut', 'LIKE', "%{$request->search}%")
                        ->orWhere('GrandTotal', $request->search)
                        ->orWhere('payment_statut', 'like', "$request->search")

                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('sale', function ($q) use ($request) {
                                $q->where('Ref', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('client', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });

        $totalRows = $SaleReturn->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $SaleReturn = $SaleReturn->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($SaleReturn as $Sale_Return) {
            $item['id'] = $Sale_Return->id;
            $item['warehouse_name'] = $Sale_Return['warehouse']->name;
            $item['Ref'] = $Sale_Return->Ref;
            $item['statut'] = $Sale_Return->statut;
            $item['client_name'] = $Sale_Return['client']->name;
            $item['sale_ref'] = $Sale_Return['sale'] ? $Sale_Return['sale']->Ref : '---';
            $item['sale_id'] = $Sale_Return['sale'] ? $Sale_Return['sale']->id : NULL;
            $item['GrandTotal'] = $Sale_Return->GrandTotal . ' ' . CurrencyService::getStoredCurrency($Sale_Return->currency_id);
            $item['paid_amount'] = $Sale_Return->paid_amount . ' ' . CurrencyService::getStoredCurrency($Sale_Return->currency_id);
            $item['due'] = $Sale_Return->GrandTotal - $Sale_Return->paid_amount . ' ' . CurrencyService::getStoredCurrency($Sale_Return->currency_id);
            $item['payment_status'] = $Sale_Return->payment_statut;

            $data[] = $item;
        }

        return response()->json([
            'totalRows' => $totalRows,
            'returns_sale' => $data,
        ]);
    }

    //-------------------- Get Returns Purchase By Warehouse -------------\\

    public function Returns_Purchase_Warehouse(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'WarehouseStock', Product::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = array();

        //  Check If User Has Permission Show All Records
        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $PurchaseReturn = PurchaseReturn::where('deleted_at', '=', null)
            ->with('purchase', 'provider', 'warehouse')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->orWhere(function ($query) use ($request) {
                return $query->whereHas('purchase', function ($q) use ($request) {
                    $q->where('Ref', 'LIKE', "%{$request->search}%");
                });
            })
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('warehouse_id'), function ($query) use ($request) {
                    return $query->where('warehouse_id', $request->warehouse_id);
                });
            })
            //Search With Multiple Param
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
                        });
                });
            });

        $totalRows = $PurchaseReturn->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $PurchaseReturn = $PurchaseReturn->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($PurchaseReturn as $Purchase_Return) {
            $item['id'] = $Purchase_Return->id;
            $item['Ref'] = $Purchase_Return->Ref;
            $item['statut'] = $Purchase_Return->statut;
            $item['purchase_ref'] = $Purchase_Return['purchase'] ? $Purchase_Return['purchase']->Ref : '---';
            $item['purchase_id'] = $Purchase_Return['purchase'] ? $Purchase_Return['purchase']->id : NULL;
            $item['warehouse_name'] = $Purchase_Return['warehouse']->name;
            $item['provider_name'] = $Purchase_Return['provider']->name;
            $item['GrandTotal'] = $Purchase_Return->GrandTotal . ' ' . CurrencyService::getStoredCurrency($Purchase_Return->currency_id);
            $item['paid_amount'] = $Purchase_Return->paid_amount . ' ' . CurrencyService::getStoredCurrency($Purchase_Return->currency_id);
            $item['due'] = $Purchase_Return->GrandTotal - $Purchase_Return->paid_amount . ' ' . CurrencyService::getStoredCurrency($Purchase_Return->currency_id);
            $item['payment_status'] = $Purchase_Return->payment_statut;

            $data[] = $item;
        }

        return response()->json([
            'totalRows' => $totalRows,
            'returns_purchase' => $data,
        ]);
    }

    //-------------------- Get Expenses By Warehouse -------------\\

    public function Expenses_Warehouse(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'WarehouseStock', Product::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = array();

        //  Check If User Has Permission Show All Records
        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $Expenses = Expense::where('deleted_at', '=', null)
            ->with('expense_category', 'warehouse')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('warehouse_id'), function ($query) use ($request) {
                    return $query->where('warehouse_id', $request->warehouse_id);
                });
            })
            //Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('date', 'LIKE', "%{$request->search}%")
                        ->orWhere('details', 'LIKE', "%{$request->search}%")
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('expense_category', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });

        $totalRows = $Expenses->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $Expenses = $Expenses->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($Expenses as $Expense) {

            $item['date'] = $Expense->date;
            $item['Ref'] = $Expense->Ref;
            $item['details'] = $Expense->details;
            $item['amount'] = $Expense->amount . ' ' . CurrencyService::getStoredCurrency($Expense->currency_id);
            $item['warehouse_name'] = $Expense['warehouse']->name;
            $item['category_name'] = $Expense['expense_category']->name;
            $data[] = $item;
        }

        return response()->json([
            'totalRows' => $totalRows,
            'expenses' => $data,
        ]);
    }

    //----------------- Warhouse Count Stock -----------------------\\

    public function Warhouse_Count_Stock(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'WarehouseStock', Product::class);

        $stock_count = product_warehouse::join('products', 'product_warehouse.product_id', '=', 'products.id')
            ->join('warehouses', 'product_warehouse.warehouse_id', '=', 'warehouses.id')
            ->where('product_warehouse.deleted_at', '=', null)
            ->select(
                DB::raw("count(DISTINCT products.id) as value"),
                DB::raw("warehouses.name as name"),
                DB::raw('(IFNULL(SUM(qte),0)) AS value1'),
            )
            ->where('qte', '>', 0)
            ->groupBy('warehouses.name')
            ->get();

        // warehouse values start here

        $default_currency_id = Currency::where('default_currency', true)->first()->id;

        $product_costs = DB::table('products')
            ->join('product_warehouse', 'products.id', '=', 'product_warehouse.product_id')
            ->join('purchase_details', 'purchase_details.product_id', '=', 'products.id')
            ->join('purchases', 'purchase_details.purchase_id', '=', 'purchases.id')
            ->join('currencies as source_currency', 'purchases.currency_id', '=', 'source_currency.id')
            ->join('warehouses', 'product_warehouse.warehouse_id', '=', 'warehouses.id')
            ->join('currencies as target_currency', 'target_currency.id', '=',  DB::raw($default_currency_id))
            ->whereNull('products.deleted_at')
            ->whereNull('purchases.deleted_at')
            ->where('qte', '>', 0)
            // ->whereNull('curre.deleted_at')

            ->selectRaw('
            warehouses.name as name,
        products.id as product_id,
        ((SUM(purchase_details.total / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)) / SUM(purchase_details.quantity)) ) * product_warehouse.qte as average_cost,
       (products.price / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)) * product_warehouse.qte as product_price
    ')

            ->when($request->warehouse_id, function ($query, $warehouseId) {
                return $query->where('product_warehouse.warehouse_id', '=', $warehouseId);
            })
            ->groupBy('product_id', 'warehouses.name') // Group by product ID
            ->get();


        $transformedCollection = $product_costs->groupBy('name')->map(function ($items) {
            return [
                'name' => $items->first()->name, // Use the name of the first item in the group
                'value' => $items->sum('average_cost'),
                'value1' => $items->sum('product_price'),
                'currency' => Currency::where('default_currency', '=', true)->first()->code
            ];
        })->values()->all();



        // warehouse values end here


        //get warehouses assigned to user
        $user_auth = auth()->user();
        if ($user_auth->is_all_warehouses) {
            $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
        } else {
            $warehouses_id = UserWarehouse::where('user_id', $user_auth->id)->pluck('warehouse_id')->toArray();
            $warehouses = Warehouse::where('deleted_at', '=', null)->whereIn('id', $warehouses_id)->get(['id', 'name']);
        }

        return response()->json([
            'stock_count' => $stock_count,
            'stock_value' => $transformedCollection,
            'warehouses' => $warehouses,
        ]);
    }

    //-------------- Count  Product Quantity Alerts ---------------\\

    public function count_quantity_alert(request $request)
    {

        $products_alerts = product_warehouse::join('products', 'product_warehouse.product_id', '=', 'products.id')
            ->whereRaw('qte <= stock_alert')
            ->count();

        return response()->json($products_alerts);
    }

    //-----------------Profit And Loss ---------------------------\\

    public function ProfitAndLoss(request $request)
    {


        $this->authorizeForUser($request->user('api'), 'Reports_profit', Client::class);

        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');

        $default_currency = Currency::where('default_currency', '=', true)->first();

        $data = [];
        $raw_sales_datas = Sale::where('sales.deleted_at', '=', null)
            ->whereBetween('sales.date', array($request->from, $request->to))
            ->when($request->warehouse_id, function ($query, $warehouseId) {
                return $query->where('warehouse_id', '=',  $warehouseId);
            })
            ->join('currencies as source_currency', 'sales.currency_id', '=', 'source_currency.id')
            ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
            ->select(
                DB::raw('ROUND(SUM(GrandTotal  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total'),

                DB::raw('COUNT(*) as record_count')
            )
            ->first();

            // dd($raw_sales_datas);


        $item = [];
        $item['sales']['sum'] = $raw_sales_datas->total ?? 0;
        $item['sales']['totRecord'] = $raw_sales_datas->record_count;



        $raw_sale_shiping_datas = Sale::where('sales.deleted_at', '=', null)
            ->whereBetween('date', array($request->from, $request->to))
            ->when($request->warehouse_id, function ($query, $warehouseId) {
                return $query->where('warehouse_id', '=', $warehouseId);
            })
            ->join('currencies as source_currency', 'sales.currency_id', '=', 'source_currency.id')
            ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
            ->select(
                DB::raw('ROUND(SUM(shipping / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total'),

                DB::raw('COUNT(*) as record_count')
            )
            ->first();

            // dd($raw_sale_shiping_)



        $item['sales_shiping']['sum'] = $raw_sale_shiping_datas->total ?? 0;
        $item['sales_shiping']['totRecord'] = $raw_sale_shiping_datas->record_count;



        $raw_purchase_datas = Purchase::where('purchases.deleted_at', '=', null)
            ->whereBetween('date', array($request->from, $request->to))
            ->when($request->warehouse_id, function ($query, $warehouseId) {
                return $query->where('warehouse_id', '=', $warehouseId);
            })
            ->join('currencies as source_currency', 'purchases.currency_id', '=', 'source_currency.id')
            ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
            ->select(

                DB::raw('ROUND(SUM(GrandTotal  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total'),
                DB::raw('COUNT(*) as record_count')
            )
            ->first();


        $item['purchases']['sum'] = $raw_purchase_datas->total ?? 0;
        $item['purchases']['totRecord'] = $raw_purchase_datas->record_count;


        $raw_return_sale_datas = SaleReturn::where('sale_returns.deleted_at', '=', null)
            ->whereBetween('date', array($request->from, $request->to))
            ->when($request->warehouse_id, function ($query, $warehouseId) {
                return $query->where('warehouse_id', '=', $warehouseId);
            })
            ->join('currencies as source_currency', 'sale_returns.currency_id', '=', 'source_currency.id')
            ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
            ->select(

                DB::raw('ROUND(SUM(GrandTotal  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total'),
                DB::raw('COUNT(*) as record_count')

            )
            ->first();



        $item['returns_sales']['sum'] = $raw_return_sale_datas->total ?? 0;
        $item['returns_sales']['totRecord'] = $raw_return_sale_datas->record_count;


        $raw_return_purchase_datas = PurchaseReturn::where('purchase_returns.deleted_at', '=', null)
            ->whereBetween('date', array($request->from, $request->to))
            ->when($request->warehouse_id, function ($query, $warehouseId) {
                return $query->where('warehouse_id', '=', $warehouseId);
            })
            ->join('currencies as source_currency', 'purchase_returns.currency_id', '=', 'source_currency.id')
            ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
            ->select(

                DB::raw('ROUND(SUM(GrandTotal  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total'),
                DB::raw('COUNT(*) as record_count')

            )
            ->first();


        $item['returns_purchases']['sum'] = $raw_return_purchase_datas->total ?? 0;
        $item['returns_purchases']['totRecord'] = $raw_return_purchase_datas->record_count;




        $raw_paiement_sales_datas = PaymentSale::join('sales', 'payment_sales.sale_id', '=', 'sales.id')
            ->whereBetween('payment_sales.date', array($request->from, $request->to))
            ->when($request->warehouse_id, function ($query, $warehouseId) {
                return $query->where('sales.warehouse_id', '=', $warehouseId);
            })
            ->join('currencies as source_currency', 'payment_sales.currency_id', '=', 'source_currency.id')
            ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
            ->select(

                DB::raw('ROUND(SUM(payment_sales.montant  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total'),
                DB::raw('COUNT(*) as record_count')

            )
            ->first();





        $item['paiement_sales']['sum'] = $raw_paiement_sales_datas->total ?? 0;
        $item['paiement_sales']['totRecord'] = $raw_paiement_sales_datas->record_count;


        $raw_PaymentSaleReturns_datas = PaymentSaleReturns::join('sale_returns', 'payment_sale_returns.sale_return_id', '=', 'sale_returns.id')->whereBetween('payment_sale_returns.date', array($request->from, $request->to))
            ->when($request->warehouse_id, function ($query, $warehouseId) {
                return $query->where('sale_returns.warehouse_id', '=', $warehouseId);
            })
            ->join('currencies as source_currency', 'payment_sale_returns.currency_id', '=', 'source_currency.id')
            ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
            ->select(

                DB::raw('ROUND(SUM(payment_sale_returns.montant  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total'),
                DB::raw('COUNT(*) as record_count')

            )
            ->first();



        $item['PaymentSaleReturns']['sum'] = $raw_PaymentSaleReturns_datas->total ?? 0;
        $item['PaymentSaleReturns']['totRecord'] = $raw_PaymentSaleReturns_datas->record_count;




        $raw_PaymentPurchaseReturns_datas = PaymentPurchaseReturns::join('purchase_returns', 'purchase_returns.id', '=', 'payment_purchase_returns.purchase_return_id')->whereBetween('payment_purchase_returns.date', array($request->from, $request->to))
            ->when($request->warehouse_id, function ($query, $warehouseId) {
                return $query->where('purchase_returns.warehouse_id', '=', $warehouseId);
            })
            ->join('currencies as source_currency', 'payment_purchase_returns.currency_id', '=', 'source_currency.id')
            ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
            ->select(

                DB::raw('ROUND(SUM(payment_purchase_returns.montant  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total'),
                DB::raw('COUNT(*) as record_count')

            )
            ->first();

        $item['PaymentPurchaseReturns']['sum'] = $raw_PaymentPurchaseReturns_datas->total ?? 0;
        $item['PaymentPurchaseReturns']['totRecord'] = $raw_PaymentPurchaseReturns_datas->record_count;




        $raw_paiement_purchases_datas = PaymentPurchase::join('purchases', 'purchases.id', '=', 'payment_purchases.purchase_id')->whereBetween('payment_purchases.date', array($request->from, $request->to))
            ->when($request->warehouse_id, function ($query, $warehouseId) {
                return $query->where('purchases.warehouse_id', '=', $warehouseId);
            })
            ->join('currencies as source_currency', 'payment_purchases.currency_id', '=', 'source_currency.id')
            ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
            ->select(

                DB::raw('ROUND(SUM(payment_purchases.montant  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total'),
                DB::raw('COUNT(*) as record_count')

            )
            ->first();



        $item['paiement_purchases']['sum'] = $raw_paiement_purchases_datas->total ?? 0;
        $item['paiement_purchases']['totRecord'] = $raw_paiement_purchases_datas->record_count;



        $raw_expenses_datas = Expense::whereBetween('expenses.date', array($request->from, $request->to))
            ->when($request->warehouse_id, function ($query, $warehouseId) {
                return $query->where('warehouse_id', '=', $warehouseId);
            })
            ->join('currencies as source_currency', 'expenses.currency_id', '=', 'source_currency.id')
            ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
            ->select(

                DB::raw('ROUND(SUM(expenses.amount  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total'),
                DB::raw('COUNT(*) as record_count')

            )
            ->first();


        $item['expenses']['sum'] = $raw_expenses_datas->total ?? 0;
        $item['expenses']['totRecord'] = $raw_expenses_datas->record_count;






        $raw_return_sales_datas = SaleReturn::where('sale_returns.deleted_at', '=', null)
            ->whereBetween('date', array($request->from, $request->to))
            ->when($request->warehouse_id, function ($query, $warehouseId) {
                return $query->where('warehouse_id', '=', $warehouseId);
            })
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->join('currencies as source_currency', 'sale_returns.currency_id', '=', 'source_currency.id')
            ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
            ->select(

                DB::raw('ROUND(SUM(GrandTotal  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total'),
                DB::raw('COUNT(*) as record_count')

            )
            ->first();



        $item['return_sales'] = $raw_return_sales_datas->total ?? 0;
        $item['totRecord'] = $raw_return_sales_datas->record_count;




        $raw_purchases_return_datas = PurchaseReturn::where('purchase_returns.deleted_at', '=', null)
            ->whereBetween('date', array($request->from, $request->to))
            ->when($request->warehouse_id, function ($query, $warehouseId) {
                return $query->where('warehouse_id', '=', $warehouseId);
            })
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->join('currencies as source_currency', 'purchase_returns.currency_id', '=', 'source_currency.id')
            ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
            ->select(

                DB::raw('ROUND(SUM(purchase_returns.GrandTotal  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total'),
                DB::raw('COUNT(*) as record_count')

            )
            ->first();



        $item['purchases_return'] = $raw_purchases_return_datas->total ?? 0;
        $item['totRecord'] = $raw_purchases_return_datas->record_count;

        //calcule COGS and average cost // costs of goods sales
        $cogs_average_data = $this->CalculeCogsAndAverageCost($request);


        $cogs = $cogs_average_data['total_cogs_products'] + $item['sales_shiping']['sum'];
        $total_average_cost = $cogs_average_data['total_average_cost'] + $item['sales_shiping']['sum'];

        // dd($cogs_average_data['total_cogs_products'] , $item['sales_shiping']['sum']);

        // dd($cogs_average_data,$total_average_cost);

        $item['product_cost_fifo'] = $cogs;
        $item['total_average_cost'] = $total_average_cost;


        $item['profit_fifo'] = $item['sales']['sum'] - $item['sales_shiping']['sum'] - $cogs - $item['expenses']['sum'];


        $item['profit_average_cost'] = $item['sales']['sum'] - $total_average_cost - $item['expenses']['sum'];


        $item['payment_received'] = $item['paiement_sales']['sum'] + $item['PaymentPurchaseReturns']['sum'];
        $item['payment_sent'] = $item['paiement_purchases']['sum'] + $item['PaymentSaleReturns']['sum'] + $item['expenses']['sum'];
        $item['paiement_net'] = $item['payment_received'] - $item['payment_sent'];
        $item['total_revenue'] =  $item['sales']['sum'] -  $item['return_sales'];


        // product cost start here
        $default_currency_id = Currency::where('default_currency', true)->first()->id;

        $warehouseIds = DB::table('product_warehouse')
            ->distinct()
            ->when($request->warehouse_id, function ($query, $warehouseId) {
                return $query->where('warehouse_id', '=', $warehouseId);
            })
            ->pluck('warehouse_id');

        // Initialize an empty array to store product costs
        $productCosts = [];

        // Loop over each warehouse ID
        foreach ($warehouseIds as $warehouseId) {
            $productCosts[$warehouseId] = DB::table('products')
                ->join('product_warehouse', 'products.id', '=', 'product_warehouse.product_id')
                ->join('purchase_details', 'purchase_details.product_id', '=', 'products.id')
                ->join('purchases', 'purchase_details.purchase_id', '=', 'purchases.id')
                ->join('currencies as source_currency', 'purchases.currency_id', '=', 'source_currency.id')
                ->join('currencies as target_currency', 'target_currency.id', '=',  DB::raw($default_currency_id))
                ->whereNull('products.deleted_at')
                ->whereNull('purchases.deleted_at')
                ->where('product_warehouse.warehouse_id', '=', $warehouseId)
                ->selectRaw('
                products.id as product_id,
                ((SUM(purchase_details.total / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)) / SUM(purchase_details.quantity)) ) * product_warehouse.qte as average_cost
            ')
                ->groupBy('product_id')
                ->get();

            $productCosts[$warehouseId] = $productCosts[$warehouseId]->sum('average_cost');
        }




        // Group by product ID



        $item['total_product_cost'] = array_sum($productCosts);

        // product cost end here
        // dd($item['total_product_cost']);



        // $amount_Sent_Received = Client::where('deleted_at', '=', null)->get()->sum('grandTotalInBaseCurrency');
        $provider_amount_Sent = DB::table('provider_payment_sents')->get()->sum('grandTotalInBaseCurrency');
        $provider_amount_Received = DB::table('provider_payment_receiveds')->get()->sum('grandTotalInBaseCurrency');

        // Calculate the sum of grandTotalInBaseCurrency attribute across all fetched clients
        // $amount_Sent_Received = $clients->sum('grandTotalInBaseCurrency');

        $provider_amount_Sent_Received = $provider_amount_Received - $provider_amount_Sent;
        // ->where('client_id', $client->id)
        //  dd($amount_Sent_Received);




        // total payable amount start here
        $unpaidOrPartialsPurchase = DB::table('purchases')
            ->select('currency_id')
            ->whereNull('deleted_at')
            ->selectRaw('SUM(GrandTotal - paid_amount) as total_remaining_amount')
            ->when($request->warehouse_id, function ($query, $warehouseId) {
                return $query->where('warehouse_id', '=', $warehouseId);
            })
            ->whereIn('payment_statut', ['unpaid', 'partial'])

            ->groupBy('currency_id')
            ->get();

        $dua_amount_purchase = 0;
        foreach ($unpaidOrPartialsPurchase as $unpaidOrPartial) {
            $dua_amount_purchase += CurrencyService::convertfromBillCurrencyToBaseCurrency($unpaidOrPartial->total_remaining_amount, $unpaidOrPartial->currency_id);
        }


        $item['payable_amount'] = CurrencyService::convertfromBaseCurrencyToDefaultCurrency($dua_amount_purchase + $provider_amount_Sent_Received);



        // $amount_Sent_Received now contains the summed amounts per currency


        // $amount_Sent_Received = Client::where('deleted_at', '=', null)->get()->sum('grandTotalInBaseCurrency');
        $amount_Sent = DB::table('customer_paymentsents')->get()->sum('grandTotalInBaseCurrency');
        $amount_Received = DB::table('customer_payment_receiveds')->get()->sum('grandTotalInBaseCurrency');

        // Calculate the sum of grandTotalInBaseCurrency attribute across all fetched clients
        // $amount_Sent_Received = $clients->sum('grandTotalInBaseCurrency');

        $amount_Sent_Received = $amount_Sent - $amount_Received;
        // ->where('client_id', $client->id)
        //  dd($amount_Sent_Received);



        // total receivable amount start here
        $unpaidOrPartialsSales = DB::table('sales')
            ->select('currency_id')
            ->whereNull('deleted_at')
            ->selectRaw('SUM(GrandTotal - paid_amount) as total_remaining_amount')
            ->when($request->warehouse_id, function ($query, $warehouseId) {
                return $query->where('warehouse_id', '=', $warehouseId);
            })
            ->whereIn('payment_statut', ['unpaid', 'partial'])
            ->groupBy('currency_id')
            ->get();

        $dua_amount_sales = 0;
        foreach ($unpaidOrPartialsSales as $unpaidOrPartial) {
            $dua_amount_sales += CurrencyService::convertfromBillCurrencyToBaseCurrency($unpaidOrPartial->total_remaining_amount, $unpaidOrPartial->currency_id);
        }


        $due_amount_sales = $dua_amount_sales + $amount_Sent_Received;


        // money Accounts cash start here
        $cashMoneyAccounts = DB::table('money_accounts')
        ->join('currencies', 'currencies.id', '=', 'money_accounts.currency_id')
        ->selectRaw('currency_id, currencies.code, SUM(amount) as grandTotal')
        ->whereNull('money_accounts.deleted_at')
        ->groupBy('currency_id')
        ->get();



    $allAccountsCashBaseOnCurrency = $cashMoneyAccounts->map(function ($item) {
        return $item->grandTotal . ' ' . $item->code;
    })->implode(' | ');

    $item['cashWithDifferentCurrency'] = $allAccountsCashBaseOnCurrency;

    $totalCash = 0;
    foreach ($cashMoneyAccounts as $cash) {
        $totalCash += CurrencyService::convertfromBillCurrencyToBaseCurrency($cash->grandTotal, $cash->currency_id);
    }


    $item['totalCashAmount'] = CurrencyService::convertfromBaseCurrencyToDefaultCurrency($totalCash);




        $item['receivable_amount'] = CurrencyService::convertfromBaseCurrencyToDefaultCurrency($due_amount_sales);

        // total receivable amount end here
        // total assets
        $item['total_asset'] = $item['total_product_cost'] + $item['receivable_amount'] - $item['payable_amount'] +$item['totalCashAmount'] ;




        // dd('ok');

     




        // money Accounts cash end here

        //get warehouses assigned to user
        $user_auth = auth()->user();
        if ($user_auth->is_all_warehouses) {
            $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
        } else {
            $warehouses_id = UserWarehouse::where('user_id', $user_auth->id)->pluck('warehouse_id')->toArray();
            $warehouses = Warehouse::where('deleted_at', '=', null)->whereIn('id', $warehouses_id)->get(['id', 'name']);
        }


        return response()->json(['data' => $item,  'warehouses' => $warehouses, 'currency' => $default_currency->code]);
    }


    function customRound($number)
    {
        // Extract the decimal part

        if ($number == floor($number)) {
            return $number; // Return the number as is
        }

        $decimalPart = $number - floor($number);

        // Check if the decimal part is greater than or equal to 0.5
        if ($decimalPart >= 0.5) {
            return floor($number); // Round up using ceil
        } else {
            return floor($number) + 1; // Round down using floor
        }
    }


    // Calculating the cost of goods sold (COGS)
    public function CalculeCogsAndAverageCost(request $request)
    {

        // Initialize variable to store total COGS averageCost and for all products
        $total_cogs_products = 0;
        $total_average_cost = 0;

        // Get all distinct product IDs for sales between start and end date
        $productIds = SaleDetail::join('sales', 'sales.id', '=', 'sale_details.sale_id')
            ->whereBetween('sale_details.date', array($request->from, $request->to))
            ->select('sale_details.product_id')
            ->when($request->warehouse_id, function ($query, $warehouseId) {
                return $query->where('sales.warehouse_id', '=', $warehouseId);
            })

            ->distinct()->get();



        // Loop through each product
        foreach ($productIds as $productId) {

            $totalCogs = 0;
            $average_cost = 0;

            // Get the total cost and quantity for all adjustments of the product
            $adjustments = AdjustmentDetail::join('adjustments', 'adjustments.id', '=', 'adjustment_details.adjustment_id')
                ->where('adjustments.date', '<=', $request->to)
                ->where('product_id', $productId['product_id'])
                ->when($request->warehouse_id, function ($query, $warehouseId) {
                    return $query->where('adjustments.warehouse_id', '=', $warehouseId);
                })

                ->get();

            $adjustment_quantity = 0;
            foreach ($adjustments as $adjustment) {
                if ($adjustment->type == 'add') {
                    $adjustment_quantity += $adjustment->quantity;
                } else {
                    $adjustment_quantity -= $adjustment->quantity;
                }
            }



            $totalQuantitySolds = SaleDetail::join('sales', 'sales.id', '=', 'sale_details.sale_id')
                ->where('sale_details.product_id', $productId['product_id'])
                ->whereBetween('sale_details.date', [$request->from, $request->to])
                ->when($request->warehouse_id, function ($query, $warehouseId) {
                    return $query->where('sales.warehouse_id', '=', $warehouseId);
                })
                ->select('sale_unit_id', DB::raw('SUM(quantity) as quantity'))
                ->groupBy('sale_unit_id')
                ->get();

            $totalQuantitySold = ProductService::unitSaleCheck($totalQuantitySolds);



            // Get purchase details for current product, ordered by date in ascending date
            $purchases = PurchaseDetail::where('product_id', $productId['product_id'])
                ->join('purchases', 'purchases.id', '=', 'purchase_details.purchase_id')
                ->orderBy('purchases.date', 'asc')
                ->select('purchase_details.quantity as quantity', 'purchase_details.cost as cost', 'purchases.currency_id as currency_id', 'purchase_unit_id')
                ->when($request->warehouse_id, function ($query, $warehouseId) {
                    return $query->where('purchases.warehouse_id', '=', $warehouseId);
                })
                ->get();






            if (count($purchases) > 0) {
                $purchases_to_array = $purchases->toArray();
                $purchases_sum_qty = array_sum(array_column($purchases_to_array, 'quantity'));

                // $purchases_sum_qty = ProductService::unitPurchaseCheck($purchases);

            } else {
                $purchases_sum_qty = 0;
            }

            // dd($purchases_sum_qty);
            // dd($purchases);


            // Get sale details for current product between start and end date, ordered by date in ascending order
            $sales = SaleDetail::join('sales', 'sales.id', '=', 'sale_details.sale_id')->where('sale_details.product_id', $productId['product_id'])
                ->whereBetween('sale_details.date', array($request->from, $request->to))
                ->when($request->warehouse_id, function ($query, $warehouseId) {
                    return $query->where('sales.warehouse_id', '=', $warehouseId);
                })
                ->orderBy('sale_details.date', 'asc')
                ->get();


            $sales_to_array = $sales->toArray();
            $sales_sum_qty = array_sum(array_column($sales_to_array, 'quantity'));

            $sales_sum_qty = $totalQuantitySold;

            // dd($sales_sum_qty);
            $total_sum_sales = $totalQuantitySold + $sales_sum_qty;




            //calcule average Cost
            $average_cost = $this->averageCost($productId['product_id'], $request);

            // dd($average_cost);



            $average_cost = ProductService::unitCheck(Product::find($productId['product_id'])->unit_sale_id, $average_cost);
            // dd($average_cost);

            // dd($totalCogs,$total_average_cost);

            if ($total_sum_sales > $purchases_sum_qty) {
                // Handle adjustments only case
                $totalCogs += $sales_sum_qty * $average_cost;
                $total_average_cost += $sales_sum_qty * $average_cost;
                // $product = Product::find($productId['product_id']);
                // $product_cost = $product->cost;



                // $totalCogs= ProductService::unitCheck(Product::find($productId['product_id'])->unit_sale_id, $totalCogs);

            } else {
                // $totalCogs += $sales_sum_qty * $average_cost;
                // $total_average_cost += $sales_sum_qty * $average_cost;
                // dd($totalCogs,$total_average_cost);
                foreach ($sales as $sale) {


                    // $saleQuantity = $sale->quantity;
                    // $total_average_cost += $average_cost * $sale->quantity;
                    $saleQuantity = ProductService::unitSaleCheckObject($sale);
                    // dd($saleQuantity);

                    // dd($saleQuantity);

                    $total_average_cost += $average_cost * ProductService::unitSaleCheckObject($sale);

                    while ($saleQuantity > 0) {

                        $purchase = $purchases->first();

                        // echo "<pre>";
                        // print_r($purchase);

                        // if(isset($purchase)){


                        if ($purchase->quantity > 0) {
                            $totalQuantitySold += $saleQuantity;
                            // dd($totalQuantitySold);

                            if ($purchase->quantity >= $totalQuantitySold) {

                                $totalCogs += $saleQuantity * CurrencyService::getCalculatedCurrency($purchase->cost, $purchase->currency_id);
                                // dd($totalCogs);
                                $purchase->quantity -= $totalQuantitySold;
                                $saleQuantity = 0;
                                $totalQuantitySold =  0;

                                if ($purchase->quantity == 0) {
                                    $purchase->quantity = 0;
                                    $saleQuantity = 0;
                                    $totalQuantitySold = 0;
                                    $purchases->shift();
                                }
                            } else {

                                if ($purchase->quantity >= ($totalQuantitySold - $saleQuantity)) {
                                    $rest = $purchase->quantity - ($totalQuantitySold - $saleQuantity);
                                    if ($rest <= $saleQuantity) {
                                        $saleQuantity -= $rest;
                                        $totalCogs += $rest * CurrencyService::getCalculatedCurrency($purchase->cost, $purchase->currency_id);
                                        $totalQuantitySold =  0;
                                        $purchase->quantity = 0;
                                        $purchases->shift();
                                    } else {
                                        $totalQuantitySold -=  $saleQuantity;
                                        $purchase->quantity = $purchase->quantity - $totalQuantitySold;
                                        $totalCogs += $purchase->quantity * CurrencyService::getCalculatedCurrency($purchase->cost, $purchase->currency_id);
                                        $saleQuantity -= $purchase->quantity;
                                        $purchase->quantity = 0;
                                        $purchases->shift();
                                    }
                                } else {
                                    $totalQuantitySold -=  $saleQuantity;
                                    $totalQuantitySold -= $purchase->quantity;
                                    $purchase->quantity = 0;
                                    $purchases->shift();
                                }
                            }
                        } else {
                            $purchases->shift();
                        }
                        // }


                    }
                }
                $totalCogs = ProductService::unitCheck(Product::find($productId['product_id'])->unit_sale_id, $totalCogs);
            }
            // dd($totalCogs);
            $total_cogs_products += $totalCogs;
        }




        // $total_cogs_products = CurrencyService::getCurrency($total_cogs_products);
        // $total_average_cost = CurrencyService::getCurrency($total_average_cost);


        return [
            'total_cogs_products' => $total_cogs_products,
            'total_average_cost'  => $total_average_cost
        ];
    }


    // Calculate the average cost of a product.
    public function averageCost($product_id, request $request)
    {
        // Get the cost of the product from the products table
        $product = Product::find($product_id);
        $product_cost = CurrencyService::getCalculatedCurrency($product->cost, $product->currency_id);
        // dd($product_cost);

        // Get the total cost and quantity for all purchases of the product
        $purchases = PurchaseDetail::join('purchases', 'purchases.id', '=', 'purchase_details.purchase_id')
            ->when($request->warehouse_id, function ($query, $warehouseId) {
                return $query->where('purchases.warehouse_id', '=', $warehouseId);
            })
            ->where(function ($query) use ($request) {
                return $query->where('purchases.date', '<=', $request->to);
            })
            ->where('product_id', $product_id)
            ->get();


        $purchase_cost = 0;
        $purchase_quantity = 0;

        foreach ($purchases as $purchase) {
            $purchase_cost += $purchase->quantity * CurrencyService::getCalculatedCurrency($purchase->cost, $purchase['purchase']->currency_id);
            $purchase_quantity += $purchase->quantity;
        }


        // Get the total cost and quantity for all adjustments of the product
        $adjustments = AdjustmentDetail::join('adjustments', 'adjustments.id', '=', 'adjustment_details.adjustment_id')
            ->when($request->warehouse_id, function ($query, $warehouseId) {
                return $query->where('adjustments.warehouse_id', '=', $warehouseId);
            })
            ->where(function ($query) use ($request) {
                return $query->where('adjustments.date', '<=', $request->to);
            })
            ->where('product_id', $product_id)
            ->get();


        $adjustment_cost = 0;
        $adjustment_quantity = 0;
        foreach ($adjustments as $adjustment) {
            if ($adjustment->type == 'add') {
                $adjustment_cost += $adjustment->quantity * $product_cost;
                $adjustment_quantity += $adjustment->quantity;
            } else {
                $adjustment_cost -= $adjustment->quantity * $product_cost;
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


    //-------------------- report_top_products -------------\\

    public function report_top_products(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Top_products', Product::class);

        $Role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($Role->id)->inRole('record_view');
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;



        $products_data = SaleDetail::join('sales', 'sale_details.sale_id', '=', 'sales.id')
            ->join('products', 'sale_details.product_id', '=', 'products.id')
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('sales.user_id', '=', Auth::user()->id);
                }
            })
            ->whereBetween('sale_details.date', array($request->from, $request->to))
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('products.name', 'LIKE', "%{$request->search}%")
                        ->orWhere('products.code', 'LIKE', "%{$request->search}%");
                });
            })
            ->select(
                'products.name as name',
                'products.code as code',
                'sales.currency_id as currency_id',
                DB::raw('count(*) as total_sales'),
                DB::raw('sum(total) as total')
            )
            ->groupBy('products.name', 'sales.currency_id');


        $totalRows = $products_data->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }


        $products = $products_data->offset($offSet)
            ->limit($perPage)
            ->orderBy('total_sales', 'desc')
            ->get();


        foreach ($products as $product) {
            $product->totals = $product->total . ' ' . CurrencyService::getStoredCurrency($product->currency_id);
            // $product->currency= CurrencyService::getStoredCurrency($product->currency_id);
        }

        return response()->json([
            'products' => $products,
            'totalRows' => $totalRows,
        ]);
    }


    //-------------------- report_top_customers -------------\\

    public function report_top_customers(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Top_customers', Client::class);

        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;

        $customers_count = Sale::where('sales.deleted_at', '=', null)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('sales.user_id', '=', Auth::user()->id);
                }
            })

            ->join('clients', 'sales.client_id', '=', 'clients.id')
            ->select(DB::raw('clients.name'), DB::raw("count(*) as total_sales"))
            ->groupBy('clients.name')->get();

        $totalRows = $customers_count->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }

        $customers_data = Sale::where('sales.deleted_at', '=', null)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('sales.user_id', '=', Auth::user()->id);
                }
            })

            ->join('clients', 'sales.client_id', '=', 'clients.id')
            ->select(
                'sales.currency_id',
                DB::raw('clients.name as name'),
                DB::raw('clients.phone as phone'),
                DB::raw('clients.email as email'),
                DB::raw("count(*) as total_sales"),
                DB::raw('sum(GrandTotal) as total'),
            )
            ->groupBy('clients.name', 'sales.currency_id');

        $customers = $customers_data->offset($offSet)
            ->limit($perPage)
            ->orderBy('total_sales', 'desc')
            ->get();

        foreach ($customers as $customer) {
            $customer->totals = $customer->total . ' ' . CurrencyService::getStoredCurrency($customer->currency_id);
        }

        return response()->json([
            'customers' => $customers,
            'totalRows' => $totalRows,
        ]);
    }


    //----------------- Users Report -----------------------\\

    public function users_Report(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'users_report', User::class);

        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField;
        $dir = $request->SortType;
        $data = array();

        $users = User::where(function ($query) use ($request) {
            return $query->when($request->filled('search'), function ($query) use ($request) {
                return $query->where('username', 'LIKE', "%{$request->search}%");
            });
        });

        $totalRows = $users->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $users = $users->offset($offSet)
            ->limit($perPage)
            ->orderBy($order, $dir)
            ->get();

        foreach ($users as $user) {
            $item['total_sales'] = DB::table('sales')
                ->where('deleted_at', '=', null)
                ->where('user_id', $user->id)
                ->count();

            $item['total_purchases'] = DB::table('purchases')
                ->where('deleted_at', '=', null)
                ->where('user_id', $user->id)
                ->count();

            $item['total_quotations'] = DB::table('quotations')
                ->where('deleted_at', '=', null)
                ->where('user_id', $user->id)
                ->count();

            $item['total_return_sales'] = DB::table('sale_returns')
                ->where('deleted_at', '=', null)
                ->where('user_id', $user->id)
                ->count();

            $item['total_return_purchases'] = DB::table('purchase_returns')
                ->where('deleted_at', '=', null)
                ->where('user_id', $user->id)
                ->count();

            $item['total_transfers'] = DB::table('transfers')
                ->where('deleted_at', '=', null)
                ->where('user_id', $user->id)
                ->count();

            $item['total_adjustments'] = DB::table('adjustments')
                ->where('deleted_at', '=', null)
                ->where('user_id', $user->id)
                ->count();

            $item['id'] = $user->id;
            $item['username'] = $user->username;
            $data[] = $item;
        }

        return response()->json([
            'report' => $data,
            'totalRows' => $totalRows,
        ]);
    }


    //-------------------- Get Sales By user -------------\\

    public function get_sales_by_user(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'users_report', User::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $sales = Sale::where('deleted_at', '=', null)->with('user', 'client', 'warehouse')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->where('user_id', $request->id)
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('statut', 'LIKE', "%{$request->search}%")
                        ->orWhere('payment_statut', 'like', "%{$request->search}%")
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

        $totalRows = $sales->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $sales = $sales->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        $data = [];
        foreach ($sales as $sale) {
            $item['username'] = $sale['user']->username;
            $item['client_name'] = $sale['client']->name;
            $item['warehouse_name'] = $sale['warehouse']->name;
            $item['date'] = $sale->date;
            $item['Ref'] = $sale->Ref;
            $item['sale_id'] = $sale->id;
            $item['statut'] = $sale->statut;
            $item['GrandTotal'] = $sale->GrandTotal . ' ' . CurrencyService::getStoredCurrency($sale->currency_id);
            $item['paid_amount'] = $sale->paid_amount . ' ' . CurrencyService::getStoredCurrency($sale->currency_id);
            $item['due'] = $sale->GrandTotal - $sale->paid_amount . ' ' . CurrencyService::getStoredCurrency($sale->currency_id);
            $item['payment_status'] = $sale->payment_statut;
            $item['shipping_status'] = $sale->shipping_status;

            $data[] = $item;
        }
        return response()->json([
            'totalRows' => $totalRows,
            'sales' => $data,
        ]);
    }

    //-------------------- Get Quotations By user -------------\\

    public function get_quotations_by_user(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'users_report', User::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');
        $data = array();

        $Quotations = Quotation::with('client', 'warehouse', 'user')
            ->where('deleted_at', '=', null)
            ->where('user_id', $request->id)
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            //Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('statut', 'LIKE', "%{$request->search}%")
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

        $totalRows = $Quotations->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $Quotations = $Quotations->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($Quotations as $Quotation) {

            $item['id'] = $Quotation->id;
            $item['date'] = $Quotation->date;
            $item['Ref'] = $Quotation->Ref;
            $item['statut'] = $Quotation->statut;
            $item['username'] = $Quotation['user']->username;
            $item['warehouse_name'] = $Quotation['warehouse']->name;
            $item['client_name'] = $Quotation['client']->name;
            $item['GrandTotal'] = $Quotation->GrandTotal . ' ' . CurrencyService::getStoredCurrency($Quotation->currency_id);

            $data[] = $item;
        }

        return response()->json([
            'quotations' => $data,
            'totalRows' => $totalRows,
        ]);
    }

    //-------------------- Get Purchases By user -------------\\

    public function get_purchases_by_user(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'users_report', User::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = array();

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $purchases = Purchase::where('deleted_at', '=', null)
            ->with('user', 'provider', 'warehouse')
            ->where('user_id', $request->id)
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('statut', 'LIKE', "%{$request->search}%")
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

        $totalRows = $purchases->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $purchases = $purchases->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($purchases as $purchase) {
            $item['Ref'] = $purchase->Ref;
            $item['purchase_id'] = $purchase->id;
            $item['username'] = $purchase['user']->username;
            $item['provider_name'] = $purchase['provider']->name;
            $item['warehouse_name'] = $purchase['warehouse']->name;
            $item['statut'] = $purchase->statut;
            $item['GrandTotal'] = $purchase->GrandTotal . ' ' . CurrencyService::getStoredCurrency($purchase->currency_id);
            $item['paid_amount'] = $purchase->paid_amount . ' ' . CurrencyService::getStoredCurrency($purchase->currency_id);
            $item['due'] = $purchase->GrandTotal - $purchase->paid_amount . ' ' . CurrencyService::getStoredCurrency($purchase->currency_id);
            $item['payment_status'] = $purchase->payment_statut;

            $data[] = $item;
        }

        return response()->json([
            'totalRows' => $totalRows,
            'purchases' => $data,
        ]);
    }

    //-------------------- Get sale Returns By user -------------\\

    public function get_sales_return_by_user(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'users_report', User::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = array();

        //  Check If User Has Permission Show All Records
        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $SaleReturn = SaleReturn::where('deleted_at', '=', null)->with('user', 'client', 'warehouse')
            ->where('user_id', $request->id)
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('statut', 'LIKE', "%{$request->search}%")
                        ->orWhere('payment_statut', 'like', "$request->search")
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

        $totalRows = $SaleReturn->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $SaleReturn = $SaleReturn->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($SaleReturn as $Sale_Return) {
            $item['Ref'] = $Sale_Return->Ref;
            $item['return_sale_id'] = $Sale_Return->id;
            $item['statut'] = $Sale_Return->statut;
            $item['username'] = $Sale_Return['user']->username;
            $item['client_name'] = $Sale_Return['client']->name;
            $item['warehouse_name'] = $Sale_Return['warehouse']->name;
            $item['GrandTotal'] = $Sale_Return->GrandTotal . ' ' . CurrencyService::getStoredCurrency($Sale_Return->currency_id);
            $item['paid_amount'] = $Sale_Return->paid_amount . ' ' . CurrencyService::getStoredCurrency($Sale_Return->currency_id);
            $item['due'] = $Sale_Return->GrandTotal - $Sale_Return->paid_amount . ' ' . CurrencyService::getStoredCurrency($Sale_Return->currency_id);
            $item['payment_status'] = $Sale_Return->payment_statut;

            $data[] = $item;
        }

        return response()->json([
            'totalRows' => $totalRows,
            'sales_return' => $data,
        ]);
    }

    //-------------------- Get purchase Returns By user -------------\\

    public function get_purchase_return_by_user(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'users_report', User::class);

        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = array();

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $PurchaseReturn = PurchaseReturn::where('deleted_at', '=', null)
            ->with('user', 'provider', 'warehouse')
            ->where('user_id', $request->id)
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('statut', 'LIKE', "%{$request->search}%")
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

        $totalRows = $PurchaseReturn->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $PurchaseReturn = $PurchaseReturn->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($PurchaseReturn as $Purchase_Return) {
            $item['Ref'] = $Purchase_Return->Ref;
            $item['return_purchase_id'] = $Purchase_Return->id;
            $item['statut'] = $Purchase_Return->statut;
            $item['username'] = $Purchase_Return['user']->username;
            $item['provider_name'] = $Purchase_Return['provider']->name;
            $item['warehouse_name'] = $Purchase_Return['warehouse']->name;
            $item['GrandTotal'] = $Purchase_Return->GrandTotal . ' ' . CurrencyService::getStoredCurrency($Purchase_Return->currency_id);
            $item['paid_amount'] = $Purchase_Return->paid_amount . ' ' . CurrencyService::getStoredCurrency($Purchase_Return->currency_id);
            $item['due'] = $Purchase_Return->GrandTotal - $Purchase_Return->paid_amount . ' ' . CurrencyService::getStoredCurrency($Purchase_Return->currency_id);
            $item['payment_status'] = $Purchase_Return->payment_statut;

            $data[] = $item;
        }

        return response()->json([
            'totalRows' => $totalRows,
            'purchases_return' => $data,
        ]);
    }

    //-------------------- Get transfers By user -------------\\

    public function get_transfer_by_user(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'users_report', User::class);

        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = array();

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $transfers = Transfer::with('from_warehouse', 'to_warehouse')
            ->with('user')
            ->where('user_id', $request->id)
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('statut', 'LIKE', "%{$request->search}%")
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('from_warehouse', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('to_warehouse', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });

        $totalRows = $transfers->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $transfers = $transfers->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($transfers as $transfer) {
            $item['id'] = $transfer->id;
            $item['date'] = $transfer->date;
            $item['Ref'] = $transfer->Ref;
            $item['username'] = $transfer['user']->username;
            $item['from_warehouse'] = $transfer['from_warehouse']->name;
            $item['to_warehouse'] = $transfer['to_warehouse']->name;
            $item['GrandTotal'] = $transfer->GrandTotal . ' ' . CurrencyService::getStoredCurrency($transfer->currency_id);
            $item['items'] = $transfer->items;
            $item['statut'] = $transfer->statut;

            $data[] = $item;
        }
        return response()->json([
            'totalRows' => $totalRows,
            'transfers' => $data,
        ]);
    }

    //-------------------- Get adjustment By user -------------\\

    public function get_adjustment_by_user(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'users_report', User::class);

        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = array();

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $Adjustments = Adjustment::with('warehouse')
            ->with('user')
            ->where('user_id', $request->id)
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('warehouse', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });

        $totalRows = $Adjustments->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $Adjustments = $Adjustments->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($Adjustments as $Adjustment) {
            $item['id'] = $Adjustment->id;
            $item['username'] = $Adjustment['user']->username;
            $item['date'] = $Adjustment->date;
            $item['Ref'] = $Adjustment->Ref;
            $item['warehouse_name'] = $Adjustment['warehouse']->name;
            $item['items'] = $Adjustment->items;
            $data[] = $item;
        }

        return response()->json([
            'totalRows' => $totalRows,
            'adjustments' => $data,
        ]);
    }


    //----------------- stock Report -----------------------\\

    public function stock_Report(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'stock_report', Product::class);

        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField;
        $dir = $request->SortType;
        $data = array();


        //get warehouses assigned to user
        $user_auth = auth()->user();
        if ($user_auth->is_all_warehouses) {
            $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
            $warehouses_id = Warehouse::where('deleted_at', '=', null)->pluck('id')->toArray();
        } else {
            $warehouses_id = UserWarehouse::where('user_id', $user_auth->id)->pluck('warehouse_id')->toArray();
            $warehouses = Warehouse::where('deleted_at', '=', null)->whereIn('id', $warehouses_id)->get(['id', 'name']);
        }

        $products_data = Product::with('unit', 'category', 'brand')
            ->where('deleted_at', '=', null)
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('products.name', 'LIKE', "%{$request->search}%")
                        ->orWhere('products.code', 'LIKE', "%{$request->search}%")
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('category', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });

        $totalRows = $products_data->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $products = $products_data->offset($offSet)
            ->limit($perPage)
            ->orderBy($order, $dir)
            ->get();

        foreach ($products as $product) {
            $item['id'] = $product->id;
            $item['code'] = $product->code;
            $item['name'] = $product->name;
            $item['category'] = $product['category']->name;
            $item['price'] = $product->price . ' ' . CurrencyService::getStoredCurrency($product->currency_id);

            $product_warehouse_data = product_warehouse::where('product_id', $product->id)
                ->where('deleted_at', '=', null)
                ->whereIn('warehouse_id', $warehouses_id)
                ->where(function ($query) use ($request) {
                    return $query->when($request->filled('warehouse_id'), function ($query) use ($request) {
                        return $query->where('warehouse_id', $request->warehouse_id);
                    });
                })
                ->get();
            $total_qty = 0;
            foreach ($product_warehouse_data as $product_warehouse) {
                $total_qty += $product_warehouse->qte;
                $item['quantity'] = $total_qty . ' ' . $product['unit']->ShortName;
            }

            $data[] = $item;
        }


        return response()->json([
            'report' => $data,
            'totalRows' => $totalRows,
            'warehouses' => $warehouses,
        ]);
    }

    //-------------------- Get Sales By product -------------\\

    public function get_sales_by_product(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'stock_report', Product::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $sale_details_data = SaleDetail::with('product', 'sale', 'sale.client', 'sale.warehouse')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->whereHas('sale', function ($q) use ($request) {
                        $q->where('user_id', '=', Auth::user()->id);
                    });
                }
            })
            ->where('product_id', $request->id)
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where(function ($query) use ($request) {
                        return $query->whereHas('sale.client', function ($q) use ($request) {
                            $q->where('name', 'LIKE', "%{$request->search}%");
                        });
                    })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('sale.warehouse', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('sale', function ($q) use ($request) {
                                $q->where('Ref', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('product', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });

        $totalRows = $sale_details_data->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $sale_details = $sale_details_data->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        $data = [];
        foreach ($sale_details as $detail) {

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

                $product_name = $productsVariants->name . '-' . $detail['product']['name'];
            } else {
                $product_name = $detail['product']['name'];
            }

            $item['date'] = $detail->date;
            $item['Ref'] = $detail['sale']->Ref;
            $item['sale_id'] = $detail['sale']->id;
            $item['client_name'] = $detail['sale']['client']->name;
            $item['warehouse_name'] = $detail['sale']['warehouse']->name;
            $item['quantity'] = $detail->quantity . ' ' . $unit->ShortName;;
            $item['total'] = $detail->total . ' ' . CurrencyService::getStoredCurrency($detail['sale']->currency_id);
            $item['product_name'] = $product_name;
            $item['unit_sale'] = $unit->ShortName;

            $data[] = $item;
        }
        return response()->json([
            'totalRows' => $totalRows,
            'sales' => $data,
        ]);
    }

    //-------------------- Get quotations By product -------------\\

    public function get_quotations_by_product(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'stock_report', Product::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $quotation_details_data = QuotationDetail::with('product', 'quotation', 'quotation.client', 'quotation.warehouse')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->whereHas('quotation', function ($q) use ($request) {
                        $q->where('user_id', '=', Auth::user()->id);
                    });
                }
            })
            ->where('product_id', $request->id)
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where(function ($query) use ($request) {
                        return $query->whereHas('quotation.client', function ($q) use ($request) {
                            $q->where('name', 'LIKE', "%{$request->search}%");
                        });
                    })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('quotation.warehouse', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('quotation', function ($q) use ($request) {
                                $q->where('Ref', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('product', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });

        $totalRows = $quotation_details_data->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $quotation_details = $quotation_details_data->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        $data = [];
        foreach ($quotation_details as $detail) {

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

                $product_name = $productsVariants->name . '-' . $detail['product']['name'];
            } else {
                $product_name = $detail['product']['name'];
            }

            $item['date'] = $detail['quotation']->date;
            $item['Ref'] = $detail['quotation']->Ref;
            $item['quotation_id'] = $detail['quotation']->id;
            $item['client_name'] = $detail['quotation']['client']->name;
            $item['warehouse_name'] = $detail['quotation']['warehouse']->name;
            $item['quantity'] = $detail->quantity . ' ' . $unit->ShortName;;
            $item['total'] = $detail->total . ' ' . CurrencyService::getStoredCurrency($detail['product']->currency_id);
            $item['product_name'] = $product_name;
            $item['unit_sale'] = $unit->ShortName;

            $data[] = $item;
        }
        return response()->json([
            'totalRows' => $totalRows,
            'quotations' => $data,
        ]);
    }

    //-------------------- Get purchases By product -------------\\

    public function get_purchases_by_product(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'stock_report', Product::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $purchase_details_data = PurchaseDetail::with('product', 'purchase', 'purchase.provider', 'purchase.warehouse')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->whereHas('purchase', function ($q) use ($request) {
                        $q->where('user_id', '=', Auth::user()->id);
                    });
                }
            })
            ->where('product_id', $request->id)
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where(function ($query) use ($request) {
                        return $query->whereHas('purchase.provider', function ($q) use ($request) {
                            $q->where('name', 'LIKE', "%{$request->search}%");
                        });
                    })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('purchase.warehouse', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('purchase', function ($q) use ($request) {
                                $q->where('Ref', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('product', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });

        $totalRows = $purchase_details_data->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $purchase_details = $purchase_details_data->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        $data = [];
        foreach ($purchase_details as $detail) {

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

                $product_name = $productsVariants->name . '-' . $detail['product']['name'];
            } else {
                $product_name = $detail['product']['name'];
            }

            $item['date'] = $detail['purchase']->date;
            $item['Ref'] = $detail['purchase']->Ref;
            $item['purchase_id'] = $detail['purchase']->id;
            $item['provider_name'] = $detail['purchase']['provider']->name;
            $item['warehouse_name'] = $detail['purchase']['warehouse']->name;
            $item['quantity'] = $detail->quantity . ' ' . $unit->ShortName;;
            $item['total'] = $detail->total . ' ' . CurrencyService::getStoredCurrency($detail['purchase']->currency_id);
            $item['product_name'] = $product_name;
            $item['unit_purchase'] = $unit->ShortName;

            $data[] = $item;
        }
        return response()->json([
            'totalRows' => $totalRows,
            'purchases' => $data,
        ]);
    }

    //-------------------- Get purchases return By product -------------\\

    public function get_purchase_return_by_product(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'stock_report', Product::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $purchase_return_details_data = PurchaseReturnDetails::with('product', 'PurchaseReturn', 'PurchaseReturn.provider', 'PurchaseReturn.warehouse')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->whereHas('PurchaseReturn', function ($q) use ($request) {
                        $q->where('user_id', '=', Auth::user()->id);
                    });
                }
            })
            ->where('product_id', $request->id)
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where(function ($query) use ($request) {
                        return $query->whereHas('PurchaseReturn.provider', function ($q) use ($request) {
                            $q->where('name', 'LIKE', "%{$request->search}%");
                        });
                    })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('PurchaseReturn.warehouse', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('PurchaseReturn', function ($q) use ($request) {
                                $q->where('Ref', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('product', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });

        $totalRows = $purchase_return_details_data->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $purchase_return_details = $purchase_return_details_data->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        $data = [];
        foreach ($purchase_return_details as $detail) {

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

                $product_name = $productsVariants->name . '-' . $detail['product']['name'];
            } else {
                $product_name = $detail['product']['name'];
            }

            $item['date'] = $detail['PurchaseReturn']->date;
            $item['Ref'] = $detail['PurchaseReturn']->Ref;
            $item['return_purchase_id'] = $detail['PurchaseReturn']->id;
            $item['provider_name'] = $detail['PurchaseReturn']['provider']->name;
            $item['warehouse_name'] = $detail['PurchaseReturn']['warehouse']->name;
            $item['quantity'] = $detail->quantity . ' ' . $unit->ShortName;;
            $item['total'] = $detail->total . ' ' . CurrencyService::getStoredCurrency($detail['PurcahseReturn']->currency_id);
            $item['product_name'] = $product_name;
            $item['unit_purchase'] = $unit->ShortName;

            $data[] = $item;
        }
        return response()->json([
            'totalRows' => $totalRows,
            'purchases_return' => $data,
        ]);
    }

    //-------------------- Get sales return By product -------------\\

    public function get_sales_return_by_product(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'stock_report', Product::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $Sale_Return_details_data = SaleReturnDetails::with('product', 'SaleReturn', 'SaleReturn.client', 'SaleReturn.warehouse')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->whereHas('SaleReturn', function ($q) use ($request) {
                        $q->where('user_id', '=', Auth::user()->id);
                    });
                }
            })
            ->where('product_id', $request->id)
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where(function ($query) use ($request) {
                        return $query->whereHas('SaleReturn.client', function ($q) use ($request) {
                            $q->where('name', 'LIKE', "%{$request->search}%");
                        });
                    })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('SaleReturn.warehouse', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('SaleReturn', function ($q) use ($request) {
                                $q->where('Ref', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('product', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });

        $totalRows = $Sale_Return_details_data->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $Sale_Return_details = $Sale_Return_details_data->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        $data = [];
        foreach ($Sale_Return_details as $detail) {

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

                $product_name = $productsVariants->name . '-' . $detail['product']['name'];
            } else {
                $product_name = $detail['product']['name'];
            }

            $item['date'] = $detail['SaleReturn']->date;
            $item['Ref'] = $detail['SaleReturn']->Ref;
            $item['return_sale_id'] = $detail['SaleReturn']->id;
            $item['client_name'] = $detail['SaleReturn']['client']->name;
            $item['warehouse_name'] = $detail['SaleReturn']['warehouse']->name;
            $item['quantity'] = $detail->quantity . ' ' . $unit->ShortName;
            $item['total'] = $detail->total . ' ' . CurrencyService::getStoredCurrency($detail['saleReturn']->currency_id);
            $item['product_name'] = $product_name;
            $item['unit_sale'] = $unit->ShortName;

            $data[] = $item;
        }
        return response()->json([
            'totalRows' => $totalRows,
            'sales_return' => $data,
        ]);
    }

    //-------------------- Get transfers By product -------------\\

    public function get_transfer_by_product(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'stock_report', Product::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $transfer_details_data = TransferDetail::with('product', 'transfer', 'transfer.from_warehouse', 'transfer.to_warehouse')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->whereHas('transfer', function ($q) use ($request) {
                        $q->where('user_id', '=', Auth::user()->id);
                    });
                }
            })
            ->where('product_id', $request->id)
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where(function ($query) use ($request) {
                        return $query->whereHas('transfer.from_warehouse', function ($q) use ($request) {
                            $q->where('name', 'LIKE', "%{$request->search}%");
                        });
                    })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('transfer.to_warehouse', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('transfer', function ($q) use ($request) {
                                $q->where('Ref', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('product', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });

        $totalRows = $transfer_details_data->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $transfer_details = $transfer_details_data->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        $data = [];
        foreach ($transfer_details as $detail) {

            if ($detail->product_variant_id) {
                $productsVariants = ProductVariant::where('product_id', $detail->product_id)
                    ->where('id', $detail->product_variant_id)->first();

                $product_name = $productsVariants->name . '-' . $detail['product']['name'];
            } else {
                $product_name = $detail['product']['name'];
            }

            $item['date'] = $detail['transfer']->date;
            $item['Ref'] = $detail['transfer']->Ref;
            $item['from_warehouse'] = $detail['transfer']['from_warehouse']->name;
            $item['to_warehouse'] = $detail['transfer']['to_warehouse']->name;
            $item['product_name'] = $product_name;

            $data[] = $item;
        }
        return response()->json([
            'totalRows' => $totalRows,
            'transfers' => $data,
        ]);
    }

    //-------------------- Get adjustments By product -------------\\

    public function get_adjustment_by_product(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'stock_report', Product::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $adjustment_details_data = AdjustmentDetail::with('product', 'adjustment', 'adjustment.warehouse')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->whereHas('adjustment', function ($q) use ($request) {
                        $q->where('user_id', '=', Auth::user()->id);
                    });
                }
            })
            ->where('product_id', $request->id)
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where(function ($query) use ($request) {
                        return $query->whereHas('adjustment.warehouse', function ($q) use ($request) {
                            $q->where('name', 'LIKE', "%{$request->search}%");
                        });
                    })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('adjustment', function ($q) use ($request) {
                                $q->where('Ref', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('product', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });

        $totalRows = $adjustment_details_data->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $adjustment_details = $adjustment_details_data->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        $data = [];
        foreach ($adjustment_details as $detail) {

            if ($detail->product_variant_id) {
                $productsVariants = ProductVariant::where('product_id', $detail->product_id)
                    ->where('id', $detail->product_variant_id)->first();

                $product_name = $productsVariants->name . '-' . $detail['product']['name'];
            } else {
                $product_name = $detail['product']['name'];
            }

            $item['date'] = $detail['adjustment']->date;
            $item['Ref'] = $detail['adjustment']->Ref;
            $item['warehouse_name'] = $detail['adjustment']['warehouse']->name;
            $item['product_name'] = $product_name;

            $data[] = $item;
        }
        return response()->json([
            'totalRows' => $totalRows,
            'adjustments' => $data,
        ]);
    }

    //------------- download_report_client_pdf -----------\\

    public function download_report_client_pdf(Request $request, $id)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_customers', Client::class);

        $helpers = new helpers();
        $client = Client::where('deleted_at', '=', null)->findOrFail($id);

        $default_currency = Currency::where('default_currency', '=', true)->first();
        $Sales = Sale::where('deleted_at', '=', null)
            ->where([
                ['payment_statut', '!=', 'paid'],
                ['client_id', $id]
            ])->get();

        $sales_details = [];


        foreach ($Sales as $Sale) {

            $item_sale['date'] = $Sale['date'];
            $item_sale['Ref'] = $Sale['Ref'];
            $item_sale['GrandTotal'] = $Sale['GrandTotal'] . ' ' . CurrencyService::getStoredCurrency($Sale['currency_id']);
            $item_sale['paid_amount'] = $Sale['paid_amount'] . ' ' . CurrencyService::getStoredCurrency($Sale['currency_id']);
            $item_sale['due'] = $Sale['GrandTotal'] - $Sale['paid_amount'] . ' ' . CurrencyService::getStoredCurrency($Sale['currency_id']);
            $item_sale['payment_status'] = $Sale['payment_statut'];

            $sales_details[] = $item_sale;
        }

        $data['client_name'] = $client->name;
        $data['phone'] = $client->phone;

        $data['total_sales'] = DB::table('sales')->where('deleted_at', '=', null)->where('client_id', $id)->count();


        $data_total_amount = DB::table('sales')
            ->where('sales.deleted_at', '=', null)
            ->where('sales.client_id', $client->id)
            ->join('currencies as source_currency', 'sales.currency_id', '=', 'source_currency.id')
            ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
            ->select(
                DB::raw('ROUND(SUM(GrandTotal / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
            )->first();


        $data['total_amount'] = $data_total_amount->total ?? 0;


        $data_total_paid = DB::table('sales')
            ->where('sales.deleted_at', '=', null)
            ->where('sales.client_id', $client->id)
            ->join('currencies as source_currency', 'sales.currency_id', '=', 'source_currency.id')
            ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
            ->select(
                DB::raw('ROUND(SUM(paid_amount / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
            )->first();

        $data['total_paid'] = $data_total_paid->total ?? 0;

        $data['due'] = $data['total_amount'] - $data['total_paid'];


        $data_total_amount_return = DB::table('sale_returns')
            ->where('sale_returns.deleted_at', '=', null)
            ->where('sale_returns.client_id', $client->id)
            ->join('currencies as source_currency', 'sale_returns.currency_id', '=', 'source_currency.id')
            ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
            ->select(
                DB::raw('ROUND(SUM(GrandTotal / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
            )->first();

        $data['total_amount_return'] = $data_total_amount_return->total ?? 0;


        $data_total_paid_return = DB::table('sale_returns')
            ->where('sale_returns.deleted_at', '=', null)
            ->where('sale_returns.client_id', $client->id)
            ->join('currencies as source_currency', 'sale_returns.currency_id', '=', 'source_currency.id')
            ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
            ->select(
                DB::raw('ROUND(SUM(paid_amount / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
            )->first();

        $data['total_paid_return'] = $data_total_paid_return->total ?? 0;

        $data['return_Due'] = $data['total_amount_return'] - $data['total_paid_return'];


        // $symbol = $helpers->Get_Currency();
        $settings = Setting::where('deleted_at', '=', null)->first();
        // dd($data,$sales_details, $settings);

        $pdf = \PDF::loadView('pdf.report_client_pdf', [
            'symbol' => $default_currency->code,
            'client' => $data,
            'sales' => $sales_details,
            'setting' => $settings,
        ]);

        return $pdf->download('report_client.pdf');
    }

    //------------- download_report_provider_pdf -----------\\

    public function download_report_provider_pdf(Request $request, $id)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_suppliers', Provider::class);
        $default_currency = Currency::where('default_currency', '=', true)->first();
        $helpers = new helpers();
        $provider = Provider::where('deleted_at', '=', null)->findOrFail($id);

        $purchases = Purchase::where('deleted_at', '=', null)
            ->where('payment_statut', '!=', 'paid')
            ->where('provider_id', $id)
            ->get();

        $purchases_details = [];

        foreach ($purchases as $purchase) {

            $item_purchase['date'] = $purchase['date'];
            $item_purchase['Ref'] = $purchase['Ref'];
            $item_purchase['GrandTotal'] = $purchase['GrandTotal'] . ' ' . CurrencyService::getStoredCurrency($purchase['currency_id']);
            $item_purchase['paid_amount'] = $purchase['paid_amount'] . ' ' . CurrencyService::getStoredCurrency($purchase['currency_id']);
            $item_purchase['due'] = $purchase['GrandTotal'] - $purchase['paid_amount'] . ' ' . CurrencyService::getStoredCurrency($purchase['currency_id']);
            $item_purchase['payment_status'] = $purchase['payment_statut'];

            $purchases_details[] = $item_purchase;
        }

        $data['provider_name'] = $provider->name;
        $data['phone'] = $provider->phone;

        $data['total_purchase'] = DB::table('purchases')->where('deleted_at', '=', null)->where('provider_id', $id)->count();




        $data_total_amount =
            DB::table('purchases')
            ->where('purchases.deleted_at', '=', null)
            ->where('purchases.provider_id', $id)
            ->join('currencies as source_currency', 'purchases.currency_id', '=', 'source_currency.id')
            ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
            ->select(
                DB::raw('ROUND(SUM(GrandTotal / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
            )->first();





        $data['total_amount'] = $data_total_amount->total;
        // CurrencyService::getCurrency($data['total_amount'], $purchase['currency_id']);

        $data_total_paid = DB::table('purchases')
            ->where('purchases.deleted_at', '=', null)
            ->where('purchases.provider_id', $id)
            ->join('currencies as source_currency', 'purchases.currency_id', '=', 'source_currency.id')
            ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
            ->select(
                DB::raw('ROUND(SUM(paid_amount / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
            )->first();

        $data['total_paid'] = $data_total_paid->total;
        // CurrencyService::getCurrency($data['total_paid'], $purchase['currency_id']);

        $data['due'] = $data['total_amount'] - $data['total_paid'];
        // $data['due'] = CurrencyService::getCurrency($data['due'], $purchase['currency_id']);

        $data_total_amount_return = DB::table('purchase_returns')
            ->where('purchase_returns.deleted_at', '=', null)
            ->where('purchase_returns.provider_id', $id)
            ->join('currencies as source_currency', 'purchase_returns.currency_id', '=', 'source_currency.id')
            ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
            ->select(
                DB::raw('ROUND(SUM(GrandTotal / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
            )->first();


        $data['total_amount_return'] = $data_total_amount_return->total;
        // CurrencyService::getCurrency($data['total_amount_return'], $purchase['currency_id']);

        $data_total_paid_return = DB::table('purchase_returns')
            ->where('purchase_returns.deleted_at', '=', null)
            ->where('purchase_returns.provider_id', $id)
            ->join('currencies as source_currency', 'purchase_returns.currency_id', '=', 'source_currency.id')
            ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
            ->select(
                DB::raw('ROUND(SUM(paid_amount / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
            )->first();

        $data['total_paid_return'] = $data_total_paid_return->total;
        // CurrencyService::getCurrency($data['total_paid_return'], $purchase['currency_id']);

        $data['return_Due'] = $data['total_amount_return'] - $data['total_paid_return'];

        // $data['return_Due'] = CurrencyService::getCurrency($data['return_Due'], $purchase['currency_id']);

        // $symbol = $helpers->Get_Currency();
        $settings = Setting::where('deleted_at', '=', null)->first();

        $pdf = \PDF::loadView('pdf.report_provider_pdf', [
            'symbol' => $default_currency->code,
            'provider' => $data,
            'purchases' => $purchases_details,
            'setting' => $settings,
        ]);

        return $pdf->download('report_provider.pdf');
    }


    //-------------------- product_report -------------\\

    public function product_report(request $request)
    {
        $this->authorizeForUser($request->user('api'), 'product_report', Product::class);

        $Role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($Role->id)->inRole('record_view');
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;

        //get warehouses assigned to user
        $user_auth = auth()->user();
        if ($user_auth->is_all_warehouses) {
            $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
            $array_warehouses_id = Warehouse::where('deleted_at', '=', null)->pluck('id')->toArray();
        } else {
            $array_warehouses_id = UserWarehouse::where('user_id', $user_auth->id)->pluck('warehouse_id')->toArray();
            $warehouses = Warehouse::where('deleted_at', '=', null)->whereIn('id', $array_warehouses_id)->get(['id', 'name']);
        }


        $products_data = Product::select('id', 'name', 'code', 'is_variant', 'unit_id', 'currency_id')

            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('name', 'LIKE', "%{$request->search}%")
                        ->orWhere('code', 'LIKE', "%{$request->search}%");
                });
            });

        $totalRows = $products_data->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }


        $products = $products_data->offset($offSet)
            ->limit($perPage)
            ->get();


        $product_details = [];
        $total_sales = 0;

        $default_currency_code = Currency::where('default_currency', '=', true)->first()->code;
        foreach ($products as $product) {



            if ($product->is_variant) {
                $variant_id_all = ProductVariant::where('product_id', $product->id)->pluck('id');

                // dd($variant_id_all);

                foreach ($variant_id_all as $key => $variant_id) {
                    $variant_data = ProductVariant::select('name')->find($variant_id);

                    $nestedData['id'] = $product->id;
                    $nestedData['name'] = ' [' . $variant_data->name . ']' . $product->name;
                    $nestedData['code'] = $product->code;



                    /*==================
                    ====== average cost  start here ====+==========
                    ==================*/

                    // product cost start here
                    // $default_currency_id = Currency::where('default_currency', true)->first()->id;
                    $default_currency_id = Currency::where('default_currency', true)->value('id');

                    $product_costs = DB::table('products')

                        ->join('purchase_details', 'purchase_details.product_id', '=', 'products.id')
                        ->join('purchases', 'purchase_details.purchase_id', '=', 'purchases.id')
                        ->join('currencies as source_currency', 'purchases.currency_id', '=', 'source_currency.id')
                        ->join('currencies as target_currency', 'target_currency.id', '=',  DB::raw($default_currency_id))
                        ->where('purchase_details.product_id', '=', $variant_id)
                        ->where('product_variant_id')
                        ->whereNull('products.deleted_at')
                        ->whereNull('purchases.deleted_at')
                        // ->whereNull('curre.deleted_at')

                        ->selectRaw('
                                products.id as product_id,
                                ( ROUND((SUM(purchase_details.total / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)) / SUM(purchase_details.quantity)),2) ) as average_cost
                            ')

                        ->when($request->warehouse_id, function ($query, $warehouseId) {
                            return $query->where('product_warehouse.warehouse_id', '=', $warehouseId);
                        })
                        ->groupBy('product_id') // Group by product ID
                        ->first();



                    if (!is_Null($product_costs)) {

                        $nestedData['product_average_cost'] = $product_costs->average_cost . ' ' . $default_currency_code;
                    } else {
                        $nestedData['product_average_cost'] =  '0 ' . $default_currency_code;
                    }


                    // $product_costs = DB::table('products')
                    //     ->join('purchase_details', 'purchase_details.product_id', '=', 'products.id')
                    //     ->join('purchases', 'purchase_details.purchase_id', '=', 'purchases.id')
                    //     ->leftJoin('currencies as source_currency', 'purchases.currency_id', '=', 'source_currency.id')
                    //     ->leftJoin('currencies as target_currency', function ($join) use ($default_currency_id) {
                    //         $join->on('target_currency.id', '=', DB::raw($default_currency_id));
                    //     })
                    //     ->leftJoin('product_warehouse', 'products.id', '=', 'product_warehouse.product_id')
                    //     ->where('purchase_details.product_id', '=', $variant_id)
                    //     ->whereNull('products.deleted_at')
                    //     ->whereNull('purchases.deleted_at')
                    //     ->when($request->warehouse_id, function ($query, $warehouseId) {
                    //         return $query->where('product_warehouse.warehouse_id', '=', $warehouseId);
                    //     })
                    //     ->groupBy('products.id') // Group by product ID
                    //     ->selectRaw('
                    //             products.id as product_id,
                    //             (ROUND((SUM(purchase_details.total / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)) / SUM(purchase_details.quantity)), 2)) as average_cost
                    //         ')
                    //     ->first();

                    // if (!is_null($product_costs)) {
                    //     $nestedData['product_average_cos'] = $product_costs->average_cost . ' ' . $default_currency_code;
                    // } else {
                    //     $nestedData['product_average_cos'] = '0 ' . $default_currency_code;
                    // }



                    /*==================
                    ====== average cost  end here ====+==========
                    ==================

                    */


                    /*==================
                    ====== total sold cost start here ====+==========
                    ==================

                    */



                    $sold_amounts = SaleDetail::join('sales', 'sale_details.sale_id', '=', 'sales.id')->where([
                        ['sale_details.product_id', $product->id],
                        ['sale_details.product_variant_id', $variant_id]
                    ])->where(function ($query) use ($view_records) {
                        if (!$view_records) {
                            return $query->whereHas('sale', function ($q) use ($request) {
                                $q->where('user_id', '=', Auth::user()->id);
                            });
                        }
                    })
                        ->where(function ($query) use ($request, $array_warehouses_id) {
                            if ($request->warehouse_id) {
                                return $query->whereHas('sale', function ($q) use ($request, $array_warehouses_id) {
                                    $q->where('sales.warehouse_id', $request->warehouse_id);
                                });
                            } else {
                                return $query->whereHas('sale', function ($q) use ($request, $array_warehouses_id) {
                                    $q->whereIn('sales.warehouse_id', $array_warehouses_id);
                                });
                            }
                        })
                        ->whereNull('sales.deleted_at')
                        ->whereBetween('sales.date', array($request->from, $request->to))
                        ->select('sales.currency_id', SaleDetail::raw('SUM(total) as total'))
                        ->groupBy('sales.currency_id')
                        ->get();

                    // $nested_sold_amount = 0;
                    // foreach ($sold_amounts as $sold_amount) {
                    //     $nested_sold_amount += CurrencyService::getCalculatedCurrency($sold_amount->total, $sold_amount->currency_id);
                    // }
                    $nestedData['sold_amount'] = $this->getTheCalculatedCurrencyAmount($sold_amounts);




                    /*==================
                    ====== sold amount end here ====+==========
                    ==================

                    */

                    /*==================
                    ====== purchase amount start here ====+==========
                    ==================

                    */


                    $purchased_amounts = PurchaseDetail::join('purchases', 'purchase_details.purchase_id', '=', 'purchases.id')->where([
                        ['purchase_details.product_id', $product->id],
                        ['purchase_details.product_variant_id', $variant_id]
                    ])->where(function ($query) use ($view_records) {
                        if (!$view_records) {
                            return $query->whereHas('purchase', function ($q) use ($request) {
                                $q->where('user_id', '=', Auth::user()->id);
                            });
                        }
                    })
                        ->where(function ($query) use ($request, $array_warehouses_id) {
                            if ($request->warehouse_id) {
                                return $query->whereHas('purchase', function ($q) use ($request, $array_warehouses_id) {
                                    $q->where('purchases.warehouse_id', $request->warehouse_id);
                                });
                            } else {
                                return $query->whereHas('purchase', function ($q) use ($request, $array_warehouses_id) {
                                    $q->whereIn('purchases.warehouse_id', $array_warehouses_id);
                                });
                            }
                        })
                        ->whereNull('purchases.deleted_at')
                        ->select('purchases.currency_id', PurchaseDetail::raw('SUM(total) as total'))
                        ->groupBy('purchases.currency_id')
                        ->get();



                    // $nested_purchased_amount = 0;
                    // foreach ($purchased_amounts as $purchased_amount) {
                    //     $nested_purchased_amount += CurrencyService::getCalculatedCurrency($purchased_amount->total, $sold_amount->currency_id);
                    // }
                    $nestedData['purchase_amount'] =  $this->getTheCalculatedCurrencyAmount($purchased_amounts);


                    // ->whereBetween('date', array($request->from, $request->to))
                    /*==================
                    ====== purchase amount end here ====+==========
                    ==================

                    */



                    /*==================
                    ====== total sale start here ====+==========
                    ==================

                    */
                    $lims_product_sale_data = SaleDetail::select('sale_unit_id', 'quantity')->with('sale')
                        ->where(function ($query) use ($view_records) {
                            if (!$view_records) {
                                return $query->whereHas('sale', function ($q) use ($request) {
                                    $q->where('user_id', '=', Auth::user()->id);
                                });
                            }
                        })->where([
                            ['product_id', $product->id],
                            ['product_variant_id', $variant_id]
                        ])
                        ->where(function ($query) use ($request, $array_warehouses_id) {
                            if ($request->warehouse_id) {
                                return $query->whereHas('sale', function ($q) use ($request, $array_warehouses_id) {
                                    $q->where('warehouse_id', $request->warehouse_id);
                                });
                            } else {
                                return $query->whereHas('sale', function ($q) use ($request, $array_warehouses_id) {
                                    $q->whereIn('warehouse_id', $array_warehouses_id);
                                });
                            }
                        })
                        ->whereBetween('sale_details.date', array($request->from, $request->to))->get();

                    $sold_qty = 0;
                    if (count($lims_product_sale_data)) {
                        foreach ($lims_product_sale_data as $product_sale) {
                            $unit =  Unit::find($product_sale->sale_unit_id);
                            if ($unit->operator == '*') {
                                $sold_qty += $product_sale->quantity * $unit->operator_value;
                            } elseif ($unit->operator == '/') {
                                $sold_qty += $product_sale->quantity / $unit->operator_value;
                            }
                        }
                    }


                    $unit_shortname = Unit::where('id', $product->unit_id)->first();
                    $nestedData['sold_qty'] = $sold_qty . ' ' . $unit_shortname->ShortName;

                    /*==================
                    ====== total sale end here ====+==========
                    ==================

                    */

                    /*==================
                    ====== total purchase start here ====+==========
                    ==================

                    */

                    $lims_product_purchase_data = PurchaseDetail::select('purchase_unit_id', 'quantity')->with('purchase')
                        ->where(function ($query) use ($view_records) {
                            if (!$view_records) {
                                return $query->whereHas('sale', function ($q) use ($request) {
                                    $q->where('user_id', '=', Auth::user()->id);
                                });
                            }
                        })->where([
                            ['product_id', $product->id],
                            ['product_variant_id', $variant_id]
                        ])
                        ->where(function ($query) use ($request, $array_warehouses_id) {
                            if ($request->warehouse_id) {
                                return $query->whereHas('purchase', function ($q) use ($request, $array_warehouses_id) {
                                    $q->where('warehouse_id', $request->warehouse_id);
                                });
                            } else {
                                return $query->whereHas('purchase', function ($q) use ($request, $array_warehouses_id) {
                                    $q->whereIn('warehouse_id', $array_warehouses_id);
                                });
                            }
                        })
                        // ->whereBetween('date', array($request->from, $request->to))

                        ->get();

                    $purchase_qty = 0;
                    if (count($lims_product_purchase_data)) {
                        foreach ($lims_product_purchase_data as $product_sale) {
                            $unit =  Unit::find($product_sale->purchase_unit_id);
                            if ($unit->operator == '*') {
                                $purchase_qty += $product_sale->quantity * $unit->operator_value;
                            } elseif ($unit->operator == '/') {
                                $purchase_qty += $product_sale->quantity / $unit->operator_value;
                            }
                        }
                    }


                    $unit_shortname = Unit::where('id', $product->unit_id)->first();
                    $nestedData['purchase_qty'] = $purchase_qty . ' ' . $unit_shortname->ShortName;

                    /*==================
                    ====== total purchase end here ====+==========
                    ==================

                    */

                    $total_purchase_cost = $purchase_qty != 0 ? $nestedData['purchase_amount'] / $purchase_qty : 0;
                    $nestedData['total_purchase_cost'] = $total_purchase_cost * $sold_qty . ' ' .  $default_currency_code;
                    // dd($nestedData['total_purchase_cost']);

                    $nestedData['total_sale_profit'] = $nestedData['sold_amount']  - ($total_purchase_cost * $sold_qty) . ' ' . $default_currency_code;




                    $nestedData['sold_amount'] = $nestedData['sold_amount'] . ' ' . $default_currency_code;
                    $nestedData['purchase_amount'] = $nestedData['purchase_amount'] . ' ' . $default_currency_code;



                    $product_details[] = $nestedData;
                }
            } else {
                $nestedData['id'] = $product->id;
                $nestedData['name'] = $product->name;
                $nestedData['code'] = $product->code;



                /*==================
                    ====== average cost  start here ====+==========
                    ==================

                    */

                // product cost start here
                $default_currency_id = Currency::where('default_currency', true)->first()->id;

                $product_costs = DB::table('products')
                    ->join('purchase_details', 'purchase_details.product_id', '=', 'products.id')
                    ->join('purchases', 'purchase_details.purchase_id', '=', 'purchases.id')
                    ->join('currencies as source_currency', 'purchases.currency_id', '=', 'source_currency.id')
                    ->join('currencies as target_currency', 'target_currency.id', '=',  DB::raw($default_currency_id))
                    ->where('products.id', '=', $product->id)
                    ->whereNull('products.deleted_at')
                    ->whereNull('purchases.deleted_at')
                    // ->whereNull('curre.deleted_at')

                    ->selectRaw('
                        products.id as product_id,
                        (ROUND((SUM(purchase_details.total / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)) / SUM(purchase_details.quantity)),2) ) as average_cost
                    ')

                    ->when($request->warehouse_id, function ($query, $warehouseId) {
                        return $query->where('product_warehouse.warehouse_id', '=', $warehouseId);
                    })
                    ->groupBy('product_id') // Group by product ID
                    ->first();

                // dd($product_costs->average_cost);


                // $nestedData['product_average_cost'] = $product_costs->average_cost . ' ' . $default_currency_code;
                if (!is_Null($product_costs)) {

                    $nestedData['product_average_cost'] = $product_costs->average_cost . ' ' . $default_currency_code;
                } else {
                    $nestedData['product_average_cost'] =  '0 ' . $default_currency_code;
                }


                // dd($item['product_average_cost']);
                /*==================
                    ====== average cost  end here ====+==========
                    ==================

                    */

                /*==================
                    ====== sold amount start here ====+==========
                    ==================

                    */



                $sold_amounts = SaleDetail::join('sales', 'sale_details.sale_id', '=', 'sales.id')
                    ->where('sale_details.product_id', $product->id)
                    ->where(function ($query) use ($view_records) {
                        if (!$view_records) {
                            return $query->where('sales.user_id', Auth::user()->id);
                        }
                    })
                    ->where(function ($query) use ($request, $array_warehouses_id) {
                        if ($request->warehouse_id) {
                            return $query->where('sales.warehouse_id', $request->warehouse_id);
                        } else {
                            return $query->whereIn('sales.warehouse_id', $array_warehouses_id);
                        }
                    })
                    ->whereBetween('sales.date', [$request->from, $request->to]) // specify the table alias
                    ->select('sales.currency_id', SaleDetail::raw('SUM(sale_details.total) as total'))
                    ->groupBy('sales.currency_id')
                    ->get();;


                // $nested_sold_amount = 0;
                // foreach ($sold_amounts as $sold_amount) {
                //     $nested_sold_amount += CurrencyService::getCalculatedCurrency($sold_amount->sold_amount, $sold_amount['currency_id']);
                // }
                $nestedData['sold_amount'] = $this->getTheCalculatedCurrencyAmount($sold_amounts);


                // dd($nestedData['sold_amount']);


                /*==================
                    ====== sold amount end here ====+==========
                    ==================

                    */

                /*==================
                    ====== purchase amount start here ====+==========
                    ==================

                    */

                $purchased_amounts = PurchaseDetail::join('purchases', 'purchase_details.purchase_id', '=', 'purchases.id')
                    ->where('purchase_details.product_id', $product->id)
                    ->where(function ($query) use ($view_records) {
                        if (!$view_records) {
                            return $query->where('purchases.user_id', Auth::user()->id);
                        }
                    })
                    ->where(function ($query) use ($request, $array_warehouses_id) {
                        if ($request->warehouse_id) {
                            return $query->where('purchases.warehouse_id', $request->warehouse_id);
                        } else {
                            return $query->whereIn('purchases.warehouse_id', $array_warehouses_id);
                        }
                    })
                    ->whereBetween('purchases.date', [$request->from, $request->to]) // specify the table alias
                    ->select('purchases.currency_id', PurchaseDetail::raw('SUM(purchase_details.total) as total'))
                    ->groupBy('purchases.currency_id')
                    ->get();

                // $nested_purchased_amount = 0;

                // foreach ($purchased_amounts as $purchased_amount) {

                //     $nested_purchased_amount += CurrencyService::getCalculatedCurrency($purchased_amount['purchase_amount'], $purchased_amount['currency_id']);
                // }



                // dd($nested_purchased_amount);


                $nestedData['purchase_amount'] = $this->getTheCalculatedCurrencyAmount($purchased_amounts);







                /*==================
                    ====== total sale start here ====+==========
                    ==================

                    */

                $lims_product_sale_data = SaleDetail::select('sale_unit_id', 'quantity')->with('sale')->where('product_id', $product->id)
                    ->where(function ($query) use ($view_records) {
                        if (!$view_records) {
                            return $query->whereHas('sale', function ($q) use ($request) {
                                $q->where('user_id', '=', Auth::user()->id);
                            });
                        }
                    })
                    ->where(function ($query) use ($request, $array_warehouses_id) {
                        if ($request->warehouse_id) {
                            return $query->whereHas('sale', function ($q) use ($request, $array_warehouses_id) {
                                $q->where('warehouse_id', $request->warehouse_id);
                            });
                        } else {
                            return $query->whereHas('sale', function ($q) use ($request, $array_warehouses_id) {
                                $q->whereIn('warehouse_id', $array_warehouses_id);
                            });
                        }
                    })
                    ->whereBetween('date', array($request->from, $request->to))
                    ->get();

                $sale_qty = 0;
                if (count($lims_product_sale_data)) {
                    foreach ($lims_product_sale_data as $product_sale) {
                        $unit =  Unit::find($product_sale->sale_unit_id);

                        if ($unit->operator == '*') {
                            $sale_qty += $product_sale->quantity * $unit->operator_value;
                        } elseif ($unit->operator == '/') {
                            $sale_qty += $product_sale->quantity / $unit->operator_value;
                        }
                    }
                }

                $unit_shortname = Unit::where('id', $product->unit_id)->first();


                $nestedData['sold_qty'] = $sale_qty . ' ' . $unit_shortname->ShortName;



                /*==================
                    ====== total sale end here ====+==========
                    ==================

                    */



                /*==================
                    ====== total purchase start here ====+==========
                    ==================

                    */
                $lims_product_purchase_data = PurchaseDetail::select('purchase_unit_id', 'quantity')->with('purchase')->where('product_id', $product->id)
                    ->where(function ($query) use ($view_records) {
                        if (!$view_records) {
                            return $query->whereHas('purchase', function ($q) use ($request) {
                                $q->where('user_id', '=', Auth::user()->id);
                            });
                        }
                    })
                    ->where(function ($query) use ($request, $array_warehouses_id) {
                        if ($request->warehouse_id) {
                            return $query->whereHas('purchase', function ($q) use ($request, $array_warehouses_id) {
                                $q->where('warehouse_id', $request->warehouse_id);
                            });
                        } else {
                            return $query->whereHas('purchase', function ($q) use ($request, $array_warehouses_id) {
                                $q->whereIn('warehouse_id', $array_warehouses_id);
                            });
                        }
                    })
                    // ->whereBetween('date', array($request->from, $request->to))
                    ->get();

                $purchase_qty = 0;
                if (count($lims_product_purchase_data)) {
                    foreach ($lims_product_purchase_data as $product_sale) {
                        $unit =  Unit::find($product_sale->purchase_unit_id);

                        if ($unit->operator == '*') {
                            $purchase_qty += $product_sale->quantity * $unit->operator_value;
                        } elseif ($unit->operator == '/') {
                            $purchase_qty += $product_sale->quantity / $unit->operator_value;
                        }
                    }
                }

                $unit_shortname = Unit::where('id', $product->unit_id)->first();


                // dd($nestedData['sold_qty']);
                $nestedData['purchase_qty'] = $purchase_qty . ' ' . $unit_shortname->ShortName;

                /*==================
                    ====== total purchase end here ====+==========
                    ==================

                    */
                // dd($nestedData['sold_amount']);

                // dd($nestedData['purchase_amount'], $purchase_qty);
                //    dd( $product->currency_id);
                $total_purchase_cost = $purchase_qty != 0 ? $nestedData['purchase_amount'] / $purchase_qty : 0;
                $nestedData['total_purchase_cost'] = $total_purchase_cost * $sale_qty . ' ' .  $default_currency_code;
                // dd($nestedData['total_purchase_cost']);

                $nestedData['total_sale_profit'] = $nestedData['sold_amount']  - ($total_purchase_cost * $sale_qty) . ' ' . $default_currency_code;




                $nestedData['sold_amount'] = $nestedData['sold_amount'] . ' ' . $default_currency_code;
                $nestedData['purchase_amount'] = $nestedData['purchase_amount'] . ' ' . $default_currency_code;

                // $nestedData['total_purchase_cost'] = $nestedData['total_purchase_cost'] . ' ' . Currency::where('default_currency', ' =', true)->first()->code;

                $product_details[] = $nestedData;
            }
        }


        // dd($product_details);

        return response()->json([
            'products' => $product_details,
            'totalRows' => $totalRows,
            'warehouses' => $warehouses,
        ]);
    }



    //-------------------- sale product details -------------\\

    public function sale_products_details(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'product_report', Product::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $sale_details_data = SaleDetail::with('product', 'sale', 'sale.client', 'sale.warehouse', 'sale.user')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->whereHas('sale', function ($q) use ($request) {
                        $q->where('user_id', '=', Auth::user()->id);
                    });
                }
            })
            ->whereBetween('date', array($request->from, $request->to))
            ->where('product_id', $request->id)

            //Filters
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('Ref'), function ($query) use ($request) {
                    return $query->where(function ($query) use ($request) {
                        return $query->whereHas('sale', function ($q) use ($request) {
                            $q->where('Ref', 'LIKE', "{$request->Ref}");
                        });
                    });
                });
            })

            ->where(function ($query) use ($request) {
                return $query->when($request->filled('client_id'), function ($query) use ($request) {
                    return $query->where(function ($query) use ($request) {
                        return $query->whereHas('sale.client', function ($q) use ($request) {
                            $q->where('client_id', $request->client_id);
                        });
                    });
                });
            })

            ->where(function ($query) use ($request) {
                return $query->when($request->filled('warehouse_id'), function ($query) use ($request) {
                    return $query->where(function ($query) use ($request) {
                        return $query->whereHas('sale.warehouse', function ($q) use ($request) {
                            $q->where('warehouse_id', $request->warehouse_id);
                        });
                    });
                });
            })

            ->where(function ($query) use ($request) {
                return $query->when($request->filled('user_id'), function ($query) use ($request) {
                    return $query->where(function ($query) use ($request) {
                        return $query->whereHas('sale.user', function ($q) use ($request) {
                            $q->where('user_id', $request->user_id);
                        });
                    });
                });
            })

            //search
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where(function ($query) use ($request) {
                        return $query->whereHas('sale.client', function ($q) use ($request) {
                            $q->where('name', 'LIKE', "%{$request->search}%");
                        });
                    })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('sale.warehouse', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('sale', function ($q) use ($request) {
                                $q->where('Ref', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('product', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });

        $totalRows = $sale_details_data->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $sale_details = $sale_details_data->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        $data = [];
        foreach ($sale_details as $detail) {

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

                $product_name = $productsVariants->name . '-' . $detail['product']['name'];
            } else {
                $product_name = $detail['product']['name'];
            }

            $item['date'] = $detail->date;
            $item['Ref'] = $detail['sale']->Ref;
            $item['sale_id'] = $detail['sale']->id;
            $item['client_name'] = $detail['sale']['client']->name;
            $item['warehouse_name'] = $detail['sale']['warehouse']->name;
            $item['quantity'] = $detail->quantity . ' ' . $unit->ShortName;
            $item['total'] = $detail->total . ' ' . CurrencyService::getStoredCurrency($detail['product']->currency_id);
            $item['product_name'] = $product_name;
            $item['unit_sale'] = $unit->ShortName;

            $data[] = $item;
        }

        $customers = client::where('deleted_at', '=', null)->get(['id', 'name']);
        $users = User::get(['id', 'username']);

        //get warehouses assigned to user
        $user_auth = auth()->user();
        if ($user_auth->is_all_warehouses) {
            $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
        } else {
            $warehouses_id = UserWarehouse::where('user_id', $user_auth->id)->pluck('warehouse_id')->toArray();
            $warehouses = Warehouse::where('deleted_at', '=', null)->whereIn('id', $warehouses_id)->get(['id', 'name']);
        }

        return response()->json([
            'totalRows' => $totalRows,
            'sales' => $data,
            'customers' => $customers,
            'warehouses' => $warehouses,
            'users' => $users,
        ]);
    }


    //-------------------- product_sales_report  -------------\\

    public function product_sales_report(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'product_sales_report', Sale::class);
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
            0 => '=',
            1 => '=',
        );
        $columns = array(
            0 => 'client_id',
            1 => 'warehouse_id',
        );
        $data = array();

        $sale_details_data = SaleDetail::with('product', 'sale', 'sale.client', 'sale.warehouse')
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->whereHas('sale', function ($q) use ($request) {
                        $q->where('user_id', '=', Auth::user()->id);
                    });
                }
            })
            ->whereBetween('date', array($request->from, $request->to));

        // Filter
        $sale_details_Filtred = $sale_details_data->where(function ($query) use ($request) {
            return $query->when($request->filled('client_id'), function ($query) use ($request) {
                return $query->whereHas('sale.client', function ($q) use ($request) {
                    $q->where('client_id', '=', $request->client_id);
                });
            });
        })

            ->where(function ($query) use ($request) {
                return $query->when($request->filled('warehouse_id'), function ($query) use ($request) {
                    return $query->whereHas('sale.warehouse', function ($q) use ($request) {
                        $q->where('warehouse_id', '=', $request->warehouse_id);
                    });
                });
            })

            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where(function ($query) use ($request) {
                        return $query->whereHas('sale.client', function ($q) use ($request) {
                            $q->where('username', 'LIKE', "%{$request->search}%");
                        });
                    })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('sale.warehouse', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('sale', function ($q) use ($request) {
                                $q->where('Ref', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('product', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });



        $totalRows = $sale_details_Filtred->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }

        $sale_details = $sale_details_Filtred
            ->offset($offSet)
            ->limit($perPage)
            ->orderBy($order, $dir)
            ->get();

        $total_amount = 0;
        foreach ($sale_details as $detail) {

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

                $product_name = $productsVariants->name . '-' . $detail['product']['name'];
            } else {
                $product_name = $detail['product']['name'];
            }

            $item['date'] = $detail->date;
            $item['Ref'] = $detail['sale']->Ref;
            $item['client_name'] = $detail['sale']['client']->name;
            $item['warehouse_name'] = $detail['sale']['warehouse']->name;
            $item['quantity'] = $detail->quantity;
            $item['total'] = $detail->total . ' ' . CurrencyService::getStoredCurrency($detail['sale']->currency_id);
            $item['product_name'] = $product_name;
            $item['unit_sale'] = $unit->ShortName;

            $total_amount += CurrencyService::getCalculatedCurrency($detail->total, $detail['sale']->currency_id);

            $data[] = $item;
        }


        //get warehouses assigned to user
        $user_auth = auth()->user();
        if ($user_auth->is_all_warehouses) {
            $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
        } else {
            $warehouses_id = UserWarehouse::where('user_id', $user_auth->id)->pluck('warehouse_id')->toArray();
            $warehouses = Warehouse::where('deleted_at', '=', null)->whereIn('id', $warehouses_id)->get(['id', 'name']);
        }

        $customers = client::where('deleted_at', '=', null)->get(['id', 'name']);

        return response()->json([
            'totalRows' => $totalRows,
            'sales' => $data,
            'customers' => $customers,
            'warehouses' => $warehouses,
            'totalAmount' => $total_amount . ' ' . Currency::where('default_currency', '=', true)->first()->code,
        ]);
    }


    //-------------------- product_purchases_report  -------------\\

    public function product_purchases_report(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'product_purchases_report', Purchase::class);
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
            0 => '=',
            1 => '=',
        );
        $columns = array(
            0 => 'provider_id',
            1 => 'warehouse_id',
        );
        $data = array();

        $purchase_details_data = PurchaseDetail::with('product', 'purchase', 'purchase.provider', 'purchase.warehouse')
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->whereHas('purchase', function ($q) use ($request) {
                        $q->where('user_id', '=', Auth::user()->id);
                    });
                }
            })

            ->where(function ($query) use ($request) {
                return $query->whereHas('purchase', function ($q) use ($request) {
                    $q->whereBetween('date', array($request->from, $request->to));
                });
            });

        // Filter
        $purchase_details_Filtred = $purchase_details_data->where(function ($query) use ($request) {
            return $query->when($request->filled('provider_id'), function ($query) use ($request) {
                return $query->whereHas('purchase.provider', function ($q) use ($request) {
                    $q->where('provider_id', '=', $request->provider_id);
                });
            });
        })

            ->where(function ($query) use ($request) {
                return $query->when($request->filled('warehouse_id'), function ($query) use ($request) {
                    return $query->whereHas('purchase.warehouse', function ($q) use ($request) {
                        $q->where('warehouse_id', '=', $request->warehouse_id);
                    });
                });
            })

            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where(function ($query) use ($request) {
                        return $query->whereHas('purchase.provider', function ($q) use ($request) {
                            $q->where('name', 'LIKE', "%{$request->search}%");
                        });
                    })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('purchase', function ($q) use ($request) {
                                $q->where('Ref', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('product', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('purchase.warehouse', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });



        $totalRows = $purchase_details_Filtred->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }

        $purchase_details = $purchase_details_Filtred
            ->offset($offSet)
            ->limit($perPage)
            ->orderBy($order, $dir)
            ->get();
        $totalAmount = 0;

        foreach ($purchase_details as $detail) {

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

                $product_name = $productsVariants->name . '-' . $detail['product']['name'];
            } else {
                $product_name = $detail['product']['name'];
            }

            $item['date'] = $detail['purchase']->date;
            $item['Ref'] = $detail['purchase']->Ref;
            $item['provider_name'] = $detail['purchase']['provider']->name;
            $item['warehouse_name'] = $detail['purchase']['warehouse']->name;
            $item['quantity'] = $detail->quantity;
            $item['total'] = $detail->total . ' ' . CurrencyService::getStoredCurrency($detail['purchase']->currency_id);
            $item['product_name'] = $product_name;
            $item['unit_purchase'] = $unit->ShortName;
            $totalAmount += CurrencyService::getCalculatedCurrency($detail->total, $detail['purchase']->currency_id);

            $data[] = $item;
        }

        //get warehouses assigned to user
        $user_auth = auth()->user();
        if ($user_auth->is_all_warehouses) {
            $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
        } else {
            $warehouses_id = UserWarehouse::where('user_id', $user_auth->id)->pluck('warehouse_id')->toArray();
            $warehouses = Warehouse::where('deleted_at', '=', null)->whereIn('id', $warehouses_id)->get(['id', 'name']);
        }

        $suppliers = Provider::where('deleted_at', '=', null)->get(['id', 'name']);

        return response()->json([
            'totalRows' => $totalRows,
            'purchases' => $data,
            'suppliers' => $suppliers,
            'warehouses' => $warehouses,
            'totalAmount' => $totalAmount . ' ' . Currency::where('default_currency', '=', true)->first()->code,
        ]);
    }

    public function getTheCalculatedCurrencyAmount($values)
    {
        $amount = 0;
        foreach ($values as $value) {
            $amount += CurrencyService::getCalculatedCurrency($value->total, $value->currency_id);
        }
        return $amount;
    }

    public function Client_Receivable(Request $request)
    {


        $this->authorizeForUser($request->user('api'), 'Reports_customers', Client::class);

        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField;
        $dir = $request->SortType;
        $data = array();

        $clients = Client::where('deleted_at', '=', null)
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('name', 'LIKE', "%{$request->search}%")
                        ->orWhere('code', 'LIKE', "%{$request->search}%")
                        ->orWhere('phone', 'LIKE', "%{$request->search}%");
                });
            });

        $totalRows = $clients->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $clients = $clients->offset($offSet)
            ->limit($perPage)
            ->orderBy($order, $dir)
            ->get();

        $totalAmount = 0;
        $totalPaid = 0;
        $totalSaleDue = 0;
        $totalSaleReturnDue = 0;

        $default_currency = Currency::where('default_currency', '=', true)->first();
        foreach ($clients as $client) {

            $item['total_sales'] = DB::table('sales')
                ->where('deleted_at', '=', null)
                ->where('client_id', $client->id)
                ->count();


            $total_amounts = DB::table('sales')
                ->where('sales.deleted_at', '=', null)
                ->where('client_id', $client->id)
                ->where('sales.GrandTotal', '>', 'sales.paid_amount') // Compare s
                ->join('currencies as source_currency', 'sales.currency_id', '=', 'source_currency.id')
                ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
                ->select(

                    DB::raw('ROUND(SUM(GrandTotal  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
                )
                ->first();


            $item['total_amount'] = $total_amounts->total;


            // ----------------------------------------------------------------


            $total_paids = DB::table('sales')
                ->where('sales.deleted_at', '=', null)
                ->where('client_id', $client->id)
                ->where('sales.GrandTotal', '>', 'sales.paid_amount') // Compare s
                ->join('currencies as source_currency', 'sales.currency_id', '=', 'source_currency.id')
                ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
                ->select(

                    DB::raw('ROUND(SUM(paid_amount  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
                )
                ->first();


            $item['total_paid'] = $total_paids->total;
            // $item['total_paid'] =  $this->getTheCalculatedCurrencyAmount($total_paids);

            $item['due'] = $item['total_amount'] - $item['total_paid'];

            // ----------------------------------------------------------------

            $total_amount_returns = DB::table('sale_returns')
                ->where('sale_returns.deleted_at', '=', null)
                ->where('client_id', $client->id)
                ->where('sale_returns.GrandTotal', '>', 'sale_returns.paid_amount') // Compare s
                ->join('currencies as source_currency', 'sale_returns.currency_id', '=', 'source_currency.id')
                ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
                ->select(

                    DB::raw('ROUND(SUM(GrandTotal  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
                )
                ->first();



            $item['total_amount_return'] = $total_amount_returns->total;





            // ----------------------------------------------------------------


            $total_paid_returns = DB::table('sale_returns')
                ->where('sale_returns.deleted_at', '=', null)
                ->where('sale_returns.client_id', $client->id)
                ->where('sale_returns.GrandTotal', '>', 'sale_returns.paid_amount') // Compare s
                ->join('currencies as source_currency', 'sale_returns.currency_id', '=', 'source_currency.id')
                ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
                ->select(

                    DB::raw('ROUND(SUM(paid_amount  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
                )
                ->first();

            $item['total_paid_return'] = $total_paid_returns->total;

            // --------------------------------------------------------------------


            // $totalSaleDue +=

            $item['return_Due'] = $item['total_amount_return'] - $item['total_paid_return'];
            $totalAmount += $item['total_amount'];
            $totalPaid += $item['total_paid'];
            $totalSaleDue += $item['due'];
            $totalSaleReturnDue += $item['return_Due'];

            $item['return_Due'] .= ' ' .  $default_currency->code;
            $item['total_paid_return'] .= ' ' .  $default_currency->code;
            $item['total_amount_return'] .= ' ' .  $default_currency->code;
            $item['total_amount'] .=  ' ' . $default_currency->code;
            $item['total_paid'] .=  ' ' . $default_currency->code;
            $item['due'] .=  ' ' . $default_currency->code;


            if ($item['due'] != 0 || $item['return_Due'] != 0) {

                $item['name'] = $client->name;
                $item['phone'] = $client->phone;
                $item['code'] = $client->code;
                $item['id'] = $client->id;

                $data[] = $item;
            }
        }



        return response()->json([
            'report' => $data,
            // 'totalRows' => $totalRows,
            'totalAmount' => $totalAmount . ' ' .  $default_currency->code,
            'totalPaid' => $totalPaid . ' ' .  $default_currency->code,
            'totalSaleDue' => $totalSaleDue . ' ' .  $default_currency->code,
            'totalSaleReturnDue' => $totalSaleReturnDue . ' ' .  $default_currency->code,
        ]);
    }

    public function ProvidersPayable_Report(Request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_suppliers', Provider::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField;
        $dir = $request->SortType;
        $data = array();

        $providers = Provider::where('deleted_at', '=', null)
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('name', 'LIKE', "%{$request->search}%")
                        ->orWhere('code', 'LIKE', "%{$request->search}%")
                        ->orWhere('phone', 'LIKE', "%{$request->search}%");
                });
            });

        $totalRows = $providers->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $providers = $providers->offset($offSet)
            ->limit($perPage)
            ->orderBy($order, $dir)
            ->get();



        $totalAmount = 0;
        $totalPaid = 0;
        $totalPurchaseDue = 0;
        $totalPurchaseReturnDue = 0;
        $default_currency = Currency::where('default_currency', '=', true)->first();
        foreach ($providers as $provider) {
            $item['total_purchase'] = DB::table('purchases')
                ->where('deleted_at', '=', null)
                ->where('provider_id', $provider->id)
                ->count();



            $total_amounts = DB::table('purchases')
                ->where('purchases.deleted_at', '=', null)
                ->where('provider_id', $provider->id)
                ->where('purchases.GrandTotal', '>', 'purchases.paid_amount')
                ->join('currencies as source_currency', 'purchases.currency_id', '=', 'source_currency.id')
                ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
                ->select(

                    DB::raw('ROUND(SUM(GrandTotal  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
                )
                ->first();

            $item['total_amount'] = $total_amounts->total;
            // ----------------------------------------------------------------





            $total_paids = DB::table('purchases')
                ->where('purchases.deleted_at', '=', null)
                ->where('purchases.provider_id', $provider->id)
                ->where('purchases.GrandTotal', '>', 'purchases.paid_amount')
                ->join('currencies as source_currency', 'purchases.currency_id', '=', 'source_currency.id')
                ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
                ->select(

                    DB::raw('ROUND(SUM(paid_amount  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
                )
                ->first();

            $item['total_paid'] = $total_paids->total;

            $item['due'] = $item['total_amount'] - $item['total_paid'];




            $total_amount_returns = DB::table('purchase_returns')
                ->where('purchase_returns.deleted_at', '=', null)
                ->where('provider_id', $provider->id)
                ->where('purchase_returns.GrandTotal', '>', 'purchase_returns.paid_amount')
                ->join('currencies as source_currency', 'purchase_returns.currency_id', '=', 'source_currency.id')
                ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
                ->select(

                    DB::raw('ROUND(SUM(GrandTotal  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
                )
                ->first();

            $item['total_amount_return'] = $total_amount_returns->total;
            // ----------------------------------------------------------------




            $total_paid_returns = DB::table('purchase_returns')
                ->where('purchase_returns.deleted_at', '=', null)
                ->where('provider_id', $provider->id)
                ->where('purchase_returns.GrandTotal', '>', 'purchase_returns.paid_amount')
                ->join('currencies as source_currency', 'purchase_returns.currency_id', '=', 'source_currency.id')
                ->join('currencies as target_currency', 'target_currency.id', '=', DB::raw($default_currency->id))
                ->select(

                    DB::raw('ROUND(SUM(paid_amount  / COALESCE(source_currency.rate, 1) * COALESCE(target_currency.rate, 1)),2) as total')
                )
                ->first();

            $item['total_paid_return'] = $total_paid_returns->total;
            // --------------------------------------------------------------------

            $item['return_Due'] = $item['total_amount_return'] - $item['total_paid_return'];

            $totalAmount += $item['total_amount'];
            $totalPaid += $item['total_paid'];
            $totalPurchaseDue += $item['due'];
            $totalPurchaseReturnDue += $item['return_Due'];


            $item['return_Due'] .= ' ' .  $default_currency->code;
            $item['total_paid_return'] .= ' ' .  $default_currency->code;
            $item['total_amount_return'] .= ' ' .  $default_currency->code;
            $item['total_amount'] .=  ' ' . $default_currency->code;
            $item['total_paid'] .=  ' ' . $default_currency->code;
            $item['due'] .=  ' ' . $default_currency->code;


            if ($item['due'] != 0 || $item['return_Due'] != 0) {

                $item['id'] = $provider->id;
                $item['name'] = $provider->name;
                $item['phone'] = $provider->phone;
                $item['code'] = $provider->code;

                $data[] = $item;
            }
        }

        return response()->json([
            'report' => $data,
            'totalRows' => $totalRows,
            'totalAmount' => $totalAmount . ' ' . $default_currency->code,
            'totalPaid' => $totalPaid . ' ' . $default_currency->code,
            'totalPurchaseDue' => $totalPurchaseDue . ' ' . $default_currency->code,
            'totalPurchaseReturnDue' => $totalPurchaseReturnDue . ' ' . $default_currency->code
        ]);
    }

    public function get_products_with_expire_date(Request $request)
    {

        $products = Product::where('is_expire_date', true)->get(['id', 'code', 'name', 'unit_id', 'expiry_date']);

        foreach ($products as $product) {
            $purchased_goods = PurchaseDetail::where(
                [
                    'product_id' => $product->id,
                    'is_expiry_date_set' => true

                ]


            )->first(['id', 'purchase_unit_id', 'quantity']);


            $total_purchased = 0;
            if ($purchased_goods) {
                $units = Unit::where('id', $purchased_goods->purchase_unit_id)->first();
                $total_purchased = $purchased_goods->quantity;
                if ($units && $units->id != $product->unit_id) {
                    $total_purchased = $purchased_goods->quantity * $units->operator_value;
                }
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
                        $sold_unit_check = false;
                        $units = Unit::where('id', $sale->sale_unit_id)->first();

                        $total_sold_base_unit = $sale->quantity;
                        if ($units && $units->id != $product->unit_id) {
                            $sold_unit_check = true;
                            $single_good_sold = $sale->quantity * $units->operator_value;
                        }
                        $total_sold[] = $sold_unit_check ? $single_good_sold : $total_sold_base_unit;
                    }

                    $total_sold_quanities = array_sum($total_sold);
                }


                $final_quantity = $total_purchased - $total_sold_quanities;

                $data[] = [

                    'code' => $product->code,
                    'name' => $product->name,
                    'quantity' => $final_quantity . ' ' . Unit::where('id', $product->unit_id)->first()->name,
                    'expiryDate' => $product->expiry_date,
                ];
            }
        }



        return response()->json([
            'data' => $data,
        ]);
    }




    public function get_purchase_with_expire_date(Request $request)
    {

        $purchased_with_expiry_products = DB::table('purchase_details')
            ->join('expiry_products', 'purchase_details.id', '=', 'expiry_products.purchase_details_id')
            ->join('products', 'products.id', '=', 'expiry_products.product_id')
            ->join('units', 'units.id', '=', 'purchase_details.purchase_unit_id')
            ->select(
                'products.code',
                'products.name AS product_name',
                'expiry_products.expiry_date',
                DB::raw("CONCAT(purchase_details.quantity, ' ', units.name) AS quantity")
            )
            ->get();


        return response()->json([

            'data' => $purchased_with_expiry_products,

        ]);
    }
}
