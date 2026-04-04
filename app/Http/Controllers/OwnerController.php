<?php

namespace App\Http\Controllers;

use App\Http\Requests\OwnerRequest;
use App\Http\Resources\OwnerResource;
use App\Models\Owner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OwnerController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {

            $owners = Owner::whereNull('deleted_at')
            ->select('id', 'name')
            ->orderByDesc('id')
            ->get();

        return [
            'owners' => $owners,
        ];


        // $groupedOwners = DB::table('owners')
        // ->leftJoin('owner_pickups', 'owners.id', '=', 'owner_pickups.owner_id')
        // ->leftJoin('money_accounts', 'owner_pickups.money_account_id', '=', 'money_accounts.id')
        // ->leftJoin('currencies', 'money_accounts.currency_id', '=', 'currencies.id')
        // ->select(
        //     'owners.id',
        //     'owners.name AS owner_name',
        //     'currencies.code AS currency_code',
        //     DB::raw('COALESCE(SUM(owner_pickups.amount), 0) AS total_amount')
        // )
        // ->where('owners.deleted_at', '=' , null)
        // ->groupBy('owners.id', 'currencies.code')
        // ->orderByDesc('owners.id')
        // ->get();


    

        
        // // Group pickups by owner
        // // $groupedOwners = $owners->groupBy('owner_id');
    
        // $data = [];
        // foreach($groupedOwners as $key => $groupedOwner){
        //     // info($groupedOwner->first());
        //     $code = [
        //         'id' => $groupedOwners[$key]->id,
        //         'name' => $groupedOwners[$key]->owner_name,
        //         // 'amount' => $groupedOwners->map(function ($owner) {
        //         //     return number_format($owner->total_amount, 2) . ' ' . $owner->currency_code;
        //         // })->implode(' | ')
        //     ];

        //     // info($code);


        //     $data [] = $code;



        // }
    // Format total amount with currency for each owner
    // $ownersData = $groupedOwners->map(function ($groupedOwner) {

    //     return [
    //         'id' => $groupedOwner->first()->id,
    //         'name' => $groupedOwner->first()->owner_name,
    //         'amount' => $groupedOwner->map(function ($owner) {
    //             return number_format($owner->total_amount, 2) . ' ' . $owner->currency_code;
    //         })->implode(' | ')
    //     ];
    // })->values()->all();
    
    // Output the result
    // dd($ownersData);
    

        // return [
        
        
            
        //     'owners' =>$data,
        //     // OwnerResource::collection(Owner::latest()->get()),
        // ];
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(OwnerRequest $request)
    {
       $owner = Owner::create($request->validated());
        return [
            'owner'=>$owner,
            'message'=>'successfully created',
        ];
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(OwnerRequest $request, Owner $owner)
    {
        $owner->update($request->validated());
        return [
            'owner' => $owner,
            'message'=> 'owner updated successfully'
        ];
        
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        Owner::where('id', $id)->delete();

        // $owner->delete();
        return ['message'=>'successfully deleted'];
    }

    public function delete_by_selection(Request $request)
    {
        Owner::whereIn('id', $request->selectedIds)->delete();

        return ['message'=>'successfully deleted'];
    }
}
