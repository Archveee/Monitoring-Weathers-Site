<header class="sticky top-0 z-20 h-16 bg-white/90 dark:bg-slate-900/90 backdrop-blur-md border-b border-slate-200 dark:border-slate-800 px-4 sm:px-6 flex items-center justify-between gap-4">
    <div class="flex items-center gap-3">
        <button @click="sidebarOpen = true" class="lg:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>

        {{-- Live UTC & WIB Clock --}}
        <div x-data="{
                utc: '', wib: '',
                tick() {
                    const now = new Date();
                    this.utc = now.toISOString().substring(11, 19) + ' UTC';
                    this.wib = new Intl.DateTimeFormat('id-ID', { timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false }).format(now) + ' WIB';
                }
             }"
             x-init="tick(); setInterval(() => tick(), 1000)"
             class="hidden sm:flex items-center gap-2 text-xs font-mono">
            <span class="px-2.5 py-1 rounded-md bg-sky-50 text-sky-700 border border-sky-200/70 dark:bg-sky-950 dark:text-sky-300 dark:border-sky-800/60" x-text="utc"></span>
            <span class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-700 dark:text-slate-300 border border-slate-200/70 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700" x-text="wib"></span>
        </div>
    </div>

    <div class="flex items-center gap-3">
        {{-- Theme Switcher (Light / Dark / System) --}}
        <div x-data="{ mode: localStorage.getItem('stamet-theme') || 'system' }"
             class="inline-flex rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 p-0.5 text-xs">
            <button type="button" @click="mode = 'light'; window.applyTheme('light')"
                    :class="mode === 'light' ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-2xs' : 'text-slate-500 dark:text-slate-400'"
                    class="px-2 py-1 rounded-md font-medium transition">Light</button>
            <button type="button" @click="mode = 'dark'; window.applyTheme('dark')"
                    :class="mode === 'dark' ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-2xs' : 'text-slate-500 dark:text-slate-400'"
                    class="px-2 py-1 rounded-md font-medium transition">Dark</button>
            <button type="button" @click="mode = 'system'; window.applyTheme('system')"
                    :class="mode === 'system' ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-2xs' : 'text-slate-500 dark:text-slate-400'"
                    class="px-2 py-1 rounded-md font-medium transition">Auto</button>
        </div>

        {{-- User & Logout --}}
        <div class="flex items-center gap-2 pl-2 border-l border-slate-200 dark:border-slate-800">
            <span class="hidden md:inline text-xs font-medium text-slate-700 dark:text-slate-300">
                {{ auth()->user()->name ?? 'Observer' }}
            </span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/50 transition">
                    Keluar
                </button>
            </form>
        </div>
    </div>
</header>