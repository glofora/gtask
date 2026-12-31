<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    @include('partials.pwa')
    @php
        $public = $public ?? false;
        $page = $page ?? 'reports';
        $titles = ['index'=>'Overview','clients'=>'Clients','posts'=>'Post history','reports'=>'Reports','preferences'=>'Settings','documentation'=>'Documentation'];
        $catalog = $page === 'plugins';
        $manage = $manage ?? (!$public && app(\App\Services\RbacService::class)->canEditWorkspace(auth()->user()));
        $enabled = $enabled ?? true;
    @endphp
    <title>{{ $catalog ? 'Plugins' : ($public ? $client->name : $titles[$page]).' · Ad Manager' }} · gTask</title>
    <script>document.documentElement.classList.toggle('dark',localStorage.getItem('gtask_theme')==='dark')</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="ads" x-data="{drawer:false, compact:false}" @keydown.escape.window="drawer=false">
@if(!$public)
<div class="ad-shell" :class="{'compact':compact,'open':drawer}">
    <button class="scrim" aria-label="Close menu" x-show="drawer" x-cloak @click="drawer=false"></button>
    <aside id="ad-nav" aria-label="Workspace navigation">
        <div class="brand">
            <span class="tile">@include('ads.icon',['icon'=>'logo'])</span>
            <div><b>gTask</b><small>{{ $catalog ? 'Plugins' : 'Ad Manager' }}</small></div>
            <button class="mobile" aria-label="Close sidebar" @click="drawer=false">@include('ads.icon',['icon'=>'close'])</button>
        </div>
        <nav>
            <a href="{{ route('home') }}" onclick="localStorage.setItem('gtask_workspace_id','{{ $workspace->id }}')">@include('ads.icon',['icon'=>'board']) Back to board</a>
            <a href="{{ route('ads.plugins',$workspace) }}" @if($catalog) aria-current="page" @endif>@include('ads.icon',['icon'=>'plugins']) Plugins</a>
            @if($enabled)
            <h3>Ad Manager</h3>
            @foreach($titles as $key=>$title)
                @continue($key==='preferences' && !$manage)
                <a href="{{ route('ads.'.$key,$workspace) }}" @if($page===$key) aria-current="page" @endif>
                    @include('ads.icon',['icon'=>$key]) {{ $title }}
                </a>
            @endforeach
            @endif
        </nav>
        <div class="account"><span class="avatar">{{ auth()->user()->initials }}</span><div><b>{{ auth()->user()->name }}</b><small>{{ ucfirst(auth()->user()->role) }}</small></div></div>
    </aside>
    <div class="ad-body">
        <header>
            <button class="square" aria-label="Toggle navigation" aria-controls="ad-nav" @click="window.innerWidth<1024 ? drawer=!drawer : compact=!compact">@include('ads.icon',['icon'=>'menu'])</button>
            <span class="workspace-code">{{ $workspace->code }}</span>
            <strong class="truncate">{{ $workspace->name }}</strong>
            <span class="crumb">/ &nbsp; {{ $catalog ? 'Plugins' : 'Ad Manager' }}</span>
            <button class="square ml-auto" aria-label="Toggle theme" @click="localStorage.setItem('gtask_theme',document.documentElement.classList.toggle('dark')?'dark':'light')">@include('ads.icon',['icon'=>'theme'])</button>
        </header>
@else
    <div class="public-report">
@endif
        <main>
            @if($errors->any())<p role="alert" class="notice warn">{{ $errors->first() }}</p>@endif
            @if(session('saved'))<p role="status" class="notice good" x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,3500)">{{ session('saved') }}</p>@endif
            @yield('content')
        </main>
    </div>
@if(!$public)</div>@endif
</body>
</html>
