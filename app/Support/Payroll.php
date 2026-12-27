<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\Leave;
use App\Models\Payslip;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class Payroll
{
    /**
     * Works out one month of pay. Rates are in config/payroll.php.
     *
     * @param  int  $unpaidDays  working days without pay: unpaid leave, and days before joining or after leaving
     */
    public static function calculate(int $salaryCents, int $unpaidDays, int $workingDays): array
    {
        $unpaid = $workingDays ? intdiv($salaryCents * min($unpaidDays, $workingDays), $workingDays) : 0;
        $earned = $salaryCents - $unpaid;
        $share = fn (string $rate): int => (int) round($earned * config("payroll.$rate") / 100);

        return [
            'basic_cents' => $salaryCents,
            'unpaid_days' => $unpaidDays,
            'unpaid_cents' => $unpaid,
            'epf_employee_cents' => $share('epf_employee'),
            'epf_employer_cents' => $share('epf_employer'),
            'etf_cents' => $share('etf'),
            // Only the employee's own share is taken from the pay. The employer pays the other two on top.
            'net_cents' => $earned - $share('epf_employee'),
        ];
    }

    /** Makes the payslips of a month. People who already have one are skipped, so it is safe to run twice. */
    public function run(string $month): int
    {
        $first = CarbonImmutable::parse("$month-01");
        [$from, $to] = [$first->toDateString(), $first->endOfMonth()->toDateString()];
        $workingDays = WorkTime::workingDays($from, $to);

        return DB::transaction(function () use ($month, $from, $to, $workingDays) {
            $made = 0;
            foreach (Employee::employedBetween($from, $to)->whereDoesntHave('payslips', fn ($q) => $q->where('month', $month))->lockForUpdate()->get() as $employee) {
                $start = max($from, $employee->joined_on->toDateString());
                $end = min($to, $employee->left_on?->toDateString() ?? $to);
                $unpaid = $workingDays - WorkTime::workingDays($start, $end) + $this->unpaidLeave($employee, $start, $end);
                Payslip::create(['employee_id' => $employee->id, 'month' => $month] + self::calculate($employee->salary_cents, $unpaid, $workingDays));
                $made++;
            }

            return $made;
        });
    }

    /** A leave may reach into the next month, so only its days inside the period count. */
    private function unpaidLeave(Employee $employee, string $from, string $to): int
    {
        return $employee->leaves()->where('type', 'unpaid')->where('status', 'approved')
            ->whereDate('first_day', '<=', $to)->whereDate('last_day', '>=', $from)->get()
            ->sum(fn (Leave $l) => WorkTime::workingDays(max($from, $l->first_day->toDateString()), min($to, $l->last_day->toDateString())));
    }
}
