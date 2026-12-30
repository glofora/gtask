@extends('ads.layout')
@section('content')
@if(!$public)
<div class="tools"><a href="{{ route('ads.index',$workspace) }}">← Ad Manager</a>
<form class="row"><label>From<input type="date" name="from" value="{{ $from }}" required></label><label>Through<input type="date" name="to" value="{{ $to }}" required></label><button>Apply</button>
@foreach(['Today'=>$today,'This week'=>$today->startOfWeek(),'This month'=>$today->startOfMonth()] as $label=>$start)
<a href="?from={{ $start->toDateString() }}&to={{ $today->toDateString() }}">{{ $label }}</a>
@endforeach</form>
@if($share)
<details><summary>Share client report</summary>
<label>Anyone with this link can see this date range, monthly totals and proof images for 7 days.<input readonly onclick="this.select()" value="{{ $share }}"></label>
<form method="post" action="{{ route('ads.revoke',[$workspace,$client]) }}">@csrf<button>Revoke all links for this client</button></form></details>
@endif</div>
@endif
<h1>{{ $client->name }}</h1>
<p>{{ $client->plan }} · {{ $from }} – {{ $to }} · {{ $posts->count() }} news posts</p>
<div class="row tools"><button onclick="window.print()">Print / Save PDF</button><button onclick="downloadReport()">Export CSV</button></div>
<section><h2>Monthly targets · {{ $month }}</h2>
<table><tr><th>Plan</th><th>Target</th><th>Posted</th><th>Balance</th><th>Reached</th></tr>
@foreach($client->targets as $channel=>$goal)
@php($done=$client->credits($monthly,$channel))
<tr><td>{{ $channel }}</td><td>{{ $goal }}</td><td>{{ $done }}</td><td>{{ max(0,$goal-$done) }}</td><td>{{ round(100*$done/$goal,1) }}%</td></tr>
@endforeach</table></section>
<section><h2>Publication log · IST</h2>
<div class="row">@foreach(\App\Services\AdPlanner::CHANNELS as $channel)<p>{{ $channel }} · {{ $client->credits($posts,$channel) }}</p>@endforeach</div>
<table><tr><th>Published</th><th>Headline</th><th>Channels</th><th>Proof</th></tr>
@forelse($posts as $post)
<tr><td>{{ $post->published_at }}</td><td>{{ $post->title }}</td><td>
@foreach($post->links as $channel=>$url)
@if($url)<a href="{{ $url }}" rel="noreferrer" target="_blank">{{ $channel }}</a>@else{{ $channel }}@endif<br>
@endforeach</td><td>
@foreach(array_filter([$post->poster,$post->creative]) as $file)
@php($image=URL::temporarySignedRoute('ads.image',$public?min(now()->addHour()->timestamp,(int)request('expires')):now()->addHour(),[$client,basename($file),'revision'=>$client->revision]))
<a href="{{ $image }}" target="_blank" rel="noreferrer"><img src="{{ $image }}" alt="Post proof"></a>
@endforeach
</td></tr>
@empty<tr><td colspan="4">No publications during this period.</td></tr>@endforelse
</table></section>
<script>
function downloadReport(){
 const quote=value=>'"'+value.replace(/^\s*[=+@-]/,m=>"'"+m).replaceAll('"','""')+'"';
 const csv=Array.from(document.querySelectorAll('table'),table=>Array.from(table.rows,row=>Array.from(row.cells,cell=>quote([cell.innerText,...Array.from(cell.querySelectorAll('a'),a=>a.href)].join(' '))).join(',')).join('\r\n')).join('\r\n\r\n');
 const link=document.createElement('a');
 link.href=URL.createObjectURL(new Blob(['\uFEFF',csv],{type:'text/csv;charset=utf-8'}));
 link.download='ad-report.csv';link.click();URL.revokeObjectURL(link.href);
}
</script>
@endsection
