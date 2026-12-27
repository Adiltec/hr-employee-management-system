<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Leave;
use App\Models\Payslip;
use App\Support\WorkTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** What each person does for themself: clock in and out, ask for leave, read payslips. */
class SelfServiceController extends Controller
{
    public function home(Request $request): View
    {
        $me = Employee::with('department')->firstWhere('user_id', $request->user()->id);

        return view('home', [
            'me' => $me,
            'today' => $me?->attendances()->whereDate('day', today())->first(),
            'recent' => $me?->attendances()->latest('day')->take(7)->get(),
            'left' => $me?->leaveLeft(now()->year),
        ]);
    }

    public function clock(Request $request): RedirectResponse
    {
        $me = $this->me($request);
        DB::transaction(function () use ($me) {
            Employee::lockForUpdate()->find($me->id); // a double click would otherwise clock in and out at once
            $today = $me->attendances()->whereDate('day', today())->first();
            if (! $today) {
                $me->attendances()->create(['day' => today()->toDateString(), 'came' => now()->format('H:i')]);
            } elseif (! $today->went && $today->created_at->lessThan(now()->subMinute())) {
                $today->update(['went' => now()->format('H:i')]);
            }
        });

        return back();
    }

    public function requestLeave(Request $request): RedirectResponse
    {
        $me = $this->me($request);
        $data = $request->validate([
            'type' => ['required', Rule::in(Leave::TYPES)],
            'first_day' => 'required|date_format:Y-m-d|after_or_equal:-30 days',
            'last_day' => 'required|date_format:Y-m-d|after_or_equal:first_day|before:+1 year',
            'reason' => 'nullable|string|max:255',
        ]);
        $data['days'] = WorkTime::workingDays($data['first_day'], $data['last_day']);

        DB::transaction(function () use ($me, $data) {
            // Requests of one person are checked one after another, so two cannot use the same free days.
            $me = Employee::lockForUpdate()->find($me->id);
            $clash = $me->leaves()->whereIn('status', ['pending', 'approved'])
                ->whereDate('first_day', '<=', $data['last_day'])->whereDate('last_day', '>=', $data['first_day'])->exists();
            $error = match (true) {
                $data['days'] === 0 => 'These dates have no working days.',
                $data['days'] > 200 => 'That is too long for one request.',
                $clash => 'You already have leave on some of these days.',
                $data['type'] === 'annual' && substr($data['first_day'], 0, 4) !== substr($data['last_day'], 0, 4) => 'Send one annual leave request for each year.',
                $data['type'] === 'annual' && $data['days'] > ($left = $me->leaveLeft((int) substr($data['first_day'], 0, 4))) => "You have $left days of annual leave left.",
                default => null,
            };
            if ($error) {
                throw ValidationException::withMessages(['first_day' => $error]);
            }
            $me->leaves()->create($data);
        });

        return back()->with('ok', 'Leave requested.');
    }

    public function leaves(Request $request): View
    {
        $me = $this->me($request);

        return view('my-leave', ['leaves' => $me->leaves()->with('decider')->paginate(20), 'left' => $me->leaveLeft(now()->year)]);
    }

    public function cancelLeave(Request $request, Leave $leave): RedirectResponse
    {
        abort_unless($leave->employee_id === $this->me($request)->id, 404);
        // The condition is part of the delete, so a request approved a moment ago stays.
        $deleted = Leave::whereKey($leave->id)->where('status', 'pending')->delete();

        return $deleted ? back()->with('ok', 'Request removed.') : back()->withErrors('This request was already decided.');
    }

    public function payslips(Request $request): View
    {
        return view('my-payslips', ['payslips' => $this->me($request)->payslips()->paginate(24)]);
    }

    public function payslip(Request $request, Payslip $payslip): View
    {
        abort_unless($request->user()->hasRole('admin', 'hr') || $payslip->employee->user_id === $request->user()->id, 404);

        return view('payslip', ['p' => $payslip->load('employee.department')]);
    }

    private function me(Request $request): Employee
    {
        return Employee::where('user_id', $request->user()->id)->whereNull('left_on')->first()
            ?? abort(403, 'Your account is not linked to an employee record. Ask HR to link it.');
    }
}
