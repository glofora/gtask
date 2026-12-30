@extends('ads.layout')
@section('content')
<div class="heading">
    <div><h1>Post history</h1><p>{{ $posts->total() }} published {{ Str::plural('story',$posts->total()) }} · IST</p></div>
    @if($write && $clients->contains('active',true))<button class="primary" onclick="document.getElementById('entry').showModal()">@include('ads.icon',['icon'=>'add']) Record post</button>@endif
</div>
<section class="list">
    <table>
        <thead><tr><th>Client</th><th>Headline</th><th>Published</th><th>Channels</th><th>Proof</th></tr></thead>
        <tbody>
        @foreach($posts as $post)
            @php($c=$post->client)
            <tr>
                <td>@include('ads.identity')</td>
                <td data-label="Headline">{{ $post->title ?? '—' }}</td>
                <td data-label="Published">{{ $today->parse($post->published_at)->format('j M Y') }}<small>{{ substr($post->published_at,11,5) }}</small></td>
                <td data-label="Channels">
                    @foreach($post->links as $channel=>$link)
                    <div>@if($link)<a href="{{ $link }}" target="_blank" rel="noreferrer">{{ $channel }} ↗</a>@else{{ $channel }}@endif</div>
                    @endforeach
                </td>
                <td data-label="Proof">
                    @forelse(array_filter([$post->poster,$post->creative]) as $file)
                    <a href="{{ URL::temporarySignedRoute('ads.image',now()->addHour(),[$c,basename($file),'revision'=>$c->revision]) }}" rel="noreferrer" target="_blank">Image {{ $loop->iteration }} ↗</a>
                    @empty — @endforelse
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <div class="empty">No posts recorded yet.</div>
</section>
{{ $posts->links() }}
@include('ads.entry')
@endsection
