<?php

namespace App\Repositories\Payments;

use App\Models\LoanPeoplePaymentReceived;
use App\Models\LoanPeoplePaymentSent;

interface PaymentRepositoryInterface{

    public function getAllPayment();
    public function storePaymentSent($upcommingPaymentSent);
    public function updatePaymentSent($upcommingPaymentSent,LoanPeoplePaymentSent $paymentSent);
    public function destroyPaymentSent(LoanPeoplePaymentSent $paymentSent);
    public function destroyMultipleSelectionPaymentSent(array $selectedIds);

    // ----============----======+++++============================================================================


    public function storePaymentReceived($upcommingPaymentReceived);
    public function updatePaymentReceived($upcommingPaymentReceived,LoanPeoplePaymentReceived $paymentReceived);
    public function destroyPaymentReceived(LoanPeoplePaymentReceived $paymentReceived);
    public function destroyMultipleSelectionPaymentReceived(array $selectedIds);


}