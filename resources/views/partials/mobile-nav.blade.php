<nav aria-label="Mobile navigation" class="phone-nav border-t border-slate-200 bg-white text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
    <button type="button" @click="activeView='board'; setBoardMode('kanban')" :aria-pressed="activeView==='board' && boardMode==='kanban'">
        <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="4"/><path d="M8 8v8m4-8v4m4-4v6"/></svg>
        Board
    </button>
    <button type="button" @click="activeView='board'; setBoardMode('list')" :aria-pressed="activeView==='board' && boardMode==='list'">
        <svg viewBox="0 0 24 24"><path d="M9 6h12M9 12h12M9 18h12M3 6h1M3 12h1M3 18h1"/></svg>
        List
    </button>
    <button type="button" class="phone-add" aria-label="Add task" x-show="permissions.create_card && activeWorkspace && ['board','calendar'].includes(activeView)" @click="openCreateCardModal()">
        <svg viewBox="0 0 24 24"><path d="M5 12h14M12 5v14"/></svg>
    </button>
    <button type="button" @click="activeView='calendar'" :aria-pressed="activeView==='calendar'">
        <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18M8 15h3"/></svg>
        Calendar
    </button>
    <button type="button" @click="sidebarOpen=true" :aria-expanded="sidebarOpen">
        <svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        Menu
    </button>
</nav>
