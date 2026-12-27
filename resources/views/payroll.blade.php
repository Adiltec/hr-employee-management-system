@extends('layout')
@section('title', 'Payroll')
@section('body')
<h1 class="h4 mb-3">Payroll</h1>@include('month', ['report' => 'payroll'])
<div class="card mb-3"><div class="card-body table-responsive"><table class="table mb-0"><thead><tr><th>Name</th><th class="num">Basic</th><th class="num">Unpaid days</th><th class="num">EPF</th><th class="num">Net pay</th></tr></thead><tbody>
@forelse($payslips as $p)<tr><td><a href="/payslips/{{ $p->id }}">{{ $p->employee->name }}</a></td><td class="num">{{ number_format($p->basic_cents / 100, 2) }}</td><td class="num">{{ $p->unpaid_days }}</td><td class="num">{{ number_format($p->epf_employee_cents / 100, 2) }}</td><td class="num">{{ number_format($p->net_cents / 100, 2) }}</td></tr>@empty<tr><td colspan="5">No payslips for this month yet.</td></tr>@endforelse</tbody>
@if($payslips->isNotEmpty())<tfoot><tr class="fw-bold"><td>Total (Rs.)</td><td class="num">{{ number_format($payslips->sum('basic_cents') / 100, 2) }}</td><td></td><td class="num">{{ number_format($payslips->sum('epf_employee_cents') / 100, 2) }}</td><td class="num">{{ number_format($payslips->sum('net_cents') / 100, 2) }}</td></tr></tfoot>@endif</table></div></div>
<form method="post" action="/payroll">@csrf<input type="hidden" name="month" value="{{ $month }}"><button class="btn btn-primary">Make payslips for {{ $month }}</button> <span class="text-secondary">People who already have one are skipped.</span></form>
@endsection
