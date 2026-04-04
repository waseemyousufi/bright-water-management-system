<?php

namespace App\Http\Controllers;

use App\Http\Requests\OwnerPickupRequest;
use App\Models\OwnerPickup;
use App\Repositories\OwnerPickup\OwnerPickupRepositoryInterface;
use Illuminate\Http\Request;

class OwnerPickupController extends Controller
{
    protected $ownerPickupRepository;
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function __construct(OwnerPickupRepositoryInterface $ownerPickupRepository)
    {
        $this->ownerPickupRepository = $ownerPickupRepository;
    }
    public function index()
    {
        return $this->ownerPickupRepository->getAllOwnerPickups();
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(OwnerPickupRequest $request)
    {
        return $this->ownerPickupRepository->storeOwnerPickups($request->validated()) ;
    }


    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(OwnerPickupRequest $request, OwnerPickup $ownerPickup)
    {

        return  $this->ownerPickupRepository->updateOwnerPickups($request->validated(), $ownerPickup);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(OwnerPickup $ownerPickup)
    {
        return $this->ownerPickupRepository->destroyOwnerPickups($ownerPickup);
    }

    public function destoryOwnerPickupsBySelections(Request $request)
    {

        return $this->ownerPickupRepository->destroyOwnerPickupsBySelection($request->input('selectedIds'));
    }
}
