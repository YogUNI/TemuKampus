<x-error-page
    code="419"
    title="Sesi kamu sudah kedaluwarsa."
    message="Halaman ini dibiarkan terbuka terlalu lama. Muat ulang halaman, lalu coba kirim lagi formulirnya."
    badge="Sesi habis"
    primary-label="Muat ulang"
    :primary-href="url()->current()"
    secondary-label="Masuk lagi"
    :secondary-href="url('/login')"
/>
