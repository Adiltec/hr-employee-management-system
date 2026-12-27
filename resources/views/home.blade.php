@extends('layout')
@section('title', 'Home')
@section('body')
<h1 class="h4 mb-3">Hello {{ auth()->user()->name }}</h1>
@if(! $me)<p>Your account is not linked to an employee record, so you cannot clock in or ask for leave.</p>
@else
<div class="row g-3"><div class="col-md-6"><div class="card h-100"><div class="card-body"><h2 class="h5">Today</h2>
<p>@if(! $today)You have not clocked in yet.@elseif(! $today->went)You came at {{ substr($today->came, 0, 5) }}.@else You came at {{ substr($today->came, 0, 5) }} and left at {{ substr($today->went, 0, 5) }}.@endif</p>
@if(! $me->left_on && ! $today?->went)<form method="post" action="/clock">@csrf<button class="btn btn-primary btn-lg">{{ $today ? 'Clock out' : 'Clock in' }}</button></form>@endif
<p class="mt-3 mb-0">{{ $me->job_title }}, {{ $me->department->name }}. {{ $left }} days of annual leave left this year.</p></div></div></div>
<div class="col-md-6"><div class="card h-100"><div class="card-body"><h2 class="h5">Last days</h2><table class="table mb-0"><thead><tr><th>Day</th><th>Came</th><th>Left</th><th class="num">Hours</th></tr></thead><tbody>
@forelse($recent as $a)<tr><td>{{ $a->day->format('D, j M') }}</td><td>{{ substr($a->came, 0, 5) }}</td><td>{{ $a->went ? substr($a->went, 0, 5) : '' }}</td><td class="num">{{ $a->went ? \App\Support\WorkTime::hours($a->minutes()) : '' }}</td></tr>@empty<tr><td colspan="4">Nothing yet.</td></tr>@endforelse</tbody></table></div></div></div></div>
@endif
@endsection
