# Walkthrough Record — Program sampai Kalender WS1

> **Draf terkait:** [`Walkthrough_Record_2026-09-09_Step1-4.md`](Walkthrough_Record_2026-09-09_Step1-4.md) (parsial, Step 1–4) dan [`ori_Walkthrough_Record_2026-09-09.md`](ori_Walkthrough_Record_2026-09-09.md) (template asli).

**WP:** W1-WP-02 / A02.2–A02.4

**Tanggal mulai:** 9 September 2026

**Status:** 🟡 BERJALAN

## Identitas walkthrough

| Elemen | Nilai |
|---|---|
| Pengguna/PIC | Anggi |
| Peran dalam kasus | PIC Program |
| Sistem utama | WS1 (`ws1-yakobus.theprime.id`) |
| Program contoh | MPLS (ID: 381) — Unit SD |
| Approver yang terlibat | Kepala Unit SD (YP. Wahyu Gunawan) & PLH (Chen Juliana) |
| Calendar owner/admin | Consumer REST API Penjadwalan (`PenjadwalanProjectApiController`) |

## Catatan langkah aktual

| # | Pertanyaan | Jawaban |
|---:|---|---|
| 1 | Program nyata yang digunakan | **MPLS — Unit SD (ID: 381)**. Dipilih karena memiliki siklus *end-to-end* lengkap (Status: `DIAPPROVE_PLH`, LPJ: `DIAPPROVE_EXECUTIVE_DIRECTOR`, Project Report: `DIAPPROVE_PLH`). |
| 2 | Cara login yang digunakan | Login via SSO Yakobus (`/auth/sso`) atau form login WS1 sebagai PIC unit SD (`rebeka_fibriana@mail.com`). |
| 3 | Langkah dari pembuatan sampai approval | • **1. Desain:** PIC membuat draf proker & anggaran (`PENDING`) → submit (`DIAJUKAN`). Jika ditolak Kepala Unit (`DIREJECT_KEPALA_UNIT`) atau PLH (`DIREJECT_PLH`), status kembali terbuka untuk direvisi PIC lalu disubmit ulang (`DIAJUKAN`). Jika disetujui Kepala Unit (`DIAPPROVE_KEPALA_UNIT`) → diteruskan ke Yayasan (`DIAJUKAN_KE_PLH`) → disetujui PLH (`DIAPPROVE_PLH`) sebagai gerbang pembuka fase Perencanaan.<br>• **2. Perencanaan:** PIC mengajukan proposal anggaran event (`DIAJUKAN`). Jika ditolak Kepala Unit (`DIREJECT_KEPALA_UNIT`) atau Keuangan (`DIREJECT_FINANCE`), PIC merevisi anggaran lalu submit ulang. Jika disetujui Keuangan (`DIAPPROVE_FINANCE`) dan jadwal disetujui (`StatusPerencanaan: APPROVED`), event siap persiapan (jika jadwal ditolak: `REJECTED` → PIC revisi jadwal & resubmit).<br>• **3. Persiapan:** PIC menyelesaikan linimasa persiapan → mengajukan pencairan dana Kas/Transfer (`DIAJUKAN_KE_FINANCE`). Jika ditolak Keuangan (`DIREJECT_FINANCE`), form pencairan otomatis terbuka kembali untuk diedit PIC lalu diajukan ulang → disetujui Keuangan (`DIAPPROVE_FINANCE`) untuk pencairan dana.<br>• **4. Pelaksanaan:** PIC mencatat realisasi faktual lapangan (rundown aktual, kehadiran peserta/panitia, output kunci). Jika kelengkapan belum terpenuhi, submit terblokir (*gate validation*); setelah lengkap, PIC menekan submit pelaksanaan kegiatan (`pelaksanaan_submitted_at`).<br>• **5. Pelaporan & LPJ:** PIC mengunggah nota/realisasi belanja LPJ (`DIAJUKAN`). Jika ditolak Kepala Unit (`DIREJECT_KEPALA_UNIT`), Keuangan (`DIREJECT_FINANCE`), atau PLH (`DIREJECT_EXECUTIVE_DIRECTOR`), sistem me-rollback kalkulasi Cash In/Defisit dan PIC merevisi nota untuk disubmit ulang (`DIAJUKAN`). Jika disetujui penuh hingga Direktur Eksekutif (`DIAPPROVE_EXECUTIVE_DIRECTOR`), PIC mengajukan laporan akhir di Project Report (`Submitted`). Jika Project Report ditolak (`DIREJECT_KEPALA_UNIT`/`DIREJECT_PLH`), laporan kembali dapat direvisi → disetujui penuh PLH (`DIAPPROVE_PLH`). |
| 4 | Cara Program masuk kalender | Data jadwal di `tanggal_frekuensi_pelaksanaan_projects` otomatis didistribusikan ke sistem kalender melalui REST API Penjadwalan: `GET /api/projects` atau `GET /api/projects/SD` (`PenjadwalanProjectApiController`). API mengekstrak data *occurrence* event, kategori outcome (Minat Bakat/`cat-3`), sasaran jenjang/kelas siswa, dan pagu anggaran. Sistem kalender ini terintegrasi langsung dengan mesin otomatisasi pendeteksi konflik jadwal (*Conflict Matrix Engine*) untuk mencegah bentrok waktu kegiatan antar-unit, serta sinkronisasi prioritas dan kategori penanggalan terpusat di tingkat yayasan. |
| 5 | Login, hop, dan input ulang | **0 hop eksternal** (tidak perlu buka Google Calendar/Excel). **0 input ulang** (jadwal otomatis terbaca API). Hop internal hanya perpindahan antar-halaman (Proker → LPJ → Report). |
| 6 | Aturan eligible/tidak eligible | **Eligible:** Proker approved (`DIAPPROVE_PLH`), tanggal frekuensi aktif (`is_active = 1`), dan lolos hak akses unit.<br>**Tidak Eligible:** Masih Draft/Ditolak, data non-aktif/dihapus, atau tersaring filter parameter API (`has_budget`, `bukan_peserta_didik`). |
| 7 | Tiga pain/exception prioritas | 1. Overhead approval LPJ bertahap pada kegiatan multi-frekuensi harian.<br>2. Risiko bentrok jadwal baru jika terjadi *reschedule* pasca proker disetujui.<br>3. Batas waktu (*lead time*) pengajuan pencairan dana yang ketat (minimal H-3 hari kerja untuk kas / H-1 untuk transfer) sebelum hari-H acara agar dana operasional siap digunakan. |
| 8 | 

## Definition of Done walkthrough

- [x] PIC pengguna nyata ditetapkan — Anggi.
- [x] Sistem utama ditetapkan — WS1.
- [x] Satu Program nyata dipilih.
- [x] Langkah dan hand-off aktual dicatat.
- [x] Login, hop, dan re-entry aktual dicatat.
- [x] Eligibility serta owner relasi kalender dijelaskan.
- [x] Tiga pain/exception prioritas dipilih.
- [x] Temuan direkonsiliasi ke AS-IS, baseline, dan Pain Map.
- [ ] Erwan mereview hasil walkthrough.
