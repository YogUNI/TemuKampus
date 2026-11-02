<x-error-page
    code="403"
    title="Kamu tidak punya akses ke halaman ini."
    message="Halaman ini hanya untuk pemiliknya atau panitia acara terkait. Kalau kamu merasa seharusnya bisa masuk, hubungi admin."
    badge="Akses ditolak"
    primary-label="Ke beranda"
    :primary-href="url('/')"
    secondary-label="Bantuan"
    :secondary-href="url('/bantuan')"
/>
