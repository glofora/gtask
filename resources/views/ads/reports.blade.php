@extends('ads.layout')
@section('content')
<div class="heading"><div><h1>Reports</h1><p>{{ $today->format('F Y') }} · Open a client report to change dates or export.</p></div></div>
<section class="list" x-data="{query:''}">
    <div class="section-head"><h2>Monthly progress</h2>@include('ads.search')</div>
    <table>
        <thead><tr><th>Client</th><th>Stories</th><th>Target progress</th><th>Remaining</th><th>Report</th></tr></thead>
        <tbody>
        @foreach($clients as $c)
            @php
                $target = array_sum($c->targets);
                $credits = collect($c->targets)->map(fn($goal,$channel)=>min($goal,$c->credits($c->posts,$channel)))->sum();
            @endphp
            <tr data-name="{{ $c->name }}" x-show="$el.dataset.name.toLowerCase().includes(query.toLowerCase())">
                <td>@include('ads.identity')</td>
                <td data-label="Stories">{{ $c->posts->count() }}</td>
                <td data-label="Target progress">{{ $credits }} / {{ $target }}<progress aria-label="Target progress" max="{{ $target }}" value="{{ $credits }}"></progress></td>
                <td data-label="Remaining">{{ $target-$credits }}</td>
                <td><a href="{{ route('ads.report',[$workspace,$c]) }}">View report →</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <div class="empty">No matching clients.</div>
</section>
@endsection
