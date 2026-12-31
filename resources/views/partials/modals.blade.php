<!-- 1. Create / Edit Workspace Modal -->
<div x-show="workspaceModal.open" class="task-modal fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
    <div @click.away="workspaceModal.open = false" class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-base font-bold text-slate-900 dark:text-white" x-text="workspaceModal.mode === 'create' ? 'Create Workspace' : 'Workspace Settings'"></h3>
            <button @click="workspaceModal.open = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">✕</button>
        </div>

        <form @submit.prevent="saveWorkspace()" class="space-y-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Workspace Name *</label>
                    <input type="text" required x-model="workspaceModal.name" placeholder="e.g., UAE Vartha Digital" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                </div>
                <div>
                    <label class="mb-1 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Code</label>
                    <input type="text" maxlength="6" x-model="workspaceModal.code" placeholder="Auto" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm uppercase dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                </div>
            </div>

            <div>
                <label class="mb-1 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Description</label>
                <input type="text" x-model="workspaceModal.description" placeholder="Short project scope..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
            </div>

            <div>
                <label class="mb-1 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Theme Accent</label>
                <select x-model="workspaceModal.theme_accent" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    <template x-for="(label, key) in themeAccents" :key="key">
                        <option :value="key" x-text="label"></option>
                    </template>
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Assigned Team Members</label>
                <div class="max-h-40 space-y-1.5 overflow-y-auto rounded-xl border border-slate-200 p-3 dark:border-slate-700">
                    <template x-for="u in users" :key="u.id">
                        <label class="flex cursor-pointer items-center gap-2.5 text-sm">
                            <input type="checkbox" :value="u.id" x-model="workspaceModal.member_ids" class="rounded border-slate-300 text-indigo-600">
                            <span class="font-medium text-slate-800 dark:text-slate-100" x-text="u.name"></span>
                            <span class="text-xs text-slate-400" x-text="`(${getRoleMeta(u.role).short_label})`"></span>
                        </label>
                    </template>
                </div>
            </div>

            <div class="modal-split flex items-center justify-between pt-2">
                <div>
                    <button
                        type="button"
                        x-show="workspaceModal.mode === 'edit' && permissions.delete_workspace"
                        @click="deleteActiveWorkspace()"
                        class="rounded-xl px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/40"
                    >
                        Delete Workspace
                    </button>
                </div>
                <div class="modal-actions flex items-center gap-2">
                    <button type="button" @click="workspaceModal.open = false" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Cancel</button>
                    <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">Save Workspace</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- 2. Create / Rename List Modal -->
<div x-show="listModal.open" class="task-modal fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
    <div @click.away="listModal.open = false" class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
        <h3 class="mb-4 text-base font-bold text-slate-900 dark:text-white" x-text="listModal.mode === 'create' ? 'Add Board List' : 'Rename Board List'"></h3>
        <form @submit.prevent="saveList()" class="space-y-4">
            <div>
                <label class="mb-1 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">List Name *</label>
                <input type="text" required x-model="listModal.name" placeholder="e.g., QA Review" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
            </div>
            <div class="modal-actions flex justify-end gap-2">
                <button type="button" @click="listModal.open = false" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Cancel</button>
                <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">Save List</button>
            </div>
        </form>
    </div>
</div>

