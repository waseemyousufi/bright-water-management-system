<?php

namespace App\Http\Controllers;

use App\Http\Requests\MoneyAccountRequest;
use App\Http\Requests\MoneyAccountAdjustmentRequest;
use App\Http\Requests\MoneyExchangeRequest;
use App\Http\Resources\MoneyAccountResource;
use App\Models\MoneyAccount;
use App\Repositories\MoneyAccountRepositoryInterface;
use Illuminate\Http\Request;

class MoneyAccountController extends Controller
{
    protected $moneyAccountRepository;

    public function __construct(MoneyAccountRepositoryInterface $moneyAccountRepository)
    {
        $this->moneyAccountRepository = $moneyAccountRepository;
        
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        return [
            'money_accounts' =>
            // MoneyAccountResource::collection(
                
                $this->moneyAccountRepository->getAllMoneyAccounts()
            // )
                ,
            'currencies' => $this->moneyAccountRepository->getAllCurrencies(),
        ];
    }


    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(MoneyAccountRequest $request)
    {
        // dd($request->all());
        return [
            $this->moneyAccountRepository->storeMoneyAccount($request->validated()),
        ];

    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\MoneyAccount  $moneyAccount
     * @return \Illuminate\Http\Response
     */
    public function show(MoneyAccount $moneyAccount)
    {
        return new MoneyAccountResource($moneyAccount);
    }

    public function details(MoneyAccount $moneyAccount)
    {
        return $this->moneyAccountRepository->getMoneyAccountDetails($moneyAccount);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\MoneyAccount  $moneyAccount
     * @return \Illuminate\Http\Response
     */
    public function update(MoneyAccountRequest $request, MoneyAccount $moneyAccount)
    {

        return [
            $this->moneyAccountRepository->updateMoneyAccount($request->validated(), $moneyAccount),
        ];


    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\MoneyAccount  $moneyAccount
     * @return \Illuminate\Http\Response
     */
    public function destroy(MoneyAccount $moneyAccount)
    {

      return [

          $this->moneyAccountRepository->deleteMoneyAccount($moneyAccount),
      ];

       
    }

    public function deleteBySelection(Request $request)
    {
      return [
        $this->moneyAccountRepository->deleteMoneyAccountBySelection($request->input('selectedIds')),
      ];
    }


    public function moneyExchange(MoneyExchangeRequest $request){
        return  [
            $this->moneyAccountRepository->storeMoneyExchange($request->validated()),
        ];


    }

    public function charge(MoneyAccountAdjustmentRequest $request, MoneyAccount $moneyAccount)
    {
        return $this->moneyAccountRepository->adjustMoneyAccount(
            $moneyAccount,
            $request->validated(),
            'charge'
        );
    }

    public function withdraw(MoneyAccountAdjustmentRequest $request, MoneyAccount $moneyAccount)
    {
        return $this->moneyAccountRepository->adjustMoneyAccount(
            $moneyAccount,
            $request->validated(),
            'withdraw'
        );
    }
}
