@extends('ads.layout')
@section('content')
<div class="heading">
    <div><h1>Settings</h1><p>Choose when and where daily ad tasks appear.</p></div>
</div>
<form method="post" action="{{ route('ads.settings',$workspace) }}" class="max-w-4xl">
    @csrf
    <section>
        <div class="heading">
            <h2>Workspace plugin</h2>
            <input type="hidden" name="enabled" value="0">
            <label><input type="checkbox" name="enabled" value="1" @checked(old('enabled',$enabled || request()->boolean('setup')))> Enable Ad Manager</label>
        </div>
        <p>Turning off Ad Manager stops new tasks and revokes shared report links.</p>
    </section>
    <section>
        <h2>Daily schedule</h2>
        <div class="fields">
            <label>Daily task time (IST)<input name="time" type="time" required value="{{ old('time',$s['time']??'00:00') }}"></label>
            <label>Board list
                <select name="list"><option value="">First list</option>
                    @foreach($workspace->lists as $list)
                        <option value="{{ $list->id }}" @selected(old('list',$s['list']??null)==$list->id)>{{ $list->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Assignee
                <select name="staff"><option value="">Unassigned</option>
                    @foreach($workspace->members as $member)
                        <option value="{{ $member->id }}" @selected(old('staff',$s['staff']??null)==$member->id)>{{ $member->name }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <fieldset>
            <legend class="mb-3">Working days</legend>
            <div class="actions">
                @foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $day)
                    <label class="secondary"><input type="checkbox" name="days[]" value="{{ $loop->iteration }}" @checked(in_array($loop->iteration,old('days',$s['days']??range(1,7))))>{{ $day }}</label>
                @endforeach
            </div>
        </fieldset>
    </section>
    <button class="primary">Save settings</button>
</form>
@endsection
