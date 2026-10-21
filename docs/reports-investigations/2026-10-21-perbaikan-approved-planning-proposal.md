# Perbaikan Approved Planning berbasis proposal

## Metadata

- Tanggal: 21 Oktober 2026, Asia/Jakarta.
- Status: selesai dan terverifikasi.
- Modul: Dashboard Budget, scorecard, grafik, monitoring, rekap PDF/Excel.

## Ringkasan

Toggle `Approved Planning` sekarang mempertahankan perilaku lama saat nonaktif. Saat aktif, nominal Planning hanya dihitung untuk event yang memiliki proposal dengan status final `readyForPersiapan()`: Approved Finance, Approved Head of Unit, atau Approved Unit. Proposal belum ada, masih diajukan, dieskalasi, atau ditolak tidak dihitung.

## Implementasi

- Aturan dipusatkan pada `BudgetPhaseCalculator::approvedPlanningEventIds()`.
- Calculator dan subquery Planning memakai daftar event proposal approved.
- Scorecard, grafik bulanan/kategori/fase, sumber dana, Top Projects, monitoring, detail modal, cetak, PDF, dan Excel menerima aturan yang sama melalui `strict_planning`.
- Label toggle dan keterangan keluaran menjelaskan bahwa filter berarti proposal disetujui.
- Design, Preparation, dan Reporting tidak diubah oleh toggle ini.

## Verifikasi

- Targeted: **77 test, 564 assertion lulus**.
- Full suite: **1.139 test, 6.187 assertion lulus, 0 failure/error**.
- Regression mencakup transisi toggle nonaktif → aktif → nonaktif, proposal pending/rejected, kartu, grafik, monitoring, detail, PDF, dan Excel.
- Tidak ada perubahan data produksi.
