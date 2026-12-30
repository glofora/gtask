@extends('ads.layout')
@section('content')
<div class="heading">
    <div><h1>Overview</h1><p>{{ $today->format('l, j F Y') }} · IST</p></div>
    @if($enabled)
    <div class="actions">
        @if($manage)<a class="btn secondary" href="{{ route('ads.clients',$workspace) }}?new=1">@include('ads.icon',['icon'=>'clients']) Add client</a>@endif
        @if($write && $clients->contains('active', true))<button class="primary" onclick="document.getElementById('entry').showModal()">@include('ads.icon',['icon'=>'add']) Record post</button>@endif
    </div>
    @endif
</div>
@if(!$enabled)
<section class="empty">
    <h2>Ad Manager is off</h2>
    @if($manage)<a class="btn primary mt-4" href="{{ route('ads.preferences',$workspace) }}">Open settings</a>
    @else<p>Ask a workspace manager to enable Ad Manager.</p>@endif
</section>
@else
@php
    $pending = $rows->sum('pending');
    $news = $rows->groupBy('client.id')->sum(fn($group)=>$group->max('pending'));
    $metrics = [
        ['Active clients',$rows->pluck('client.id')->unique()->count(),'clients',''],
        ['Today’s target',$rows->sum('target'),'target','sky'],
        ['Posted today',$rows->sum('done'),'done','good'],
        ['Pending today',$pending,'clock','warn'],
    ];
@endphp
<div class="metrics">
    @foreach($metrics as [$label,$value,$icon,$tone])
    <div class="metric"><div><small>{{ $label }}</small><b>{{ $value }}</b></div><span class="symbol {{ $tone }}">@include('ads.icon')</span></div>
    @endforeach
</div>
<section class="list" x-data="{pendingOnly:false,query:''}">
    <div class="section-head">
        <div><h2>Daily targets</h2>
        @if($pending)<p>{{ $news }} more {{ Str::plural('story',$news) }} needed if each runs on all pending channels. Next up · <strong>{{ $rows->first()['client']->name }}</strong></p>
        @elseif($rows->sum('target'))<p>All daily targets reached.</p>@endif</div>
        <div class="row">
            <label><input type="checkbox" x-model="pendingOnly">Pending only</label>
            @include('ads.search')
        </div>
    </div>
    <table>
        <thead><tr><th>Client</th><th>Channel</th><th>Today</th><th>Status</th><th>This month</th><th>Actions</th></tr></thead>
        <tbody>
        @foreach($rows as $row)
            @php($c=$row['client'])
            <tr data-search="{{ $c->name }} {{ $row['channel'] }}" x-show="(!pendingOnly || {{ $row['pending'] }}) && $el.dataset.search.toLowerCase().includes(query.toLowerCase())">
                <td>@include('ads.identity')</td>
                <td data-label="Channel"><span class="channel" data-channel="{{ $row['channel'] }}">{{ $row['channel'] }}</span></td>
                <td data-label="Today"><b>{{ $row['done'] }}</b> / {{ $row['target'] }}</td>
                <td data-label="Status">
                    @if($row['pending'])<span class="badge warn">{{ $row['pending'] }} pending</span>
                    @elseif($row['target'])<span class="badge good">Completed</span>
                    @else<span class="badge neutral">None due</span>@endif
                </td>
                <td data-label="This month">{{ $row['count'] }} / {{ $row['goal'] }}<progress aria-label="Monthly progress" max="{{ $row['goal'] }}" value="{{ $row['count'] }}"></progress></td>
                <td>@if($write)<button class="secondary" @click="const d=document.getElementById('entry'); const select=d.querySelector('select'); select.value='{{ $c->id }}'; select.dispatchEvent(new Event('change')); d.showModal()">Add post</button>
                @else<a href="{{ route('ads.report',[$workspace,$c]) }}">Report</a>@endif</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <div class="empty">{{ $rows->isEmpty()?'No active plans today.':'No matching targets.' }}</div>
</section>
@include('ads.entry')
@endif
@endsection
