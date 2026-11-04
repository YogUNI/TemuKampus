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
        class="absolute bottom-2 right-[122px] w-[128px] -rotate-2 rounded-[12px] border-[1.5px] border-ink-900 bg-surface px-2.5 py-2 text-center shadow-sticker"
        x-transition:enter="transition origin-bottom-right duration-200 ease-out"
        x-transition:enter-start="scale-50 opacity-0"
        x-transition:enter-end="scale-100 opacity-100"
        x-transition:leave="transition origin-bottom-right duration-150 ease-in"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-75"
    >
        <span class="pointer-events-none absolute -right-[22px] top-1/2 h-3.5 w-3.5 -translate-y-1/2 rotate-45 border-[1.5px] border-l-0 border-b-0 border-ink-900 bg-surface" aria-hidden="true"></span>
        <span class="block font-display text-[12px] font-extrabold leading-snug text-ink-900" x-text="phrases[i]"></span>
    </span>

    {{-- Kucing itu sendiri --}}
    <span x-bind:class="speaking ? 'cat-speak' : ''">
        <x-cat-mascot class="w-20 sm:w-[104px]" />
    </span>
</span>