<details>
<summary>{{ $c?->name ?? '+ Add client' }} @if($c) · {{ $c->plan }} <small>{{ $c->active?'Active':'Paused' }} · {{ $c->starts }} – {{ $c->ends }}</small>@endif</summary>
<form method="post" enctype="multipart/form-data" action="{{ route('ads.client',[$workspace,$c]) }}">@csrf
<div class="grid">
<label>Client<input name="name" value="{{ $c?->name }}" required></label>
<label>Contact name / phone<input name="contact" value="{{ $c?->contact }}"></label>
<label>Plan<input name="plan" value="{{ $c?->plan }}" required></label>
<label>Start<input type="date" name="starts" value="{{ $c?->starts ?? $today->toDateString() }}" required></label>
<label>End<input type="date" name="ends" value="{{ $c?->ends ?? $today->endOfMonth()->toDateString() }}" required></label>
<label>Monthly counting<select name="mode" onchange="this.form.querySelectorAll('[data-mode]').forEach(el=>el.hidden=el.dataset.mode!==this.value)">
<option>Combined</option><option @selected($c && !isset($c->targets['Combined']))>Separate</option></select></label>
</div>
<p>Combined counts one news story once across all channels. Separate counts each platform independently.</p>
<div class="grid">
@foreach(['Combined',...$channels] as $key)
<label data-mode="{{ $key==='Combined'?'Combined':'Separate' }}" @if(($key==='Combined') !== (!$c || isset($c->targets['Combined']))) hidden @endif>{{ $key }} / month<input type="number" min="0" max="1000" name="targets[{{ $key }}]" value="{{ $c?->targets[$key] ?? 0 }}"></label>
@endforeach
</div>
<div class="row">
<label>Add creatives<input type="file" name="images[]" accept="image/png,image/jpeg,image/webp" multiple></label>
<button>Save client</button>
@if($c)<a href="{{ route('ads.report',[$workspace,$c]) }}">View report</a>@endif
</div></form></details>
