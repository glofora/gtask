<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Waiting for Approval — gTask</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-full items-center justify-center bg-slate-100 p-4 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-7 shadow-xl dark:border-slate-800 dark:bg-slate-900">
        <div class="mb-6 flex items-center gap-3">
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-500 text-white shadow-sm">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <h1 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">gTask</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">Workspace &amp; Storage Governance</p>
            </div>
        </div>

        <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-300">
            Waiting for Approval
        </span>

        <h2 class="mt-4 text-xl font-bold text-slate-900 dark:text-white">
            Your admin account is pending approval
        </h2>

        <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
            Hi <strong class="text-slate-900 dark:text-white">{{ $user->name }}</strong>, your registration as the primary administrator (<span class="font-medium">{{ $user->email }}</span>) has been received.
            An approval request has been sent to the server administrator. Once approved, click below to enter your dashboard.
        </p>

        <div class="mt-6 flex flex-col gap-2.5 sm:flex-row">
            <a
                href="{{ route('home') }}"
                class="flex flex-1 items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-700"
            >
                Check Approval Status
            </a>

            <form method="POST" action="{{ route('logout') }}" class="flex-1">
                @csrf
                <button
                    type="submit"
                    class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                >
                    Sign Out
                </button>
            </form>
        </div>

        <div class="mt-5">
            @include('partials.support-links')
        </div>
    </div>

    @include('partials.whatsapp-fab')
</body>
</html>
