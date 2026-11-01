<div class="border-b border-ink-200">
    <nav class="flex space-x-2 sm:space-x-4" aria-label="Tab Master Data">
        <a
            href="{{ route('admin.master.faculties.index') }}"
            class="inline-flex items-center gap-2 border-b-2 px-3 py-3 text-sm font-semibold transition {{ request()->routeIs('admin.master.faculties.*') ? 'border-cobalt-500 text-cobalt-600' : 'border-transparent text-ink-500 hover:border-ink-300 hover:text-ink-700' }}"
        >
            <x-icon name="building" :size="16" />
            <span>Fakultas</span>
        </a>

        <a
            href="{{ route('admin.master.study-programs.index') }}"
            class="inline-flex items-center gap-2 border-b-2 px-3 py-3 text-sm font-semibold transition {{ request()->routeIs('admin.master.study-programs.*') ? 'border-cobalt-500 text-cobalt-600' : 'border-transparent text-ink-500 hover:border-ink-300 hover:text-ink-700' }}"
        >
            <x-icon name="graduation-cap" :size="16" />
            <span>Program Studi</span>
        </a>

        <a
            href="{{ route('admin.master.categories.index') }}"
            class="inline-flex items-center gap-2 border-b-2 px-3 py-3 text-sm font-semibold transition {{ request()->routeIs('admin.master.categories.*') ? 'border-cobalt-500 text-cobalt-600' : 'border-transparent text-ink-500 hover:border-ink-300 hover:text-ink-700' }}"
        >
            <x-icon name="layers" :size="16" />
            <span>Kategori Acara</span>
        </a>
    </nav>
</div>

