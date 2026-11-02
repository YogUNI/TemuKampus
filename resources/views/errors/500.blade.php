<x-error-page
    code="500"
    title="Ada yang rusak di sisi kami."
    message="Bukan salahmu. Kesalahannya sudah tercatat dan akan diperiksa. Coba muat ulang beberapa saat lagi."
    badge="Server bermasalah"
    primary-label="Muat ulang"
    :primary-href="url()->current()"
    secondary-label="Ke beranda"
    :secondary-href="url('/')"
/>
