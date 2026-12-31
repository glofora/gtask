<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    @include('partials.pwa')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>gTask — Multi-Workspace Kanban &amp; RBAC Task Suite</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-100 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    <div
        x-data="gtaskApp(@js($bootstrap))"
        x-cloak
        class="task-shell flex h-screen overflow-hidden"
    >
        <!-- Mobile sidebar backdrop -->
        <div
            x-show="sidebarOpen"
            @click="sidebarOpen = false"
            class="fixed inset-0 z-30 bg-slate-900/50 backdrop-blur-xs lg:hidden"
        ></div>

        <!-- Sidebar -->
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-40 flex w-72 shrink-0 flex-col border-r border-slate-200 bg-white transition-transform duration-200 dark:border-slate-800 dark:bg-slate-900 lg:static"
        >
            <!-- Brand -->
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-4 dark:border-slate-800">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2" />
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-1">
                            <h1 class="text-base font-bold tracking-tight text-slate-900 dark:text-white">gTask</h1>
                            <a
                                href="https://github.com/glofora/gtask"
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="View gTask source on GitHub (opens in a new tab)"
                                title="View source on GitHub"
                                class="rounded-md p-1 text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white"
                            >
                                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 16 16" fill="currentColor">
                                    <path d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82a7.65 7.65 0 0 1 2-.27c.68 0 1.36.09 2 .27 1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.013 8.013 0 0 0 16 8c0-4.42-3.58-8-8-8Z"/>
                                </svg>
                            </a>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Workspace &amp; RBAC OS</p>
                    </div>
                </div>
                <button @click="sidebarOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 lg:hidden">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Navigation & Workspaces -->
            <div class="nb-scroll flex-1 space-y-6 overflow-y-auto px-3 py-4">
                <!-- Workspace Views -->
                <div>
                    <p class="mb-2 px-2 text-[11px] font-semibold tracking-wider text-slate-400 uppercase dark:text-slate-500">
                        Workspace Views
                    </p>
                    <nav class="space-y-1">
                        <button
                            @click="activeView = 'board'; sidebarOpen = false"
                            :class="activeView === 'board'
                                ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300'
                                : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800/70'"
                            class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h10M4 18h6" />
                            </svg>
                            <span>Kanban Board</span>
                        </button>

                        <button
                            @click="activeView = 'calendar'; sidebarOpen = false"
                            :class="activeView === 'calendar'
                                ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300'
                                : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800/70'"
                            class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <span>Schedule &amp; Calendar</span>
                        </button>
                        <a x-cloak x-show="activeWorkspace" :href="'/workspaces/'+activeWorkspace?.id+'/plugins'" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">
                            <svg aria-hidden="true" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linejoin="round" d="M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M17.5 14v7M14 17.5h7"/></svg>
                            Plugins
                        </a>
                        <a x-cloak x-show="activeWorkspace?.ads_enabled" :href="'/workspaces/'+activeWorkspace?.id+'/ads'" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M3 9h5l12-5v16L8 15H3zM6 15l2 6h4l-2-5"/></svg>
                            Ad Manager
                        </a>

                        <button
                            @click="activeView = 'rbac'; sidebarOpen = false"
                            :class="activeView === 'rbac'
                                ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300'
                                : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800/70'"
                            class="flex w-full items-center justify-between rounded-xl px-3 py-2 text-sm font-medium transition"
                        >
                            <span class="flex items-center gap-3">
                                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                                <span>Team &amp; Admin Roles</span>
                            </span>
                            <span class="rounded-md bg-indigo-100 px-1.5 py-0.5 text-[10px] font-bold text-indigo-700 dark:bg-indigo-900/70 dark:text-indigo-300">RBAC</span>
                        </button>

                        <button
                            x-show="isPlatformOperator"
                            @click="activeView = 'governance'; sidebarOpen = false"
                            :class="activeView === 'governance'
                                ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300'
                                : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800/70'"
                            class="flex w-full items-center justify-between rounded-xl px-3 py-2 text-sm font-medium transition"
                        >
                            <span class="flex items-center gap-3">
                                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                                </svg>
                                <span>Limits &amp; Approvals</span>
                            </span>
                            <span
                                x-show="(governance?.total_pending_count ?? 0) > 0"
                                class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800 dark:bg-amber-950/70 dark:text-amber-300"
                                x-text="governance?.total_pending_count"
                            ></span>
                        </button>
                    </nav>
                </div>

                <!-- Workspaces -->
                <div>
                    <div class="mb-2 flex items-center justify-between px-2">
                        <p class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase dark:text-slate-500">
                            Workspaces
                        </p>
                        <button
                            x-show="permissions.create_workspace"
                            @click="openCreateWorkspaceModal()"
                            title="Create New Workspace"
                            class="rounded-md p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-800 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                            </svg>
                        </button>
                    </div>

                    <div class="space-y-1">
                        <template x-for="ws in workspaces" :key="ws.id">
                            <button
                                @click="selectWorkspace(ws.id); if (activeView === 'rbac') activeView = 'board'"
                                :class="activeWorkspace && activeWorkspace.id === ws.id
                                    ? 'bg-slate-100 text-slate-900 dark:bg-slate-800 dark:text-white'
                                    : 'text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800/50'"
                                class="flex w-full items-center justify-between gap-2.5 rounded-xl px-2.5 py-2 text-left text-sm transition"
                            >
                                <span class="flex min-w-0 items-center gap-2.5">
                                    <span
                                        :class="accentBgClass(ws.theme_accent)"
                                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-xs font-bold shadow-xs"
                                        x-text="ws.code"
                                    ></span>
                                    <span class="truncate font-medium" x-text="ws.name"></span>
                                </span>
                                <span
                                    class="shrink-0 rounded-full bg-slate-200/80 px-2 py-0.5 text-xs font-semibold text-slate-600 dark:bg-slate-700 dark:text-slate-300"
                                    x-text="ws.cards.length"
                                ></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Sidebar Footer: Support, Active RBAC Role + Backup Controls -->
            <div class="space-y-2.5 border-t border-slate-200 p-3 dark:border-slate-800">
                <template x-if="canSwitchSession">
                    <div class="phone-session">
                        <label>Preview as
                            <select :value="activeUser?.id" @change="switchActiveUser($event.target.value)" class="w-full rounded-lg border border-amber-300 p-2 dark:bg-slate-900">
                                <template x-for="u in users.filter(x => x.is_active)" :key="u.id">
                                    <option :value="u.id" :selected="u.id === activeUser?.id" x-text="u.name"></option>
                                </template>
                            </select>
                        </label>
                    </div>
                </template>
                <button type="button" data-install hidden class="w-full rounded-xl bg-indigo-600 p-3 text-sm font-semibold text-white">Install gTask</button>
                @include('partials.support-links')

                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-700/80 dark:bg-slate-800/60">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex min-w-0 items-center gap-2">
                            <template x-if="activeUser?.avatar_url">
                                <img :src="activeUser.avatar_url" :alt="activeUser.name" class="h-6 w-6 shrink-0 rounded-full object-cover">
                            </template>
                            <span class="truncate text-sm font-semibold text-slate-900 dark:text-white" x-text="activeUser?.name"></span>
                        </div>
                        <span
                            :class="roleBadgeClass(activeUser?.role)"
                            class="shrink-0 rounded-md px-2 py-0.5 text-[11px] font-semibold"
                            x-text="getRoleMeta(activeUser?.role).short_label"
                        ></span>
                    </div>
                    <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400" x-text="getRoleMeta(activeUser?.role).sidebar_summary"></p>

                    <form method="POST" action="{{ route('logout') }}" class="mt-2.5 border-t border-slate-200 pt-2 dark:border-slate-700/70">
                        @csrf
                        <button type="submit" class="flex w-full items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                            <span>Sign Out</span>
                        </button>
                    </form>
                </div>

                <div class="flex items-center gap-1.5">
                    <button
                        @click="exportBackup()"
                        class="flex flex-1 items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span>Export</span>
                    </button>

                    <button
                        x-show="permissions.import_data"
                        @click="openImportModal()"
                        class="flex flex-1 items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                        </svg>
                        <span>Import</span>
                    </button>

                    <button
                        x-show="permissions.reset_demo"
                        @click="resetDemoData()"
                        title="Reset Demo Data"
                        class="flex items-center justify-center rounded-lg border border-slate-200 bg-white p-1.5 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                    </button>
                </div>
            </div>
        </aside>

        <!-- Main Area -->
        <div class="flex min-w-0 flex-1 flex-col overflow-hidden">
            <!-- Top Bar -->
            <header class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3 dark:border-slate-800 dark:bg-slate-900 sm:px-6">
                <div class="flex min-w-0 items-center gap-3">
                    <button
                        @click="sidebarOpen = true"
                        aria-label="Open workspace menu"
                        class="rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800 lg:hidden"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <template x-if="activeWorkspace && activeView !== 'rbac' && activeView !== 'governance'">
                        <div class="flex min-w-0 items-center gap-3">
                            <div
                                :class="accentBgClass(activeWorkspace.theme_accent)"
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm font-bold shadow-xs"
                                x-text="activeWorkspace.code"
                            ></div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <h2 class="truncate text-base font-bold text-slate-900 dark:text-white sm:text-lg" x-text="activeWorkspace.name"></h2>
                                    <button
                                        x-show="permissions.edit_workspace"
                                        @click="openEditWorkspaceModal()"
                                        title="Workspace Settings"
                                        class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                                    >
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                    </button>
                                </div>
                                <p class="truncate text-xs text-slate-500 dark:text-slate-400" x-text="activeWorkspace.description || 'Workspace task board'"></p>
                            </div>
                        </div>
                    </template>

                    <template x-if="activeView === 'rbac'">
                        <div>
                            <h2 class="text-base font-bold text-slate-900 dark:text-white sm:text-lg">Team &amp; Admin Roles (RBAC)</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Role-based access permissions and workspace memberships</p>
                        </div>
                    </template>

                    <template x-if="activeView === 'governance'">
                        <div>
                            <h2 class="text-base font-bold text-slate-900 dark:text-white sm:text-lg">Limits, Invitations &amp; Approvals</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Manage account approvals, upload limit requests, and client storage quotas</p>
                        </div>
                    </template>
                </div>

                <!-- Right Session Switcher, Theme Toggle, Add Card -->
                <div class="session-tools flex items-center gap-2.5">
                    <!-- Active Session Switcher (Admin / Demo Mode) -->
                    <button x-show="isImpersonating" @click="exitPreview()" class="phone-session rounded-lg bg-amber-100 px-2 text-xs font-semibold text-amber-900">Exit preview</button>
                    <template x-if="canSwitchSession">
                        <div class="flex items-center gap-2 rounded-xl border border-amber-300 bg-amber-50/70 px-2.5 py-1.5 dark:border-amber-700/70 dark:bg-amber-950/30">
                            <template x-if="activeUser?.avatar_url">
                                <img :src="activeUser.avatar_url" :alt="activeUser.name" class="h-6 w-6 shrink-0 rounded-full object-cover">
                            </template>
                            <template x-if="!activeUser?.avatar_url">
                                <span
                                    :class="accentBgClass(activeUser?.avatar_color)"
                                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-bold"
                                    x-text="activeUser?.initials"
                                ></span>
                            </template>
                            <select
                                aria-label="Active Session Switcher (RBAC)"
                                :value="activeUser?.id"
                                @change="switchActiveUser($event.target.value)"
                                class="bg-transparent text-xs font-semibold text-slate-800 focus:outline-none dark:text-slate-100"
                            >
                                <template x-for="u in users.filter(x => x.is_active)" :key="u.id">
                                    <option
                                        :value="u.id"
                                        class="bg-white text-slate-900 dark:bg-slate-900 dark:text-slate-100"
                                        x-text="`${u.name} (${getRoleMeta(u.role).short_label})`"
                                    ></option>
                                </template>
                            </select>
                            <button
                                x-show="isImpersonating"
                                @click="exitPreview()"
                                class="rounded-md bg-amber-200/80 px-1.5 py-0.5 text-[10px] font-bold text-amber-900 hover:bg-amber-300 dark:bg-amber-800 dark:text-amber-100"
                            >
                                Exit
                            </button>
                        </div>
                    </template>

                    <!-- Signed-in user pill (when session switcher is hidden for non-admins) -->
                    <template x-if="!canSwitchSession">
                        <div class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 dark:border-slate-700 dark:bg-slate-800">
                            <template x-if="activeUser?.avatar_url">
                                <img :src="activeUser.avatar_url" :alt="activeUser.name" class="h-6 w-6 shrink-0 rounded-full object-cover">
                            </template>
                            <template x-if="!activeUser?.avatar_url">
                                <span
                                    :class="accentBgClass(activeUser?.avatar_color)"
                                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-bold"
                                    x-text="activeUser?.initials"
                                ></span>
                            </template>
                            <span class="text-xs font-semibold text-slate-800 dark:text-slate-100" x-text="activeUser?.name"></span>
                            <span :class="roleBadgeClass(activeUser?.role)" class="rounded px-1.5 py-0.5 text-[10px] font-semibold" x-text="getRoleMeta(activeUser?.role).short_label"></span>
                        </div>
                    </template>

                    <!-- Theme Toggle -->
                    <button
                        @click="toggleTheme()"
                        title="Toggle Dark/Light Theme"
                        class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700"
                    >
                        <svg x-show="!darkMode" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                        </svg>
                        <svg x-show="darkMode" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                    </button>

                    <!-- Add Card CTA -->
                    <button
                        x-show="permissions.create_card && activeView !== 'rbac' && activeView !== 'governance' && activeWorkspace"
                        @click="openCreateCardModal()"
                        class="flex items-center gap-1.5 rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-indigo-700"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Add Card</span>
                    </button>
                </div>
            </header>

            <!-- Active View Body -->
            <main class="flex min-h-0 flex-1 flex-col overflow-hidden">
                <template x-if="activeView === 'board'">
                    @include('partials.board-view')
                </template>
                <template x-if="activeView === 'calendar'">
                    @include('partials.calendar-view')
                </template>
                <template x-if="activeView === 'rbac'">
                    @include('partials.rbac-view')
                </template>
                <template x-if="activeView === 'governance'">
                    @include('partials.governance-view')
                </template>
            </main>
            @include('partials.mobile-nav')
        </div>

        <!-- Toast notification -->
        <div
            x-show="toast.show"
            x-transition
            class="fixed right-5 bottom-20 z-50 flex items-center gap-2.5 rounded-xl px-4 py-3 text-sm font-medium text-white shadow-lg"
            :class="toast.type === 'error' ? 'bg-rose-600' : 'bg-slate-900 dark:bg-indigo-600'"
        >
            <span x-text="toast.message"></span>
        </div>

        @include('partials.modals')
    </div>
</body>
</html>
