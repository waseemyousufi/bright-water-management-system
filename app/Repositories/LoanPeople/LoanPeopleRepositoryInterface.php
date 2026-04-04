<?php

namespace App\Repositories\LoanPeople;


use App\Models\loanPeople;

interface LoanPeopleRepositoryInterface {


    public function getAllLoans();

    public function storeLoanPeople($loanPeople);

    public function updateLoanPeople($upComingRequest, loanPeople $loanPeople);
    public function destroyLoanPeople(loanPeople $loanPeople);
    public function destroyLoanPeopleBySelection(array $selectedIds);
}