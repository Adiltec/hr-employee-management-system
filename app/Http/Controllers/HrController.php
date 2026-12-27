<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\Payslip;
use App\Support\Export;
use App\Support\Payroll;
use App\Support\WorkTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Screens for HR: today's overview, leave decisions, attendance and payroll. */
class HrController extends Controller
{
    public function overview(): View
    {
        $today = today()->toDateString();

        return view('overview', [
            'staff' => Employee::employedBetween($today, $today)->count(),
            'present' => Attendance::whereDate('day', $today)->count(),
            'away' => Leave::with('employee')->where('status', 'approved')->whereDate('first_day', '<=', $today)->whereDate('last_day', '>=', $today)->get(),
            'pending' => Leave::with('employee')->where('status', 'pending')->orderBy('first_day')->get(),
        ]);
    }

    public function decide(Request $request, Leave $leave): RedirectResponse
    {
        $data = $request->validate(['status' => 'required|in:approved,rejected']);
        abort_if($leave->employee->user_id === $request->user()->id, 403, 'Someone else must decide on your own leave.');
        $changed = Leave::whereKey($leave->id)->where('status', 'pending')->update($data + ['decided_by' => $request->user()->id]);

        return $changed ? back()->with('ok', "Leave $data[status].") : back()->withErrors('This request was already decided.');
    }

    public function attendance(Request $request): View
    {
        $month = $this->month($request);

        return view('attendance', ['month' => $month, 'rows' => $this->attendanceRows($month), 'employees' => Employee::whereNull('left_on')->orderBy('name')->get()]);
    }

    /** HR corrects a day, for example when someone forgot to clock out. */
    public function saveAttendance(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', Rule::exists('employees', 'id')],
            'day' => 'required|date_format:Y-m-d|before_or_equal:today',
            'came' => 'required|date_format:H:i',
            'went' => 'nullable|date_format:H:i|after:came',
        ]);
        $row = Attendance::where('employee_id', $data['employee_id'])->whereDate('day', $data['day'])->first() ?? new Attendance;
        $row->fill($data)->save();

        return back()->with('ok', 'Attendance saved.');
    }

    public function payroll(Request $request): View
    {
        $month = $this->month($request);

        return view('payroll', ['month' => $month, 'payslips' => $this->payslips($month)]);
    }

    public function runPayroll(Request $request, Payroll $payroll): RedirectResponse
    {
        $data = $request->validate(['month' => 'required|date_format:Y-m|before_or_equal:'.now()->format('Y-m')]);
        $made = $payroll->run($data['month']);

        return redirect("/payroll?month=$data[month]")->with('ok', "Made $made payslips.");
    }

    public function export(Request $request, string $report, string $format): Response
    {
        $month = $this->month($request);

        return $report === 'attendance'
            ? Export::download($format, "Attendance $month", ['Code', 'Name', 'Days present', 'Hours', 'Leave days'],
                $this->attendanceRows($month)->map(fn ($r) => [$r['employee']->code, $r['employee']->name, $r['present'], WorkTime::hours($r['minutes']), $r['leave']]))
            : Export::download($format, "Payroll $month", ['Code', 'Name', 'Basic', 'Unpaid', 'EPF employee', 'Net pay', 'EPF employer', 'ETF'],
                $this->payslips($month)->map(fn (Payslip $p) => [$p->employee->code, $p->employee->name, $p->basic_cents / 100, $p->unpaid_cents / 100, $p->epf_employee_cents / 100, $p->net_cents / 100, $p->epf_employer_cents / 100, $p->etf_cents / 100]));
    }

    private function month(Request $request): string
    {
        return $request->validate(['month' => 'nullable|date_format:Y-m'])['month'] ?? now()->format('Y-m');
    }

    private function payslips(string $month): Collection
    {
        return Payslip::with('employee')->where('month', $month)->get()->sortBy('employee.name')->values();
    }

    private function attendanceRows(string $month): Collection
    {
        [$from, $to] = ["$month-01", now()->parse("$month-01")->endOfMonth()->toDateString()];

        return Employee::employedBetween($from, $to)->orderBy('name')
            ->with(['attendances' => fn ($q) => $q->whereDate('day', '>=', $from)->whereDate('day', '<=', $to),
                'leaves' => fn ($q) => $q->where('status', 'approved')->whereDate('first_day', '<=', $to)->whereDate('last_day', '>=', $from)])
            ->get()->map(fn (Employee $e) => [
                'employee' => $e,
                'present' => $e->attendances->count(),
                'minutes' => $e->attendances->sum(fn (Attendance $a) => $a->minutes()),
                'leave' => $e->leaves->sum(fn (Leave $l) => WorkTime::workingDays(max($from, $l->first_day->toDateString()), min($to, $l->last_day->toDateString()))),
            ]);
    }
}
