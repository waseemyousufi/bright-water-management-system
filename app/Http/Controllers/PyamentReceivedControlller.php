<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoanPaymentSentRequest;
use App\Models\LoanPeoplePaymentReceived;
use App\Repositories\Payments\PaymentRepositoryInterface;
use Illuminate\Http\Request;

class PyamentReceivedControlller extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    protected $paymentRepository , $loanPeoplePaymentReceived;
    public function __construct(PaymentRepositoryInterface $paymentRepository, LoanPeoplePaymentReceived $loanPeoplePaymentReceived)
    {
        $this->paymentRepository = $paymentRepository;
        $this->loanPeoplePaymentReceived = $loanPeoplePaymentReceived;
        
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(LoanPaymentSentRequest $request)
    {

        return $this->paymentRepository->storePaymentReceived($request->validated());

        
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(LoanPaymentSentRequest $request, $id)
    {
        return  $this->paymentRepository->updatePaymentReceived($request->validated(), $this->loanPeoplePaymentReceived->find($id));
   
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {

        return $this->paymentRepository->destroyPaymentReceived($this->loanPeoplePaymentReceived->find($id));
    }

    public function destroyMultipleSelectionPaymentReceived(Request $request){
        return $this->paymentRepository->destroyMultipleSelectionPaymentReceived($request->selectedIds);
    }
}
