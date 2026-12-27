<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\Payslip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrTest extends TestCase
{
    use RefreshDatabase;

    private Employee $me;

    private Employee $hr;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-03-01 08:30'); // a Monday
        Department::create(['name' => 'Office']);
        [$this->me, $this->hr] = [$this->employee('a', 'employee'), $this->employee('h', 'hr')];
        $this->actingAs($this->me->user);
    }

    private function employee(string $name, string $role, array $extra = []): Employee
    {
        $user = new User(['name' => "User $name", 'email' => "$name@example.com", 'password' => 'test-only-pass']);
        $user->role = $role;
        $user->save();

        return Employee::create($extra + ['user_id' => $user->id, 'department_id' => 1, 'code' => $name, 'name' => "User $name", 'job_title' => 'Clerk', 'joined_on' => '2026-01-01', 'salary_cents' => 2300000, 'leave_days' => 5]);
    }

    private function ask(string $from, string $to, string $type = 'annual')
    {
        return $this->post('/my-leave', ['type' => $type, 'first_day' => $from, 'last_day' => $to]);
    }

    public function test_clock_in_and_out(): void
    {
        $this->post('/clock');
        $this->post('/clock'); // a double click changes nothing
        $this->assertNull(Attendance::sole()->went);
        $this->travelTo('2027-03-01 17:05');
        $this->post('/clock');
        $this->assertSame(515, Attendance::sole()->minutes());
        $this->get('/')->assertOk()->assertSee('8:35');
    }

    public function test_leave_counts_working_days_and_respects_the_balance(): void
    {
        $this->ask('2027-03-05', '2027-03-08')->assertSessionHasNoErrors(); // Friday to Monday
        $this->assertSame([2, 3], [Leave::sole()->days, $this->me->leaveLeft(2027)]);
        $this->ask('2027-03-08', '2027-03-09')->assertSessionHasErrors('first_day'); // overlap
        $this->ask('2027-03-15', '2027-03-18')->assertSessionHasErrors('first_day'); // 4 days, 3 left
        $this->ask('2027-03-13', '2027-03-14')->assertSessionHasErrors('first_day'); // weekend
        $this->ask('2027-03-15', '2027-03-18', 'sick')->assertSessionHasNoErrors(); // does not use annual leave
        $this->get('/my-leave')->assertOk()->assertSee('3 days of annual leave left');
    }

    public function test_hr_decides_once_and_not_on_own_leave(): void
    {
        $this->ask('2027-03-08', '2027-03-08');
        $this->post('/leaves/1', ['status' => 'approved'])->assertForbidden();
        $this->actingAs($this->hr->user)->post('/leaves/1', ['status' => 'approved'])->assertSessionHasNoErrors();
        $this->post('/leaves/1', ['status' => 'rejected'])->assertSessionHasErrors();
        $this->assertSame('approved', Leave::first()->status);
        $this->ask('2027-03-09', '2027-03-09');
        $this->post('/leaves/2', ['status' => 'approved'])->assertForbidden();
        $this->actingAs($this->me->user)->delete('/my-leave/1')->assertSessionHasErrors();
        $this->delete('/my-leave/2')->assertNotFound();
    }

    public function test_payroll_handles_unpaid_leave_joiners_and_leavers(): void
    {
        // March 2027 has 23 working days, so one day of a 23,000 salary is worth 1,000.
        $this->ask('2027-03-30', '2027-04-02', 'unpaid'); // two of its days are in March
        $this->actingAs($this->hr->user)->post('/leaves/1', ['status' => 'approved']);
        $joiner = $this->employee('j', 'employee', ['joined_on' => '2027-03-29']);
        $this->employee('g', 'employee', ['left_on' => '2027-02-10']);
        $this->post('/payroll', ['month' => '2027-03'])->assertSessionHasNoErrors();
        $this->post('/payroll', ['month' => '2027-03'])->assertSessionHas('ok', 'Made 0 payslips.');
        $this->assertSame(3, Payslip::count());
        $this->assertSame([2, 200000], [$this->me->payslips()->first()->unpaid_days, $this->me->payslips()->first()->unpaid_cents]);
        $this->assertSame(20, $joiner->payslips()->first()->unpaid_days);
        $this->post('/payroll', ['month' => '2027-04'])->assertSessionHasErrors('month');
    }

    public function test_a_salary_change_does_not_alter_old_payslips(): void
    {
        $this->actingAs($this->hr->user)->post('/payroll', ['month' => '2027-02']);
        $data = ['code' => 'a', 'name' => 'User a', 'job_title' => 'Clerk', 'department_id' => 1, 'joined_on' => '2026-01-01', 'salary' => '50000', 'leave_days' => 5, 'user_id' => $this->me->user_id];
        $this->put("/employees/{$this->me->id}", $data)->assertSessionHasNoErrors();
        $this->assertSame([5000000, 2300000], [$this->me->fresh()->salary_cents, $this->me->payslips()->first()->basic_cents]);
        $this->put("/employees/{$this->me->id}", ['code' => 'h'] + $data)->assertSessionHasErrors('code');
    }

    public function test_employees_see_only_their_own_payslips_and_no_hr_pages(): void
    {
        $this->actingAs($this->hr->user)->post('/payroll', ['month' => '2027-02']);
        $this->actingAs($this->me->user);
        $this->get('/payslips/'.$this->me->payslips()->first()->id)->assertOk()->assertSee('Net pay');
        $this->get('/payslips/'.$this->hr->payslips()->first()->id)->assertNotFound();
        foreach (['/overview', '/employees', '/employees/1', '/attendance', '/payroll', '/departments', '/export/payroll/csv'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_hr_pages_and_exports_work(): void
    {
        $this->actingAs($this->hr->user);
        $this->post('/attendance', ['employee_id' => $this->me->id, 'day' => '2027-03-01', 'came' => '08:00', 'went' => '07:00'])->assertSessionHasErrors('went');
        $this->post('/attendance', ['employee_id' => $this->me->id, 'day' => '2027-03-01', 'came' => '08:00', 'went' => '16:30'])->assertSessionHasNoErrors();
        $this->post('/payroll', ['month' => '2027-02']);
        $this->post('/departments', ['name' => 'Office'])->assertSessionHasErrors('name');
        foreach (['/overview', '/employees', '/employees/1', '/attendance', '/payroll?month=2027-02', '/departments', '/my-payslips'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->assertStringContainsString('8:30', $this->get('/export/attendance/csv')->streamedContent());
        $this->assertStringContainsString('21160', $this->get('/export/payroll/csv?month=2027-02')->streamedContent());
        $this->get('/export/payroll/pdf?month=2027-02')->assertOk();
        $this->get('/employees-export/xlsx')->assertOk();
    }

    public function test_an_account_without_employee_record(): void
    {
        $user = new User(['name' => 'X', 'email' => 'x@example.com', 'password' => 'test-only-pass']);
        $user->role = 'admin';
        $user->save();
        $this->actingAs($user)->get('/')->assertOk()->assertSee('not linked');
        $this->post('/clock')->assertForbidden();
    }
}
