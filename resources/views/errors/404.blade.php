<x-error-page
    code="404"
    title="Halaman ini tidak ketemu."
    message="Tautannya mungkin salah, atau acaranya sudah dihapus panitia. Coba cari acara lain yang sedang buka pendaftaran."
    badge="Tiket tidak valid"
    primary-label="Cari acara"
    :primary-href="url('/acara')"
    secondary-label="Ke beranda"
    :secondary-href="url('/')"
/>
