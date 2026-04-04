<?php

namespace App\Repositories\OwnerPickup;

use App\Events\OwnerPickupInserted;
use App\Events\OwnerPickupUpdated;
use App\Http\Resources\MoneyAccountResource;
use App\Http\Resources\OwnerPickupResource;
use App\Http\Resources\OwnerResource;
use App\Models\MoneyAccount;
use App\Models\Owner;
use App\Models\OwnerPickup;
use Illuminate\Support\Facades\DB;

class OwnerPickupRepository implements OwnerPickupRepositoryInterface{

    public function getAllOwnerPickups()
    {

        $user_auth = auth()->user();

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
        // dd(OwnerPickup::get());

        // dd(OwnerPickupResource::collection(OwnerPickup::with('Owner', 'MoneyAccount')->get()));

    $owners =DB::table('owners')
    ->join('owner_pickups', 'owner_pickups.owner_id', '=' , 'owners.id')
    ->join('money_accounts', 'money_accounts.id', '=', 'owner_pickups.money_account_id')
    ->join('currencies', 'currencies.id', '=', 'money_accounts.currency_id')
    // ->whereNull('owner_pickups.deleted_at')
    // ->whereNull('owners_deleted_at')
    
    ->select('owner_pickups.*', 'owners.name as owner_name' , 'money_accounts.name as account_name' , 'money_accounts.id as account_id' ,
     'currencies.code as currency' , 'owner_pickups.amount as amount')
     ->get();

        // dd($owners);
        return  [
           'OwnerPickups'=> $owners,
        //    OwnerPickupResource::collection(OwnerPickup::with('Owner', 'MoneyAccount')->get()),
           'Owners'=>Owner::get(),
            // OwnerResource::collection(Owner::latest()->get()),
           'moneyAccounts'=>$moneyAccounts,
        //    MoneyAccountResource::collection(MoneyAccount::latest()->where('amount','>' , 0)->get()),
        ]; 
        
    }
    public function storeOwnerPickups($OwnerPickup) : OwnerPickupResource
    {
        try {

            $ownerPickup =OwnerPickup::create($OwnerPickup);
            event(new OwnerPickupInserted($ownerPickup));
            return new OwnerPickupResource($ownerPickup);
            
        } catch (\Exception $e) {

            return $e->getMessage();
        }
        
    }

    public function updateOwnerPickups($upComingRequest, OwnerPickup $OwnerPickup) : OwnerPickupResource
    {
        try {

            $OwnerPickup->update($upComingRequest);
            event(new OwnerPickupUpdated($OwnerPickup));
            $OwnerPickup->refresh();
            return new OwnerPickupResource($OwnerPickup);
        } catch (\Throwable $th) {
            return $th->getMessage();
        }
        
    }

    public function destroyOwnerPickups(OwnerPickup $OwnerPickup)
    {

        try {

            $deleted= $OwnerPickup->delete();

            if ($deleted) {
                // Fire the event
                event(new OwnerPickupInserted($OwnerPickup));
            }
            event(new OwnerPickupInserted($OwnerPickup));
        } catch (\Throwable $th) {

            return response()->json(array('message' => $th->getMessage()), 500);
        }
        
    }

    public function destroyOwnerPickupsBySelection(array $selectedIds)
    {

        try {

            // Perform the deletion based on the selected IDs
            foreach ($selectedIds as $id) {
                $ownerPickup = OwnerPickup::find($id);

                $deleted = $ownerPickup->delete();

                if ($deleted) {
                    // Fire the event
                    event(new OwnerPickupInserted($ownerPickup));
                }

            }

            return response()->json(['message' => 'Selected money accounts deleted successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => $th->getMessage()], 500);
        }
        
    }

}
