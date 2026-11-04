{{--
    Maskot mengambang TemuKampus: satu-satunya kucing di halaman (beranda,
    katalog, organisasi, tiket, ...). Menempel di kanan bawah, dekoratif
    (pointer-events-none, aria-hidden), bicara berirama:
    bubble terbuka 3,4 dtk -> tutup -> jeda 2,4 dtk -> kalimat berikutnya.
    Keseluruhan animasi mati pada prefers-reduced-motion (bubble tetap
    terbuka dengan kalimat pertama).
--}}
<span class="pointer-events-none fixed bottom-[104px] right-3 z-40 sm:bottom-16 sm:right-5" aria-hidden="true" x-data="talkBubble()">
    <script>
        window.__mascotPhrases = {!! Illuminate\Support\Js::from(__('home.mascot_talk')) !!};
    </script>

    {{-- Bubble chat di kiri kucing --}}
    <span
        x-show="speaking"
        x-cloak
        class="absolute bottom-6 right-[130px] w-[140px] rounded-[14px] border-[1.5px] border-ink-900 bg-surface px-3 py-2.5 text-center shadow-sticker sm:right-[160px] sm:w-[148px]"
        x-transition:enter="transition origin-bottom-right duration-300 ease-out"
        x-transition:enter-start="scale-75 opacity-0 translate-y-2"
        x-transition:enter-end="scale-100 opacity-100 translate-y-0"
        x-transition:leave="transition origin-bottom-right duration-200 ease-in"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-90 translate-y-1"
    >
        {{-- Tail panah mengarah ke kucing --}}
        <svg class="pointer-events-none absolute -right-[11px] bottom-3 h-5 w-3" viewBox="0 0 12 20" aria-hidden="true">
            <path d="M0 0 L12 10 L0 20" fill="var(--color-surface)" stroke="var(--color-ink-900)" stroke-width="1.5" stroke-linejoin="round" />
            <path d="M0 0 L0 20" fill="var(--color-surface)" stroke="var(--color-surface)" stroke-width="3" />
        </svg>

        <span class="block font-display text-[12px] font-extrabold leading-snug tracking-tight text-ink-900 sm:text-[13px]" x-text="phrases[i]"></span>
    </span>

    {{-- Kucing itu sendiri --}}
    <span x-bind:class="speaking ? 'cat-speak' : ''">
        <x-cat-mascot class="w-[88px] sm:w-[112px]" />
    </span>
</span>
