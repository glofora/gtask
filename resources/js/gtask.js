import Quill from 'quill';
import DOMPurify from 'dompurify';

function sanitizeDescription(html) {
    return DOMPurify.sanitize(html, {
        ALLOWED_TAGS: [
            'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'h1', 'h2', 'h3', 'h4',
            'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'a', 'span', 'div',
        ],
        ALLOWED_ATTR: ['href', 'rel', 'data-list', 'data-language', 'class'],
        ALLOW_DATA_ATTR: false,
        ALLOW_ARIA_ATTR: false,
    });
}

let quillEditor = null;
let isSyncingQuill = false;

export function gtaskApp(initialState) {
    return {
        sanitizeDescription,
        // Core backend-synced state
        authUser: initialState.auth_user,
        activeUser: initialState.active_user,
        isImpersonating: Boolean(initialState.is_impersonating),
        canSwitchSession: Boolean(initialState.can_switch_session),
        isPlatformOperator: Boolean(initialState.is_platform_operator),
        demoMode: Boolean(initialState.demo_mode),
        permissions: initialState.permissions,
        roles: initialState.roles,
        themeAccents: initialState.theme_accents,
        users: initialState.users || [],
        invitations: initialState.invitations || [],
        workspaces: initialState.workspaces || [],
        governance: initialState.governance || null,
        clientLimitDrafts: {},
        limitRequestDrafts: {},

        // Navigation & UI state
        activeView: 'board', // 'board' | 'calendar' | 'rbac'
        boardMode: 'kanban', // 'kanban' | 'list'
        activeWorkspaceId: initialState.workspaces?.[0]?.id ?? null,
        sidebarOpen: false,
        darkMode: false,

        // Filters
        searchQuery: '',
        priorityFilter: 'all',
        memberFilterId: null,

        // Calendar state
        calendarScope: 'workspace', // 'workspace' | 'all'
        calendarMode: window.matchMedia('(max-width: 767px)').matches ? 'agenda' : 'grid',
        calendarYear: 2026,
        calendarMonth: 11, // 0-indexed: 11 = December 2026
        selectedDate: '2026-12-13',

        // Drag and drop state
        draggedCardId: null,
        dragOverListId: null,

        // Modals & forms
        workspaceModal: {
            open: false,
            mode: 'create', // 'create' | 'edit'
            id: null,
            name: '',
            code: '',
            description: '',
            theme_accent: 'emerald',
            member_ids: [],
        },

        listModal: {
            open: false,
            mode: 'create', // 'create' | 'edit'
            id: null,
            name: '',
        },

        cardModal: {
            open: false,
            mode: 'create', // 'create' | 'edit'
            id: null,
            workspace_id: null,
            board_list_id: null,
            title: '',
            description: '',
            priority: 'medium',
            due_date: '',
            labelsText: '',
            assignee_ids: [],
            checklist_items: [],
            comments: [],
            newChecklistTitle: '',
            newCommentBody: '',
        },

        inviteModal: {
            open: false,
            name: '',
            email: '',
            handle: '',
            initials: '',
            job_title: '',
            role: 'member',
            avatar_color: 'sky',
            workspace_ids: [],
        },

        memberWorkspacesModal: {
            open: false,
            userId: null,
            userName: '',
            workspace_ids: [],
        },

        importModal: {
            open: false,
            jsonText: '',
        },

        shareModal: {
            open: false,
            cardTitle: '',
            shareText: '',
            directUrl: '',
            whatsappUrl: '',
        },

        uploadLimitModal: {
            open: false,
            usedBytes: 0,
            limitBytes: 100 * 1024 * 1024,
            limitMb: 100,
            requestedLimitMb: 200,
            reason: '',
            canRequestExtension: true,
            busy: false,
            sent: false,
            error: '',
        },

        toast: {
            show: false,
            type: 'success', // 'success' | 'error'
            message: '',
            timer: null,
        },

        busy: false,

        init() {
            const savedTheme = localStorage.getItem('gtask_theme');
            if (savedTheme === 'dark') {
                this.darkMode = true;
                document.documentElement.classList.add('dark');
            }

            const savedWorkspace = localStorage.getItem('gtask_workspace_id');
            if (savedWorkspace) {
                const parsed = Number(savedWorkspace);
                if (this.workspaces.some((w) => w.id === parsed)) {
                    this.activeWorkspaceId = parsed;
                }
            }

            const savedBoardMode = localStorage.getItem('gtask_board_mode');
            if (savedBoardMode === 'kanban' || savedBoardMode === 'list') {
                this.boardMode = savedBoardMode;
            }

            this.syncDefaultCalendarDate();
            this.syncGovernanceDrafts();

            const params = new URLSearchParams(window.location.search);
            const targetCardId = Number(params.get('card'));
            const targetWorkspaceId = Number(params.get('workspace'));
            if (targetWorkspaceId && this.workspaces.some((w) => w.id === targetWorkspaceId)) {
                this.selectWorkspace(targetWorkspaceId);
            }
            if (targetCardId) {
                const found = this.findCardById(targetCardId);
                if (found) {
                    this.selectWorkspace(found.workspace_id);
                    this.activeView = 'board';
                    this.openCardDetail(found);
                }
            }
        },

        syncDefaultCalendarDate() {
            const today = new Date();
            // If seeded 2026-12 tasks exist and today isn't set, keep 2026-12-13 or current month
            const allCards = this.allCardsAcrossWorkspaces;
            if (allCards.length > 0) {
                const firstDated = allCards.find((c) => c.due_date);
                if (firstDated) {
                    const [y, m] = firstDated.due_date.split('-').map(Number);
                    this.calendarYear = y;
                    this.calendarMonth = m - 1;
                    this.selectedDate = firstDated.due_date;
                    return;
                }
            }
            this.calendarYear = today.getFullYear();
            this.calendarMonth = today.getMonth();
            this.selectedDate = this.formatIsoDate(today);
        },

        toggleTheme() {
            this.darkMode = !this.darkMode;
            document.documentElement.classList.toggle('dark', this.darkMode);
            localStorage.setItem('gtask_theme', this.darkMode ? 'dark' : 'light');
        },

        notify(message, type = 'success') {
            clearTimeout(this.toast.timer);
            this.toast.message = message;
            this.toast.type = type;
            this.toast.show = true;
            this.toast.timer = setTimeout(() => {
                this.toast.show = false;
            }, 3800);
        },

        applyState(newState) {
            this.authUser = newState.auth_user;
            this.activeUser = newState.active_user;
            this.isImpersonating = Boolean(newState.is_impersonating);
            this.canSwitchSession = Boolean(newState.can_switch_session);
            this.isPlatformOperator = Boolean(newState.is_platform_operator);
            this.demoMode = Boolean(newState.demo_mode);
            this.permissions = newState.permissions;
            this.roles = newState.roles;
            this.themeAccents = newState.theme_accents;
            this.users = newState.users || [];
            this.invitations = newState.invitations || [];
            this.workspaces = newState.workspaces || [];
            this.governance = newState.governance || null;
            this.syncGovernanceDrafts();

            if (!this.workspaces.some((w) => w.id === this.activeWorkspaceId)) {
                this.activeWorkspaceId = this.workspaces[0]?.id ?? null;
            }

            if (this.cardModal.open && this.cardModal.mode === 'edit' && this.cardModal.id) {
                const updatedCard = this.findCardById(this.cardModal.id);
                if (updatedCard) {
                    this.populateCardModal(updatedCard);
                } else {
                    this.cardModal.open = false;
                }
            }
        },

        async api(url, method = 'GET', body = null) {
            this.busy = true;
            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const options = {
                    method,
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                };
                if (csrf) {
                    options.headers['X-CSRF-TOKEN'] = csrf;
                }
                if (body !== null) {
                    options.headers['Content-Type'] = 'application/json';
                    options.body = JSON.stringify(body);
                }

                const res = await fetch(url, options);
                const data = await res.json().catch(() => ({}));

                if (!res.ok) {
                    const firstError = data.errors ? Object.values(data.errors).flat()[0] : null;
                    throw new Error(firstError || data.message || `Request failed (${res.status})`);
                }

                return data;
            } catch (err) {
                this.notify(err.message || 'An unexpected error occurred.', 'error');
                throw err;
            } finally {
                this.busy = false;
            }
        },

        // Computed getters
        get activeWorkspace() {
            return this.workspaces.find((w) => w.id === this.activeWorkspaceId) || this.workspaces[0] || null;
        },

        get activeWorkspaceMembers() {
            if (!this.activeWorkspace) return [];
            return this.users.filter((u) => this.activeWorkspace.member_ids.includes(u.id));
        },

        get allCardsAcrossWorkspaces() {
            return this.workspaces.flatMap((ws) =>
                (ws.cards || []).map((card) => ({
                    ...card,
                    workspace_code: ws.code,
                    workspace_name: ws.name,
                    workspace_accent: ws.theme_accent,
                    list_name: ws.lists.find((l) => l.id === card.board_list_id)?.name || '',
                }))
            );
        },

        selectWorkspace(workspaceId) {
            this.activeWorkspaceId = workspaceId;
            localStorage.setItem('gtask_workspace_id', String(workspaceId));
            this.memberFilterId = null;
            this.sidebarOpen = false;
        },

        findCardById(cardId) {
            for (const ws of this.workspaces) {
                const found = ws.cards.find((c) => c.id === cardId);
                if (found) return found;
            }
            return null;
        },

        getUser(userId) {
            return this.users.find((u) => u.id === userId) || null;
        },

        getRoleMeta(roleKey) {
            return this.roles[roleKey] || { label: roleKey, short_label: roleKey, badge_color: 'indigo', description: '' };
        },

        accentBgClass(accent) {
            const map = {
                emerald: 'bg-emerald-600 text-white',
                indigo: 'bg-indigo-600 text-white',
                violet: 'bg-violet-600 text-white',
                sky: 'bg-sky-600 text-white',
                amber: 'bg-amber-500 text-white',
                rose: 'bg-rose-600 text-white',
            };
            return map[accent] || map.indigo;
        },

        accentSoftClass(accent) {
            const map = {
                emerald: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60',
                indigo: 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/50 dark:text-indigo-300 dark:border-indigo-800/60',
                violet: 'bg-violet-50 text-violet-700 border-violet-200 dark:bg-violet-950/50 dark:text-violet-300 dark:border-violet-800/60',
                sky: 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/50 dark:text-sky-300 dark:border-sky-800/60',
                amber: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/60',
                rose: 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800/60',
            };
            return map[accent] || map.indigo;
        },

        priorityBadgeClass(priority) {
            const map = {
                high: 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800/70',
                medium: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800/70',
                low: 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
            };
            return map[priority] || map.medium;
        },

        roleBadgeClass(roleKey) {
            const map = {
                admin: 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800',
                manager: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800',
                member: 'bg-sky-100 text-sky-700 dark:bg-sky-950 dark:text-sky-300 border border-sky-200 dark:border-sky-800',
                viewer: 'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300 border border-amber-200 dark:border-amber-800',
            };
            return map[roleKey] || map.member;
        },

        setBoardMode(mode) {
            this.boardMode = mode;
            localStorage.setItem('gtask_board_mode', mode);
        },

        matchesBoardFilters(card) {
            const q = this.searchQuery.trim().toLowerCase();
            if (this.priorityFilter !== 'all' && card.priority !== this.priorityFilter) {
                return false;
            }
            if (this.memberFilterId && !card.assignee_ids.includes(this.memberFilterId)) {
                return false;
            }
            if (q) {
                const assigneeMatch = card.assignee_ids.some((id) => {
                    const u = this.getUser(id);
                    return u && (u.name.toLowerCase().includes(q) || `@${u.handle}`.toLowerCase().includes(q));
                });
                const labelMatch = (card.labels || []).some((l) => l.toLowerCase().includes(q));
                const strippedDesc = (card.description || '').replace(/<[^>]*>/g, ' ').toLowerCase();
                const textMatch =
                    card.title.toLowerCase().includes(q) ||
                    strippedDesc.includes(q);
                return assigneeMatch || labelMatch || textMatch;
            }
            return true;
        },

        // Board filtering
        cardsForList(listId) {
            if (!this.activeWorkspace) return [];

            return this.activeWorkspace.cards
                .filter((card) => card.board_list_id === listId)
                .filter((card) => this.matchesBoardFilters(card));
        },

        checklistStats(card) {
            const items = (card.checklist_items || []).filter(item => !item.ad_paused_on);
            const total = items.length;
            const done = items.filter((i) => i.is_completed).length;
            const pct = total > 0 ? Math.round((done / total) * 100) : 0;
            return { total, done, pct };
        },

        formatDueDate(dateStr) {
            if (!dateStr) return '';
            const today = this.formatIsoDate(new Date());
            if (dateStr === today) return `${dateStr} (Today)`;
            return dateStr;
        },

        isDueTodayOrPast(dateStr) {
            if (!dateStr) return false;
            const today = this.formatIsoDate(new Date());
            return dateStr <= today;
        },

        toggleMemberFilter(userId) {
            this.memberFilterId = this.memberFilterId === userId ? null : userId;
        },

        // Session switcher
        async switchActiveUser(userId) {
            const state = await this.api('/api/session/switch-user', 'POST', { user_id: Number(userId) });
            this.applyState(state);
            this.notify(`Switched active RBAC session to ${state.active_user.name} (${this.getRoleMeta(state.active_user.role).short_label})`);
        },

        async exitPreview() {
            const state = await this.api('/api/session/exit-preview', 'POST');
            this.applyState(state);
            this.notify('Returned to your primary Super Admin session.');
        },

        async toggleUserStatus(user) {
            const res = await this.api(`/api/users/${user.id}/status`, 'PATCH');
            this.applyState(res.state);
            this.notify(`Updated account status for ${user.name}.`);
        },

        // Drag and Drop
        onDragStart(card) {
            if (!this.permissions.move_card) return;
            this.draggedCardId = card.id;
        },

        onDragEnd() {
            this.draggedCardId = null;
            this.dragOverListId = null;
        },

        onDragOverList(listId) {
            if (!this.permissions.move_card || !this.draggedCardId) return;
            this.dragOverListId = listId;
        },

        async onDropOnList(targetListId) {
            if (!this.permissions.move_card || !this.draggedCardId) return;
            const cardId = this.draggedCardId;
            this.draggedCardId = null;
            this.dragOverListId = null;
            await this.moveCard(cardId, targetListId);
        },

        async moveCard(cardId, targetListId) {
            const res = await this.api(`/api/cards/${cardId}/move`, 'PATCH', {
                board_list_id: Number(targetListId),
            });
            this.applyState(res.state);
        },

        // Workspace Modal & CRUD
        openCreateWorkspaceModal() {
            if (!this.permissions.create_workspace) return;
            this.workspaceModal = {
                open: true,
                mode: 'create',
                id: null,
                name: '',
                code: '',
                description: '',
                theme_accent: 'emerald',
                member_ids: this.users.map((u) => u.id),
            };
        },

        openEditWorkspaceModal() {
            if (!this.activeWorkspace || !this.permissions.edit_workspace) return;
            this.workspaceModal = {
                open: true,
                mode: 'edit',
                id: this.activeWorkspace.id,
                name: this.activeWorkspace.name,
                code: this.activeWorkspace.code,
                description: this.activeWorkspace.description || '',
                theme_accent: this.activeWorkspace.theme_accent,
                member_ids: [...this.activeWorkspace.member_ids],
            };
        },

        async saveWorkspace() {
            const payload = {
                name: this.workspaceModal.name,
                code: this.workspaceModal.code || null,
                description: this.workspaceModal.description,
                theme_accent: this.workspaceModal.theme_accent,
                member_ids: this.workspaceModal.member_ids,
            };

            if (this.workspaceModal.mode === 'create') {
                const res = await this.api('/api/workspaces', 'POST', payload);
                this.applyState(res.state);
                this.selectWorkspace(res.created_workspace_id);
                this.workspaceModal.open = false;
                this.notify('Workspace created.');
            } else {
                const res = await this.api(`/api/workspaces/${this.workspaceModal.id}`, 'PUT', payload);
                this.applyState(res.state);
                this.workspaceModal.open = false;
                this.notify('Workspace settings updated.');
            }
        },

        async deleteActiveWorkspace() {
            if (!this.workspaceModal.id || !this.permissions.delete_workspace) return;
            if (!confirm(`Delete workspace "${this.workspaceModal.name}" and all its lists and cards?`)) return;
            const res = await this.api(`/api/workspaces/${this.workspaceModal.id}`, 'DELETE');
            this.workspaceModal.open = false;
            this.applyState(res.state);
            this.notify('Workspace deleted.');
        },

        // List Modal & CRUD
        openCreateListModal() {
            if (!this.activeWorkspace || !this.permissions.manage_lists) return;
            this.listModal = { open: true, mode: 'create', id: null, name: '' };
        },

        openRenameListModal(list) {
            if (!this.permissions.manage_lists) return;
            this.listModal = { open: true, mode: 'edit', id: list.id, name: list.name };
        },

        async saveList() {
            if (this.listModal.mode === 'create') {
                const res = await this.api(`/api/workspaces/${this.activeWorkspace.id}/lists`, 'POST', {
                    name: this.listModal.name,
                });
                this.applyState(res.state);
                this.listModal.open = false;
                this.notify('Board list added.');
            } else {
                const res = await this.api(`/api/lists/${this.listModal.id}`, 'PUT', {
                    name: this.listModal.name,
                });
                this.applyState(res.state);
                this.listModal.open = false;
                this.notify('Board list renamed.');
            }
        },

        async deleteList(list) {
            if (!this.permissions.manage_lists) return;
            const cardCount = this.activeWorkspace.cards.filter((c) => c.board_list_id === list.id).length;
            const warning = cardCount > 0 ? ` and its ${cardCount} card(s)` : '';
            if (!confirm(`Delete list "${list.name}"${warning}?`)) return;
            const res = await this.api(`/api/lists/${list.id}`, 'DELETE');
            this.applyState(res.state);
            this.notify('Board list deleted.');
        },

        // Card Modal & CRUD
        openCreateCardModal(defaultListId = null, defaultDueDate = '') {
            if (!this.activeWorkspace || !this.permissions.create_card) return;
            const firstListId = defaultListId || this.activeWorkspace.lists[0]?.id;
            if (!firstListId) {
                this.notify('Create a list first before adding cards.', 'error');
                return;
            }
            this.cardModal = {
                open: true,
                mode: 'create',
                id: null,
                workspace_id: this.activeWorkspace.id,
                board_list_id: firstListId,
                title: '',
                description: '',
                priority: 'medium',
                due_date: defaultDueDate,
                labelsText: '',
                assignee_ids: [],
                checklist_items: [],
                attachments: [],
                comments: [],
                comments_count: 0,
                showAllComments: false,
                replyingToCommentId: null,
                replyDraft: '',
                newChecklistTitle: '',
                newCommentBody: '',
                attachmentBusy: false,
                attachmentStatus: '',
            };
            this.$nextTick(() => this.initOrSyncQuill());
        },

        openCardDetail(card) {
            this.populateCardModal(card);
            this.cardModal.open = true;
            this.$nextTick(() => this.initOrSyncQuill());
        },

        initOrSyncQuill() {
            if (!this.permissions.edit_card) return;
            const container = document.getElementById('card-description-editor');
            if (!container) return;

            if (!quillEditor) {
                quillEditor = new Quill(container, {
                    theme: 'snow',
                    placeholder: 'Write detailed task brief, acceptance criteria, or links...',
                    modules: {
                        toolbar: [
                            [{ header: [2, 3, false] }],
                            ['bold', 'italic', 'underline', 'strike'],
                            [{ list: 'ordered' }, { list: 'bullet' }],
                            ['blockquote', 'code-block', 'link'],
                            ['clean'],
                        ],
                    },
                });

                quillEditor.on('text-change', () => {
                    if (isSyncingQuill) return;
                    const html = sanitizeDescription(quillEditor.root.innerHTML);
                    this.cardModal.description = html === '<p><br></p>' ? '' : html;
                });
            }

            isSyncingQuill = true;
            const current = this.cardModal.description || '';
            if (current.trim() === '') {
                quillEditor.setText('');
            } else if (current.includes('<')) {
                quillEditor.clipboard.dangerouslyPasteHTML(sanitizeDescription(current));
            } else {
                quillEditor.setText(current);
            }
            isSyncingQuill = false;
        },

        populateCardModal(card) {
            this.cardModal = {
                open: this.cardModal.open,
                mode: 'edit',
                id: card.id,
                workspace_id: card.workspace_id,
                board_list_id: card.board_list_id,
                title: card.title,
                description: card.description || '',
                priority: card.priority,
                due_date: card.due_date || '',
                labelsText: (card.labels || []).join(', '),
                assignee_ids: [...(card.assignee_ids || [])],
                checklist_items: [...(card.checklist_items || [])],
                attachments: [...(card.attachments || [])],
                comments: [...(card.comments || [])],
                comments_count: card.comments_count ?? (card.comments || []).length,
                showAllComments: this.cardModal.id === card.id ? Boolean(this.cardModal.showAllComments) : false,
                replyingToCommentId: this.cardModal.id === card.id ? this.cardModal.replyingToCommentId : null,
                replyDraft: this.cardModal.id === card.id ? (this.cardModal.replyDraft || '') : '',
                newChecklistTitle: '',
                newCommentBody: '',
                attachmentBusy: this.cardModal.attachmentBusy || false,
                attachmentStatus: this.cardModal.attachmentStatus || '',
            };
        },

        get modalWorkspaceLists() {
            const ws = this.workspaces.find((w) => w.id === this.cardModal.workspace_id);
            return ws ? ws.lists : [];
        },

        get modalWorkspaceMembers() {
            const ws = this.workspaces.find((w) => w.id === this.cardModal.workspace_id);
            if (!ws) return [];
            return this.users.filter((u) => ws.member_ids.includes(u.id));
        },

        async saveCard() {
            const labels = this.cardModal.labelsText
                .split(',')
                .map((s) => s.trim())
                .filter(Boolean);

            const payload = {
                workspace_id: this.cardModal.workspace_id,
                board_list_id: Number(this.cardModal.board_list_id),
                title: this.cardModal.title,
                description: this.cardModal.description,
                priority: this.cardModal.priority,
                due_date: this.cardModal.due_date || null,
                labels,
            };

            if (this.permissions.assign_card_members) {
                payload.assignee_ids = this.cardModal.assignee_ids;
            }

            if (this.cardModal.mode === 'create') {
                const res = await this.api('/api/cards', 'POST', payload);
                this.applyState(res.state);
                this.cardModal.open = false;
                this.notify('Card created.');
            } else {
                const res = await this.api(`/api/cards/${this.cardModal.id}`, 'PUT', payload);
                this.applyState(res.state);
                this.notify('Card saved.');
            }
        },

        async deleteCard() {
            if (!this.cardModal.id || !this.permissions.delete_card) return;
            if (!confirm(`Delete card "${this.cardModal.title}"?`)) return;
            const res = await this.api(`/api/cards/${this.cardModal.id}`, 'DELETE');
            this.cardModal.open = false;
            this.applyState(res.state);
            this.notify('Card deleted.');
        },

        htmlToWhatsAppText(html) {
            if (!html) return '';
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const walk = (node) => {
                if (node.nodeType === Node.TEXT_NODE) {
                    return node.textContent || '';
                }
                if (node.nodeType !== Node.ELEMENT_NODE) {
                    return '';
                }
                const tag = node.tagName.toLowerCase();
                const inner = Array.from(node.childNodes).map(walk).join('');
                if (tag === 'br') return '\n';
                if (tag === 'li') return `• ${inner.trim()}\n`;
                if (tag === 'p' || tag === 'div' || tag === 'blockquote') return `${inner.trim()}\n\n`;
                if (/^h[1-4]$/.test(tag)) return `*${inner.trim()}*\n`;
                if (tag === 'strong' || tag === 'b') return `*${inner}*`;
                if (tag === 'em' || tag === 'i') return `_${inner}_`;
                if (tag === 's' || tag === 'strike') return `~${inner}~`;
                if (tag === 'code' || tag === 'pre') return `\`${inner}\``;
                if (tag === 'ul' || tag === 'ol') return `${inner}\n`;
                if (tag === 'a') {
                    const href = node.getAttribute('href');
                    return href ? `${inner} (${href})` : inner;
                }
                return inner;
            };
            return walk(doc.body)
                .replace(/\n{3,}/g, '\n\n')
                .trim();
        },

        openShareModal(card) {
            if (!card) return;
            const ws = this.workspaces.find((w) => w.id === card.workspace_id);
            const list = ws?.lists.find((l) => l.id === card.board_list_id);
            const assignees = (card.assignee_ids || [])
                .map((id) => this.getUser(id)?.name)
                .filter(Boolean);
            const directUrl = `${window.location.origin}/?workspace=${card.workspace_id}&card=${card.id}`;

            const lines = [];
            lines.push(`*📌 [${ws?.code || 'TASK'}] ${card.title}*`);
            lines.push(`*Workspace:* ${ws?.name || 'Workspace'}`);
            lines.push(`*List:* ${list?.name || 'Backlog'} | *Priority:* ${(card.priority || 'medium').toUpperCase()}`);
            if (card.due_date) {
                lines.push(`*Due Date:* ${card.due_date}`);
            }
            if (assignees.length > 0) {
                lines.push(`*Assignees:* ${assignees.join(', ')}`);
            }
            if ((card.labels || []).length > 0) {
                lines.push(`*Tags:* ${card.labels.join(', ')}`);
            }

            const briefText = this.htmlToWhatsAppText(card.description || '');
            if (briefText) {
                lines.push('');
                lines.push('*Brief:*');
                lines.push(briefText);
            }

            const checklist = card.checklist_items || [];
            if (checklist.length > 0) {
                const stats = this.checklistStats(card);
                lines.push('');
                lines.push(`*Checklist (${stats.done}/${stats.total} · ${stats.pct}%):*`);
                checklist.forEach((item) => {
                    lines.push(`${item.ad_paused_on ? '⏸️' : item.is_completed ? '✅' : '⬜'} ${item.title}`);
                });
            }

            const attachments = card.attachments || [];
            if (attachments.length > 0) {
                lines.push('');
                lines.push(`*Attachments:* ${attachments.length} file${attachments.length === 1 ? '' : 's'}`);
            }

            const commentCount = card.comments_count ?? (card.comments || []).length;
            lines.push('');
            lines.push(`*Discussion:* ${commentCount} comment${commentCount === 1 ? '' : 's'}`);
            lines.push(`*Open in gTask:* ${directUrl}`);

            const shareText = lines.join('\n');
            this.shareModal = {
                open: true,
                cardTitle: card.title,
                shareText,
                directUrl,
                whatsappUrl: `https://wa.me/?text=${encodeURIComponent(shareText)}`,
            };
        },

        updateShareWhatsappUrl() {
            this.shareModal.whatsappUrl = `https://wa.me/?text=${encodeURIComponent(this.shareModal.shareText)}`;
        },

        async copyToClipboard(text, successMessage) {
            try {
                await navigator.clipboard.writeText(text);
                this.notify(successMessage);
            } catch {
                const el = document.createElement('textarea');
                el.value = text;
                document.body.appendChild(el);
                el.select();
                document.execCommand('copy');
                document.body.removeChild(el);
                this.notify(successMessage);
            }
        },

        async addChecklistItem() {
            const title = this.cardModal.newChecklistTitle.trim();
            if (!title || !this.cardModal.id) return;
            const res = await this.api(`/api/cards/${this.cardModal.id}/checklists`, 'POST', { title });
            this.cardModal.newChecklistTitle = '';
            this.applyState(res.state);
        },

        async toggleChecklistItem(item) {
            if (!this.permissions.manage_checklist) return;
            const res = await this.api(`/api/checklists/${item.id}`, 'PATCH', {
                is_completed: !item.is_completed,
            });
            this.applyState(res.state);
        },

        async deleteChecklistItem(item) {
            if (!this.permissions.manage_checklist) return;
            const res = await this.api(`/api/checklists/${item.id}`, 'DELETE');
            this.applyState(res.state);
        },

        formatBytes(bytes) {
            if (!bytes || bytes <= 0) return '0 B';
            if (bytes < 1024) return `${bytes} B`;
            if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
            return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
        },

        compressionSavingsLabel(att) {
            if (!att.original_size_bytes || att.original_size_bytes <= att.size_bytes) return '';
            const pct = Math.round(((att.original_size_bytes - att.size_bytes) / att.original_size_bytes) * 100);
            return pct > 0 ? `compressed -${pct}%` : '';
        },

        canDeleteAttachment(att) {
            if (this.permissions.delete_card) return true;
            return this.permissions.manage_attachments && att.user_id === this.activeUser?.id;
        },

        async compressImageFile(file) {
            const compressible = ['image/jpeg', 'image/png', 'image/webp'];
            if (!compressible.includes(file.type)) {
                return { uploadFile: file, originalSize: file.size, wasCompressed: false };
            }

            const maxBytes = 25 * 1024 * 1024;
            try {
                const bitmap = await createImageBitmap(file);
                const attempt = async (maxDim, quality, mime) => {
                    let { width, height } = bitmap;
                    if (width > maxDim || height > maxDim) {
                        const ratio = Math.min(maxDim / width, maxDim / height);
                        width = Math.max(1, Math.round(width * ratio));
                        height = Math.max(1, Math.round(height * ratio));
                    }
                    const canvas = document.createElement('canvas');
                    canvas.width = width;
                    canvas.height = height;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(bitmap, 0, 0, width, height);
                    return await new Promise((resolve) => canvas.toBlob(resolve, mime, quality));
                };

                const targetMime = file.type === 'image/png' ? 'image/webp' : file.type;
                let blob = await attempt(1920, 0.82, targetMime);

                if (blob && blob.size > maxBytes) {
                    blob = await attempt(1280, 0.68, 'image/jpeg');
                }

                if (typeof bitmap.close === 'function') {
                    bitmap.close();
                }

                if (blob && (blob.size < file.size || file.size > maxBytes)) {
                    const ext = blob.type === 'image/webp' ? 'webp' : (blob.type === 'image/png' ? 'png' : 'jpg');
                    const baseName = file.name.replace(/\.[^.]+$/, '');
                    const compressedFile = new File([blob], `${baseName}.${ext}`, { type: blob.type });
                    return {
                        uploadFile: compressedFile,
                        originalSize: file.size,
                        wasCompressed: compressedFile.size < file.size,
                    };
                }
            } catch {
                // Fallback to original file if canvas/bitmap fails
            }

            return { uploadFile: file, originalSize: file.size, wasCompressed: false };
        },

        async handleAttachmentInput(event) {
            const files = Array.from(event.target?.files || []);
            event.target.value = '';
            if (files.length > 0) {
                await this.uploadAttachments(files);
            }
        },

        async uploadAttachments(files) {
            if (!this.cardModal.id || !this.permissions.manage_attachments) return;
            const maxBytes = 25 * 1024 * 1024;
            this.cardModal.attachmentBusy = true;

            try {
                for (const rawFile of files) {
                    const isImage = ['image/jpeg', 'image/png', 'image/webp'].includes(rawFile.type);
                    this.cardModal.attachmentStatus = isImage
                        ? `Compressing ${rawFile.name}...`
                        : `Preparing ${rawFile.name}...`;

                    const { uploadFile, originalSize, wasCompressed } = await this.compressImageFile(rawFile);

                    if (uploadFile.size > maxBytes) {
                        this.notify(`${rawFile.name} exceeds the 25 MB limit.`, 'error');
                        continue;
                    }

                    this.cardModal.attachmentStatus = `Uploading ${uploadFile.name}...`;
                    const formData = new FormData();
                    formData.append('file', uploadFile);
                    formData.append('original_size_bytes', String(originalSize));

                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    const res = await fetch(`/api/cards/${this.cardModal.id}/attachments`, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
                        },
                        body: formData,
                    });

                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        if (res.status === 429 && data.limit_reached) {
                            this.openUploadLimitModal(data);
                            break;
                        }
                        const firstError = data.errors ? Object.values(data.errors).flat()[0] : null;
                        this.notify(firstError || data.message || `Upload failed for ${rawFile.name}`, 'error');
                        continue;
                    }

                    this.applyState(data.state);
                    const msg = wasCompressed
                        ? `Uploaded ${uploadFile.name} (compressed ${this.formatBytes(originalSize)} → ${this.formatBytes(uploadFile.size)})`
                        : `Uploaded ${uploadFile.name}`;
                    this.notify(msg);
                }
            } finally {
                this.cardModal.attachmentBusy = false;
                this.cardModal.attachmentStatus = '';
            }
        },

        async deleteAttachment(att) {
            if (!confirm(`Delete attachment "${att.original_name}"?`)) return;
            const res = await this.api(`/api/attachments/${att.id}`, 'DELETE');
            this.applyState(res.state);
            this.notify('Attachment removed.');
        },

        openUploadLimitModal(data = {}) {
            const quota = data.quota || {};
            const limitMb = Number(quota.limit_mb || 100);
            this.uploadLimitModal = {
                open: true,
                usedBytes: Number(quota.used_bytes || 0),
                limitBytes: Number(quota.limit_bytes || limitMb * 1024 * 1024),
                limitMb,
                requestedLimitMb: limitMb + 100,
                reason: '',
                canRequestExtension: data.can_request_extension !== false,
                busy: false,
                sent: false,
                error: '',
            };
        },

        closeUploadLimitModal() {
            this.uploadLimitModal.open = false;
        },

        async submitUploadLimitRequest() {
            if (this.uploadLimitModal.busy || !this.uploadLimitModal.canRequestExtension) return;
            this.uploadLimitModal.busy = true;
            this.uploadLimitModal.error = '';

            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const res = await fetch('/api/upload-limit/request', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
                    },
                    body: JSON.stringify({
                        requested_limit_mb: Number(this.uploadLimitModal.requestedLimitMb),
                        reason: this.uploadLimitModal.reason,
                    }),
                });

                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const firstError = data.errors ? Object.values(data.errors).flat()[0] : null;
                    this.uploadLimitModal.error = firstError || data.message || 'Unable to send limit extension request.';
                    return;
                }

                this.uploadLimitModal.sent = true;
                this.notify(data.message || 'Extension request sent to administrator.');
            } catch (e) {
                this.uploadLimitModal.error = 'Network error while sending limit extension request.';
            } finally {
                this.uploadLimitModal.busy = false;
            }
        },

        get visibleCardComments() {
            const list = this.cardModal.comments || [];
            if (this.cardModal.showAllComments) {
                return list;
            }
            return list.slice(0, 5);
        },

        startReply(comment) {
            this.cardModal.replyingToCommentId = comment.id;
            this.cardModal.replyDraft = '';
        },

        cancelReply() {
            this.cardModal.replyingToCommentId = null;
            this.cardModal.replyDraft = '';
        },

        async submitReply(parentComment) {
            const body = (this.cardModal.replyDraft || '').trim();
            if (!body || !this.cardModal.id) return;
            const res = await this.api(`/api/cards/${this.cardModal.id}/comments`, 'POST', {
                body,
                parent_id: parentComment.id,
            });
            this.cardModal.replyDraft = '';
            this.cardModal.replyingToCommentId = null;
            this.applyState(res.state);
            this.notify('Reply posted.');
        },

        async postComment() {
            const body = this.cardModal.newCommentBody.trim();
            if (!body || !this.cardModal.id) return;
            const res = await this.api(`/api/cards/${this.cardModal.id}/comments`, 'POST', { body });
            this.cardModal.newCommentBody = '';
            this.applyState(res.state);
            this.notify('Comment posted.');
        },

        async deleteComment(comment) {
            const res = await this.api(`/api/comments/${comment.id}`, 'DELETE');
            this.applyState(res.state);
        },

        canDeleteComment(comment) {
            if (this.permissions.delete_card) return true;
            return comment.user_id === this.activeUser?.id;
        },

        // Calendar helpers
        get scopedCalendarCards() {
            if (this.calendarScope === 'all') {
                return this.allCardsAcrossWorkspaces;
            }
            if (!this.activeWorkspace) return [];
            return this.activeWorkspace.cards.map((card) => ({
                ...card,
                workspace_code: this.activeWorkspace.code,
                workspace_name: this.activeWorkspace.name,
                workspace_accent: this.activeWorkspace.theme_accent,
                list_name: this.activeWorkspace.lists.find((l) => l.id === card.board_list_id)?.name || '',
            }));
        },

        get calendarMonthTitle() {
            const d = new Date(this.calendarYear, this.calendarMonth, 1);
            return d.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
        },

        prevMonth() {
            if (this.calendarMonth === 0) {
                this.calendarMonth = 11;
                this.calendarYear -= 1;
            } else {
                this.calendarMonth -= 1;
            }
        },

        nextMonth() {
            if (this.calendarMonth === 11) {
                this.calendarMonth = 0;
                this.calendarYear += 1;
            } else {
                this.calendarMonth += 1;
            }
        },

        goToTodayMonth() {
            const now = new Date();
            this.calendarYear = now.getFullYear();
            this.calendarMonth = now.getMonth();
            this.selectedDate = this.formatIsoDate(now);
        },

        formatIsoDate(date) {
            const y = date.getFullYear();
            const m = String(date.getMonth() + 1).padStart(2, '0');
            const d = String(date.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        },

        get calendarDays() {
            const firstDay = new Date(this.calendarYear, this.calendarMonth, 1);
            const startOffset = firstDay.getDay();
            const daysInMonth = new Date(this.calendarYear, this.calendarMonth + 1, 0).getDate();
            const cards = this.scopedCalendarCards;
            const cells = [];

            const prevMonthDays = new Date(this.calendarYear, this.calendarMonth, 0).getDate();
            for (let i = startOffset - 1; i >= 0; i--) {
                const dayNum = prevMonthDays - i;
                const d = new Date(this.calendarYear, this.calendarMonth - 1, dayNum);
                const iso = this.formatIsoDate(d);
                cells.push({
                    iso,
                    day: dayNum,
                    inMonth: false,
                    cards: cards.filter((c) => c.due_date === iso),
                });
            }

            for (let dayNum = 1; dayNum <= daysInMonth; dayNum++) {
                const d = new Date(this.calendarYear, this.calendarMonth, dayNum);
                const iso = this.formatIsoDate(d);
                cells.push({
                    iso,
                    day: dayNum,
                    inMonth: true,
                    cards: cards.filter((c) => c.due_date === iso),
                });
            }

            const remainder = cells.length % 7;
            if (remainder !== 0) {
                const needed = 7 - remainder;
                for (let dayNum = 1; dayNum <= needed; dayNum++) {
                    const d = new Date(this.calendarYear, this.calendarMonth + 1, dayNum);
                    const iso = this.formatIsoDate(d);
                    cells.push({
                        iso,
                        day: dayNum,
                        inMonth: false,
                        cards: cards.filter((c) => c.due_date === iso),
                    });
                }
            }

            return cells;
        },

        get selectedDateCards() {
            return this.scopedCalendarCards.filter((c) => c.due_date === this.selectedDate);
        },

        get unscheduledCards() {
            return this.scopedCalendarCards.filter((c) => !c.due_date);
        },

        get agendaGroups() {
            const scheduled = this.scopedCalendarCards
                .filter((c) => Boolean(c.due_date))
                .sort((a, b) => a.due_date.localeCompare(b.due_date));

            const grouped = [];
            for (const card of scheduled) {
                let group = grouped.find((g) => g.date === card.due_date);
                if (!group) {
                    group = { date: card.due_date, cards: [] };
                    grouped.push(group);
                }
                group.cards.push(card);
            }
            return grouped;
        },

        // Team & RBAC
        openInviteModal() {
            if (!this.permissions.invite_member) return;
            this.inviteModal = {
                open: true,
                name: '',
                email: '',
                handle: '',
                initials: '',
                job_title: '',
                role: 'member',
                avatar_color: 'sky',
                workspace_ids: this.workspaces.map((w) => w.id),
            };
        },

        async submitInvite() {
            const res = await this.api('/api/invitations', 'POST', {
                name: this.inviteModal.name,
                email: this.inviteModal.email,
                job_title: this.inviteModal.job_title || 'Team Member',
                role: this.inviteModal.role,
                workspace_ids: this.inviteModal.workspace_ids,
            });
            this.applyState(res.state);
            this.inviteModal.open = false;
            this.notify('Invitation sent! You can also copy the invite link below.');
        },

        async resendInvitation(inv) {
            const res = await this.api(`/api/invitations/${inv.id}/resend`, 'POST');
            this.applyState(res.state);
            this.notify(`Invitation resent to ${inv.email}.`);
        },

        async revokeInvitation(inv) {
            if (!confirm(`Revoke invitation for ${inv.email}?`)) return;
            const res = await this.api(`/api/invitations/${inv.id}`, 'DELETE');
            this.applyState(res.state);
            this.notify('Invitation revoked.');
        },

        canChangeUserRole(targetUser) {
            if (!this.permissions.manage_roles) return false;
            if (this.activeUser.role === 'admin') return true;
            return targetUser.role !== 'admin';
        },

        async changeUserRole(user, newRole) {
            try {
                const res = await this.api(`/api/users/${user.id}/role`, 'PATCH', { role: newRole });
                this.applyState(res.state);
                this.notify(`Updated ${user.name}'s role to ${this.getRoleMeta(newRole).label}.`);
            } catch (e) {
                // Force UI select back to server role
                await this.refreshBootstrap();
            }
        },

        openMemberWorkspacesModal(user) {
            if (!this.permissions.manage_workspace_members) return;
            this.memberWorkspacesModal = {
                open: true,
                userId: user.id,
                userName: user.name,
                workspace_ids: [...user.workspace_ids],
            };
        },

        async saveMemberWorkspaces() {
            const res = await this.api(`/api/users/${this.memberWorkspacesModal.userId}/workspaces`, 'PATCH', {
                workspace_ids: this.memberWorkspacesModal.workspace_ids,
            });
            this.applyState(res.state);
            this.memberWorkspacesModal.open = false;
            this.notify('Workspace assignments updated.');
        },

        syncGovernanceDrafts() {
            if (!this.governance) return;
            const clientDrafts = {};
            for (const c of this.governance.clients || []) {
                clientDrafts[c.id] = Number(c.daily_upload_limit_mb || 100);
            }
            this.clientLimitDrafts = clientDrafts;

            const reqDrafts = {};
            for (const r of this.governance.limit_requests || []) {
                reqDrafts[r.id] = Number(r.requested_limit_mb || 200);
            }
            this.limitRequestDrafts = reqDrafts;
        },

        async approveAccount(userId) {
            const res = await this.api(`/api/governance/accounts/${userId}/approve`, 'POST');
            this.applyState(res.state);
            this.notify(res.message || 'Account approved.');
        },

        async rejectAccount(userId) {
            if (!confirm('Deactivate this user account?')) return;
            const res = await this.api(`/api/governance/accounts/${userId}/reject`, 'POST');
            this.applyState(res.state);
            this.notify(res.message || 'Account deactivated.');
        },

        async approveLimitRequest(req) {
            const approvedLimitMb = Number(this.limitRequestDrafts[req.id] || req.requested_limit_mb);
            const res = await this.api(`/api/governance/limit-requests/${req.id}/approve`, 'POST', {
                approved_limit_mb: approvedLimitMb,
            });
            this.applyState(res.state);
            this.notify(res.message || 'Limit extension approved.');
        },

        async rejectLimitRequest(req) {
            const res = await this.api(`/api/governance/limit-requests/${req.id}/reject`, 'POST');
            this.applyState(res.state);
            this.notify(res.message || 'Limit extension rejected.');
        },

        async saveClientUploadLimit(client, limitMb) {
            const parsed = Number(limitMb);
            if (!Number.isFinite(parsed) || parsed < 1) {
                this.notify('Please enter a valid daily limit in MB (minimum 1 MB).', 'error');
                return;
            }
            const res = await this.api(`/api/governance/clients/${client.id}/upload-limit`, 'PATCH', {
                daily_upload_limit_mb: parsed,
            });
            this.applyState(res.state);
            this.notify(res.message || 'Client daily limit updated.');
        },

        async refreshBootstrap() {
            const state = await this.api('/api/bootstrap');
            this.applyState(state);
        },

        // Export / Import / Reset Demo
        exportBackup() {
            window.location.href = '/api/export';
        },

        openImportModal() {
            if (!this.permissions.import_data) return;
            this.importModal = { open: true, jsonText: '' };
        },

        handleImportFile(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (e) => {
                this.importModal.jsonText = String(e.target?.result || '');
            };
            reader.readAsText(file);
        },

        async submitImport() {
            let parsed;
            try {
                parsed = JSON.parse(this.importModal.jsonText);
            } catch {
                this.notify('Invalid JSON format.', 'error');
                return;
            }
            const res = await this.api('/api/import', 'POST', parsed);
            this.applyState(res.state);
            this.importModal.open = false;
            this.notify('Backup imported successfully.');
        },

        async resetDemoData() {
            if (!this.permissions.reset_demo) return;
            if (!confirm('Reset all workspaces, cards, and team roles back to the gTask demo dataset?')) return;
            const res = await this.api('/api/reset-demo', 'POST');
            this.applyState(res.state);
            this.activeWorkspaceId = res.state.workspaces[0]?.id ?? null;
            this.syncDefaultCalendarDate();
            this.syncGovernanceDrafts();
            this.notify('Demo data restored.');
        },
    };
}
