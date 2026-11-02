<x-error-page
    code="429"
    title="Terlalu banyak percobaan."
    message="Sistem membatasi permintaan yang datang terlalu cepat. Tunggu sebentar, lalu coba lagi."
    badge="Dibatasi sementara"
    primary-label="Ke beranda"
    :primary-href="url('/')"
    secondary-label="Bantuan"
    :secondary-href="url('/bantuan')"
/>
