<div class="flex min-h-0 flex-1 flex-col overflow-hidden">
    <!-- Board Filter Toolbar -->
    <div x-data="{filtersOpen:false}" :class="{'filters-open':filtersOpen}" class="board-tools flex shrink-0 flex-wrap items-center justify-between gap-3 border-b border-slate-200/80 bg-slate-50/70 px-4 py-2.5 dark:border-slate-800 dark:bg-slate-900/50 sm:px-6">
        <div class="flex flex-1 flex-wrap items-center gap-2.5">
            <!-- Search -->
            <div class="relative min-w-56 flex-1 sm:max-w-xs">
                <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input
                    type="text"
                    x-model="searchQuery"
                    placeholder="Filter cards, tags, @users..."
                    class="w-full rounded-xl border border-slate-200 bg-white py-1.5 pr-3 pl-9 text-xs text-slate-800 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                >
            </div>

            <!-- Priority Filter -->
            <button type="button" class="phone-filter rounded-xl border border-slate-200 bg-white dark:bg-slate-800 dark:border-slate-700"
                aria-label="Toggle filters" :aria-expanded="filtersOpen" @click="filtersOpen=!filtersOpen"
                :class="filtersOpen || priorityFilter!=='all' || memberFilterId!==null ? 'text-indigo-600 dark:text-indigo-300' : 'text-slate-500'">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M3 6h18M6 12h12M9 18h6"/></svg>
            </button>
            <select
                aria-label="Filter by priority"
                x-model="priorityFilter"
                class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
            >
                <option value="all">All Priorities</option>
                <option value="high">High Priority</option>
                <option value="medium">Medium Priority</option>
                <option value="low">Low Priority</option>
            </select>

            <!-- Member Avatar Filters -->
            <div class="flex items-center -space-x-1.5 pl-1">
                <template x-for="member in activeWorkspaceMembers" :key="member.id">
                    <button
                        @click="toggleMemberFilter(member.id)"
                        :title="`Filter by ${member.name}`"
                        :class="[
                            accentBgClass(member.avatar_color),
                            memberFilterId === member.id ? 'ring-2 ring-indigo-500 ring-offset-2 dark:ring-offset-slate-900 z-10 scale-105' : 'ring-2 ring-white dark:ring-slate-900 opacity-85 hover:opacity-100'
                        ]"
                        class="flex h-7 w-7 items-center justify-center rounded-full text-[11px] font-bold transition"
                        x-text="member.initials"
                    ></button>
                </template>
                <button
                    x-show="memberFilterId !== null"
                    @click="memberFilterId = null"
                    class="ml-3 rounded-lg px-2 py-1 text-[11px] font-medium text-indigo-600 hover:bg-indigo-50 dark:text-indigo-400 dark:hover:bg-indigo-950/50"
                >
                    Clear filter
                </button>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <!-- Board / List Mode Toggle -->
            <div class="inline-flex rounded-xl border border-slate-200 bg-white p-0.5 dark:border-slate-700 dark:bg-slate-800">
                <button
                    type="button"
                    @click="setBoardMode('kanban')"
                    :class="boardMode === 'kanban' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white'"
                    class="flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold transition"
                >
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7" />
                    </svg>
                    <span>Board</span>
                </button>
                <button
                    type="button"
                    @click="setBoardMode('list')"
                    :class="boardMode === 'list' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white'"
                    class="flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold transition"
                >
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <span>List</span>
                </button>
            </div>

            <button
                x-show="permissions.manage_lists && activeWorkspace"
                @click="openCreateListModal()"
                class="flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
            >
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                <span>Add List</span>
            </button>
        </div>
    </div>

    <!-- Kanban Columns Mode -->
    <div x-show="boardMode === 'kanban'" class="task-columns nb-scroll flex-1 overflow-x-auto overflow-y-hidden p-4 sm:p-6">
        <template x-if="activeWorkspace">
            <div class="flex h-full items-start gap-4">
                <template x-for="list in activeWorkspace.lists" :key="list.id">
                    <div
                        @dragover.prevent="onDragOverList(list.id)"
                        @dragleave="if (dragOverListId === list.id) dragOverListId = null"
                        @drop.prevent="onDropOnList(list.id)"
                        :class="dragOverListId === list.id ? 'ring-2 ring-indigo-500 bg-indigo-50/50 dark:bg-indigo-950/30' : 'bg-slate-200/70 dark:bg-slate-900/90'"
                        class="flex max-h-full w-80 shrink-0 flex-col rounded-2xl border border-slate-200/80 p-3 transition dark:border-slate-800"
                    >
                        <!-- Column Header -->
                        <div class="mb-3 flex items-center justify-between gap-2 px-1">
                            <div class="flex min-w-0 items-center gap-2">
                                <h3 class="truncate text-sm font-bold text-slate-800 dark:text-slate-100" x-text="list.name"></h3>
                                <span
                                    class="rounded-full bg-white/90 px-2 py-0.5 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                                    x-text="cardsForList(list.id).length"
                                ></span>
                            </div>

                            <div class="flex items-center gap-1">
                                <button
                                    x-show="permissions.create_card"
                                    @click="openCreateCardModal(list.id)"
                                    title="Add Card to List"
                                    class="rounded-lg p-1 text-slate-500 hover:bg-white hover:text-slate-800 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white"
                                >
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                    </svg>
                                </button>
                                <button
                                    x-show="permissions.manage_lists"
                                    @click="openRenameListModal(list)"
                                    title="Rename List"
                                    class="rounded-lg p-1 text-slate-500 hover:bg-white hover:text-slate-800 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white"
                                >
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                    </svg>
                                </button>
                                <button
                                    x-show="permissions.manage_lists"
                                    @click="deleteList(list)"
                                    title="Delete List"
                                    class="rounded-lg p-1 text-slate-400 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40 dark:hover:text-rose-400"
                                >
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Cards -->
                        <div class="nb-scroll flex-1 space-y-2.5 overflow-y-auto pr-0.5">
                            <template x-for="card in cardsForList(list.id)" :key="card.id">
                                <article
                                    :draggable="permissions.move_card"
                                    @dragstart="onDragStart(card)"
                                    @dragend="onDragEnd()"
                                    @click="openCardDetail(card)"
                                    class="group cursor-pointer rounded-xl border border-slate-200 bg-white p-3.5 shadow-xs transition hover:border-indigo-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-800/90 dark:hover:border-indigo-700"
                                >
                                    <!-- Top Row: Priority & Quick Move -->
                                    <div class="mb-2 flex items-center justify-between gap-2">
                                        <span
                                            :class="priorityBadgeClass(card.priority)"
                                            class="rounded-md border px-2 py-0.5 text-[10px] font-bold uppercase"
                                            x-text="card.priority"
                                        ></span>

                                        <div @click.stop class="flex items-center gap-1">
                                            <button
                                                type="button"
                                                @click="openShareModal(card)"
                                                title="Share to WhatsApp for discussion"
                                                class="rounded-lg border border-slate-200 bg-slate-50 p-1 text-emerald-600 hover:border-emerald-300 hover:bg-emerald-50 dark:border-slate-700 dark:bg-slate-900 dark:text-emerald-400 dark:hover:bg-emerald-950/40"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                                                </svg>
                                            </button>

                                            <select
                                                x-show="permissions.move_card"
                                                :value="card.board_list_id"
                                                @change="moveCard(card.id, $event.target.value)"
                                                aria-label="Move card to list"
                                                class="max-w-28 rounded-lg border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-[11px] font-medium text-slate-600 hover:border-slate-300 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300"
                                            >
                                                <template x-for="targetList in activeWorkspace.lists" :key="targetList.id">
                                                    <option :value="targetList.id" x-text="`→ ${targetList.name}`"></option>
                                                </template>
                                            </select>
                                        </div>
                                    </div>

                                    <!-- Title -->
                                    <h4 class="text-sm font-semibold leading-snug text-slate-900 group-hover:text-indigo-600 dark:text-white dark:group-hover:text-indigo-400" x-text="card.title"></h4>

                                    <!-- Labels -->
                                    <div x-show="card.labels && card.labels.length > 0" class="mt-2.5 flex flex-wrap gap-1.5">
                                        <template x-for="label in card.labels" :key="label">
                                            <span
                                                class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600 dark:bg-slate-700/80 dark:text-slate-300"
                                                x-text="label"
                                            ></span>
                                        </template>
                                    </div>

                                    <!-- Checklist Progress Bar -->
                                    <template x-if="checklistStats(card).total > 0">
                                        <div class="mt-3">
                                            <div class="mb-1 flex items-center justify-between text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                                <span>Checklist</span>
                                                <span x-text="`${checklistStats(card).done}/${checklistStats(card).total}`"></span>
                                            </div>
                                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-700">
                                                <div
                                                    class="h-full rounded-full transition-all duration-300"
                                                    :class="checklistStats(card).pct === 100 ? 'bg-emerald-500' : 'bg-indigo-500'"
                                                    :style="`width: ${checklistStats(card).pct}%`"
                                                ></div>
                                            </div>
                                        </div>
                                    </template>

                                    <!-- Card Footer -->
                                    <div class="mt-3 flex items-center justify-between gap-2 border-t border-slate-100 pt-2.5 dark:border-slate-700/70">
                                        <div class="flex items-center gap-2.5 text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                            <span
                                                x-show="card.due_date"
                                                :class="isDueTodayOrPast(card.due_date) ? 'text-rose-600 dark:text-rose-400 font-semibold' : ''"
                                                class="flex items-center gap-1"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                </svg>
                                                <span x-text="formatDueDate(card.due_date)"></span>
                                            </span>

                                            <span x-show="card.attachments && card.attachments.length > 0" class="flex items-center gap-1">
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                                </svg>
                                                <span x-text="card.attachments.length"></span>
                                            </span>

                                            <span class="flex items-center gap-1">
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                                                </svg>
                                                <span x-text="card.comments_count ?? card.comments.length"></span>
                                            </span>
                                        </div>

                                        <div class="flex -space-x-1.5">
                                            <template x-for="uid in card.assignee_ids" :key="uid">
                                                <span
                                                    :title="getUser(uid)?.name"
                                                    :class="accentBgClass(getUser(uid)?.avatar_color)"
                                                    class="flex h-6 w-6 items-center justify-center rounded-full text-[10px] font-bold ring-2 ring-white dark:ring-slate-800"
                                                    x-text="getUser(uid)?.initials"
                                                ></span>
                                            </template>
                                        </div>
                                    </div>
                                </article>
                            </template>
                        </div>

                        <!-- Column Footer Add Card -->
                        <button
                            x-show="permissions.create_card"
                            @click="openCreateCardModal(list.id)"
                            class="mt-2.5 flex w-full items-center gap-1.5 rounded-xl px-2.5 py-2 text-xs font-medium text-slate-600 hover:bg-white/80 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>Add a card</span>
                        </button>
                    </div>
                </template>
            </div>
        </template>

        <template x-if="!activeWorkspace">
            <div class="flex h-full items-center justify-center text-sm text-slate-500">
                No workspaces assigned to this user yet.
            </div>
        </template>
    </div>

    <!-- Grouped List Mode -->
    <div x-show="boardMode === 'list'" class="nb-scroll flex-1 space-y-5 overflow-y-auto p-4 sm:p-6">
        <template x-if="activeWorkspace">
            <div class="space-y-4">
                <template x-for="list in activeWorkspace.lists" :key="list.id">
                    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
                        <!-- List Section Header -->
                        <div class="flex items-center justify-between gap-3 border-b border-slate-200 bg-slate-50/80 px-4 py-3 dark:border-slate-800 dark:bg-slate-800/50">
                            <div class="flex items-center gap-2.5">
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white" x-text="list.name"></h3>
                                <span
                                    class="rounded-full bg-slate-200/80 px-2 py-0.5 text-xs font-semibold text-slate-700 dark:bg-slate-700 dark:text-slate-200"
                                    x-text="cardsForList(list.id).length"
                                ></span>
                            </div>

                            <div class="flex items-center gap-1.5">
                                <button
                                    x-show="permissions.create_card"
                                    @click="openCreateCardModal(list.id)"
                                    class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                                >
                                    + Add Card
                                </button>
                                <button
                                    x-show="permissions.manage_lists"
                                    @click="openRenameListModal(list)"
                                    title="Rename List"
                                    class="rounded-lg p-1.5 text-slate-400 hover:bg-white hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-white"
                                >
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                    </svg>
                                </button>
                                <button
                                    x-show="permissions.manage_lists"
                                    @click="deleteList(list)"
                                    title="Delete List"
                                    class="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40"
                                >
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- List Table -->
                        <div x-show="cardsForList(list.id).length === 0" class="px-4 py-4 text-xs text-slate-400">
                            No tasks in this list matching current filters.
                        </div>

                        <div x-show="cardsForList(list.id).length > 0" class="overflow-x-auto">
                            <table class="task-list w-full text-left text-sm">
                                <thead class="border-b border-slate-100 text-[11px] font-semibold tracking-wider text-slate-400 uppercase dark:border-slate-800">
                                    <tr>
                                        <th class="px-4 py-2.5">Task</th>
                                        <th class="px-4 py-2.5">Status</th>
                                        <th class="px-4 py-2.5">Priority</th>
                                        <th class="px-4 py-2.5">Due Date</th>
                                        <th class="px-4 py-2.5">Checklist</th>
                                        <th class="px-4 py-2.5">Assignees</th>
                                        <th class="px-4 py-2.5 text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                                    <template x-for="card in cardsForList(list.id)" :key="card.id">
                                        <tr @click="openCardDetail(card)" class="cursor-pointer transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                            <td class="px-4 py-3">
                                                <div class="min-w-48">
                                                    <p class="font-semibold text-slate-900 dark:text-white" x-text="card.title"></p>
                                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                                        <template x-for="label in (card.labels || [])" :key="label">
                                                            <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300" x-text="label"></span>
                                                        </template>
                                                        <span x-show="card.attachments && card.attachments.length > 0" class="text-[11px] text-slate-400" x-text="`📎 ${card.attachments.length}`"></span>
                                                        <span x-show="(card.comments_count ?? card.comments.length) > 0" class="text-[11px] text-slate-400" x-text="`💬 ${card.comments_count ?? card.comments.length}`"></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <select
                                                    @click.stop
                                                    x-show="permissions.move_card"
                                                    aria-label="Move task to list"
                                                    :value="card.board_list_id"
                                                    @change="moveCard(card.id, $event.target.value)"
                                                    class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-xs font-medium text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                                                >
                                                    <template x-for="targetList in activeWorkspace.lists" :key="targetList.id">
                                                        <option :value="targetList.id" x-text="targetList.name"></option>
                                                    </template>
                                                </select>
                                                <span x-show="!permissions.move_card" class="text-xs text-slate-500" x-text="list.name"></span>
                                            </td>
                                            <td class="px-4 py-3">
                                                <span :class="priorityBadgeClass(card.priority)" class="rounded-md border px-2 py-0.5 text-[10px] font-bold uppercase" x-text="card.priority"></span>
                                            </td>
                                            <td class="px-4 py-3 text-xs">
                                                <span
                                                    x-show="card.due_date"
                                                    :class="isDueTodayOrPast(card.due_date) ? 'font-semibold text-rose-600 dark:text-rose-400' : 'text-slate-600 dark:text-slate-300'"
                                                    x-text="formatDueDate(card.due_date)"
                                                ></span>
                                                <span x-show="!card.due_date" class="text-slate-400">—</span>
                                            </td>
                                            <td class="px-4 py-3">
                                                <template x-if="checklistStats(card).total > 0">
                                                    <div class="flex items-center gap-2">
                                                        <div class="h-1.5 w-16 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                                            <div
                                                                class="h-full rounded-full"
                                                                :class="checklistStats(card).pct === 100 ? 'bg-emerald-500' : 'bg-indigo-500'"
                                                                :style="`width: ${checklistStats(card).pct}%`"
                                                            ></div>
                                                        </div>
                                                        <span class="text-[11px] font-medium text-slate-500" x-text="`${checklistStats(card).done}/${checklistStats(card).total}`"></span>
                                                    </div>
                                                </template>
                                                <span x-show="checklistStats(card).total === 0" class="text-xs text-slate-400">—</span>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="flex -space-x-1.5">
                                                    <template x-for="uid in card.assignee_ids" :key="uid">
                                                        <span
                                                            :title="getUser(uid)?.name"
                                                            :class="accentBgClass(getUser(uid)?.avatar_color)"
                                                            class="flex h-6 w-6 items-center justify-center rounded-full text-[10px] font-bold ring-2 ring-white dark:ring-slate-900"
                                                            x-text="getUser(uid)?.initials"
                                                        ></span>
                                                    </template>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-right">
                                                <button
                                                    type="button"
                                                    @click.stop="openShareModal(card)"
                                                    title="Share to WhatsApp"
                                                    class="rounded-lg border border-slate-200 px-2 py-1 text-[11px] font-semibold text-emerald-600 hover:bg-emerald-50 dark:border-slate-700 dark:text-emerald-400 dark:hover:bg-emerald-950/40"
                                                >
                                                    Share
                                                </button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </template>
            </div>
        </template>

        <template x-if="!activeWorkspace">
            <div class="flex h-full items-center justify-center text-sm text-slate-500">
                No workspaces assigned to this user yet.
            </div>
        </template>
    </div>
</div>
