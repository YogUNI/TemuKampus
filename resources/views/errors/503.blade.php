<x-error-page
    code="503"
    title="Sedang dalam perawatan."
    message="TemuKampus sedang diperbarui sebentar. Semua tiket dan pendaftaranmu tetap aman — coba lagi beberapa menit lagi."
    badge="Mode perawatan"
    primary-label="Coba lagi"
    :primary-href="url()->current()"
    secondary-label="Bantuan"
    :secondary-href="url('/bantuan')"
/>
