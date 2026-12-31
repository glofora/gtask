@extends('ads.layout')
@section('content')
<div class="heading">
    <div><h1>Plugins</h1><p>Choose which tools appear in {{ $workspace->name }}.</p></div>
</div>
<section class="max-w-3xl">
    <div class="heading plugin-heading">
        <div class="row"><span class="symbol">@include('ads.icon',['icon'=>'ads'])</span><h2>Ad Manager</h2></div>
        @if($manage)
        <form method="post" action="{{ route('ads.activation',$workspace) }}"
              @if($enabled) onsubmit="return confirm('Disable Ad Manager for this workspace? New daily tasks will stop and existing shared report links will stop working.')" @endif>
            @csrf
            @method('PATCH')
            <input type="hidden" name="enabled" value="{{ $enabled ? 0 : 1 }}">
            <button type="submit" class="plugin-switch" role="switch" aria-label="Ad Manager" aria-checked="{{ $enabled ? 'true' : 'false' }}" title="{{ $enabled ? 'Disable' : 'Enable' }} Ad Manager">
                <span>{{ $enabled ? 'Enabled' : 'Disabled' }}</span>
                <span class="switch-track" aria-hidden="true"></span>
            </button>
        </form>
        @else
        <span class="badge {{ $enabled ? 'good' : 'neutral' }}">{{ $enabled ? 'Enabled' : 'Disabled' }}</span>
        @endif
    </div>
    <p class="my-4">Turn monthly client plans into daily posting checklists. Record published ads across social channels and share progress reports with clients.</p>
    <div class="actions">
        @if($enabled)
            <a class="btn primary" href="{{ route('ads.index',$workspace) }}">Open Ad Manager</a>
            @if($manage)<a class="btn secondary" href="{{ route('ads.preferences',$workspace) }}">Settings</a>@endif
            <a class="btn link" href="{{ route('ads.documentation',$workspace) }}">Documentation</a>
        @elseif($manage)
            <p>{{ $s ? 'Enabling restores your saved schedule.' : 'Quick enable uses every day at midnight IST. Set up a custom schedule below.' }}</p>
            <a class="btn primary" href="{{ route('ads.preferences',[$workspace,'setup'=>1]) }}">Set up Ad Manager</a>
        @else
            <p>Ask a workspace manager to enable this plugin.</p>
        @endif
    </div>
</section>
@endsection
