# Walkthrough Record — Program sampai Kalender WS1

> ⚠️ **DRAFT PARSIAL (Step 1–4).** Versi lengkap: [`Walkthrough_Record_2026-09-09.md`](Walkthrough_Record_2026-09-09.md). Baris 5–7 pada tabel masih kosong.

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
| 5 | Login, hop, dan input ulang | — |
| 6 | Aturan eligible/tidak eligible | — |
| 7 | Tiga pain/exception prioritas | — |
| 8 | Cara menemukan SOP | — |

## Definition of Done walkthrough

- [x] PIC pengguna nyata ditetapkan — Anggi.
- [x] Sistem utama ditetapkan — WS1.
- [x] Satu Program nyata dipilih.
- [x] Langkah dan hand-off aktual dicatat.
- [ ] Login, hop, dan re-entry aktual dicatat.
- [ ] Eligibility serta owner relasi kalender dijelaskan.
- [ ] Tiga pain/exception prioritas dipilih.
- [ ] Temuan direkonsiliasi ke AS-IS, baseline, dan Pain Map.
- [ ] Erwan mereview hasil walkthrough.