<!-- 3. Card Detail / Create Card Modal -->
<div x-show="cardModal.open" class="task-modal fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
    <div @click.away="cardModal.open = false" class="nb-scroll max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
        <div class="mb-4 flex items-start justify-between gap-3">
            <div>
                <span class="text-[11px] font-bold tracking-wider text-indigo-600 uppercase dark:text-indigo-400" x-text="cardModal.mode === 'create' ? 'New Task Card' : 'Task Card Details'"></span>
                <h3 class="mt-0.5 text-lg font-bold text-slate-900 dark:text-white" x-text="cardModal.mode === 'create' ? 'Create Card' : cardModal.title"></h3>
            </div>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    x-show="cardModal.mode === 'edit'"
                    @click="openShareModal(findCardById(cardModal.id))"
                    class="flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300"
                >
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                    </svg>
                    <span>Share</span>
                </button>
                <button @click="cardModal.open = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">✕</button>
            </div>
        </div>

        <form @submit.prevent="saveCard()" class="space-y-4">
            <div>
                <label class="mb-1 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Title *</label>
                <input
                    type="text"
                    required
                    :disabled="!permissions.edit_card"
                    x-model="cardModal.title"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm disabled:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:disabled:bg-slate-800/50"
                >
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div>
                    <label class="mb-1 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Board List</label>
                    <select :disabled="!permissions.move_card" x-model="cardModal.board_list_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        <template x-for="l in modalWorkspaceLists" :key="l.id">
                            <option :value="l.id" x-text="l.name"></option>
                        </template>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Priority</label>
                    <select :disabled="!permissions.edit_card" x-model="cardModal.priority" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        <option value="high">High</option>
                        <option value="medium">Medium</option>
                        <option value="low">Low</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Due Date</label>
                    <input type="date" :disabled="!permissions.edit_card" x-model="cardModal.due_date" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                </div>
            </div>

            <div>
                <label class="mb-1 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Labels (comma separated)</label>
                <input type="text" :disabled="!permissions.edit_card" x-model="cardModal.labelsText" placeholder="Laravel, PDF Engine, Launch" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
            </div>

            <div>
                <label class="mb-1 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Description &amp; Brief</label>
                <div x-show="permissions.edit_card" class="gtask-quill-wrap">
                    <div id="card-description-editor"></div>
                </div>
                <div
                    x-show="!permissions.edit_card"
                    class="rich-text-content rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm text-slate-700 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-200"
                    x-html="sanitizeDescription(cardModal.description) || '<p class=\'text-slate-400\'>No description provided.</p>'"
                ></div>
            </div>

            <div>
                <label class="mb-1.5 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                    Assignees
                    <span x-show="!permissions.assign_card_members" class="font-normal text-slate-400">(Admin/Manager only)</span>
                </label>
                <div class="flex flex-wrap gap-2">
                    <template x-for="m in modalWorkspaceMembers" :key="m.id">
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-2.5 py-1.5 text-xs dark:border-slate-700">
                            <input
                                type="checkbox"
                                :disabled="!permissions.assign_card_members"
                                :value="m.id"
                                x-model="cardModal.assignee_ids"
                                class="rounded border-slate-300 text-indigo-600"
                            >
                            <span class="font-semibold" x-text="`${m.name} (${m.initials})`"></span>
                        </label>
                    </template>
                </div>
            </div>

            <div class="modal-split flex items-center justify-between border-b border-slate-200 pb-4 dark:border-slate-800">
                <div>
                    <button
                        type="button"
                        x-show="cardModal.mode === 'edit' && permissions.delete_card"
                        @click="deleteCard()"
                        class="rounded-xl px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/40"
                    >
                        Delete Card
                    </button>
                </div>
                <div class="modal-actions flex items-center gap-2">
                    <button type="button" @click="cardModal.open = false" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Close</button>
                    <button
                        x-show="permissions.edit_card"
                        type="submit"
                        class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700"
                        x-text="cardModal.mode === 'create' ? 'Create Card' : 'Save Changes'"
                    ></button>
                </div>
            </div>
        </form>

        <!-- Attachments, Checklists & Comments (only in edit mode) -->
        <template x-if="cardModal.mode === 'edit'">
            <div class="mt-5 space-y-6">
                <!-- Attachments -->
                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <h4 class="text-xs font-bold tracking-wider text-slate-500 uppercase" x-text="`Attachments (${(cardModal.attachments || []).length})`"></h4>
                        <span class="text-[11px] text-slate-400">Max 25 MB · Images auto-compressed</span>
                    </div>

                    <div
                        x-show="permissions.manage_attachments"
                        @dragover.prevent
                        @drop.prevent="if ($event.dataTransfer?.files?.length) uploadAttachments(Array.from($event.dataTransfer.files))"
                        class="mb-3 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-3 text-center transition hover:border-indigo-400 dark:border-slate-700 dark:bg-slate-800/40"
                    >
                        <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-xs hover:bg-slate-100 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                            <svg class="h-4 w-4 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                            </svg>
                            <span x-text="cardModal.attachmentBusy ? cardModal.attachmentStatus : 'Attach Files or Drop Images'"></span>
                            <input
                                type="file"
                                multiple
                                :disabled="cardModal.attachmentBusy"
                                accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip"
                                @change="handleAttachmentInput($event)"
                                class="hidden"
                            >
                        </label>
                    </div>

                    <div class="space-y-2">
                        <template x-for="att in (cardModal.attachments || [])" :key="att.id">
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200/80 bg-white p-2.5 dark:border-slate-800 dark:bg-slate-800/40">
                                <div class="flex min-w-0 items-center gap-3">
                                    <template x-if="att.is_image">
                                        <a :href="att.preview_url" target="_blank" rel="noopener noreferrer" class="shrink-0">
                                            <img :src="att.preview_url" :alt="att.original_name" class="h-11 w-11 rounded-lg border border-slate-200 object-cover dark:border-slate-700">
                                        </a>
                                    </template>
                                    <template x-if="!att.is_image">
                                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-xs font-bold text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300">
                                            FILE
                                        </div>
                                    </template>
                                    <div class="min-w-0">
                                        <a :href="att.preview_url" target="_blank" rel="noopener noreferrer" class="block truncate text-xs font-semibold text-slate-800 hover:text-indigo-600 dark:text-slate-100 dark:hover:text-indigo-400" x-text="att.original_name"></a>
                                        <p class="mt-0.5 text-[11px] text-slate-400">
                                            <span x-text="formatBytes(att.size_bytes)"></span>
                                            <span x-show="compressionSavingsLabel(att)" class="ml-1 rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300" x-text="compressionSavingsLabel(att)"></span>
                                            <span x-show="att.uploader" x-text="` · ${att.uploader?.name}`"></span>
                                        </p>
                                    </div>
                                </div>

                                <div class="flex shrink-0 items-center gap-1.5">
                                    <a :href="att.download_url" class="rounded-lg border border-slate-200 px-2 py-1 text-[11px] font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                                        Download
                                    </a>
                                    <button
                                        type="button"
                                        x-show="canDeleteAttachment(att)"
                                        @click="deleteAttachment(att)"
                                        class="rounded-lg px-2 py-1 text-[11px] font-semibold text-slate-400 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40"
                                    >
                                        ✕
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Checklist -->
                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <h4 class="text-xs font-bold tracking-wider text-slate-500 uppercase">Checklist</h4>
                        <span class="text-xs font-semibold text-indigo-600 dark:text-indigo-400" x-text="`${checklistStats(cardModal).pct}%`"></span>
                    </div>
                    <div class="mb-3 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                        <div
                            class="h-full rounded-full transition-all duration-300"
                            :class="checklistStats(cardModal).pct === 100 ? 'bg-emerald-500' : 'bg-indigo-500'"
                            :style="`width: ${checklistStats(cardModal).pct}%`"
                        ></div>
                    </div>

                    <div class="space-y-2">
                        <template x-for="item in cardModal.checklist_items" :key="item.id">
                            <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-200/80 px-3 py-2 dark:border-slate-800">
                                <label class="flex flex-1 cursor-pointer items-center gap-2.5 text-sm">
                                    <input
                                        type="checkbox"
                                        :disabled="!!item.ad_client_id || !permissions.manage_checklist"
                                        :checked="item.is_completed"
                                        @change="toggleChecklistItem(item)"
                                        class="rounded border-slate-300 text-indigo-600"
                                    >
                                    <span :class="item.is_completed ? 'line-through text-slate-400' : 'text-slate-800 dark:text-slate-100'" x-text="item.title"></span>
                                </label>
                                <button
                                    x-show="!item.ad_client_id && permissions.manage_checklist"
                                    @click="deleteChecklistItem(item)"
                                    class="text-xs text-slate-400 hover:text-rose-500"
                                >
                                    ✕
                                </button>
                                <span x-show="item.ad_paused_on" :title="'Paused '+item.ad_paused_on" class="rounded bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-800">Paused</span>
                                <a x-show="activeWorkspace?.ads_enabled && item.ad_client_id && !item.ad_paused_on && permissions.manage_checklist && !item.is_completed" :href="'/workspaces/'+activeWorkspace?.id+'/ads?client='+item.ad_client_id+'#entry'" class="text-xs font-bold text-indigo-600">Add post</a>
                            </div>
                        </template>
                    </div>

                    <form x-show="permissions.manage_checklist" @submit.prevent="addChecklistItem()" class="mt-2.5 flex gap-2">
                        <input
                            type="text"
                            x-model="cardModal.newChecklistTitle"
                            placeholder="Add a checklist item..."
                            class="flex-1 rounded-xl border border-slate-200 px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        >
                        <button type="submit" class="rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white dark:bg-slate-700">Add</button>
                    </form>
                </div>

                <!-- Discussion & Activity -->
                <div>
                    <div class="mb-2.5 flex items-center justify-between gap-2">
                        <h4 class="text-xs font-bold tracking-wider text-slate-500 uppercase" x-text="`Discussion & Activity (${cardModal.comments_count ?? cardModal.comments.length})`"></h4>
                        <span x-show="cardModal.comments.length > 5 && !cardModal.showAllComments" class="text-[11px] text-slate-400">
                            Showing top 5
                        </span>
                    </div>

                    <form x-show="permissions.post_comment" @submit.prevent="postComment()" class="mb-4 flex gap-2">
                        <input
                            type="text"
                            x-model="cardModal.newCommentBody"
                            placeholder="Write a comment or @mention..."
                            class="flex-1 rounded-xl border border-slate-200 px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        >
                        <button type="submit" class="rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-indigo-700">Post</button>
                    </form>

                    <div class="space-y-3">
                        <template x-for="comment in visibleCardComments" :key="comment.id">
                            <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3 dark:border-slate-800 dark:bg-slate-800/40">
                                <div class="mb-1 flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span
                                            :class="accentBgClass(comment.author?.avatar_color)"
                                            class="flex h-6 w-6 items-center justify-center rounded-full text-[10px] font-bold"
                                            x-text="comment.author?.initials"
                                        ></span>
                                        <span class="text-xs font-bold text-slate-900 dark:text-white" x-text="comment.author?.name"></span>
                                        <span :class="roleBadgeClass(comment.author?.role)" class="rounded px-1.5 py-0.5 text-[10px] font-semibold" x-text="getRoleMeta(comment.author?.role).short_label"></span>
                                    </div>
                                    <div class="flex items-center gap-2.5">
                                        <span class="text-[11px] text-slate-400" x-text="comment.created_at_human"></span>
                                        <button
                                            type="button"
                                            x-show="permissions.post_comment"
                                            @click="startReply(comment)"
                                            class="text-[11px] font-semibold text-indigo-600 hover:underline dark:text-indigo-400"
                                        >
                                            Reply
                                        </button>
                                        <button
                                            type="button"
                                            x-show="canDeleteComment(comment)"
                                            @click="deleteComment(comment)"
                                            class="text-[11px] text-slate-400 hover:text-rose-500"
                                        >
                                            Delete
                                        </button>
                                    </div>
                                </div>
                                <p class="text-xs leading-relaxed text-slate-700 dark:text-slate-200" x-text="comment.body"></p>

                                <!-- Nested Replies -->
                                <div x-show="comment.replies && comment.replies.length > 0" class="mt-2.5 ml-3 space-y-2 border-l-2 border-indigo-200 pl-3 dark:border-indigo-800/70">
                                    <template x-for="reply in comment.replies" :key="reply.id">
                                        <div class="rounded-lg bg-white/80 p-2.5 dark:bg-slate-900/60">
                                            <div class="mb-1 flex items-center justify-between gap-2">
                                                <div class="flex items-center gap-1.5">
                                                    <span
                                                        :class="accentBgClass(reply.author?.avatar_color)"
                                                        class="flex h-5 w-5 items-center justify-center rounded-full text-[9px] font-bold"
                                                        x-text="reply.author?.initials"
                                                    ></span>
                                                    <span class="text-[11px] font-bold text-slate-900 dark:text-white" x-text="reply.author?.name"></span>
                                                    <span :class="roleBadgeClass(reply.author?.role)" class="rounded px-1 py-0.5 text-[9px] font-semibold" x-text="getRoleMeta(reply.author?.role).short_label"></span>
                                                </div>
                                                <div class="flex items-center gap-2">
                                                    <span class="text-[10px] text-slate-400" x-text="reply.created_at_human"></span>
                                                    <button
                                                        type="button"
                                                        x-show="canDeleteComment(reply)"
                                                        @click="deleteComment(reply)"
                                                        class="text-[10px] text-slate-400 hover:text-rose-500"
                                                    >
                                                        Delete
                                                    </button>
                                                </div>
                                            </div>
                                            <p class="text-xs leading-relaxed text-slate-700 dark:text-slate-200" x-text="reply.body"></p>
                                        </div>
                                    </template>
                                </div>

                                <!-- Inline Reply Form -->
                                <form
                                    x-show="permissions.post_comment && cardModal.replyingToCommentId === comment.id"
                                    @submit.prevent="submitReply(comment)"
                                    class="mt-2.5 ml-3 flex gap-2 border-l-2 border-indigo-300 pl-3 dark:border-indigo-700"
                                >
                                    <input
                                        type="text"
                                        x-model="cardModal.replyDraft"
                                        :placeholder="`Reply to ${comment.author?.name || 'comment'}...`"
                                        class="flex-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                    >
                                    <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">Reply</button>
                                    <button type="button" @click="cancelReply()" class="rounded-lg px-2 py-1.5 text-xs text-slate-500 hover:bg-slate-200/70 dark:text-slate-400">Cancel</button>
                                </form>
                            </div>
                        </template>

                        <div x-show="cardModal.comments.length > 5" class="pt-1 text-center">
                            <button
                                type="button"
                                @click="cardModal.showAllComments = !cardModal.showAllComments"
                                class="rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-indigo-600 hover:bg-indigo-50 dark:border-slate-700 dark:bg-slate-800 dark:text-indigo-400 dark:hover:bg-slate-700"
                                x-text="cardModal.showAllComments ? 'Show top 5 discussions' : `View all discussions (${cardModal.comments.length})`"
                            ></button>
                        </div>

                        <p x-show="cardModal.comments.length === 0" class="text-xs text-slate-400">
                            No comments or activity yet. Start the discussion above.
                        </p>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>

