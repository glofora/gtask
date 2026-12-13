<div class="nb-scroll flex-1 overflow-y-auto p-4 sm:p-6">
    <!-- Calendar Controls -->
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <!-- Scope -->
            <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1 dark:border-slate-800 dark:bg-slate-900">
                <button
                    @click="calendarScope = 'workspace'"
                    :class="calendarScope === 'workspace' ? 'bg-indigo-600 text-white' : 'text-slate-600 dark:text-slate-300'"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                >
                    Current Workspace
                </button>
                <button
                    @click="calendarScope = 'all'"
                    :class="calendarScope === 'all' ? 'bg-indigo-600 text-white' : 'text-slate-600 dark:text-slate-300'"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                >
                    All Workspaces
                </button>
            </div>

            <!-- Mode -->
            <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1 dark:border-slate-800 dark:bg-slate-900">
                <button
                    @click="calendarMode = 'grid'"
                    :class="calendarMode === 'grid' ? 'bg-slate-900 text-white dark:bg-slate-700' : 'text-slate-600 dark:text-slate-300'"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                >
                    Month Grid
                </button>
                <button
                    @click="calendarMode = 'agenda'"
                    :class="calendarMode === 'agenda' ? 'bg-slate-900 text-white dark:bg-slate-700' : 'text-slate-600 dark:text-slate-300'"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                >
                    Agenda
                </button>
            </div>
        </div>

        <div x-show="calendarMode === 'grid'" class="flex items-center gap-2">
            <button
                @click="prevMonth()"
                class="rounded-xl border border-slate-200 bg-white p-2 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </button>
            <span class="min-w-36 text-center text-sm font-bold text-slate-900 dark:text-white" x-text="calendarMonthTitle"></span>
            <button
                @click="nextMonth()"
                class="rounded-xl border border-slate-200 bg-white p-2 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </button>
            <button
                @click="goToTodayMonth()"
                class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
            >
                Today
            </button>
        </div>
    </div>

    <!-- Calendar Grid & Side Panels -->
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <!-- Main Calendar / Agenda -->
        <div class="lg:col-span-2">
            <!-- Month Grid -->
            <div
                x-show="calendarMode === 'grid'"
                class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="grid grid-cols-7 border-b border-slate-200 bg-slate-50 text-center text-xs font-semibold text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                    <div class="py-2.5">Sun</div>
                    <div class="py-2.5">Mon</div>
                    <div class="py-2.5">Tue</div>
                    <div class="py-2.5">Wed</div>
                    <div class="py-2.5">Thu</div>
                    <div class="py-2.5">Fri</div>
                    <div class="py-2.5">Sat</div>
                </div>

                <div class="grid grid-cols-7">
                    <template x-for="cell in calendarDays" :key="cell.iso">
                        <div
                            @click="selectedDate = cell.iso"
                            :class="[
                                !cell.inMonth ? 'bg-slate-50/70 text-slate-400 dark:bg-slate-950/40 dark:text-slate-600' : 'bg-white dark:bg-slate-900',
                                selectedDate === cell.iso ? 'ring-2 ring-inset ring-indigo-500 bg-indigo-50/30 dark:bg-indigo-950/20' : ''
                            ]"
                            class="min-h-28 cursor-pointer border-r border-b border-slate-200/80 p-1.5 transition hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/40"
                        >
                            <div class="mb-1 flex items-center justify-between px-1">
                                <span
                                    :class="selectedDate === cell.iso ? 'bg-indigo-600 text-white rounded-full w-6 h-6 flex items-center justify-center' : ''"
                                    class="text-xs font-semibold"
                                    x-text="cell.day"
                                ></span>
                            </div>
                            <div class="space-y-1">
                                <template x-for="card in cell.cards" :key="card.id">
                                    <button
                                        @click.stop="openCardDetail(card)"
                                        :class="accentSoftClass(card.workspace_accent)"
                                        class="block w-full truncate rounded-md border px-1.5 py-0.5 text-left text-[11px] font-medium hover:opacity-85"
                                        x-text="`${card.workspace_code} • ${card.title}`"
                                    ></button>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Agenda View -->
            <div x-show="calendarMode === 'agenda'" class="space-y-4">
                <template x-for="group in agendaGroups" :key="group.date">
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                        <div class="mb-3 flex items-center justify-between border-b border-slate-100 pb-2 dark:border-slate-800">
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white" x-text="group.date"></h3>
                            <span class="text-xs font-medium text-slate-500" x-text="`${group.cards.length} task(s)`"></span>
                        </div>
                        <div class="space-y-2">
                            <template x-for="card in group.cards" :key="card.id">
                                <div
                                    @click="openCardDetail(card)"
                                    class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-slate-200 p-3 hover:border-indigo-300 dark:border-slate-800 dark:hover:border-indigo-700"
                                >
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-semibold text-indigo-600 dark:text-indigo-400" x-text="`${card.workspace_code} • ${card.list_name}`"></p>
                                        <p class="truncate text-sm font-semibold text-slate-900 dark:text-white" x-text="card.title"></p>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-2">
                                        <span :class="priorityBadgeClass(card.priority)" class="rounded-md border px-2 py-0.5 text-[10px] font-bold uppercase" x-text="card.priority"></span>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                <template x-if="agendaGroups.length === 0">
                    <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 dark:border-slate-800 dark:bg-slate-900">
                        No scheduled tasks found in this scope.
                    </div>
                </template>
            </div>
        </div>

        <!-- Side Inspector: Selected Date + Unscheduled Tasks -->
        <div class="space-y-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                <div class="mb-3 flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Selected Date</p>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white" x-text="selectedDate"></h3>
                    </div>
                    <button
                        x-show="permissions.create_card && activeWorkspace"
                        @click="openCreateCardModal(null, selectedDate)"
                        class="rounded-lg bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-950/60 dark:text-indigo-300"
                    >
                        + Add Task
                    </button>
                </div>

                <div class="space-y-2">
                    <template x-for="card in selectedDateCards" :key="card.id">
                        <div
                            @click="openCardDetail(card)"
                            class="cursor-pointer rounded-xl border border-slate-200 p-3 hover:border-indigo-300 dark:border-slate-800 dark:hover:border-indigo-700"
                        >
                            <div class="mb-1 flex items-center justify-between">
                                <span class="text-[11px] font-semibold text-indigo-600 dark:text-indigo-400" x-text="`${card.workspace_code} • ${card.list_name}`"></span>
                                <span :class="priorityBadgeClass(card.priority)" class="rounded border px-1.5 py-0.5 text-[10px] font-bold uppercase" x-text="card.priority"></span>
                            </div>
                            <p class="text-sm font-semibold text-slate-900 dark:text-white" x-text="card.title"></p>
                        </div>
                    </template>

                    <p x-show="selectedDateCards.length === 0" class="text-xs text-slate-500 dark:text-slate-400">
                        No tasks scheduled for this date.
                    </p>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                <p class="mb-2 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Unscheduled Tasks</p>
                <div class="space-y-2">
                    <template x-for="card in unscheduledCards" :key="card.id">
                        <div
                            @click="openCardDetail(card)"
                            class="cursor-pointer rounded-xl border border-slate-200 p-2.5 hover:border-indigo-300 dark:border-slate-800"
                        >
                            <p class="text-[11px] font-semibold text-slate-500" x-text="`${card.workspace_code} • ${card.list_name}`"></p>
                            <p class="text-xs font-semibold text-slate-900 dark:text-white" x-text="card.title"></p>
                        </div>
                    </template>
                    <p x-show="unscheduledCards.length === 0" class="text-xs text-emerald-600 dark:text-emerald-400">
                        All tasks have due dates assigned.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
