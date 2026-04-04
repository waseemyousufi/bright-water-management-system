<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoanPeopleRequest;
use App\Models\loanPeople;
use App\Repositories\LoanPeople\LoanPeopleRepositoryInterface;
use Illuminate\Http\Request;
class LoanPeopleController extends Controller
{

    protected $loanPeopleRepository;
    
    public function __construct(LoanPeopleRepositoryInterface $loanPeopleRepository)
    {
        $this->loanPeopleRepository = $loanPeopleRepository;
        
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return $this->loanPeopleRepository->getAllLoans();
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(LoanPeopleRequest $request)
    {
        return $this->loanPeopleRepository->storeLoanPeople($request->validated());
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show(loanPeople $loanPeople)
    {
    
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(LoanPeopleRequest $request, $id)
    {

        return $this->loanPeopleRepository->updateLoanPeople($request->validated(), loanPeople::findOrFail($id));
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        return $this->loanPeopleRepository->destroyLoanPeople(loanPeople::findOrFail($id));
    }

    public function destoryLoanPeopleBySelections(Request $request){




        return $this->loanPeopleRepository->destroyLoanPeopleBySelection($request->selectedIds);


    }
}
