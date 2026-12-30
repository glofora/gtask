<dialog id="client-editor" aria-labelledby="client-heading">
    <form method="post" enctype="multipart/form-data" action="{{ route('ads.client',$workspace) }}">
        @csrf
        <input type="hidden" name="editor_id">
        <div class="section-head">
            <h2 id="client-heading">Add client</h2>
            <button type="button" class="square" aria-label="Close" onclick="this.closest('dialog').close()">@include('ads.icon',['icon'=>'close'])</button>
        </div>
        <div class="form-body">
            @if($errors->any())<p class="notice warn" role="alert">{{ $errors->first() }}</p>@endif
            <div class="fields">
                <label>Client name<input name="name" required maxlength="100" autofocus></label>
                <label>Contact name / phone<input name="contact" maxlength="150"></label>
                <label>Plan<input name="plan" required maxlength="100"></label>
                <label>Monthly counting<select name="mode" onchange="showTargets(this.form)"><option>Combined</option><option>Separate</option></select></label>
                <label>Start<input type="date" name="starts" required value="{{ $today->toDateString() }}"></label>
                <label>End date (optional)<input type="date" name="ends"><small>Leave blank to renew monthly until paused.</small></label>
            </div>
            <h3>Monthly targets</h3>
            <div class="fields">
            @foreach(['Combined',...$channels] as $key)
                <label data-mode="{{ $key==='Combined'?'Combined':'Separate' }}">{{ $key }} / month<input data-target="{{ $key }}" type="number" min="0" max="1000" name="targets[{{ $key }}]" value="0"></label>
            @endforeach
            </div>
            <p id="counting-hint"></p>
            <label class="mt-4">Add creatives<input type="file" name="images[]" accept="image/png,image/jpeg,image/webp" multiple></label>
            <small>Up to 8 images per upload, 4 MB each.</small>
        </div>
        <footer><button type="button" class="secondary" onclick="this.closest('dialog').close()">Cancel</button><button class="primary">Save client</button></footer>
    </form>
</dialog>
<script>
function showTargets(form) {
    const mode = form.elements.mode.value;
    form.querySelectorAll('[data-mode]').forEach(label => {
        label.hidden = label.dataset.mode !== mode;
        label.querySelector('input').disabled = label.hidden;
    });
    document.getElementById('counting-hint').textContent = mode === 'Combined'
        ? 'Each story counts once, even when posted on multiple channels.'
        : 'Each channel counts separately. Leave unused channels at zero.';
}
function openClient(client = {}) {
    const dialog = document.getElementById('client-editor');
    const form = dialog.querySelector('form');
    form.reset();
    const id = Number(client.id || client.editor_id) || 0;
    form.action = @js(route('ads.client',$workspace)) + (id ? '/' + id : '');
    form.elements.editor_id.value = id || '';
    document.getElementById('client-heading').textContent = id ? 'Edit client' : 'Add client';
    for (const key of ['name','contact','plan','starts','ends']) {
        if (client[key] != null) form.elements.namedItem(key).value = client[key];
    }
    form.elements.mode.value = client.mode || (client.targets && !('Combined' in client.targets) ? 'Separate' : 'Combined');
    form.querySelectorAll('[data-target]').forEach(input => input.value = client.targets?.[input.dataset.target] ?? 0);
    showTargets(form);
    dialog.showModal();
}
@if($errors->any() && old('mode'))
    openClient(@js(collect(old())->only(['editor_id','name','contact','plan','starts','ends','mode','targets'])->all()));
@elseif(request()->boolean('new'))
    openClient();
@endif
</script>
