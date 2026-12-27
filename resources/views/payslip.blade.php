@extends('layout')
@section('title', 'Payslip '.$p->month)
@section('body')
<div class="card mx-auto" style="max-width: 36rem"><div class="card-body p-4"><h1 class="h4">Payslip {{ $p->month }}</h1><p>{{ $p->employee->name }} ({{ $p->employee->code }}), {{ $p->employee->job_title }}, {{ $p->employee->department->name }}</p>
<table class="table"><tbody>
@foreach(['Basic salary' => $p->basic_cents, "Unpaid days ($p->unpaid_days)" => -$p->unpaid_cents, 'EPF, employee share' => -$p->epf_employee_cents] as $label => $cents)<tr><td>{{ $label }}</td><td class="num">{{ number_format($cents / 100, 2) }}</td></tr>@endforeach
<tr class="fw-bold"><td>Net pay (Rs.)</td><td class="num">{{ number_format($p->net_cents / 100, 2) }}</td></tr></tbody></table>
<p class="text-secondary mb-0">Paid by the employer on top: EPF {{ number_format($p->epf_employer_cents / 100, 2) }}, ETF {{ number_format($p->etf_cents / 100, 2) }}</p>
<button class="btn btn-outline-secondary mt-3 d-print-none" onclick="print()">Print</button></div></div>
@endsection
