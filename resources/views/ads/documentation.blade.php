@extends('ads.layout')
@section('content')
<div id="guide" class="max-w-3xl leading-relaxed">
    <div class="heading">
        <div><h1>Documentation</h1><p>Ad Manager guide for {{ $workspace->name }}</p></div>
        <a class="btn secondary" href="{{ route('ads.index',$workspace) }}">Open overview</a>
    </div>
    <section>
        <h2>Getting started</h2>
        <p class="mt-2">Set the schedule once, add each client’s plan, then record published news from the daily board card. All scheduling and publication times use Indian Standard Time (IST).</p>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <a class="link" href="#setup">01 · Workspace setup</a>
            <a class="link" href="#plans">02 · Plans and channels</a>
            <a class="link" href="#targets">03 · Daily targets</a>
            <a class="link" href="#record">04 · Record a post</a>
            <a class="link" href="#pause">05 · Pause and renewal</a>
            <a class="link" href="#reports">06 · Reports and sharing</a>
            <a class="link" href="#help">07 · Troubleshooting</a>
        </div>
    </section>
    <section id="setup" class="space-y-3">
        <h2>01 · Workspace setup</h2>
        <p>Use the switch at the top right of the Ad Manager card in Plugins to enable it immediately. First use defaults to midnight IST every day. Turning it back on restores the saved schedule.</p>
        <p>Admins and managers can open Plugins → Set up Ad Manager. Check Enable Ad Manager, select the task time, board list and assignee, then choose the working days. Clear Sun if your team takes Sundays off. Save settings to show Ad Manager in this workspace.</p>
        <p>Leave the list or assignee blank to use the first board list or create an unassigned task. To change these choices later, open Settings.</p>
        <p>Disabling the plugin hides its menu, stops new daily tasks and invalidates shared report links. Existing cards and recorded posts remain. Re-enable it from Plugins.</p>
    </section>
    <section id="plans" class="space-y-3">
        <h2>02 · Plans and channels</h2>
        <p>In <a class="link" href="{{ route('ads.clients',$workspace) }}">Clients</a>, choose Add client. Enter the client name, plan name and start date. Add an end date for a fixed campaign or leave it blank for an ongoing plan. You can attach up to eight JPG, PNG or WebP creatives, each up to 4 MB.</p>
        <p><strong>Combined</strong> counts one recorded story once. A single entry with Instagram and Facebook links earns one credit toward a combined goal of 40.</p>
        <p><strong>Separate</strong> tracks Instagram, Facebook, WhatsApp and X independently. For a goal of 40 on Instagram and 40 on Facebook, recording both links together earns one credit on each. For Instagram only, enter 40 there and leave the other targets empty.</p>
    </section>
    <section id="targets" class="space-y-3">
        <h2>03 · Daily targets</h2>
        <p>Each client’s monthly goal is distributed over eligible working days. A client starting mid-month still receives the full goal over the remaining days. Adding a client leaves other clients’ targets unchanged.</p>
        <p>At or after the scheduled time, the scheduler checks for work and creates one Daily Ad Posting card per workspace for that date when ads are due. Each checklist line represents one required placement. Use Pending only in Overview to focus on unfinished work.</p>
        <p><strong>Example</strong> · With four ads due over two working days, the first target is two. If you publish only one, the final working day has three due. The first card keeps its original completion history.</p>
        <p>With more days left, a shortfall is spread over those days. Posts recorded on days off also count toward the monthly goal.</p>
    </section>
    <section id="record" class="space-y-3">
        <h2>04 · Record a post</h2>
        <ol class="list-decimal space-y-2 pl-5">
            <li>Publish the news with the client’s ad on the social channels first. Ad Manager records the result.</li>
            <li>Select Add post beside a pending checklist item, or use Record post in Overview. Confirm the client and actual publication time. The headline is optional.</li>
            <li>Choose the creative if needed. Paste the publication links for the same story in one entry. For WhatsApp without a URL, attach a screenshot and tick the WhatsApp option.</li>
            <li>Save the entry. Check the client and channel in <a class="link" href="{{ route('ads.posts',$workspace) }}">Post history</a>. Today’s matching checklist items update automatically.</li>
        </ol>
        <p>Use a unique publication URL within the workspace. The timestamp must be within the plan and cannot be in the future. Ask a manager for checklist permissions if the recording controls are missing.</p>
    </section>
    <section id="pause" class="space-y-3">
        <h2>05 · Pause and renewal</h2>
        <p>In Clients, pause a plan to stop new assignments. Pending items are marked paused. Completed items and post history stay available. Resume recalculates the outstanding monthly goal over the working days left from the resume date.</p>
        <p>On the first day of a new month, an active ongoing plan starts a fresh goal. Unfinished credits stay in the previous month’s report and do not increase the next goal. A plan ending December 31 has no January tasks unless extended.</p>
    </section>
    <section id="reports" class="space-y-3">
        <h2>06 · Reports and sharing</h2>
        <p>Open <a class="link" href="{{ route('ads.reports',$workspace) }}">Reports</a> and select a client. Set From and To to the same date for a daily report, select seven dates for a week, or select a calendar month. The post list follows the chosen range. Monthly totals use the calendar month containing the To date.</p>
        <p>Use Print / Save PDF for a printable copy or Export CSV for a spreadsheet. Managers can share a signed report link valid for seven days. Anyone with the link can read it. Revoke access if it was sent to the wrong person.</p>
    </section>
    <section id="help" class="space-y-3">
        <h2>07 · Troubleshooting</h2>
        <p><strong>No daily card?</strong> Check the workspace, IST task time, working days, client dates and remaining goal. Look in the configured board list. If everything matches, ask the administrator to check the latest ads:daily run in the hosting scheduler.</p>
        <p><strong>Unexpected progress?</strong> Check the client, date, channel and counting mode in Post history. Compare the number of stories with the number of channel credits before recording another entry.</p>
        <a class="link" href="#guide">Back to top ↑</a>
    </section>
</div>
@endsection
