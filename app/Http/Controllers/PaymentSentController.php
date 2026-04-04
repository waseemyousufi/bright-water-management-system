<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoanPaymentSentRequest;
use App\Models\LoanPeoplePaymentSent;
use App\Repositories\Payments\PaymentRepositoryInterface;
use Illuminate\Http\Request;

class PaymentSentController extends Controller
{

    protected $paymentRepository;
    protected $LoanPeoplePaymentSent;

    public function __construct(PaymentRepositoryInterface $paymentRepository, LoanPeoplePaymentSent $LoanPeoplePaymentSent)
    {

      $this->paymentRepository = $paymentRepository;
      $this->LoanPeoplePaymentSent =$LoanPeoplePaymentSent;


    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
      return  $this->paymentRepository->getAllPayment();
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(LoanPaymentSentRequest $request)
    {
       return $this->paymentRepository->storePaymentSent($request->validated());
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
       return  $this->paymentRepository->updatePaymentSent($request->validated(), $this->LoanPeoplePaymentSent->find($id));
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
       return  $this->paymentRepository->destroyPaymentSent($this->LoanPeoplePaymentSent->find($id));
    }



    public function destoryLoanPeopleBySelections(Request $request){
      return $this->paymentRepository->destroyMultipleSelectionPaymentSent($request->selectedIds);
    }
}
