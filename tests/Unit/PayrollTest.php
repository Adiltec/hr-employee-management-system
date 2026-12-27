<?php

namespace Tests\Unit;

use App\Support\Payroll;
use App\Support\WorkTime;
use Tests\TestCase;

class PayrollTest extends TestCase
{
    public function test_a_full_month(): void
    {
        $pay = Payroll::calculate(10000000, 0, 22);
        $this->assertSame([800000, 1200000, 300000, 9200000], [$pay['epf_employee_cents'], $pay['epf_employer_cents'], $pay['etf_cents'], $pay['net_cents']]);
    }

    public function test_unpaid_days_lower_the_salary_before_contributions(): void
    {
        $pay = Payroll::calculate(2200000, 2, 22);
        $this->assertSame([200000, 160000, 1840000], [$pay['unpaid_cents'], $pay['epf_employee_cents'], $pay['net_cents']]);
        $this->assertSame(0, Payroll::calculate(2200000, 22, 22)['net_cents']);
    }

    public function test_weekends_are_not_working_days(): void
    {
        $this->assertSame(5, WorkTime::workingDays('2027-03-01', '2027-03-07'));
        $this->assertSame(0, WorkTime::workingDays('2027-03-06', '2027-03-07'));
        $this->assertSame('8:35', WorkTime::hours(WorkTime::minutesBetween('08:30:00', '17:05')));
    }
}
