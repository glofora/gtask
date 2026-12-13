<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Verify OTP — gTask</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-full items-center justify-center bg-slate-100 p-4 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    <div
        x-data="{ cooldown: {{ $cooldownRemaining }}, init() { if (this.cooldown > 0) { const t = setInterval(() => { this.cooldown--; if (this.cooldown <= 0) clearInterval(t); }, 1000); } } }"
        class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-7 shadow-xl dark:border-slate-800 dark:bg-slate-900"
    >
        <!-- Brand -->
        <div class="mb-6 flex items-center gap-3">
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
            </div>
            <div>
                <h1 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">gTask</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">Email OTP Security Verification</p>
            </div>
        </div>

        <h2 class="text-xl font-bold text-slate-900 dark:text-white">
            {{ $purpose === 'register' ? 'Verify your email to finish sign up' : 'Enter your verification code' }}
        </h2>
        <p class="mt-1.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
            We sent a 6-digit verification code to <strong class="text-slate-800 dark:text-slate-200">{{ $maskedEmail }}</strong>.
            The code expires in {{ $expiresInMinutes }} minutes.
        </p>

        @if (session('status'))
            <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-300">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-300">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('otp.verify') }}" class="mt-5 space-y-4">
            @csrf

            <div>
                <label for="code" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">6-Digit OTP Code</label>
                <input
                    id="code"
                    type="text"
                    name="code"
                    inputmode="numeric"
                    pattern="[0-9]{6}"
                    maxlength="6"
                    required
                    autofocus
                    autocomplete="one-time-code"
                    placeholder="000000"
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-center font-mono text-2xl font-bold tracking-[0.5em] text-slate-900 focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                >
            </div>

            <button
                type="submit"
                class="w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-700"
            >
                Verify &amp; Continue
            </button>
        </form>

        <div class="mt-5 flex items-center justify-between border-t border-slate-200 pt-4 text-xs dark:border-slate-800">
            <form method="POST" action="{{ route('otp.resend') }}">
                @csrf
                <button
                    type="submit"
                    :disabled="cooldown > 0"
                    :class="cooldown > 0 ? 'cursor-not-allowed text-slate-400' : 'font-semibold text-indigo-600 hover:underline dark:text-indigo-400'"
                >
                    <span x-show="cooldown <= 0">Resend OTP code</span>
                    <span x-show="cooldown > 0" x-text="`Resend in ${cooldown}s`"></span>
                </button>
            </form>

            <a href="{{ route('login') }}" class="font-medium text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white">
                Back to Sign In
            </a>
        </div>
    </div>
</body>
</html>
