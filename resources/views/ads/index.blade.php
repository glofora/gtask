@extends('ads.layout')
@section('content')
<div class="row"><h1>Ad Manager</h1><small>{{ $today->format('D, d M Y') }} · IST</small>
@if($enabled)<a href="#clients">Clients & reports</a>@if($write)<a class="btn" href="#entry">+ Record post</a>@endif @endif</div>
@if($manage)
<details @if(!$enabled) open @endif><summary>Plugin settings · {{ $enabled?'Enabled':'Disabled' }}</summary>
<form method="post" action="{{ route('ads.settings',$workspace) }}">@csrf
<div class="grid">
<label>Daily task time (IST)<input name="time" type="time" required value="{{ $s['time']??'00:00' }}"></label>
<label>Board list<select name="list"><option value="">First list</option>@foreach($workspace->lists as $list)<option value="{{ $list->id }}" @selected(($s['list']??null)==$list->id)>{{ $list->name }}</option>@endforeach</select></label>
<label>Assignee<select name="staff"><option value="">Unassigned</option>@foreach($workspace->members as $member)<option value="{{ $member->id }}" @selected(($s['staff']??null)==$member->id)>{{ $member->name }}</option>@endforeach</select></label>
</div>
<div class="row">@foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $day)
<label><input type="checkbox" name="days[]" value="{{ $loop->iteration }}" @checked(in_array($loop->iteration,$s['days']??range(1,7)))>{{ $day }}</label>@endforeach
<label><input type="checkbox" name="enabled" value="1" @checked($enabled)> Enable Ad Manager</label><button>Save settings</button></div></form></details>
@endif
@if(!$enabled)<section>Ad Manager is off. A workspace administrator or manager can enable it here.</section>
@else
<div class="grid">@foreach(['Active clients'=>$rows->pluck('client.id')->unique()->count(),'Today’s target'=>$rows->sum('target'),'Posted today'=>$rows->sum('done'),'Pending today'=>$rows->sum('pending')] as $label=>$value)
<div class="metric">{{ $label }}<b>{{ $value }}</b></div>@endforeach</div>
<section><h2>Daily targets</h2>
@php($news=$rows->groupBy('client.id')->sum(fn($group)=>$group->max('pending')))
<p><strong>{{ $news }} more news {{ $news===1?'story':'stories' }} needed</strong> if each story runs on all pending channels for its client. Separate targets count each channel.</p>
@if($rows->sum('pending'))<p class="warn">Next up · {{ $rows->first()['client']->name }} · {{ $rows->first()['channel'] }}</p>
@elseif($rows->sum('target'))<p class="good">All daily targets reached</p>@endif
<table><thead><tr><th>Client</th><th>Channel</th><th>Today</th><th>Pending</th><th>Month</th><th></th></tr></thead><tbody>
@forelse($rows as $row)
<tr><td><a href="{{ route('ads.report',[$workspace,$row['client']]) }}">{{ $row['client']->name }}</a>
@if($row['client']->ends <= $today->addDays(3)->toDateString())<br><small>Ends {{ $row['client']->ends }}</small>@endif</td>
<td>{{ $row['channel'] }}</td><td>{{ $row['done'] }} / {{ $row['target'] }}</td><td><span class="{{ $row['pending']?'warn':'good' }}">{{ $row['pending'] }}</span></td>
<td>{{ $row['count'] }} / {{ $row['goal'] }}<br><progress max="{{ $row['goal'] }}" value="{{ $row['count'] }}"></progress></td>
<td>@if($write)<a href="?client={{ $row['client']->id }}#entry">Add post</a>@endif</td></tr>
@empty<tr><td colspan="6">No active plan today. Add a client below to get started.</td></tr>@endforelse
</tbody></table></section>
@if($write && $clients->where('active',true)->count())
<section id="entry"><h2>Record published news</h2>
<form method="post" enctype="multipart/form-data" action="{{ route('ads.post',$workspace) }}">@csrf
<div class="grid">
<label>Client<select name="client" required onchange="this.form.querySelectorAll('[data-client]').forEach(el=>{el.hidden=el.dataset.client!==this.value;el.disabled=el.hidden})">
@php($selected=old('client',request('client',$rows->first()['client']->id??$clients->firstWhere('active',true)->id)))
@foreach($clients->where('active',true) as $c)<option value="{{ $c->id }}" @selected($selected==$c->id)>{{ $c->name }}</option>@endforeach
</select></label>
<label>News headline<input name="title" required value="{{ old('title') }}"></label>
<label>Published (IST)<input name="published_at" type="datetime-local" required value="{{ old('published_at',$today->format('Y-m-d\TH:i')) }}"></label></div>
@foreach($clients->where('active',true) as $c)
@if($c->creatives)
<fieldset data-client="{{ $c->id }}" @if($selected!=$c->id) hidden disabled @endif><legend>Ad creative</legend>
@foreach($c->creatives as $i=>$file)
<label><input type="radio" name="creative" value="{{ $i }}"><img alt="Creative {{ $i+1 }}" src="{{ URL::temporarySignedRoute('ads.image',now()->addHour(),[$c,basename($file),'revision'=>$c->revision]) }}"></label>
@endforeach</fieldset>@endif
@endforeach
<div class="grid">@foreach($channels as $channel)<label>{{ $channel }} link<input type="url" placeholder="https://" name="links[{{ $channel }}]" value="{{ old('links.'.$channel) }}"></label>@endforeach</div>
<div class="row"><label>News poster or screenshot (4 MB)<input type="file" name="poster" accept="image/png,image/jpeg,image/webp"></label>
<label><input type="checkbox" name="whatsapp" value="1"> WhatsApp screenshot proof</label><button>Save post</button></div>
</form></section>@endif
<h2 id="clients">Clients & reports</h2>
@if($manage)@include('ads.client',['c'=>null])@endif
@foreach($clients as $client)
<div class="row"><a href="{{ route('ads.report',[$workspace,$client]) }}">{{ $client->name }} · Report →</a><small>{{ $client->plan }} · {{ $client->starts }} – {{ $client->ends }}</small></div>
<div class="row">
@if(!$client->active)<span class="warn">Paused {{ $client->paused_on }}</span>
@elseif($client->resumed_on)<small>Resumed {{ $client->resumed_on }} · Last paused {{ $client->paused_on }}</small>@endif
@if($manage)
<form method="post" action="{{ route('ads.status',[$workspace,$client]) }}">@csrf
<input type="hidden" name="active" value="{{ $client->active ? 0 : 1 }}">
<button aria-label="{{ $client->active ? 'Pause' : 'Resume' }} {{ $client->name }}">{{ $client->active ? 'Pause' : 'Resume' }}</button>
</form>
@endif
</div>
@if($manage)@include('ads.client',['c'=>$client])@endif
@endforeach
@endif
@endsection
