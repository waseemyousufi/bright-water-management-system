<?php

namespace App\Http\Controllers;

use App\Models\Currency;
use App\utils\helpers;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CurrencyController extends Controller
{

    //------------ GET ALL Currency -----------\\

    public function index(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'view', Currency::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField;
        $dir = $request->SortType;
        $helpers = new helpers();

        $currencies = Currency::where('deleted_at', '=', null)

            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('name', 'LIKE', "%{$request->search}%")
                        ->orWhere('code', 'LIKE', "%{$request->search}%");
                });
            });
        $totalRows = $currencies->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }
        $currencies = $currencies->offset($offSet)
            ->limit($perPage)
            ->orderBy($order, $dir)
            ->get();

        return response()->json([
            'currencies' => $currencies,
            'totalRows' => $totalRows,
        ]);
    }

    //---------------- STORE NEW Currency -------------\\

    public function store(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'create', Currency::class);

        request()->validate([
            'code' => 'required',
            'name' => 'required',
            'symbol' => 'required',
            'rate' => 'required',
        ]);

        if($request['rate']==0){
            $request['rate']=1;

        }

        Currency::create([
            'name' => $request['name'],
            'code' => $request['code'],
            'symbol' => $request['symbol'],
            'rate' => $request['rate'],
        ]);

        return response()->json(['success' => true]);
    }

    //------------ function show -----------\\

    public function show($id)
    {
        //

    }

    //---------------- UPDATE Currency -------------\\

    public function update(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'update', Currency::class);

        request()->validate([
            'code' => 'required',
            'name' => 'required',
            'symbol' => 'required',
            'rate'=> 'required'
        ]);

        Currency::whereId($id)->update([
            'name' => $request['name'],
            'code' => $request['code'],
            'symbol' => $request['symbol'],
            'rate' => $request['rate'],
        ]);

        return response()->json(['success' => true]);
    }

    //------------ Delete Currency -----------\\

    public function destroy(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'delete', Currency::class);

        Currency::whereId($id)->update([
            'deleted_at' => Carbon::now(),
        ]);

        return response()->json(['success' => true]);
    }

    //-------------- Delete by selection  ---------------\\

    public function delete_by_selection(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'delete', Currency::class);
        $selectedIds = $request->selectedIds;

        foreach ($selectedIds as $Currency_id) {
            Currency::whereId($Currency_id)->update([
                'deleted_at' => Carbon::now(),
            ]);
        }
        return response()->json(['success' => true]);
    }

    //------------ GET ALL Currency WITHOUT PAGINATE -----------\\

    public function Get_Currencies()
    {
        $Currencies = Currency::where('deleted_at', null)->get(['id', 'name']);
        return response()->json($Currencies);
    }

    public function changeCurrentCurrency(Request $request)
    {
        // Begin a database transaction
        DB::beginTransaction();

        try {
            // Set all currencies' current_currency to false
            Currency::where('current_currency', true)->update(['current_currency' => false]);

            // Set the selected currency's current_currency to true
            Currency::where('id', $request->currentCurrency['value'])->update(['current_currency' => true]);

            // Commit the transaction if everything was successful
            DB::commit();

            // Add any additional logic or response as needed

            return response()->json(array('success' =>'current currency selected successfully'));

        } catch (\Exception $e) {
            // If an exception occurs, rollback the transaction to maintain data consistency
            DB::rollback();
            return response()->json(array('error' =>$e->getMessage()));

            // Handle the exception (e.g., log it, display an error message)
            // Example: Log::error($e->getMessage());
            // Example: return response()->error($e->getMessage(), 500);
        }
    }
}
