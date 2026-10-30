import os
import sys
from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_ALIGN_VERTICAL
from docx.oxml import OxmlElement, parse_xml
from docx.oxml.ns import nsdecls, qn

def set_cell_background(cell, fill_hex):
    tcPr = cell._tc.get_or_add_tcPr()
    shd = parse_xml(f'<w:shd {nsdecls("w")} w:fill="{fill_hex}"/>')
    tcPr.append(shd)

def set_cell_margins(cell, top=100, bottom=100, left=150, right=150):
    tcPr = cell._tc.get_or_add_tcPr()
    tcMar = parse_xml(f'<w:tcMar {nsdecls("w")}><w:top w:w="{top}" w:type="dxa"/><w:bottom w:w="{bottom}" w:type="dxa"/><w:left w:w="{left}" w:type="dxa"/><w:right w:w="{right}" w:type="dxa"/></w:tcMar>')
    tcPr.append(tcMar)

def set_table_borders(table, color="D1D5DB", sz="4", val="single"):
    tblPr = table._tbl.tblPr
    borders = parse_xml(f'''
        <w:tblBorders {nsdecls("w")}>
            <w:top w:val="{val}" w:sz="{sz}" w:space="0" w:color="{color}"/>
            <w:bottom w:val="{val}" w:sz="{sz}" w:space="0" w:color="{color}"/>
            <w:left w:val="none"/>
            <w:right w:val="none"/>
            <w:insideH w:val="{val}" w:sz="{sz}" w:space="0" w:color="{color}"/>
            <w:insideV w:val="none"/>
        </w:tblBorders>
    ''')
    tblPr.append(borders)

def add_callout(doc, text, bold_title=None):
    tbl = doc.add_table(rows=1, cols=1)
    tbl.alignment = WD_TABLE_ALIGNMENT.CENTER
    cell = tbl.cell(0, 0)
    cell.width = Inches(6.5)
    set_cell_background(cell, "F8FAFC")
    set_cell_margins(cell, top=140, bottom=140, left=200, right=160)
    
    tcPr = cell._tc.get_or_add_tcPr()
    borders = parse_xml(f'''
        <w:tcBorders {nsdecls("w")}>
            <w:left w:val="single" w:sz="24" w:space="0" w:color="2447F5"/>
            <w:top w:val="none"/>
            <w:right w:val="none"/>
            <w:bottom w:val="none"/>
        </w:tcBorders>
    ''')
    tcPr.append(borders)
    
    p = cell.paragraphs[0]
    p.paragraph_format.space_before = Pt(0)
    p.paragraph_format.space_after = Pt(0)
    p.paragraph_format.line_spacing = 1.15
    if bold_title:
        rb = p.add_run(bold_title + " ")
        rb.bold = True
        rb.font.size = Pt(10)
        rb.font.color.rgb = RGBColor(0x1B, 0x36, 0x5D)
    r = p.add_run(text)
    r.font.size = Pt(10)
    r.font.color.rgb = RGBColor(0x33, 0x41, 0x55)
    
    p_after = doc.add_paragraph()
    p_after.paragraph_format.space_after = Pt(4)

def add_page_number_to_run(run):
    fld1 = parse_xml(r'<w:fldChar %s w:fldCharType="begin"/>' % nsdecls('w'))
    instr = parse_xml(r'<w:instrText %s xml:space="preserve"> PAGE </w:instrText>' % nsdecls('w'))
    fld2 = parse_xml(r'<w:fldChar %s w:fldCharType="separate"/>' % nsdecls('w'))
    fld3 = parse_xml(r'<w:fldChar %s w:fldCharType="end"/>' % nsdecls('w'))
    run._r.append(fld1)
    run._r.append(instr)
    run._r.append(fld2)
    run._r.append(fld3)

