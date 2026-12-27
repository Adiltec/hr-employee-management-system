<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use App\Support\Payroll;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(Payroll $payroll): void
    {
        SampleUsers::make('admin@example.com', 'Admin', 'admin');
        $hr = SampleUsers::make('hr@example.com', 'Sample HR', 'hr');
        $staff = SampleUsers::make('employee@example.com', 'Sample Employee A', 'employee');
        if (Employee::exists()) {
            return;
        }

        $departments = collect(['Office', 'Sales', 'Workshop'])->map(fn ($name) => Department::firstOrCreate(['name' => $name]));
        foreach ([
            ['E-001', 'Sample HR', 'HR officer', 0, 120000, $hr], ['E-002', 'Sample Employee A', 'Clerk', 0, 85000, $staff],
            ['E-003', 'Sample Employee B', 'Sales assistant', 1, 78000, null], ['E-004', 'Sample Employee C', 'Technician', 2, 95000, null],
        ] as [$code, $name, $job, $department, $salary, $user]) {
            $employee = Employee::create([
                'code' => $code, 'name' => $name, 'job_title' => $job, 'department_id' => $departments[$department]->id,
                'salary_cents' => $salary * 100, 'joined_on' => '2025-01-06', 'user_id' => $user?->id,
            ]);
            for ($i = 1; $i <= 14; $i++) {
                $day = today()->subDays($i);
                if ($day->isWeekday()) {
                    Attendance::create(['employee_id' => $employee->id, 'day' => $day->toDateString(), 'came' => '08:3'.($employee->id % 10), 'went' => '17:0'.($i % 10)]);
                }
            }
        }

        $monday = today()->next('Monday');
        Employee::firstWhere('code', 'E-002')->leaves()->create(['type' => 'annual', 'first_day' => $monday->toDateString(), 'last_day' => $monday->copy()->addDay()->toDateString(), 'days' => 2, 'reason' => 'Family event']);
        $payroll->run(now()->subMonthNoOverflow()->format('Y-m'));
    }
}
