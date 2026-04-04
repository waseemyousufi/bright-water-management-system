<?php

namespace App\Http\Controllers\hrm;
use App\Http\Controllers\Controller;

use App\Models\Employee;
use App\Models\Company;
use App\Models\Designation;
use App\Models\EmployeeExperience;
use App\Models\EmployeeDocument;
use App\Models\EmployeeAccount;
use App\Models\Department;
use App\Models\OfficeShift;
use App\Models\Leave;
use App\Models\LeaveType;
use App\Models\Award;
use App\Models\Travel;
use App\Models\Complaint;
use App\Models\Project;
use App\Models\Task;
use App\Models\Training;
use App\utils\helpers;
use Carbon\Carbon;
use DB;
use Illuminate\Http\Request;

class CoreController extends Controller
{

    public function Get_designations_by_department(Request $request)
    {
        $designationsQuery = Designation::where('deleted_at', '=', null);
        if ($request->filled('id')) {
            $designationsQuery->where('department_id', $request->id);
        }

        $designations = $designationsQuery->get(['id', 'designation', 'department_id']);

        if ($designations->isEmpty() && $request->filled('id')) {
            $designations = Designation::where('deleted_at', '=', null)->get(['id', 'designation', 'department_id']);
        }

        return response()->json($designations);
    }

    public function Get_departments_by_company(Request $request)
    {
        $departmentsQuery = Department::where('deleted_at', '=', null);
        if ($request->filled('id')) {
            $departmentsQuery->where('company_id', $request->id);
        }

        $departments = $departmentsQuery->get(['id', 'department', 'company_id']);

        if ($departments->isEmpty() && $request->filled('id')) {
            $departments = Department::where('deleted_at', '=', null)->get(['id', 'department', 'company_id']);
        }

        return response()->json($departments);
    }

    public function Get_office_shift_by_company(Request $request)
    {
        $officeShiftsQuery = OfficeShift::where('deleted_at', '=', null);
        if ($request->filled('id')) {
            $officeShiftsQuery->where('company_id', $request->id);
        }

        $office_shifts = $officeShiftsQuery->get(['id', 'name', 'company_id']);

        if ($office_shifts->isEmpty() && $request->filled('id')) {
            $office_shifts = OfficeShift::where('deleted_at', '=', null)->get(['id', 'name', 'company_id']);
        }

        return response()->json($office_shifts);
    }

    public function Get_employees_by_company(Request $request)
    {
        $companyId = $request->input('id');
        if ($companyId === null || $companyId === '') {
            $companyId = $request->input('company_id');
        }

        $employeesQuery = Employee::where('deleted_at', '=', null);
        if ($companyId !== null && $companyId !== '') {
            $employeesQuery->where('company_id', $companyId);
        }

        $employees = $employeesQuery->get(['id', 'username', 'firstname', 'lastname', 'company_id']);

        if ($employees->isEmpty()) {
            $employees = Employee::where('deleted_at', '=', null)->get(['id', 'username', 'firstname', 'lastname', 'company_id']);
        }

        return response()->json($employees);
    }

}
