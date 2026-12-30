<div class="identity">
    <span class="avatar {{ ['','sky','good','warn'][$c->id % 4] }}">{{ Str::upper(Str::substr($c->name,0,2)) }}</span>
    <div><a href="{{ route('ads.report',[$workspace,$c]) }}">{{ $c->name }}</a>
    <small>{{ $c->plan }} @if($c->ends && $c->ends >= $today->toDateString() && $c->ends <= $today->addDays(3)->toDateString()) · Ends {{ $today->parse($c->ends)->format('M j') }}@endif</small></div>
</div>