<!-- 4. Invite Team Member Modal -->
<div x-show="inviteModal.open" class="task-modal fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
    <div @click.away="inviteModal.open = false" class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
        <h3 class="mb-1 text-base font-bold text-slate-900 dark:text-white">Invite Team Member</h3>
        <p class="mb-4 text-xs text-slate-500 dark:text-slate-400">Send an invitation email with a secure accept link (Google Sign-In or set password).</p>
        <form @submit.prevent="submitInvite()" class="space-y-3.5">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-[11px] font-bold text-slate-500 uppercase">Full Name *</label>
                    <input type="text" required x-model="inviteModal.name" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                </div>
                <div>
                    <label class="mb-1 block text-[11px] font-bold text-slate-500 uppercase">Email *</label>
                    <input type="email" required x-model="inviteModal.email" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                </div>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-[11px] font-bold text-slate-500 uppercase">Role *</label>
                    <select x-model="inviteModal.role" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        <option value="admin" x-show="activeUser?.role === 'admin'">Super Admin</option>
                        <option value="manager">Manager</option>
                        <option value="member">Member</option>
                        <option value="viewer">Viewer (Client)</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-[11px] font-bold text-slate-500 uppercase">Title / Department</label>
                    <input type="text" x-model="inviteModal.job_title" placeholder="e.g., Content Producer" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                </div>
            </div>
            <div>
                <label class="mb-1.5 block text-[11px] font-bold text-slate-500 uppercase">Assign Workspaces</label>
                <div class="flex flex-wrap gap-2">
                    <template x-for="ws in workspaces" :key="ws.id">
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-2.5 py-1.5 text-xs dark:border-slate-700">
                            <input type="checkbox" :value="ws.id" x-model="inviteModal.workspace_ids" class="rounded border-slate-300 text-indigo-600">
                            <span x-text="`${ws.code} — ${ws.name}`"></span>
                        </label>
                    </template>
                </div>
            </div>
            <div class="modal-actions flex justify-end gap-2 pt-2">
                <button type="button" @click="inviteModal.open = false" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Cancel</button>
                <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">Send Invite</button>
            </div>
        </form>
    </div>
