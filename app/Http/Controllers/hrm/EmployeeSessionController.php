<?php

namespace App\Http\Controllers\hrm;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Http\Request;

class EmployeeSessionController extends Controller
{
    public function attendance_by_employee(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'view', Attendance::class);

        Employee::where('deleted_at', '=', null)->findOrFail($id);

        $perPage = $request->limit ?? 10;
        $pageStart = \Request::get('page', 1);
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField ?? 'date';
        $dir = $request->SortType ?? 'desc';

        $attendances = Attendance::with('employee:id,username', 'company:id,name')
            ->where('deleted_at', '=', null)
            ->where('employee_id', $id)
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('date', 'LIKE', "%{$request->search}%")
                        ->orWhere('status', 'LIKE', "%{$request->search}%");
                });
            });

        $totalRows = $attendances->count();
        if ($perPage == "-1") {
            $perPage = $totalRows;
        }

        $attendances = $attendances->offset($offSet)
            ->limit($perPage)
            ->orderBy($order, $dir)
            ->get();

        return response()->json([
            'attendances' => $attendances,
            'totalRows' => $totalRows,
        ]);
    }
}
