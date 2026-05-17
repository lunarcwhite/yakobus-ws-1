// Generate full HTML preview document untuk Panduan Guru

function escapeHtml(s) {
  return String(s ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/\n/g, '<br/>');
}

function buildPreviewHtml(d) {
  const sectionTitle = (no, title) =>
    `<h2 class="sec"><span class="sec-no">${escapeHtml(no)}</span>${escapeHtml(title)}</h2>`;
  const subTitle = (t) => `<h3 class="sub">${escapeHtml(t)}</h3>`;

  const cover = `
    <section class="page cover">
      <div class="cover-frame">
        <div class="cover-stamp">${escapeHtml(d.schoolInfo.brand)}</div>
        <h1 class="cover-title">PANDUAN GURU</h1>
        <div class="cover-sub">${escapeHtml(d.schoolInfo.name)}</div>
        <div class="cover-year">TAHUN AJARAN ${escapeHtml(d.schoolInfo.academic_year)}</div>
        <div class="cover-motto">${escapeHtml(d.schoolInfo.motto)}</div>
        <div class="cover-foot">
          <p>${escapeHtml(d.schoolInfo.yayasan)}</p>
          <p>Kepala Sekolah: ${escapeHtml(d.schoolInfo.kepala_sekolah)}</p>
        </div>
      </div>
    </section>`;

  const pengantar = `
    <section class="page">
      ${sectionTitle('A.', 'Pengantar Kepala Sekolah')}
      <div class="prose">${escapeHtml(d.pengantar)}</div>
    </section>`;

  const visiMisi = `
    <section class="page">
      ${sectionTitle('BAB I', 'Visi Misi dan GREAT Yakobian')}
      ${subTitle('I.A. Visi Sekolah')}
      <p class="lead">${escapeHtml(d.visiMisi.visi)}</p>
      ${subTitle('I.B. Misi Sekolah')}
      <ol class="ord">${d.visiMisi.misi.map((m) => `<li>${escapeHtml(m)}</li>`).join('')}</ol>
      ${subTitle('I.C. GREAT Yakobian')}
      <div class="great-grid">
        ${d.greatYakobian.map((g) => `
          <div class="great-card">
            <div class="great-letter">${escapeHtml(g.key)}</div>
            <div>
              <div class="great-title">${escapeHtml(g.title)}</div>
              <p>${escapeHtml(g.desc)}</p>
            </div>
          </div>`).join('')}
      </div>
    </section>`;

  const waliKelas = `
    <section class="page">
      ${sectionTitle('II.A.', 'Formasi Wali Kelas')}
      <table class="data">
        <thead><tr><th>No</th><th>Kelas</th><th>L</th><th>P</th><th>Jml</th><th>Wali Kelas</th></tr></thead>
        <tbody>${d.waliKelas.map((r, i) => `
          <tr><td class="c">${i+1}</td><td><b>${escapeHtml(r.kelas)}</b></td><td class="c">${escapeHtml(r.l)}</td><td class="c">${escapeHtml(r.p)}</td><td class="c"><b>${escapeHtml(r.jml)}</b></td><td>${escapeHtml(r.wali)}</td></tr>`).join('')}
        </tbody>
      </table>
    </section>`;

  const tugasMengajar = `
    <section class="page">
      ${sectionTitle('II.B.', 'Pembagian Tugas Mengajar')}
      <table class="data compact">
        <thead><tr><th>No</th><th>Nama Guru</th><th>Tugas Utama</th><th>X</th><th>XI</th><th>XII</th><th>Lintas</th><th>Jml</th></tr></thead>
        <tbody>${d.tugasMengajar.map((r, i) => `
          <tr><td class="c">${i+1}</td><td><b>${escapeHtml(r.nama)}</b></td><td>${escapeHtml(r.tugas)}</td><td class="c">${escapeHtml(r.jp_x || '-')}</td><td class="c">${escapeHtml(r.jp_xi || '-')}</td><td class="c">${escapeHtml(r.jp_xii || '-')}</td><td class="c">${escapeHtml(r.lintas || '-')}</td><td class="c"><b>${escapeHtml(r.jml)}</b></td></tr>`).join('')}
        </tbody>
      </table>
    </section>`;

  const struktural = `
    <section class="page">
      ${sectionTitle('II.C.', 'Penugasan Struktural dan Penugasan Khusus Guru')}
      <table class="data">
        <thead><tr><th>No</th><th>Nama Guru</th><th>Penugasan</th></tr></thead>
        <tbody>${d.struktural.map((r, i) => `<tr><td class="c">${i+1}</td><td><b>${escapeHtml(r.nama)}</b></td><td>${escapeHtml(r.tugas)}</td></tr>`).join('')}</tbody>
      </table>
    </section>`;

  const target = `
    <section class="page">
      ${sectionTitle('II.E.', 'Target Pencapaian Tahun Ajaran')}
      <table class="data compact">
        <thead><tr><th style="width:30px">No</th><th>Capaian</th><th>Strategi</th><th>Indikator Keberhasilan</th></tr></thead>
        <tbody>${d.target.map((t, i) => `
          <tr>
            <td class="c">${i+1}</td>
            <td><b>${escapeHtml(t.capaian)}</b></td>
            <td><ol class="ord small">${t.strategi.map((s) => `<li>${escapeHtml(s)}</li>`).join('')}</ol></td>
            <td><ol class="ord small">${t.indikator.map((s) => `<li>${escapeHtml(s)}</li>`).join('')}</ol></td>
          </tr>`).join('')}
        </tbody>
      </table>
    </section>`;

  const enabledCats = (d.eventCategories || []).filter((c) => c.enabled);
  const totalEvents = enabledCats.reduce((a, c) => a + (c.count || 0), 0);
  const conflictsBlock = (d.showConflicts && d.conflicts && d.conflicts.length) ? `
    <h3 class="sub" style="margin-top:18px;">Potensi Bentrok Jadwal</h3>
    <table class="data compact">
      <thead><tr><th style="width:28%;">Periode</th><th>Kegiatan yang Berimpit</th></tr></thead>
      <tbody>${d.conflicts.map((cf) => `
        <tr>
          <td><b>${escapeHtml(cf.periode)}</b></td>
          <td><ul class="bul" style="margin:0;padding-left:16px;">${cf.events.map((e) => `<li>${escapeHtml(e)}</li>`).join('')}</ul></td>
        </tr>
      `).join('')}</tbody>
    </table>
  ` : '';

  const kaldik = `
    <section class="page">
      ${sectionTitle('II.F.', 'Kalender Pendidikan (Tentatif)')}
      <p class="muted" style="font-size:11px;margin:0 0 12px 0;">
        Ringkasan kategori kegiatan tahun pelajaran <b>${escapeHtml(d.schoolInfo.tahunAjaran || '')}</b>.
        Detail tanggal lengkap mengikuti <b>Lampiran Kalender Pendidikan</b> yang dibagikan terpisah.
      </p>

      <div class="kal-stats">
        <div class="kal-stat-box"><div class="kal-stat-num">${enabledCats.length}</div><div class="kal-stat-lbl">Kategori Aktif</div></div>
        <div class="kal-stat-box"><div class="kal-stat-num">${totalEvents}</div><div class="kal-stat-lbl">Total Event</div></div>
        <div class="kal-stat-box"><div class="kal-stat-num" style="font-size:14px;">Juli 2024<br>— Juni 2025</div><div class="kal-stat-lbl">Periode</div></div>
      </div>

      <h3 class="sub" style="margin-top:14px;">Kategori Kegiatan yang Akan Berlangsung</h3>
      <table class="data compact">
        <thead><tr><th style="width:5%;" class="c">No</th><th>Kategori</th><th style="width:28%;">Rentang Waktu</th><th style="width:12%;" class="c">Jumlah</th></tr></thead>
        <tbody>${enabledCats.map((c, i) => `
          <tr>
            <td class="c">${i + 1}</td>
            <td><b>${escapeHtml(c.label)}</b></td>
            <td class="muted">${escapeHtml(c.range || '')}</td>
            <td class="c"><span class="badge">${c.count || 0} event</span></td>
          </tr>
        `).join('')}</tbody>
      </table>

      ${conflictsBlock}
    </section>`;

  const program = `
    <section class="page">
      ${sectionTitle('II.H.', 'Daftar Program Kegiatan SMA dan PIC')}
      ${d.programKegiatan.map((g) => `
        ${subTitle(g.bidang)}
        <table class="data compact">
          <thead><tr><th>Kode</th><th>Program / Kegiatan</th><th>PIC</th><th>Waktu Pelaksanaan</th></tr></thead>
          <tbody>${g.items.map((it) => `<tr><td><span class="badge">${escapeHtml(it.kode)}</span></td><td>${escapeHtml(it.program)}</td><td>${escapeHtml(it.pic)}</td><td>${escapeHtml(it.waktu)}</td></tr>`).join('')}</tbody>
        </table>`).join('')}
    </section>`;

  const tt = d.tataTertib;
  const tataTertib = `
    <section class="page">
      ${sectionTitle('BAB IV', 'Tata Tertib & Standar Prosedur Layanan')}
      ${subTitle('IV.A. KEWAJIBAN')}<ol class="ord">${tt.kewajiban.map((s) => `<li>${escapeHtml(s)}</li>`).join('')}</ol>
      ${subTitle('IV.B. HAK')}<ol class="ord">${tt.hak.map((s) => `<li>${escapeHtml(s)}</li>`).join('')}</ol>
      ${subTitle('IV.C. LARANGAN')}<ol class="ord">${tt.larangan.map((s) => `<li>${escapeHtml(s)}</li>`).join('')}</ol>
      ${subTitle('IV.D. SANKSI')}<ol class="ord">${tt.sanksi.map((s) => `<li>${escapeHtml(s)}</li>`).join('')}</ol>
    </section>`;

  const sk = d.strukturKurikulum;
  const aw = d.alokasiWaktu;
  const kurikulum = `
    <section class="page">
      ${sectionTitle('BAB III', 'Program Kurikulum')}
      ${subTitle('III.A. Alokasi Waktu Pembelajaran — Semester Gasal')}
      <table class="data compact">
        <thead><tr><th>Bulan</th><th>Minggu</th><th>TE</th><th>Efektif</th><th>Kegiatan</th><th>Waktu</th></tr></thead>
        <tbody>${aw.gasal.map((r) => `<tr><td><b>${escapeHtml(r.bulan)}</b></td><td class="c">${escapeHtml(r.minggu)}</td><td class="c">${escapeHtml(r.te)}</td><td class="c"><b>${escapeHtml(r.efektif)}</b></td><td>${escapeHtml(r.kegiatan)}</td><td class="muted">${escapeHtml(r.waktu)}</td></tr>`).join('')}</tbody>
      </table>
      ${subTitle('III.A. Alokasi Waktu Pembelajaran — Semester Genap')}
      <table class="data compact">
        <thead><tr><th>Bulan</th><th>Minggu</th><th>TE</th><th>Efektif</th><th>Kegiatan</th><th>Waktu</th></tr></thead>
        <tbody>${aw.genap.map((r) => `<tr><td><b>${escapeHtml(r.bulan)}</b></td><td class="c">${escapeHtml(r.minggu)}</td><td class="c">${escapeHtml(r.te)}</td><td class="c"><b>${escapeHtml(r.efektif)}</b></td><td>${escapeHtml(r.kegiatan)}</td><td class="muted">${escapeHtml(r.waktu)}</td></tr>`).join('')}</tbody>
      </table>
      ${subTitle('III.B. Struktur Kurikulum — Fase E (Kelas X)')}
      <table class="data compact">
        <thead><tr><th>No</th><th>Mata Pelajaran</th><th>JP/Minggu</th></tr></thead>
        <tbody>${sk.fase_e.map((m, i) => `<tr><td class="c">${i+1}</td><td>${escapeHtml(m.mapel)}</td><td class="c"><b>${escapeHtml(m.jp)}</b></td></tr>`).join('')}
        <tr class="total"><td colspan="2"><b>TOTAL</b></td><td class="c"><b>${sk.fase_e.reduce((a,b)=>a+(+b.jp||0),0)}</b></td></tr></tbody>
      </table>
      ${subTitle('III.B. Struktur Kurikulum — Fase F (Kelas XI & XII)')}
      <table class="data compact">
        <thead><tr><th>No</th><th>Mata Pelajaran</th><th>JP XI</th><th>JP XII</th></tr></thead>
        <tbody>${sk.fase_f.map((m, i) => `<tr><td class="c">${i+1}</td><td>${escapeHtml(m.mapel)}</td><td class="c">${escapeHtml(m.jp_xi)}</td><td class="c">${escapeHtml(m.jp_xii)}</td></tr>`).join('')}
        <tr class="total"><td colspan="2"><b>TOTAL</b></td><td class="c"><b>${sk.fase_f.reduce((a,b)=>a+(+b.jp_xi||0),0)}</b></td><td class="c"><b>${sk.fase_f.reduce((a,b)=>a+(+b.jp_xii||0),0)}</b></td></tr></tbody>
      </table>
    </section>`;

  const jamBelajar = `
    <section class="page">
      ${sectionTitle('III.C.', 'Jam Masuk-Pulang dan Jam Belajar')}
      <table class="data">
        <thead><tr><th>Hari Sekolah</th><th>Jam Masuk</th><th>Jam Pulang</th><th>Jam Ekstrakurikuler</th></tr></thead>
        <tbody>${d.jamBelajar.rows.map((r) => `<tr><td><b>${escapeHtml(r.hari)}</b></td><td class="c">${escapeHtml(r.masuk)}</td><td class="c">${escapeHtml(r.pulang)}</td><td class="c">${escapeHtml(r.ekskul)}</td></tr>`).join('')}</tbody>
      </table>
      ${d.jamBelajar.catatan ? `<p class="note">${escapeHtml(d.jamBelajar.catatan)}</p>` : ''}
    </section>`;

  const p5 = `
    <section class="page">
      ${sectionTitle('III.G.', 'Projek Penguatan Profil Pelajar Pancasila (P5)')}
      ${subTitle('1. Konsep Dasar')}
      <ol class="ord">${d.p5.konsep.map((c) => `<li>${escapeHtml(c)}</li>`).join('')}</ol>
      ${subTitle('2. Dimensi Profil Pelajar Pancasila')}
      <ul class="bul">${d.p5.dimensi.map((c) => `<li>${escapeHtml(c)}</li>`).join('')}</ul>
      ${subTitle('3. Tema Utama P5')}
      <ul class="bul">${d.p5.tema_utama.map((c) => `<li>${escapeHtml(c)}</li>`).join('')}</ul>
      ${subTitle('4. Kelompok Mata Pelajaran P5')}
      <table class="data compact">
        <thead><tr><th>Kelas</th><th>Proyek 1</th><th>Proyek 2</th><th>Proyek 3</th></tr></thead>
        <tbody>${d.p5.kelompok_mapel.map((k) => `<tr><td><b>${escapeHtml(k.kelas)}</b></td><td>${escapeHtml(k.proyek1)}</td><td>${escapeHtml(k.proyek2)}</td><td>${escapeHtml(k.proyek3)}</td></tr>`).join('')}</tbody>
      </table>
      ${subTitle('5. Koordinator P5')}
      <table class="data compact">
        <thead><tr><th>Kelas</th><th>Proyek 1</th><th>Proyek 2</th><th>Proyek 3</th></tr></thead>
        <tbody>${d.p5.koordinator.map((k) => `<tr><td><b>${escapeHtml(k.kelas)}</b></td><td>${escapeHtml(k.proyek1)}</td><td>${escapeHtml(k.proyek2)}</td><td>${escapeHtml(k.proyek3)}</td></tr>`).join('')}</tbody>
      </table>
      ${subTitle('6. Kriteria Ketuntasan P5')}
      <table class="data compact">
        <thead><tr><th>Interval</th><th>Kriteria</th><th>Tindak Lanjut</th></tr></thead>
        <tbody>${d.p5.ketuntasan.map((k) => `<tr><td><b>${escapeHtml(k.interval)}</b></td><td>${escapeHtml(k.kriteria)}</td><td>${escapeHtml(k.tindak)}</td></tr>`).join('')}</tbody>
      </table>
    </section>`;

  const kesiswaan = `
    <section class="page">
      ${sectionTitle('BAB IV', 'Program Kesiswaan')}
      ${subTitle('IV.A. Program Pengembangan Karakter dan Kerohanian')}
      <p>Pembentukan karakter peserta didik dilakukan secara terpadu melalui kegiatan keseharian, ibadah harian/mingguan, retret, rekoleksi, hari refleksi humaniora, serta program kerohanian seperti BKSN, masa Prapaskah, Aksi Natal, dan Aksi Panggilan.</p>
      ${subTitle('IV.B. Program Ekstrakurikuler')}
      <table class="data compact">
        <thead><tr><th>No</th><th>Ekstrakurikuler</th><th>Pembina</th><th>Jadwal</th></tr></thead>
        <tbody>${d.ekstrakurikuler.map((e, i) => `<tr><td class="c">${i+1}</td><td><b>${escapeHtml(e.nama)}</b></td><td>${escapeHtml(e.pembina)}</td><td>${escapeHtml(e.jadwal)}</td></tr>`).join('')}</tbody>
      </table>
    </section>`;

  const budaya = `
    <section class="page">
      ${sectionTitle('IV.C.', 'Budaya Sekolah')}
      <div class="bud-grid">
        ${d.budayaSekolah.map((b) => `
          <div class="bud-card">
            <div class="bud-head">
              <div class="bud-name">${escapeHtml(b.nama)}</div>
              <div class="bud-full">${escapeHtml(b.full)}</div>
            </div>
            <p>${escapeHtml(b.desc)}</p>
          </div>`).join('')}
      </div>
    </section>`;

  const STYLE = `
    * { box-sizing: border-box; }
    body { font-family: 'Inter', 'Calibri', sans-serif; color: #1f2937; line-height: 1.6; margin: 0; background: #f3f4f6; }
    .wrap { max-width: 880px; margin: 0 auto; padding: 24px 0; }
    .toolbar { position: sticky; top: 0; background: white; border-bottom: 2px solid #e5e7eb; padding: 12px 24px; display: flex; gap: 12px; align-items: center; z-index: 100; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
    .toolbar h1 { font-size: 15px; margin: 0; flex: 1; color: #111827; }
    .toolbar button { background: #f59e0b; color: white; border: 0; padding: 8px 16px; border-radius: 6px; font-weight: 600; font-size: 13px; cursor: pointer; }
    .toolbar button:hover { background: #d97706; }
    .toolbar button.sec-btn { background: #6b7280; }
    .page { background: white; padding: 56px 56px; margin: 24px 0; box-shadow: 0 4px 16px rgba(0,0,0,0.08); page-break-after: always; }
    .cover { min-height: 1100px; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #92400e, #f59e0b); color: white; padding: 0; }
    .cover-frame { text-align: center; padding: 40px; border: 4px double rgba(255,255,255,0.4); border-radius: 16px; width: 80%; }
    .cover-stamp { display: inline-block; padding: 4px 16px; border: 2px solid rgba(255,255,255,0.5); border-radius: 999px; font-weight: 700; letter-spacing: 4px; margin-bottom: 32px; font-size: 14px; }
    .cover-title { font-size: 60px; font-weight: 800; letter-spacing: 6px; margin: 0 0 12px 0; }
    .cover-sub { font-size: 28px; font-weight: 600; margin-bottom: 8px; }
    .cover-year { font-size: 22px; opacity: 0.9; margin-bottom: 48px; letter-spacing: 2px; }
    .cover-motto { font-style: italic; opacity: 0.9; font-size: 13px; border-top: 1px solid rgba(255,255,255,0.4); border-bottom: 1px solid rgba(255,255,255,0.4); padding: 16px 0; margin-bottom: 40px; }
    .cover-foot { font-size: 13px; opacity: 0.9; }
    .cover-foot p { margin: 4px 0; }
    .sec { font-size: 22px; color: #92400e; border-bottom: 3px solid #f59e0b; padding-bottom: 8px; margin: 0 0 24px 0; display: flex; align-items: baseline; gap: 12px; }
    .sec-no { background: #92400e; color: white; padding: 4px 10px; border-radius: 6px; font-size: 14px; font-weight: 700; letter-spacing: 1px; }
    .sub { font-size: 17px; color: #1f2937; margin: 24px 0 12px 0; font-weight: 700; }
    .prose { white-space: pre-wrap; text-align: justify; }
    .lead { font-size: 16px; font-style: italic; color: #4b5563; padding-left: 16px; border-left: 4px solid #f59e0b; }
    .ord, .bul { margin: 8px 0 8px 24px; padding: 0; }
    .ord li, .bul li { margin: 4px 0; }
    .ord.small li, .ord.small { font-size: 11.5px; }
    table.data { width: 100%; border-collapse: collapse; font-size: 12.5px; margin: 12px 0; }
    table.data.compact { font-size: 11.5px; }
    table.data th { background: #92400e; color: white; padding: 8px 10px; text-align: left; font-weight: 600; }
    table.data td { padding: 7px 10px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
    table.data tr:nth-child(even) td { background: #fffbeb; }
    .c { text-align: center; }
    .muted { color: #9ca3af; font-size: 11px; }
    .badge { background: #fef3c7; color: #92400e; padding: 2px 8px; border-radius: 4px; font-family: monospace; font-size: 11px; font-weight: 600; }
    .total td { background: #fde68a !important; font-weight: 700; }
    .great-grid { display: grid; gap: 12px; }
    .great-card { display: flex; gap: 16px; padding: 16px; background: #fffbeb; border-left: 6px solid #f59e0b; border-radius: 6px; }
    .great-letter { font-size: 48px; font-weight: 800; color: #f59e0b; line-height: 1; flex-shrink: 0; width: 48px; text-align: center; }
    .great-title { font-weight: 700; color: #92400e; margin-bottom: 6px; }
    .great-card p { margin: 0; font-size: 13px; text-align: justify; }
    .kal-stats { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px; margin: 8px 0 14px 0; }
    .kal-stat-box { background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 12px 14px; text-align: center; }
    .kal-stat-num { font-size: 26px; font-weight: 800; color: #92400e; line-height: 1.1; }
    .kal-stat-lbl { font-size: 10px; color: #78350f; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600; margin-top: 4px; }
    .bul { margin: 0; padding-left: 18px; }
    .bul li { margin-bottom: 2px; font-size: 11px; }
    .kal-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    .kal-month { background: #fffbeb; border-radius: 8px; overflow: hidden; border: 1px solid #fde68a; }
    .kal-head { background: linear-gradient(135deg, #92400e, #f59e0b); color: white; padding: 8px 12px; font-weight: 700; font-size: 13px; }
    .kal-table { width: 100%; border-collapse: collapse; font-size: 11px; }
    .kal-table td { padding: 4px 8px; border-bottom: 1px solid #fde68a; }
    .kal-tgl { font-weight: 700; color: #92400e; white-space: nowrap; width: 80px; }
    .note { background: #fef9c3; border-left: 4px solid #eab308; padding: 10px 14px; border-radius: 6px; margin: 12px 0; font-size: 12.5px; }
    .bud-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .bud-card { background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 14px 16px; }
    .bud-head { border-bottom: 1px dashed #fcd34d; padding-bottom: 6px; margin-bottom: 8px; }
    .bud-name { font-weight: 800; color: #92400e; font-size: 16px; letter-spacing: 1px; }
    .bud-full { font-size: 11px; color: #b45309; font-style: italic; }
    .bud-card p { font-size: 12.5px; margin: 0; text-align: justify; }
    @media print {
      .toolbar { display: none; }
      body { background: white; }
      .page { box-shadow: none; margin: 0; padding: 30px 40px; page-break-after: always; }
      .wrap { padding: 0; max-width: none; }
    }
  `;

  return `<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Panduan Guru ${escapeHtml(d.schoolInfo.name)} T.A. ${escapeHtml(d.schoolInfo.academic_year)}</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>${STYLE}</style>
</head>
<body>
  <div class="toolbar">
    <h1>📘 Panduan Guru ${escapeHtml(d.schoolInfo.name)} T.A. ${escapeHtml(d.schoolInfo.academic_year)}</h1>
    <button onclick="window.print()">🖨️ Print / Save PDF</button>
    <button class="sec-btn" onclick="window.close()">✖ Tutup</button>
  </div>
  <div class="wrap">
    ${cover}${pengantar}${visiMisi}${waliKelas}${tugasMengajar}${struktural}${target}${kaldik}${program}${tataTertib}${kurikulum}${jamBelajar}${p5}${kesiswaan}${budaya}
  </div>
</body>
</html>`;
}
