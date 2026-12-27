@foreach(['Home' => '/', 'My leave' => 'my-leave', 'My payslips' => 'my-payslips'] + (auth()->user()->hasRole('admin', 'hr') ? ['Overview' => 'overview', 'Employees' => 'employees', 'Attendance' => 'attendance', 'Payroll' => 'payroll', 'Departments' => 'departments'] : []) as $label => $path)
<li class="nav-item"><a class="nav-link {{ request()->is($path, "$path/*") ? 'active' : '' }}" href="{{ url($path) }}">{{ $label }}</a></li>
@endforeach
