@extends('layout')
@section('title', 'My payslips')
@section('body')
<h1 class="h4 mb-3">My payslips</h1>
<div class="card"><div class="card-body"><table class="table mb-0"><thead><tr><th>Month</th><th class="num">Net pay</th></tr></thead><tbody>
@forelse($payslips as $p)<tr><td><a href="/payslips/{{ $p->id }}">{{ $p->month }}</a></td><td class="num">Rs. {{ number_format($p->net_cents / 100, 2) }}</td></tr>@empty<tr><td colspan="2">No payslips yet.</td></tr>@endforelse</tbody></table></div></div>
{{ $payslips->links('pagination::bootstrap-5') }}
@endsection
