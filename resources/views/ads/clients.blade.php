@extends('ads.layout')
@section('content')
<div class="heading">
    <div><h1>Clients</h1><p>Manage plans, creatives and monthly targets.</p></div>
    @if($manage)<button class="primary" onclick="openClient()">@include('ads.icon',['icon'=>'add']) Add client</button>@endif
</div>
<section class="list" x-data="{query:'',status:''}">
    <div class="section-head">
        <h2>All clients <span class="badge neutral">{{ $clients->count() }}</span></h2>
        <div class="actions">
            @include('ads.search')
            <label><select aria-label="Filter status" x-model="status"><option value="">All statuses</option>
                @foreach(['Active','Paused','Scheduled','Ended'] as $label)<option>{{ $label }}</option>@endforeach
            </select></label>
        </div>
    </div>
    <table>
        <thead><tr><th>Client</th><th>Plan dates</th><th>Monthly target</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        @foreach($clients as $c)
            @php
                $state = !$c->active ? 'Paused' : ($c->ends !== null && $c->ends < $today->toDateString() ? 'Ended' : ($c->starts > $today->toDateString() ? 'Scheduled' : 'Active'));
            @endphp
            <tr data-name="{{ $c->name }}" x-show="(!status || status==='{{ $state }}') && $el.dataset.name.toLowerCase().includes(query.toLowerCase())">
                <td>@include('ads.identity')</td>
                <td data-label="Plan dates">{{ $today->parse($c->starts)->format('j M Y') }}<small>{{ $c->ends ? 'to '.$today->parse($c->ends)->format('j M Y') : 'No end date' }}</small></td>
                <td data-label="Monthly target">@foreach($c->targets as $channel=>$goal)<div><span class="channel" data-channel="{{ $channel }}">{{ $channel }} · {{ $goal }}</span></div>@endforeach</td>
                <td data-label="Status"><span class="badge {{ $state==='Active'?'good':($state==='Paused'?'warn':'neutral') }}">{{ $state }}</span>
                    @if(!$c->active)<small>{{ $c->paused_on }}</small>
                    @elseif($c->resumed_on)<small>Resumed {{ $c->resumed_on }}<br>Last paused {{ $c->paused_on }}</small>@endif
                </td>
                <td><div class="actions">
                    @if($manage)
                    <button class="secondary" data-client="{{ json_encode($c->only('id','name','contact','plan','starts','ends','targets')) }}" onclick="openClient(JSON.parse(this.dataset.client))">Edit</button>
                    <form method="post" action="{{ route('ads.status',[$workspace,$c]) }}">@csrf
                        <input type="hidden" name="active" value="{{ $c->active?0:1 }}">
                        <button class="secondary" aria-label="{{ $c->active?'Pause':'Resume' }} {{ $c->name }}">{{ $c->active?'Pause':'Resume' }}</button>
                    </form>
                    @endif
                    <a href="{{ route('ads.report',[$workspace,$c]) }}">Report</a>
                </div></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <div class="empty">{{ $clients->isEmpty()?'No clients yet.':'No matching clients.' }}</div>
</section>
@if($manage)@include('ads.client')@endif
@endsection