</div>

<!-- 5. Edit Member Workspaces Modal -->
<div x-show="memberWorkspacesModal.open" class="task-modal fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
    <div @click.away="memberWorkspacesModal.open = false" class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
        <h3 class="mb-1 text-base font-bold text-slate-900 dark:text-white">Workspace Access</h3>
        <p class="mb-4 text-xs text-slate-500" x-text="`Select workspaces accessible by ${memberWorkspacesModal.userName}`"></p>
        <form @submit.prevent="saveMemberWorkspaces()" class="space-y-4">
            <div class="space-y-2">
                <template x-for="ws in workspaces" :key="ws.id">
                    <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-slate-200 p-2.5 text-sm dark:border-slate-700">
                        <input type="checkbox" :value="ws.id" x-model="memberWorkspacesModal.workspace_ids" class="rounded border-slate-300 text-indigo-600">
                        <span :class="accentBgClass(ws.theme_accent)" class="rounded px-1.5 py-0.5 text-[10px] font-bold" x-text="ws.code"></span>
                        <span class="font-medium text-slate-800 dark:text-slate-100" x-text="ws.name"></span>
                    </label>
                </template>
            </div>
            <div class="modal-actions flex justify-end gap-2">
                <button type="button" @click="memberWorkspacesModal.open = false" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Cancel</button>
                <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">Save Access</button>
            </div>
        </form>
    </div>
