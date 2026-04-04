<?php

namespace App\Http\Controllers;
use App\Models\User;
use App\Models\UserWarehouse;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Role;
use App\Models\Warehouse;
use App\Services\CurrencyService;
use App\utils\helpers;
use Carbon\Carbon;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Currency;
use App\Http\Resources\MoneyAccountResource;

use App\Models\MoneyAccount;

class ExpensesController extends BaseController
{

    //-------------- Show All  Expenses -----------\\

    public function index(request $request)
    {
        $this->authorizeForUser($request->user('api'), 'view', Expense::class);

        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField;
        $dir = $request->SortType;
        $helpers = new helpers();
        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');
        // Filter fields With Params to retrieve
        $columns = array(0 => 'Ref', 1 => 'warehouse_id', 2 => 'date', 3 => 'expense_category_id');
        $param = array(0 => 'like', 1 => '=', 2 => '=', 3 => '=');
        $data = array();

        // Check If User Has Permission View  All Records
        $Expenses = Expense::with('expense_category', 'warehouse')
            ->where('deleted_at', '=', null)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            });

        //Multiple Filter
        $Filtred = $helpers->filter($Expenses, $columns, $param, $request)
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
                        })
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('warehouse', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });
        $totalRows = $Filtred->count();
        if($perPage == "-1"){
            $perPage = $totalRows;
        }
        $Expenses = $Filtred->offset($offSet)
            ->limit($perPage)
            ->orderBy($order, $dir)
            ->get();

        $totalExpense = 0;
        foreach ($Expenses as $Expense) {

            $item['id'] = $Expense->id;
            $item['date'] = $Expense->date;
            $item['Ref'] = $Expense->Ref;
            $item['details'] = $Expense->details;
            $item['amount'] = $Expense->amount . ' ' . CurrencyService::getStoredCurrency($Expense->currency_id);
            // $item['currency'] = CurrencyService::getStoredCurrency($Expense->currency_id);

            // CurrencyService::
            $totalExpense += CurrencyService::convertfromBaseCurrencyToDefaultCurrency($Expense->amount/$Expense->rate);
            $item['warehouse_name'] = $Expense['warehouse']->name;
            $item['category_name'] = $Expense['expense_category']->name;
            $data[] = $item;
        }

        $Expenses_category = ExpenseCategory::where('deleted_at', '=', null)->get(['id', 'name']);

          //get warehouses assigned to user
          $user_auth = auth()->user();
          if($user_auth->is_all_warehouses){
             $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
          }else{
             $warehouses_id = UserWarehouse::where('user_id', $user_auth->id)->pluck('warehouse_id')->toArray();
             $warehouses = Warehouse::where('deleted_at', '=', null)->whereIn('id', $warehouses_id)->get(['id', 'name']);
          }

        return response()->json([
            'expenses' => $data,
            'Expenses_category' => $Expenses_category,
            'warehouses' => $warehouses,
            'totalRows' => $totalRows,
            'totalExpense' => $totalExpense . ' ' . Currency::where('default_currency', '=', true)->first()->code,
            
        ]);

    }

    //-------------- Store New Expense -----------\\

    public function store(Request $request)
    {

        // dd($request->all());

        $this->authorizeForUser($request->user('api'), 'create', Expense::class);

        request()->validate([
            'expense.date' => 'required',
            'expense.warehouse_id' => 'required',
            'expense.category_id' => 'required',
            // 'expense.details' => 'required',
            'expense.amount' => 'required',
        ]);



        Expense::create([
            'user_id' => Auth::user()->id,
            'date' => $request['expense']['date'],
            'Ref' => $this->getNumberOrder(),
            'warehouse_id' => $request['expense']['warehouse_id'],
            'expense_category_id' => $request['expense']['category_id'],
            'details' => $request['expense']['details'],
            'currency_id'=>$request['account'][0]['currency_id'],
            'money_account_id' => $request['account'][0]['id'],
            'amount' => $request['expense']['amount'] ,
            'rate'=>Currency::find($request['account'][0]['currency_id'])->rate
        ]);

        MoneyAccount::find($request['account'][0]['id'])->decrement('amount',$request['expense']['amount']);

        return response()->json(['success' => true]);
    }

    //------------ function show -----------\\

    public function show($id){
        //
        
        }

    //-------------- Update  Expense -----------\\

    public function update(Request $request, $id)
    {


        $this->authorizeForUser($request->user('api'), 'update', Expense::class);
        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');
        $expense = Expense::findOrFail($id);

        // Check If User Has Permission view All Records
        if (!$view_records) {
            // Check If User->id === expense->id
            $this->authorizeForUser($request->user('api'), 'check_record', $expense);
        }

        request()->validate([
            'expense.date' => 'required',
            'expense.warehouse_id' => 'required',
            'expense.category_id' => 'required',
            // 'expense.details' => 'required',
            'expense.amount' => 'required',
        ]);

        $new_currency_id = $request['expense']['currency_id'];
        $new_money_account_id = $request['expense']['money_account_id'];
        
        $money_account= MoneyAccount::find($expense->money_account_id);
        

        
        if(isset($request['account']) && $request['account'][0]['id']!= $expense->money_account_id){

            MoneyAccount::find($expense->money_account_id)->decrement('amount',$expense->amount);
            MoneyAccount::find($request['account'][0]['id'])->increment('amount',$expense->amount);
            $new_currency_id = $request['account'][0]['currency_id'];
            $new_money_account_id = $request['account'][0]['id'];


        }

        else{

   
            if($expense->amount > $request['expense']['amount']){
             
             $money_account->increment('amount', $expense->amount - $request['expense']['amount']);
             
     
         }
         else if($expense->amount < $request['expense']['amount']){
     
            
             $money_account->decrement('amount', $request['expense']['amount'] - $expense->amount);
             
     
         }
        }



        
        // ->decrement('amount',$request['expense']['amount']);


        $expense->update([
            'date' => $request['expense']['date'],
            'warehouse_id' => $request['expense']['warehouse_id'],
            'expense_category_id' => $request['expense']['category_id'],
            'details' => $request['expense']['details'],
            'amount' => $request['expense']['amount'],
            'details' => $request['expense']['details'],
            'currency_id'=>$new_currency_id,
            'money_account_id' => $new_money_account_id,
            'amount' => $request['expense']['amount'],
            'rate'=>Currency::find($new_currency_id)->rate,
        ]);

        return response()->json(['success' => true]);
    }

    //-------------- Delete Expense -----------\\

    public function destroy(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'delete', Expense::class);
        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');
        $expense = Expense::findOrFail($id);

        // Check If User Has Permission view All Records
        if (!$view_records) {
            // Check If User->id === expense->id
            $this->authorizeForUser($request->user('api'), 'check_record', $expense);
        }

        MoneyAccount::find($expense->money_account_id)->increment('amount',$expense->amount);


        $expense->update([
            'deleted_at' => Carbon::now(),
        ]);

        return response()->json(['success' => true]);
    }

    //-------------- Delete by selection  ---------------\\

    public function delete_by_selection(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'delete', Expense::class);
        $selectedIds = $request->selectedIds;
        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');

        foreach ($selectedIds as $expense_id) {
            $expense = Expense::findOrFail($expense_id);

            // Check If User Has Permission view All Records
            if (!$view_records) {
                // Check If User->id === expense->id
                $this->authorizeForUser($request->user('api'), 'check_record', $expense);
            }
            $expense->update([
                'deleted_at' => Carbon::now(),
            ]);

         MoneyAccount::find($expense->money_account_id)->increment('amount',$expense->amount);

        }
        return response()->json(['success' => true]);
    }

    //--------------- Reference Number of Expense ----------------\\

    public function getNumberOrder()
    {

        $last = DB::table('expenses')->latest('id')->first();

        if ($last) {
            $item = $last->Ref;
            $nwMsg = explode("_", $item);
            $inMsg = $nwMsg[1] + 1;
            $code = $nwMsg[0] . '_' . $inMsg;
        } else {
            $code = 'EXP_1111';
        }
        return $code;

    }


    //---------------- Show Form Create Expense ---------------\\

    public function create(Request $request)
    {

        $this->authorizeForUser($request->user('api'), 'create', Expense::class);

        //get warehouses assigned to user
        $user_auth = auth()->user();
        if($user_auth->is_all_warehouses){
            $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
        }else{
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


            $moneyAccountsQuery = DB::table('money_accounts')
            ->where('money_accounts.amount','>' , 0)
            ->whereNull('money_accounts.deleted_at');

            if (!empty($moneyAccount_id)) {
                $moneyAccountsQuery->whereIn('money_accounts.id',$moneyAccount_id);
            }

            $moneyAccounts = $moneyAccountsQuery
                ->select('money_accounts.id', 'currencies.code' , 'currencies.rate' , 'money_accounts.amount', 'money_accounts.currency_id', DB::raw('CONCAT(money_accounts.name," (", currencies.code, ")") as name'))
                ->leftJoin('currencies', 'money_accounts.currency_id', '=', 'currencies.id') // Assuming 'currencies' is the table for the 'currency' relationship
                ->get();

        }

        $Expenses_category = ExpenseCategory::where('deleted_at', '=', null)->get(['id', 'name']);
        $currency = Currency::where('default_currency','=',true)->first()->code;
        return response()->json([
            'Expenses_category' => $Expenses_category,
            'currency'=>$currency,
            'warehouses' => $warehouses,
            'Warehouses' => $warehouses,
            'currencies'=>Currency::whereNull('deleted_at')->get(),
            'money_accounts'=>$moneyAccounts,
            // MoneyAccountResource::collection(MoneyAccount::latest()->where('amount','>' , 0)->get()),
        ]);
    }

    //------------- Show Form Edit Expense -----------\\

    public function edit(Request $request, $id)
    {

        $this->authorizeForUser($request->user('api'), 'update', Expense::class);
        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');
        $Expense = Expense::where('deleted_at', '=', null)->findOrFail($id);

        // Check If User Has Permission view All Records
        if (!$view_records) {
            // Check If User->id === Expense->id
            $this->authorizeForUser($request->user('api'), 'check_record', $Expense);
        }

        if ($Expense->warehouse_id) {
            if (Warehouse::where('id', $Expense->warehouse_id)
                ->where('deleted_at', '=', null)
                ->first()) {
                $data['warehouse_id'] = $Expense->warehouse_id;
            } else {
                $data['warehouse_id'] = '';
            }
        } else {
            $data['warehouse_id'] = '';
        }

        if ($Expense->expense_category_id) {
            if (ExpenseCategory::where('id', $Expense->expense_category_id)
                ->where('deleted_at', '=', null)
                ->first()) {
                $data['category_id'] = $Expense->expense_category_id;
            } else {
                $data['category_id'] = '';
            }
        } else {
            $data['category_id'] = '';
        }

        $data['date'] = $Expense->date;
        $data['amount'] = $Expense->amount;
        $data['details'] = $Expense->details;
        $data['currency'] = CurrencyService::getStoredCurrency($Expense->currency_id);
        $data['money_account_id'] = $Expense->money_account_id;
        $data['currency_id'] = $Expense->currency_id;

        //get warehouses assigned to user
        $user_auth = auth()->user();
        if($user_auth->is_all_warehouses){
            $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
        }else{
            $warehouses_id = UserWarehouse::where('user_id', $user_auth->id)->pluck('warehouse_id')->toArray();
            $warehouses = Warehouse::where('deleted_at', '=', null)->whereIn('id', $warehouses_id)->get(['id', 'name']);
        }

        $Expenses_category = ExpenseCategory::where('deleted_at', '=', null)->get(['id', 'name']);

        return response()->json([
            'currency'=>$data['currency'],
            'expense' => $data,
            'expense_Category' => $Expenses_category,
            'warehouses' => $warehouses,
            'currencies'=>Currency::whereNull('deleted_at')->get(),
            'money_accounts'=>MoneyAccountResource::collection(MoneyAccount::latest()->where('amount','>' , 0)->get()),
        ]);
    }

}
