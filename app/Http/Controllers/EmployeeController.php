<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use App\Support\Export;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        return view('employees', ['employees' => $this->search($request)->paginate(20)->withQueryString()] + $this->choices());
    }

    public function export(Request $request, string $format): Response
    {
        return Export::download($format, 'Employees', ['Code', 'Name', 'Job', 'Department', 'Phone', 'Joined', 'Left'],
            $this->search($request)->get()->map(fn (Employee $e) => [$e->code, $e->name, $e->job_title, $e->department->name, $e->phone, $e->joined_on->toDateString(), $e->left_on?->toDateString()]));
    }

    public function show(Employee $employee): View
    {
        return view('employee', ['employee' => $employee->load('department', 'leaves', 'payslips')] + $this->choices($employee));
    }

    public function store(Request $request): RedirectResponse
    {
        $employee = Employee::create($this->validated($request));

        return redirect("/employees/$employee->id")->with('ok', 'Employee added.');
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $employee->update($this->validated($request, $employee));

        return back()->with('ok', 'Employee saved.');
    }

    public function departments(): View
    {
        return view('departments', ['departments' => Department::withCount(['employees' => fn ($q) => $q->whereNull('left_on')])->orderBy('name')->get()]);
    }

    public function saveDepartment(Request $request, ?Department $department = null): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', Rule::unique('departments')->ignore($department)]]);
        Department::updateOrCreate(['id' => $department?->id], $data);

        return back()->with('ok', 'Department saved.');
    }

    private function search(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:100', 'department_id' => 'nullable|integer']);

        return Employee::with('department')
            ->when($request->input('q'), fn ($q, $text) => $q->whereAny(['name', 'code', 'job_title'], 'like', '%'.addcslashes($text, '%_\\').'%'))
            ->when($request->input('department_id'), fn ($q, $id) => $q->where('department_id', $id))
            ->when(! $request->boolean('left'), fn ($q) => $q->whereNull('left_on'))
            ->orderBy('name');
    }

    private function choices(?Employee $employee = null): array
    {
        return [
            'departments' => Department::orderBy('name')->get(),
            // Accounts that are not linked to an employee yet, plus the one this employee has now.
            'accounts' => User::whereNotIn('id', Employee::whereNotNull('user_id')->when($employee, fn ($q) => $q->whereKeyNot($employee->id))->select('user_id'))->orderBy('name')->get(),
        ];
    }

    private function validated(Request $request, ?Employee $employee = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('employees')->ignore($employee)],
            'name' => 'required|string|max:100',
            'job_title' => 'required|string|max:100',
            'department_id' => 'required|exists:departments,id',
            'user_id' => ['nullable', 'exists:users,id', Rule::unique('employees')->ignore($employee)],
            'phone' => 'nullable|string|max:30',
            'joined_on' => 'required|date_format:Y-m-d',
            'left_on' => 'nullable|date_format:Y-m-d|after_or_equal:joined_on',
            'salary' => 'required|decimal:0,2|between:0,10000000',
            'leave_days' => 'required|integer|between:0,60',
        ]);
        $data['salary_cents'] = (int) round($data['salary'] * 100);
        unset($data['salary']);

        return $data;
    }
}
