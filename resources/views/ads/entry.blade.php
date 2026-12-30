@if($write && $clients->contains('active',true))
<dialog id="entry" aria-labelledby="post-title" x-data
    @close="const form=$el.querySelector('form'); form.reset(); form.elements.client.dispatchEvent(new Event('change'))"
    @if(request()->filled('client') || old('origin')) x-init="$el.showModal()" @endif>
<form method="post" enctype="multipart/form-data" action="{{ route('ads.post',$workspace) }}">
    @csrf
    <input type="hidden" name="origin" value="{{ $page }}">
    <div class="section-head"><h2 id="post-title">Record post</h2>
        <button type="button" class="square" aria-label="Close" @click="$el.closest('dialog').close()">@include('ads.icon',['icon'=>'close'])</button>
    </div>
    <div class="form-body">
        @if($errors->any())<p class="notice warn" role="alert">{{ $errors->first() }}</p>@endif
        <div class="fields">
<label>Client<select name="client" required onchange="this.form.querySelectorAll('[data-client]').forEach(el=>{el.hidden=el.dataset.client!==this.value;el.disabled=el.hidden})">
@php($selected=old('client',request('client',($rows ?? collect())->first()['client']->id??$clients->firstWhere('active',true)->id)))
@foreach($clients->where('active',true) as $c)<option value="{{ $c->id }}" @selected($selected==$c->id)>{{ $c->name }}</option>@endforeach
</select></label>
<label>News headline (optional)<input name="title" maxlength="180" value="{{ old('title') }}"></label>
<label>Published (IST)<input name="published_at" type="datetime-local" required value="{{ old('published_at',$today->format('Y-m-d\TH:i')) }}"></label></div>
@foreach($clients->where('active',true) as $c)
@if($c->creatives)
<fieldset data-client="{{ $c->id }}" @if($selected!=$c->id) hidden disabled @endif><legend>Ad creative</legend>
@foreach($c->creatives as $i=>$file)
<label><input type="radio" name="creative" value="{{ $i }}"><img alt="Creative {{ $i+1 }}" src="{{ URL::temporarySignedRoute('ads.image',now()->addHour(),[$c,basename($file),'revision'=>$c->revision]) }}"></label>
@endforeach</fieldset>@endif
@endforeach
<div class="fields">@foreach($channels as $channel)<label>{{ $channel }} link<input type="url" placeholder="https://" name="links[{{ $channel }}]" value="{{ old('links.'.$channel) }}"></label>@endforeach</div>
<div class="row"><label>News poster or screenshot (4 MB)<input type="file" name="poster" accept="image/png,image/jpeg,image/webp"></label>
<label><input type="checkbox" name="whatsapp" @checked(old("whatsapp")) value="1"> WhatsApp screenshot proof</label></div>

    </div>
    <footer><button type="button" class="secondary" @click="$el.closest('dialog').close()">Cancel</button><button class="primary">Save post</button></footer>
</form>
</dialog>
@endif