</div>

<!-- 6. Import JSON Backup Modal -->
<div x-show="importModal.open" class="task-modal fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
    <div @click.away="importModal.open = false" class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
        <h3 class="mb-2 text-base font-bold text-slate-900 dark:text-white">Import gTask Backup</h3>
        <p class="mb-4 text-xs text-slate-500">Upload or paste a previously exported <code>gtask-backup-*.json</code> file.</p>
        <form @submit.prevent="submitImport()" class="space-y-4">
            <input type="file" accept=".json,application/json" @change="handleImportFile($event)" class="block w-full text-xs text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-indigo-700">
            <textarea rows="6" x-model="importModal.jsonText" placeholder='{"users": [...], "workspaces": [...]}' class="w-full rounded-xl border border-slate-200 p-3 font-mono text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-white"></textarea>
            <div class="modal-actions flex justify-end gap-2">
                <button type="button" @click="importModal.open = false" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Cancel</button>
                <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">Import Backup</button>
            </div>
        </form>
    </div>
</div>

<!-- 7. Share Task for WhatsApp Discussion Modal -->
<div x-show="shareModal.open" class="task-modal fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
    <div @click.away="shareModal.open = false" class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
        <div class="mb-3 flex items-start justify-between gap-3">
            <div>
                <span class="text-[11px] font-bold tracking-wider text-emerald-600 uppercase dark:text-emerald-400">WhatsApp Discussion Share</span>
                <h3 class="mt-0.5 text-base font-bold text-slate-900 dark:text-white" x-text="shareModal.cardTitle"></h3>
            </div>
            <button @click="shareModal.open = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">✕</button>
        </div>

        <p class="mb-2 text-xs text-slate-500 dark:text-slate-400">
            Review or add a discussion note below, then share directly to WhatsApp or copy the formatted brief.
        </p>

        <textarea
            rows="11"
            x-model="shareModal.shareText"
            @input="updateShareWhatsappUrl()"
            class="nb-scroll w-full rounded-xl border border-slate-200 bg-slate-50 p-3 font-mono text-xs leading-relaxed text-slate-800 focus:border-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
        ></textarea>

        <div class="mt-3 flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-800 dark:bg-slate-800/50">
            <span class="truncate text-[11px] text-slate-500 dark:text-slate-400" x-text="shareModal.directUrl"></span>
            <button
                type="button"
                @click="copyToClipboard(shareModal.directUrl, 'Direct task link copied!')"
                class="shrink-0 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
            >
                Copy Link
            </button>
        </div>

        <div class="modal-actions mt-4 flex flex-wrap items-center justify-end gap-2">
            <button
                type="button"
                @click="shareModal.open = false"
                class="rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
            >
                Close
            </button>
            <button
                type="button"
                @click="copyToClipboard(shareModal.shareText, 'Formatted WhatsApp message copied!')"
                class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
            >
                Copy Formatted Text
            </button>
            <a
                :href="shareModal.whatsappUrl"
                target="_blank"
                rel="noopener noreferrer"
                class="flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-emerald-700"
            >
                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.766.469 3.484 1.344 5l-1.406 5.156 5.281-1.375c1.469.797 3.109 1.219 4.75 1.219 5.516 0 9.969-4.453 9.969-9.969S17.547 2 12.031 2zm5.813 14.125c-.25.703-1.438 1.344-2 1.422-.516.078-1.172.109-1.891-.125-.438-.141-1-.328-1.719-.641-3.016-1.297-4.984-4.344-5.141-4.547-.141-.203-1.219-1.625-1.219-3.094s.766-2.188 1.047-2.484c.266-.297.594-.375.797-.375h.578c.188 0 .438-.078.688.516.25.609.859 2.094.938 2.25.078.156.125.344.016.547-.094.203-.141.328-.297.5-.156.172-.313.391-.453.516-.156.156-.313.328-.141.641.188.313.813 1.344 1.75 2.172 1.203 1.078 2.219 1.406 2.531 1.563.313.156.5.125.688-.078.188-.219.797-.938 1.016-1.25.219-.313.422-.266.719-.156.297.109 1.875.891 2.203 1.047.313.156.531.234.609.375.078.141.078.797-.172 1.5z"/>
                </svg>
                <span>Share on WhatsApp</span>
            </a>
        </div>
    </div>
