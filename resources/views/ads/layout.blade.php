<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Ad Manager · gTask</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f5f7fb;color:#172440;font:15px/1.55 system-ui,sans-serif}
main,header div{width:min(1120px,94%);margin:auto}header{background:#192744;color:white}header div,.row{display:flex;align-items:center;gap:16px;flex-wrap:wrap}header div{padding:18px 0}header a{color:white}main{padding:22px 0 70px}
h1,h2,p{margin:0 0 10px}h2,summary{font-size:18px;font-weight:700}summary{cursor:pointer}
section,details,.metric{padding:20px;background:white;border:1px solid #dee5ef;border-radius:15px;margin:16px 0;overflow:auto}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(205px,100%),1fr));gap:14px;margin:14px 0}
.metric{margin:0;color:#516282}.metric b{display:block;color:#20345a;font-size:28px}
a{color:#443ac4;font-weight:600;text-decoration:none}a:hover{text-decoration:underline}
label,small,th{color:#576581;font-size:13px;font-weight:600}
input:not([type=checkbox]),select{display:block;width:100%;border:1px solid #c9d3e3;border-radius:8px;padding:10px;background:white;color:#172440;font:inherit;margin-top:4px}
button,.btn{border:0;border-radius:9px;padding:10px 16px;background:#4940cb;color:white;font:600 14px system-ui;cursor:pointer}
table{width:100%;border-collapse:collapse;text-align:left}td,th{padding:12px 9px;border-bottom:1px solid #edf0f6}th{background:#f7f9fc}
.good,.warn{background:#def7ec;color:#13634b;padding:5px 10px;border-radius:7px}.warn{background:#fff0d9;color:#924410}
img{width:95px;max-height:95px;object-fit:contain}progress{accent-color:#159476;max-width:120px}
@media print{.tools,header,button{display:none}body{background:white}section{overflow:visible;padding:0;border:0}tr{break-inside:avoid}}
</style></head>
<body><header><div><strong>gTask &nbsp; / &nbsp; Ad Manager</strong>
@if(isset($workspace)) <span>{{ $workspace->name }}</span><a style="margin-left:auto" href="{{ route('home') }}">← Board</a> @endif
</div></header><main>
@if($errors->any())<p class="warn">{{ $errors->first() }}</p>@endif
@if(session('saved'))<p class="good">{{ session('saved') }}</p>@endif
@yield('content')</main></body></html>
