{{--
    Fixture khusus tes: komponen dengan slot tidak boleh dirender lewat
    Blade::render() karena Laravel meninggalkan output buffer terbuka
    (PHPUnit menandai tesnya "risky"). Render dari berkas view sungguhan.
--}}
<x-modal name="demo" title="Halo">
    <x-slot:trigger><x-button>Buka modal</x-button></x-slot:trigger>
    Isi
</x-modal>