</div>

<!-- 8. Upload Limit Reached Modal (only shown when an upload exceeds daily quota) -->
<div x-show="uploadLimitModal.open" class="task-modal fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
    <div @click.away="closeUploadLimitModal()" class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
        <div class="mb-3 flex items-start justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z" />
                    </svg>
                </div>
                <div>
                    <span class="text-[11px] font-bold tracking-wider text-amber-600 uppercase dark:text-amber-400">Daily Storage Limit</span>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Upload Limit Reached</h3>
                </div>
            </div>
            <button type="button" @click="closeUploadLimitModal()" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">✕</button>
        </div>

        <p class="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
            You have reached your daily file upload limit (<strong x-text="`${formatBytes(uploadLimitModal.usedBytes)} / ${uploadLimitModal.limitMb} MB`"></strong> used today).
            Send a request below to ask the administrator to extend your daily upload limit.
        </p>

        <template x-if="uploadLimitModal.sent">
            <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3.5 text-xs font-medium text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                Your limit extension request has been emailed to the administrator.
            </div>
        </template>

        <template x-if="!uploadLimitModal.sent">
            <form @submit.prevent="submitUploadLimitRequest()" class="mt-4 space-y-3">
                <div>
                    <label class="mb-1 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Requested Daily Limit</label>
                    <select x-model.number="uploadLimitModal.requestedLimitMb" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        <option :value="uploadLimitModal.limitMb + 100" x-text="`${uploadLimitModal.limitMb + 100} MB / day (+100 MB)`"></option>
                        <option :value="uploadLimitModal.limitMb + 250" x-text="`${uploadLimitModal.limitMb + 250} MB / day (+250 MB)`"></option>
                        <option :value="uploadLimitModal.limitMb + 500" x-text="`${uploadLimitModal.limitMb + 500} MB / day (+500 MB)`"></option>
                        <option :value="uploadLimitModal.limitMb + 1024" x-text="`${uploadLimitModal.limitMb + 1024} MB / day (+1 GB)`"></option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Note (Optional)</label>
                    <textarea
                        rows="3"
                        maxlength="500"
                        x-model="uploadLimitModal.reason"
                        placeholder="Briefly describe why you need additional upload space today..."
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-800 focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                    ></textarea>
                </div>

                <div x-show="uploadLimitModal.error" class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300" x-text="uploadLimitModal.error"></div>

                <div class="modal-actions flex items-center justify-end gap-2 pt-1">
                    <button
                        type="button"
                        @click="closeUploadLimitModal()"
                        class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        Close
                    </button>
                    <button
                        type="submit"
                        x-show="uploadLimitModal.canRequestExtension"
                        :disabled="uploadLimitModal.busy"
                        class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-indigo-700 disabled:opacity-60"
                        x-text="uploadLimitModal.busy ? 'Sending...' : 'Send Limit Extension Request'"
                    ></button>
                </div>
            </form>
        </template>

        <div x-show="uploadLimitModal.sent" class="modal-actions mt-4 flex justify-end">
            <button
                type="button"
                @click="closeUploadLimitModal()"
                class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 dark:bg-slate-700 dark:hover:bg-slate-600"
            >
                Close
            </button>
        </div>

        <div class="mt-4 border-t border-slate-200 pt-3 dark:border-slate-800">
            @include('partials.support-links')
        </div>
    </div>
</div>