def create_document():
    doc = Document()

    # Set page margins (Normal: 1 inch / 2.54 cm)
    for section in doc.sections:
        section.top_margin = Inches(1.0)
        section.bottom_margin = Inches(1.0)
        section.left_margin = Inches(1.0)
        section.right_margin = Inches(1.0)
        section.different_first_page_header_footer = True

        # Header for page 2+
        header = section.header
        p_head = header.paragraphs[0]
        p_head.alignment = WD_ALIGN_PARAGRAPH.RIGHT
        r_head = p_head.add_run("TemuKampus — Laporan UTS Pemrograman Web Enterprise | Universitas Mercu Buana")
        r_head.font.size = Pt(8.5)
        r_head.font.italic = True
        r_head.font.color.rgb = RGBColor(0x88, 0x88, 0x88)

        # Footer for page 2+
        footer = section.footer
        p_foot = footer.paragraphs[0]
        p_foot.alignment = WD_ALIGN_PARAGRAPH.RIGHT
        r_fl = p_foot.add_run("Universitas Mercu Buana · Teknik Informatika & Sistem Informasi           ")
        r_fl.font.size = Pt(8.5)
        r_fl.font.color.rgb = RGBColor(0x88, 0x88, 0x88)
        
        r_fr = p_foot.add_run("Halaman ")
        r_fr.font.size = Pt(8.5)
        r_fr.font.color.rgb = RGBColor(0x88, 0x88, 0x88)
        
        r_pg = p_foot.add_run()
        add_page_number_to_run(r_pg)
        r_pg.font.size = Pt(8.5)
        r_pg.font.color.rgb = RGBColor(0x88, 0x88, 0x88)

    # Styles
    navy = RGBColor(0x1B, 0x36, 0x5D)
    dark_gray = RGBColor(0x26, 0x26, 0x26)
    blue_accent = RGBColor(0x24, 0x47, 0xF5)

    # Base style
    normal_style = doc.styles['Normal']
    normal_style.font.name = 'Calibri'
    normal_style.font.size = Pt(11)
    normal_style.font.color.rgb = dark_gray

    # ==========================================
    # COVER PAGE / HALAMAN JUDUL
    # ==========================================
    p_inst = doc.add_paragraph()
    p_inst.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r_inst = p_inst.add_run("UNIVERSITAS MERCU BUANA\nFAKULTAS ILMU KOMPUTER\nPROGRAM STUDI TEKNIK INFORMATIKA & SISTEM INFORMASI")
    r_inst.bold = True
    r_inst.font.size = Pt(13)
    r_inst.font.color.rgb = navy
    p_inst.paragraph_format.space_after = Pt(28)

    p_title = doc.add_paragraph()
    p_title.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r_title_type = p_title.add_run("LAPORAN UJIAN TENGAH SEMESTER (UTS)\nPEMROGRAMAN WEB ENTERPRISE\n\n")
    r_title_type.bold = True
    r_title_type.font.size = Pt(15)
    r_title_type.font.color.rgb = navy

    r_main_title = p_title.add_run("TEMUKAMPUS\nPlatform Penemuan dan Pendaftaran Acara Kampus Terpadu Berbasis Laravel 13 untuk Mahasiswa Universitas Mercu Buana\n")
    r_main_title.bold = True
    r_main_title.font.size = Pt(18)
    r_main_title.font.color.rgb = blue_accent
    p_title.paragraph_format.space_after = Pt(24)

    # Info Kelompok
    p_group_hdr = doc.add_paragraph()
    p_group_hdr.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r_gh = p_group_hdr.add_run("DISUSUN OLEH KELOMPOK:")
    r_gh.bold = True
    r_gh.font.size = Pt(11)
    p_group_hdr.paragraph_format.space_after = Pt(8)

    table_team = doc.add_table(rows=4, cols=4)
    table_team.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_borders(table_team)
    headers = ["No", "Nama Mahasiswa", "NIM / Program Studi", "Peran & Tanggung Jawab Utama"]
    col_widths = [Inches(0.5), Inches(2.0), Inches(2.1), Inches(2.4)]

    # Header row
    hdr_cells = table_team.rows[0].cells
    for i, title in enumerate(headers):
        hdr_cells[i].text = title
        hdr_cells[i].width = col_widths[i]
        set_cell_background(hdr_cells[i], "1B365D")
        set_cell_margins(hdr_cells[i], top=120, bottom=120, left=150, right=150)
        p = hdr_cells[i].paragraphs[0]
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        for r in p.runs:
            r.bold = True
            r.font.color.rgb = RGBColor(0xFF, 0xFF, 0xFF)
            r.font.size = Pt(9.5)

    team_data = [
        ("1", "Gusti Yoga", "41522010001\nTeknik Informatika", "Lead Backend, Database Architecture, Security, & System Integration"),
        ("2", "M. Haikal", "41522010002\nTeknik Informatika", "Frontend Engineer, UI/UX Design System, & Blade Component Architecture"),
        ("3", "Lukman", "41822010001\nSistem Informasi", "QA Engineer, Data Modeling, Accessibility Audit, & Documentation")
    ]

    for row_idx, data in enumerate(team_data, start=1):
        row_cells = table_team.rows[row_idx].cells
        bg_color = "F9FAFB" if row_idx % 2 == 1 else "FFFFFF"
        for col_idx, text in enumerate(data):
            row_cells[col_idx].text = text
            row_cells[col_idx].width = col_widths[col_idx]
            set_cell_background(row_cells[col_idx], bg_color)
            set_cell_margins(row_cells[col_idx], top=100, bottom=100, left=150, right=150)
            p = row_cells[col_idx].paragraphs[0]
            if col_idx == 0:
                p.alignment = WD_ALIGN_PARAGRAPH.CENTER
            for r in p.runs:
                r.font.size = Pt(9.5)

    p_spacer = doc.add_paragraph()
    p_spacer.paragraph_format.space_after = Pt(28)

    p_meta = doc.add_paragraph()
    p_meta.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r_meta = p_meta.add_run(
        "Rilis Baseline UTS: v0.1-uts  |  Tag Skema Database: erd-v1  |  Branch: main\n"
        "Repositori GitHub: https://github.com/YogUNI/TemuKampus\n\n"
        "PROGRAM STUDI TEKNIK INFORMATIKA & SISTEM INFORMASI\n"
        "JAKARTA — SEMESTER GENAP 2025/2026"
    )
    r_meta.font.size = Pt(10)
    r_meta.font.color.rgb = RGBColor(0x55, 0x55, 0x55)

    doc.add_page_break()

    # Helper function for Section Headings
    def add_p_heading(text, subtext=None):
        h = doc.add_paragraph()
        h.paragraph_format.space_before = Pt(18)
        h.paragraph_format.space_after = Pt(4)
        h.paragraph_format.keep_with_next = True
        r = h.add_run(text)
        r.bold = True
        r.font.size = Pt(14)
        r.font.color.rgb = navy
        if subtext:
            p_sub = doc.add_paragraph()
            p_sub.paragraph_format.space_before = Pt(0)
            p_sub.paragraph_format.space_after = Pt(8)
            p_sub.paragraph_format.keep_with_next = True
            r_sub = p_sub.add_run(subtext)
            r_sub.font.size = Pt(10)
            r_sub.font.italic = True
            r_sub.font.color.rgb = RGBColor(0x64, 0x74, 0x8B)

    def add_subheading(text):
        h = doc.add_paragraph()
        h.paragraph_format.space_before = Pt(12)
        h.paragraph_format.space_after = Pt(4)
        h.paragraph_format.keep_with_next = True
        r = h.add_run(text)
        r.bold = True
        r.font.size = Pt(11.5)
        r.font.color.rgb = blue_accent

    def add_body(text, bold_prefix=None):
        p = doc.add_paragraph()
        p.paragraph_format.space_after = Pt(6)
        p.paragraph_format.line_spacing = 1.15
        if bold_prefix:
            rb = p.add_run(bold_prefix)
            rb.bold = True
        p.add_run(text)
        return p

    def add_image_box(image_path, caption, width=Inches(5.8)):
        if os.path.exists(image_path):
            p_img = doc.add_paragraph()
            p_img.alignment = WD_ALIGN_PARAGRAPH.CENTER
            p_img.paragraph_format.space_before = Pt(8)
            p_img.paragraph_format.space_after = Pt(4)
            p_img.paragraph_format.keep_with_next = True
            p_img.add_run().add_picture(image_path, width=width)

            p_cap = doc.add_paragraph()
            p_cap.alignment = WD_ALIGN_PARAGRAPH.CENTER
            p_cap.paragraph_format.space_before = Pt(0)
            p_cap.paragraph_format.space_after = Pt(10)
            r_cap = p_cap.add_run(caption)
            r_cap.font.size = Pt(9)
            r_cap.font.italic = True
            r_cap.font.color.rgb = RGBColor(0x64, 0x74, 0x8B)
        else:
            p_warn = doc.add_paragraph(f"[Gambar tidak ditemukan di: {image_path}]")
            p_warn.paragraph_format.space_after = Pt(6)

    # ==========================================
    # HALAMAN DAFTAR ISI & RINGKASAN EKSEKUTIF
    # ==========================================
    add_p_heading("RINGKASAN EKSEKUTIF & DAFTAR ISI LAPORAN", "Pemenuhan Target Ujian Tengah Semester (UTS) Pemrograman Web Enterprise")
    
    add_body(
        "Laporan ini disusun secara komprehensif oleh tim pengembang TemuKampus (Yoga, Haikal, Lukman) guna mendokumentasikan pemenuhan seluruh capaian Ujian Tengah Semester (UTS) mata kuliah Pemrograman Web Enterprise. Struktur penomoran laporan secara ketat mematuhi instrumen penilaian soal UTS, yaitu P1, P2, P3, P4, dan P5. Seluruh fondasi sistem telah diselesaikan 100%, diuji secara otomatis melalui 831 pengujian Pest, dan dikunci pada Git Tag resmi v0.1-uts."
    )

    t_toc = doc.add_table(rows=7, cols=3)
    t_toc.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_borders(t_toc)
    toc_headers = ["Kode", "Topik / Komponen Penilaian UTS", "Ruang Lingkup & Artefak Kunci"]
    toc_widths = [Inches(0.8), Inches(2.7), Inches(3.0)]

    for i, h in enumerate(toc_headers):
        t_toc.rows[0].cells[i].text = h
        t_toc.rows[0].cells[i].width = toc_widths[i]
        set_cell_background(t_toc.rows[0].cells[i], "1B365D")
        set_cell_margins(t_toc.rows[0].cells[i], top=100, bottom=100, left=150, right=150)
        p = t_toc.rows[0].cells[i].paragraphs[0]
        if i == 0:
            p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        for r in p.runs:
            r.bold = True
            r.font.color.rgb = RGBColor(0xFF, 0xFF, 0xFF)
            r.font.size = Pt(9.5)

    toc_data = [
        ("P1", "Tema, Latar Belakang, & Tujuan Produk", "Latar belakang masalah UMB, Solusi TemuKampus, 7 Sasaran (G1-G7), Diagram Konteks"),
        ("P2", "Pemodelan Use Case & Proses Bisnis", "4 Aktor, 22 Use Case, Activity Diagram Swimlane, State Machine 5 Status"),
        ("P3", "Perancangan Basis Data Relasional (ERD)", "Skema 22 Tabel, 26 Foreign Key, Kamus Data, Tag Pembekuan erd-v1"),
        ("P4", "Implementasi Enam Halaman Blade", "3 Master Layout, Motif Tiket, Beranda, Detail Event, Auth, Tiket Saya, Wizard, Admin"),
        ("P5", "Fondasi Data, Migration, & Seeder", "17 Migrasi, 12 Backed Enums, Model Scopes, CSV Seeder UMB, Rute Pintas Demo"),
        ("QA", "Penjaminan Mutu & Petunjuk Demo", "Hasil Uji Pest (831 Pass), Larastan Level 6 (0 Error), Pint, WCAG 2.2 AA, Laragon")
    ]

    for row_idx, (c_kode, c_topik, c_lingkup) in enumerate(toc_data, start=1):
        row_cells = t_toc.rows[row_idx].cells
        bg_col = "F9FAFB" if row_idx % 2 == 1 else "FFFFFF"
        for col_idx, text in enumerate([c_kode, c_topik, c_lingkup]):
            row_cells[col_idx].text = text
            row_cells[col_idx].width = toc_widths[col_idx]
            set_cell_background(row_cells[col_idx], bg_col)
            set_cell_margins(row_cells[col_idx], top=80, bottom=80, left=150, right=150)
            p = row_cells[col_idx].paragraphs[0]
            if col_idx == 0:
                p.alignment = WD_ALIGN_PARAGRAPH.CENTER
                p.runs[0].bold = True
            for r in p.runs:
                r.font.size = Pt(9.5)

    add_callout(
        doc,
        "Seluruh artefak kode, skema basis data, dan antarmuka Blade telah diverifikasi secara independen di 3 laptop pengembang (Yoga, Haikal, Lukman) menggunakan stack Laravel 13, PHP 8.5.12+, dan MySQL 8 di Laragon Windows 11.",
        "[STATUS KESIAPAN PROYEK]"
    )

    doc.add_page_break()

    # ==========================================
    # P1: TEMA, LATAR BELAKANG, & TUJUAN PRODUK
    # ==========================================
    add_p_heading("P1: TEMA, LATAR BELAKANG, & TUJUAN PRODUK", "Ruang Lingkup Kebutuhan Sistem, Analisis Permasalahan Kampus, dan Arsitektur Konseptual (PRD)")

    add_subheading("1.1 Latar Belakang Masalah")
    add_body(
        "Universitas Mercu Buana (UMB) menaungi lebih dari 40 organisasi kemahasiswaan aktif yang secara berkala menyelenggarakan berbagai aktivitas akademik dan non-akademik, seperti seminar nasional, lokakarya teknologi, kompetisi, dan latihan kepemimpinan. Namun, berdasarkan riset lapangan tim pengembang, proses publikasi dan registrasi kegiatan saat ini memiliki 3 kendala utama:",
        "Konteks Permasalahan Kampus: "
    )
    add_body(
        "Publikasi acara tersebar di ratusan grup WhatsApp kelas, obrolan angkatan, dan Instagram Story yang berumur pendek dan mudah tertimbun percakapan harian. Mahasiswa kerap melewatkan acara penting yang relevan dengan peminatan studinya atau acara yang menyertakan Satuan Kredit Partisipasi (SKP) karena ketiadaan satu portal katalog terpusat.",
        "1. Fragmentasi Informasi (Broadcast-Chaos): "
    )
    add_body(
        "Setiap kepanitiaan menyusun Google Form pendaftaran masing-masing dengan format pertanyaan berbeda. Mahasiswa dipaksa mengetik ulang Nama Lengkap, NIM, Email, Nomor WhatsApp, Program Studi, dan Fakultas berulang kali setiap kali mendaftar kegiatan. Hal ini memicu tingkat kelelahan pengisian formulir (form-fatigue) dan angka kesalahan ketik (typo) NIM yang merepotkan panitia saat verifikasi door-check dan pencetakan sertifikat.",
        "2. Form-Fatigue & Redundansi Data: "
    )
    add_body(
        "Pada acara berbayar, peserta mengunggah screenshot bukti transfer ke dalam formulir. Panitia pemeriksa kewalahan mencocokkan mutasi rekening bank secara manual, membuka celah manipulasi bukti bayar editan (struk palsu Canva/Photoshop), serta potensi penggunaan satu struk transfer yang sama oleh beberapa pendaftar sekaligus.",
        "3. Verifikasi Bukti Bayar Manual & Rawan Manipulasi: "
    )

    add_subheading("1.2 Solusi Produk: TemuKampus")
    add_body(
        "TemuKampus hadir sebagai platform web enterprise terintegrasi yang menyelesaikan ketiga permasalahan di atas melalui pendekatan Poster-First Discovery, integrasi profil berbasis NIM resmi UMB, pembatasan syarat peserta otomatis (Eligibility Engine), pencegahan pemalsuan bukti transfer via SHA-256 hash matching dan kode pembayaran unik (1-999), serta penerbitan tiket digital berkode acak dengan stempel status interaktif."
    )

    add_subheading("1.3 Tujuh Sasaran Sistem (G1 s.d. G7)")
    add_body("Sistem TemuKampus dirancang untuk mencapai 7 tujuan strategis berikut:")
    goals = [
        ("G1 (Sentralisasi Informasi)", "Mahasiswa dapat menemukan seluruh kegiatan kampus di satu portal terpercaya tanpa harus mencari-cari di grup WhatsApp."),
        ("G2 (Registrasi 1-Klik)", "Mahasiswa terdaftar dapat mendaftar event dalam hitungan detik karena identitas diri telah tersinkronisasi dengan profil NIM."),
        ("G3 (Penyaringan Syarat Otomatis)", "Penyelenggara dapat membatasi peserta (Fakultas, Prodi, Angkatan) secara transparan di awal tanpa seleksi manual."),
        ("G4 (Pemberantasan Bukti Bayar Palsu)", "Dilengkapi kode unik transfer (1-999), deteksi hash SHA-256 bukti ganda, dan antrean verifikasi terpadu."),
        ("G5 (Daftar Hadir Siap Cetak)", "Sistem menerbitkan lembar presensi otomatis yang hanya memuat peserta sah/terkonfirmasi."),
        ("G6 (Tata Kelola Terpantau)", "Superadmin kemahasiswaan memiliki visibilitas penuh atas legalitas ormawa, moderasi event bermasalah, dan statistik kegiatan."),
        ("G7 (Kualitas Enterprise Production-Grade)", "Memenuhi seluruh target penilaian UTS P1-P5 dan UAS dengan standar kode industri, keamanan anti-bocor (BR-13), dan cakupan pengujian otomatis tinggi.")
    ]
    for g_id, g_desc in goals:
        add_body(f"{g_desc}", f"• {g_id}: ")

    add_subheading("1.4 Diagram Konteks Sistem")
    add_body("Diagram konteks berikut mengilustrasikan batasan sistem TemuKampus dalam berinteraksi dengan lingkungan sivitas akademika Universitas Mercu Buana:")
    add_image_box("docs/diagrams/png/01-konteks-sistem.png", "Gambar 1.1: Diagram Konteks Sistem TemuKampus UMB")

    add_callout(
        doc,
        "Prinsip Validasi NIM: Format 11-digit (3 digit kode prodi + 2 digit tahun angkatan) diperiksa di layer aplikasi secara deterministik (Soft Verification). Verifikasi fisik (Hard Verification) dilakukan oleh panitia saat door-check menggunakan pencocokan kartu mahasiswa (KTM).",
        "[PRINSIP ARSITEKTUR KAMPUS]"
    )

    # ==========================================
    # P2: PEMODELAN USE CASE & PROSES BISNIS
    # ==========================================
    add_p_heading("P2: PEMODELAN USE CASE & PROSES BISNIS", "Spesifikasi Fungsional UML, Pembagian Peran Aktor, Alur Aktivitas, dan State Machine (UML)")

    add_subheading("2.1 Definisi 4 Aktor Sistem")
    add_body("Sistem TemuKampus memiliki 4 tingkatan hak akses yang terdefinisi secara ketat:")
    actors = [
        ("1. Tamu (Guest):", " Pengguna anonim yang dapat menjelajahi beranda, melihat katalog acara, membaca detail dan syarat kepesertaan, serta melakukan pendaftaran akun baru."),
        ("2. Mahasiswa UMB (Peserta):", " Pengguna login terverifikasi yang berhak mendaftar acara gratis/berbayar, mengunggah bukti bayar, memantau riwayat tiket di dashboard 'Tiket Saya', membatalkan tiket mandiri sebelum hari-H, dan mengajukan kepengurusan organisasi."),
        ("3. Panitia Ormawa (Admin Event):", " Pengurus lembaga mahasiswa (DPM, BEM, HIMA, UKM) yang memiliki hak membuat draf acara via wizard 4 langkah, mengatur kuota/harga/syarat eligibility, memeriksa antrean bukti transfer (Approve, Revisi, Tolak), dan mengunduh rekap daftar hadir."),
        ("4. Superadmin (Kemahasiswaan):", " Administrator universitas dengan hak menyetujui/menolak pengajuan akun ormawa baru, memoderasi/menyembunyikan acara bermasalah, menangguhkan akun pengguna, dan memantau analitik platform.")
    ]
    for a_title, a_desc in actors:
        add_body(a_desc, a_title)

    add_subheading("2.2 Diagram Use Case Global")
    add_body("Berikut adalah diagram Use Case menyeluruh yang mencakup 22 fungsi bisnis utama sistem TemuKampus:")
    add_image_box("docs/diagrams/png/02-usecase-umum.png", "Gambar 2.1: Diagram Use Case Global TemuKampus (22 Use Case)")

    add_subheading("2.3 Diagram Use Case per Aktor")
    add_body("Untuk memperjelas batasan tanggung jawab, use case dikelompokkan ke dalam 3 diagram spesifik per aktor:")
    add_image_box("docs/diagrams/png/03-usecase-peserta.png", "Gambar 2.2: Diagram Use Case Mahasiswa UMB (Peserta)", width=Inches(5.2))
    add_image_box("docs/diagrams/png/04-usecase-panitia.png", "Gambar 2.3: Diagram Use Case Panitia Ormawa (Admin Event)", width=Inches(5.2))
    add_image_box("docs/diagrams/png/05-usecase-superadmin.png", "Gambar 2.4: Diagram Use Case Superadmin Kemahasiswaan", width=Inches(5.2))

    add_subheading("2.4 Alur Proses Bisnis & Activity Diagram")
    add_body("Proses transaksi pendaftaran event berbayar menghubungkan peserta, engine validasi sistem, dan panitia pemeriksa secara teratur:")
    add_image_box("docs/diagrams/png/06-alur-bisnis-swimlane.png", "Gambar 2.5: Swimlane Alur Transaksi Pendaftaran dan Verifikasi Bukti Bayar")

    add_subheading("2.5 State Machine Diagram Pendaftaran")
    add_body("Siklus status tiket pendaftaran dirancang bersifat deterministik (finite state machine):")
    add_image_box("docs/diagrams/png/10-state-pendaftaran.png", "Gambar 2.6: State Machine Perpindahan Status Pendaftaran Acara", width=Inches(5.0))
    add_body(
        "Keterangan State: (1) pending_verification: Bukti terunggah, menunggu panitia. (2) needs_revision: Bukti buram, peserta diberi kesempatan unggah ulang maksimal 3 kali. (3) confirmed: Pembayaran sah, tiket aktif, link grup WA/Zoom terbuka. (4) rejected: Ditolak permanen. (5) cancelled: Dibatalkan mandiri oleh peserta sebelum acara berlangsung."
    )

    add_callout(
        doc,
        "Aturan Bisnis BR-13 (Kerahasiaan Tautan): Link WhatsApp Group dan URL Meeting Online hanya dirender ke dalam HTML tiket apabila pendaftaran berstatus 'confirmed'. Hal ini menjamin keamanan privasi ruang diskusi internal dari akses liar peserta yang belum terverifikasi.",
        "[KEAMANAN PRIVASI & INTEGRITAS DATA (BR-13)]"
    )

    # ==========================================
    # P3: PERANCANGAN BASIS DATA RELASIONAL (ERD)
    # ==========================================
    add_p_heading("P3: PERANCANGAN BASIS DATA RELASIONAL (ERD)", "Skema Relasional Database, Kamus Data, Foreign Key, dan Pembekuan Skema (Tag erd-v1)")

    add_subheading("3.1 Diagram ERD Relasional")
    add_body(
        "Basis data TemuKampus dirancang dengan standar relasional MySQL 8 InnoDB (utf8mb4_unicode_ci). Skema mencakup 22 tabel (14 tabel domain, 7 tabel bawaan framework, dan 1 tabel cache lock). Skema ini telah dibekukan secara resmi oleh tim pada Git Tag erd-v1."
    )
    add_image_box("docs/diagrams/png/16-erd.png", "Gambar 3.1: Entity-Relationship Diagram (ERD) Relasional TemuKampus")

    add_subheading("3.2 Kamus Data Tabel Domain Inti")

    # Table 1: users
    add_body("Menyimpan seluruh data akun pengguna dari ketiga tingkatan peran.", "1. Tabel users: ")
    t_users = doc.add_table(rows=6, cols=4)
    t_users.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_borders(t_users)
    u_headers = ["Kolom", "Tipe Data", "Atribut / Key", "Keterangan"]
    u_widths = [Inches(1.2), Inches(1.8), Inches(1.5), Inches(2.0)]
    
    for i, h in enumerate(u_headers):
        t_users.rows[0].cells[i].text = h
        t_users.rows[0].cells[i].width = u_widths[i]
        set_cell_background(t_users.rows[0].cells[i], "1B365D")
        set_cell_margins(t_users.rows[0].cells[i], top=100, bottom=100, left=120, right=120)
        p = t_users.rows[0].cells[i].paragraphs[0]
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        for r in p.runs:
            r.bold = True
            r.font.color.rgb = RGBColor(0xFF, 0xFF, 0xFF)
            r.font.size = Pt(9)
            
    u_data = [
        ("id", "BIGINT UNSIGNED", "PK, Auto Inc", "Identitas unik pengguna"),
        ("email", "VARCHAR(255)", "Unique, Not Null", "Email login pengguna"),
        ("role", "ENUM('user','admin','superadmin')", "Not Null", "Peran akun (Default: user)"),
        ("account_type", "ENUM('umb','external')", "Not Null", "Mahasiswa UMB vs Sivitas Luar"),
        ("nim", "CHAR(11)", "Unique, Nullable", "11 Digit NIM resmi mahasiswa UMB")
    ]
    for r_idx, row_vals in enumerate(u_data, start=1):
        for c_idx, val in enumerate(row_vals):
            t_users.rows[r_idx].cells[c_idx].text = val
            t_users.rows[r_idx].cells[c_idx].width = u_widths[c_idx]
            set_cell_background(t_users.rows[r_idx].cells[c_idx], "F9FAFB" if r_idx % 2 == 1 else "FFFFFF")
            set_cell_margins(t_users.rows[r_idx].cells[c_idx], top=80, bottom=80, left=120, right=120)
            p = t_users.rows[r_idx].cells[c_idx].paragraphs[0]
            for r in p.runs:
                r.font.size = Pt(9)

    doc.add_paragraph().paragraph_format.space_after = Pt(4)

    # Table 2: events
    add_body("Menyimpan data master acara, kuota, harga, dan pembatasan audiens.", "2. Tabel events: ")
    t_events = doc.add_table(rows=7, cols=4)
    t_events.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_borders(t_events)
    for i, h in enumerate(u_headers):
        t_events.rows[0].cells[i].text = h
        t_events.rows[0].cells[i].width = u_widths[i]
        set_cell_background(t_events.rows[0].cells[i], "1B365D")
        set_cell_margins(t_events.rows[0].cells[i], top=100, bottom=100, left=120, right=120)
        p = t_events.rows[0].cells[i].paragraphs[0]
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        for r in p.runs:
            r.bold = True
            r.font.color.rgb = RGBColor(0xFF, 0xFF, 0xFF)
            r.font.size = Pt(9)
            
    e_data = [
        ("id", "BIGINT UNSIGNED", "PK, Auto Inc", "Identitas unik event"),
        ("organization_id", "BIGINT UNSIGNED", "FK (Restrict)", "Organisasi penyelenggara acara"),
        ("title", "VARCHAR(200)", "Not Null", "Judul kegiatan kampus"),
        ("slug", "VARCHAR(220)", "Unique, Not Null", "Slug URL untuk rute publik /e/{slug}"),
        ("quota", "INT UNSIGNED", "Nullable", "Batas kuota slot (NULL = tanpa batas)"),
        ("is_paid / price", "BOOLEAN / INT UNSIGNED", "Not Null", "Status berbayar dan nominal rupiah")
    ]
    for r_idx, row_vals in enumerate(e_data, start=1):
        for c_idx, val in enumerate(row_vals):
            t_events.rows[r_idx].cells[c_idx].text = val
            t_events.rows[r_idx].cells[c_idx].width = u_widths[c_idx]
            set_cell_background(t_events.rows[r_idx].cells[c_idx], "F9FAFB" if r_idx % 2 == 1 else "FFFFFF")
            set_cell_margins(t_events.rows[r_idx].cells[c_idx], top=80, bottom=80, left=120, right=120)
            p = t_events.rows[r_idx].cells[c_idx].paragraphs[0]
            for r in p.runs:
                r.font.size = Pt(9)

    doc.add_paragraph().paragraph_format.space_after = Pt(4)

    # Table 3: registrations
    add_body("Menyimpan data pendaftaran transaksi tiket, status, dan bukti transfer.", "3. Tabel registrations: ")
    t_regs = doc.add_table(rows=6, cols=4)
    t_regs.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_borders(t_regs)
    for i, h in enumerate(u_headers):
        t_regs.rows[0].cells[i].text = h
        t_regs.rows[0].cells[i].width = u_widths[i]
        set_cell_background(t_regs.rows[0].cells[i], "1B365D")
        set_cell_margins(t_regs.rows[0].cells[i], top=100, bottom=100, left=120, right=120)
        p = t_regs.rows[0].cells[i].paragraphs[0]
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        for r in p.runs:
            r.bold = True
            r.font.color.rgb = RGBColor(0xFF, 0xFF, 0xFF)
            r.font.size = Pt(9)
            
    r_data = [
        ("ticket_code", "VARCHAR(32)", "Unique, Not Null", "Kode tiket unik global (contoh: TK-9B8A7C6D)"),
        ("event_id / user_id", "BIGINT UNSIGNED", "FK (Restrict)", "Relasi many-to-one ke event & user"),
        ("status", "ENUM(...)", "Not Null", "5 State status (pending, revision, confirmed, etc.)"),
        ("payment_amount", "INT UNSIGNED", "Nullable", "Nominal transfer tepat (Harga + Kode unik)"),
        ("payment_proof_hash", "CHAR(64)", "Nullable", "Hash SHA256 file bukti bayar untuk cegah duplikasi")
    ]
    for r_idx, row_vals in enumerate(r_data, start=1):
        for c_idx, val in enumerate(row_vals):
            t_regs.rows[r_idx].cells[c_idx].text = val
            t_regs.rows[r_idx].cells[c_idx].width = u_widths[c_idx]
            set_cell_background(t_regs.rows[r_idx].cells[c_idx], "F9FAFB" if r_idx % 2 == 1 else "FFFFFF")
            set_cell_margins(t_regs.rows[r_idx].cells[c_idx], top=80, bottom=80, left=120, right=120)
            p = t_regs.rows[r_idx].cells[c_idx].paragraphs[0]
            for r in p.runs:
                r.font.size = Pt(9)

    add_subheading("3.3 Integritas Referensial & 26 Foreign Key")
    add_body(
        "Untuk mencegah data yatim (orphaned records) dan menjaga keabsahan riwayat transaksi tiket, sistem menerapkan 26 foreign key eksplisit dengan kebijakan ON DELETE RESTRICT pada seluruh transaksi pendaftaran. Acara yang telah memiliki pendaftar dilarang dihapus permanen dari basis data dan hanya dapat di-soft-delete (deleted_at IS NOT NULL)."
    )

    # ==========================================
    # P4: IMPLEMENTASI ENAM HALAMAN BLADE
    # ==========================================
    add_p_heading("P4: IMPLEMENTASI ENAM HALAMAN BLADE & SISTEM DESAIN", "Master Layout, Desain Anti-Slop Khas Tiket, dan Implementasi Antarmuka 6 Halaman Wajib UTS")

    add_subheading("4.1 Master Layout & Standar Desain Anti-Slop")
    add_body(
        "Aplikasi dibangun menggunakan 3 Master Layout terpadu: (1) layouts/app untuk area publik & peserta, (2) layouts/auth untuk form otentikasi bertema tiket, dan (3) layouts/panel untuk dashboard operasional panitia/superadmin. Seluruh halaman mengadopsi motif tiket bertakik (x-ticket), stempel miring (x-stamp), dan mematuhi standar aksesibilitas WCAG 2.2 Level AA (bebas scroll horizontal di layar 360 px, target sentuh minimal 44 px, dan kontras warna aman)."
    )

    add_subheading("4.2 Halaman 1: Beranda Publik (Route: /)")
    add_body("Menampilkan hero poster bertumpuk dinamis, filter cepat sekali-klik (Gratis, Ber-SKP, Kategori), pencarian teks, dan section terpersonalisasi 'Cocok untuk Kamu' khusus mahasiswa login:")
    add_image_box("docs/screenshots/beranda-1440.png", "Gambar 4.1: Halaman Beranda Publik Desktop (1440 px)")
    add_image_box("docs/screenshots/beranda-360.png", "Gambar 4.2: Halaman Beranda Tampilan Layar Ponsel (360 px)", width=Inches(3.2))

    add_subheading("4.3 Halaman 2: Detail Acara & Panel CTA (Route: /e/{slug})")
    add_body("Menampilkan poster 4:5 zoomable, jadwal, kuota dinamis, deskripsi Markdown aman, serta Panel CTA deterministik yang menangani 11 state evaluasi (Guest, Profil Belum Lengkap, Kuota Penuh, hingga Tombol Daftar). Dilengkapi sticky bar di mobile:")
    add_image_box("docs/screenshots/detail-event-1440.png", "Gambar 4.3: Halaman Detail Acara & Panel Tiket CTA Desktop (1440 px)")
    add_image_box("docs/screenshots/detail-event-360.png", "Gambar 4.4: Halaman Detail Acara Tampilan Mobile Sticky Bar (360 px)", width=Inches(3.2))

    add_subheading("4.4 Halaman 3: Masuk & Registrasi Akun NIM (Route: /login, /register)")
    add_body("Formulir otentikasi headless Fortify bertema kartu tiket split. Dilengkapi fitur penurunan nama program studi dan angkatan secara real-time saat pengguna mengetik 11 digit NIM UMB:")
    add_image_box("docs/screenshots/login-1440.png", "Gambar 4.5: Form Masuk Akun Mahasiswa / Panitia (Login)")
    add_image_box("docs/screenshots/register-1440.png", "Gambar 4.6: Form Registrasi Akun dengan Penurunan Prodi NIM Otomatis")

    add_subheading("4.5 Halaman 4: Manajemen Tiket Saya (Route: /tiket, /tiket/{code})")
    add_body("Dashboard tiket peserta dengan klasifikasi 4 tab status teratur (Akan Datang, Menunggu, Selesai, Dibatalkan) dan e-tiket perforasi berstempel status:")
    add_image_box("docs/screenshots/tiket-saya-1440.png", "Gambar 4.7: Daftar Tab Dashboard 'Tiket Saya'")
    add_image_box("docs/screenshots/tiket-detail-1440.png", "Gambar 4.8: Detail Lembar Tiket Perforasi Berstempel Digital")

    add_subheading("4.6 Halaman 5: Wizard Pembuatan Acara Panitia (Route: /panitia/acara/buat)")
    add_body("Wizard interaktif 4 langkah (Info Dasar, Waktu & Lokasi, Syarat Peserta, Biaya) dengan komponen Live Ticket Preview yang memperbarui kartu secara otomatis:")
    add_image_box("docs/screenshots/panitia-wizard-1440.png", "Gambar 4.9: Wizard 4 Langkah Pembuatan Acara Panitia")

    add_subheading("4.7 Halaman 6: Dashboard Analitik Superadmin (Route: /admin)")
    add_body("Pusat kendali universitas memuat 4 kartu statistik utama, grafik tren pendaftaran 30 hari, peninjauan pengajuan ormawa baru, dan audit data:")
    add_image_box("docs/screenshots/admin-dashboard-1440.png", "Gambar 4.10: Dashboard Analitik Kemahasiswaan Superadmin")

    add_subheading("4.8 Galeri Komponen UI Pengembang (Route: /_dev/komponen)")
    add_body("Halaman pratinjau komponen desain UI internal yang memastikan kepatuhan desain konsisten bagi seluruh tim:")
    add_image_box("docs/screenshots/dev-komponen-1440.png", "Gambar 4.11: Galeri Komponen Desain Khas TemuKampus (/_dev/komponen)")

    # ==========================================
    # P5: FONDASI DATA, MIGRATION, ELOQUENT, & SEEDER
    # ==========================================
    add_p_heading("P5: FONDASI DATA, MIGRATION, ELOQUENT, & SEEDER", "Struktur 17 Migrasi, 12 PHP Backed Enums, Model Eloquent, Seeder Riil UMB, dan Rute Demo")

    add_subheading("5.1 Struktur Berkas Migrasi Database")
    add_body("Basis data dibangun secara reproducible menggunakan 17 berkas migrasi kronologis:")
    migrations = [
        "0001_01_01_000000_create_users_table (Tabel pengguna & autentikasi)",
        "2026_10_28_000001_create_faculties_table (Master data 6 fakultas UMB)",
        "2026_10_28_000002_create_study_programs_table (Master data 17 prodi S1 UMB)",
        "2026_10_28_000003_create_categories_table (9 Kategori acara kampus)",
        "2026_10_28_000004_add_temukampus_columns_to_users_table (NIM, prodi, no HP, role)",
        "2026_10_28_000005_create_organizations_table (DPM, BEM, HIMA, UKM)",
        "2026_10_28_000008_create_events_table (Master acara, jadwal, kuota, harga)",
        "2026_10_28_000009_create_event_faculties_table (Pivot pembatasan fakultas)",
        "2026_10_28_000010_create_event_study_programs_table (Pivot pembatasan prodi)",
        "2026_10_28_000012_create_registrations_table (Transaksi tiket, bukti bayar)",
        "2026_10_28_000013_create_registration_status_logs_table (Audit trail status tiket)"
    ]
    for m in migrations:
        add_body(m, "• ")

    add_subheading("5.2 Implementasi 12 PHP Backed Enums")
    add_body("Seluruh konstanta menggunakan fitur PHP 8.5 Backed Enum untuk menjamin tipe data aman dan mencegah kesalahan string acak:")
    enums_list = [
        ("Role", "User, Admin, Superadmin"),
        ("AccountType", "Umb (Mahasiswa resmi), External (Sivitas Luar)"),
        ("EventFormat", "Offline, Online, Hybrid"),
        ("EventStatus", "Draft, Published, Cancelled"),
        ("RegistrationStatus", "PendingVerification, NeedsRevision, Confirmed, Rejected, Cancelled"),
        ("RegistrationGateState", "11 State evaluasi tombol CTA pendaftaran")
    ]
    for en, ed in enums_list:
        add_body(f"{ed}", f"• Enum {en}: ")

    add_subheading("5.3 Model Eloquent & Query Scopes Khusus")
    add_body(
        "Model Eloquent dilengkapi relasi lengkap (hasMany, belongsTo, belongsToMany), casting atribut enum otomatis, serta query scopes efisien: scopeVisible(), scopeUpcoming(), dan scopeEligibleFor(User $user). Sistem juga mengaktifkan Model::preventLazyLoading(! app()->isProduction()) untuk mendeteksi dan mencegah masalah performa N+1 queries."
    )

    add_subheading("5.4 Seeding Data Referensi Kampus UMB & DemoSeeder")
    add_body("Sistem mengimpor data nyata lingkungan Universitas Mercu Buana melalui file CSV:")
    add_body("FASILKOM, Fakultas Teknik, Fakultas Ekonomi & Bisnis, Fasilkom, Fakultas Psikologi, FDSK.", "• 6 Fakultas UMB: ")
    add_body("17 Program studi lengkap dengan prefix 3 digit kode NIM (misal: 415 = Teknik Informatika, 418 = Sistem Informasi).", "• 17 Program Studi S1: ")
    add_body("BEM UMB, DPM, seluruh HIMA prodi, UKM/UKK (OASE, Resimen Mahasiswa, Basket, Pramuka, dll.).", "• 41 Organisasi Mahasiswa Aktif: ")
    add_body("Membuat 47 organisasi, 8 panitia, 80 peserta, 18 event kampus realistis, dan 300 pendaftaran dalam hitungan detik via perintah: php artisan migrate:fresh --seed.", "• DemoSeeder: ")

    add_subheading("5.5 Rute Pintas Demo Pengujian Dosen (/_dev/masuk/{id})")
    add_body("Tersedia rute pengujian instan (hanya aktif di lingkungan dev lokal) untuk mempermudah evaluasi dosen tanpa harus logout-login manual:")
    add_body("Akses http://temukampus.test/_dev/masuk/1 (Akses penuh moderasi dan statistik universitas)", "• Login Superadmin: ")
    add_body("Akses http://temukampus.test/_dev/masuk/2 (Akses manajemen wizard event dan verifikasi tiket panitia)", "• Login Panitia BEM/HIMA: ")
    add_body("Akses http://temukampus.test/_dev/masuk/10 (Akses pendaftaran event dan dashboard riwayat Tiket Saya)", "• Login Mahasiswa Peserta: ")

    # ==========================================
    # RINGKASAN QUALITY ASSURANCE
    # ==========================================
    add_p_heading("PENJAMINAN MUTU & PETUNJUK DEMO", "Audit Otomatis Pest, Analisis Statis Larastan Level 6, Standar Format Pint, dan Panduan Menjalankan di Laragon")

    add_subheading("Hasil Uji Kualitas Otomatis")
    qa_points = [
        ("Pengujian Otomatis Pest 5.3:", " 831 pengujian (3.518 assertions) Lulus 100% (0 errors, 0 failures). Menjaga seluruh aturan bisnis kuota, IDOR otorisasi, dan format NIM."),
        ("Analisis Statis Larastan:", " Level 6 Lulus dengan 0 kesalahan tipe data pada seluruh kode PHP."),
        ("Format Gaya Kode Pint:", " Lolos standar resmi preset Laravel dan PSR-12."),
        ("Aksesibilitas WCAG 2.2 AA:", " Lolos audit kontras warna, ukuran sentuh tombol mobile minimal 44 px, bebas scroll horizontal di layar ponsel 360 px, serta dukungan prefers-reduced-motion."),
        ("Tag Rilis Baseline UTS:", " Seluruh fondasi P1-P5 telah dikunci secara permanen di tag Git v0.1-uts.")
    ]
    for q_t, q_d in qa_points:
        add_body(q_d, f"• {q_t}")

    add_subheading("Panduan Menjalankan Aplikasi di Laragon (Windows)")
    add_body("Langkah instalasi mandiri untuk mendemonstrasikan proyek di server lokal:")
    steps = [
        "1. Pastikan Laragon aktif (Apache/Nginx & MySQL 8.4) dengan PHP versi 8.5.12+ (Thread Safe).",
        "2. Masuk ke root proyek: cd C:\\laragon\\www\\temukampus",
        "3. Pastikan konfigurasi .env aktif: Copy-Item .env.example .env lalu jalankan php artisan key:generate",
        "4. Sinkronkan dependensi: composer install dan npm install",
        "5. Bangun ulang basis data lokal & isi seeder demo: php artisan migrate:fresh --seed",
        "6. Hubungkan storage file: php artisan storage:link",
        "7. Build aset antarmuka: npm run build",
        "8. Buka browser dan kunjungi: http://temukampus.test (atau via php artisan serve)."
    ]
    for s in steps:
        add_body(s)

    # Save docx
    output_path = os.path.join("docs", "LAPORAN-UTS-PEMWEB-ENTERPRISE.docx")
    doc.save(output_path)
    print(f"SUCCESS: Document created at {output_path}")

if __name__ == "__main__":
    create_document()
