// Generate full HTML preview document untuk Panduan Orang Tua
// Brand colors: Blue (#050F54), Red (#C10800), Yellow (#FFD100)

function escapeHtml(s) {
  return String(s ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/\n/g, '<br/>');
}

const sectionTitle = (no, title) => {
  if (!no) {
    return `<h2 class="sec">${escapeHtml(title)}</h2>`;
  }
  return `<h2 class="sec"><span class="sec-no">${escapeHtml(no)}</span>${escapeHtml(title)}</h2>`;
};

const subTitle = (t) => `<h3 class="sub">${escapeHtml(t)}</h3>`;

function getSectionTitle(id, d) {
  if (d.customSectionTitles && d.customSectionTitles[id]) {
    return d.customSectionTitles[id];
  }
  if (typeof SECTIONS !== 'undefined') {
    const s = SECTIONS.find(sec => sec.id === id);
    if (s) return s.label;
  }
  return '';
}

function renderSmartSectionTitle(id, d, defaultNo = '') {
  const fullTitle = getSectionTitle(id, d);
  const match = fullTitle.match(/^(BAB\s+[IVXLCDM]+|[IVXLCDM]+\.[A-Z]|[A-Z]\d*)\b\.?\s*(.*)$/i);
  if (match) {
    return sectionTitle(match[1], match[2]);
  }
  return sectionTitle(defaultNo, fullTitle);
}

const INDO_MONTH_MAP = {
  Januari: 0, Februari: 1, Maret: 2, April: 3, Mei: 4, Juni: 5,
  Juli: 6, Agustus: 7, September: 8, Oktober: 9, November: 10, Desember: 11
};

const BULAN_ORDER = [
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
  'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni'
];

function parseMonthYear(bulanStr) {
  const parts = String(bulanStr || '').trim().split(/\s+/);
  const monthName = parts[0] || '';
  const year = parseInt(parts[1] || '0', 10);
  const month = INDO_MONTH_MAP[monthName] ?? 0;
  return { month, year };
}

function bulanSortKey(bulan) {
  const parts = String(bulan || '').trim().split(/\s+/);
  const name = parts[0] || '';
  const year = parseInt(parts[1] || '0', 10);
  const idx = BULAN_ORDER.indexOf(name);
  return year * 100 + (idx >= 0 ? idx : 99);
}

function shortBulan(bulan) {
  const parts = String(bulan || '').trim().split(/\s+/);
  const map = {
    Januari: 'Jan', Februari: 'Feb', Maret: 'Mar', April: 'Apr', Mei: 'Mei', Juni: 'Jun',
    Juli: 'Jul', Agustus: 'Agu', September: 'Sep', Oktober: 'Okt', November: 'Nov', Desember: 'Des'
  };
  return (map[parts[0]] || parts[0]) + (parts[1] ? ' ' + parts[1] : '');
}

function aggregateByKategori(events) {
  const map = new Map();
  for (const ev of events) {
    if (!ev.kategori) continue;
    if (!map.has(ev.kategori)) map.set(ev.kategori, []);
    map.get(ev.kategori).push(ev);
  }
  for (const arr of map.values()) {
    arr.sort((a, b) => bulanSortKey(a.bulan) - bulanSortKey(b.bulan));
  }
  return map;
}

function rangeLabel(events) {
  if (!events.length) return '';
  const sorted = [...events].sort((a, b) => bulanSortKey(a.bulan) - bulanSortKey(b.bulan));
  const first = shortBulan(sorted[0].bulan);
  const last = shortBulan(sorted[sorted.length - 1].bulan);
  return first === last ? first : first + ' - ' + last;
}

function generateMiniCalendarHtml(monthNameWithYear, monthEvents) {
  const { month, year } = parseMonthYear(monthNameWithYear);
  const firstDay = new Date(year, month, 1);
  const startDayOfWeek = firstDay.getDay();

  const totalDays = new Date(year, month + 1, 0).getDate();
  const prevMonthTotalDays = new Date(year, month, 0).getDate();

  const headers = ["Min", "Sen", "Sel", "Rab", "Kam", "Jum", "Sab"];
  let html = `
    <div class="mini-cal-container">
      <div class="mini-cal-grid">
  `;

  headers.forEach((h) => {
    html += `<div class="mini-cal-cell header">${h}</div>`;
  });

  // Leading days
  for (let i = startDayOfWeek - 1; i >= 0; i--) {
    const prevDay = prevMonthTotalDays - i;
    html += `<div class="mini-cal-cell muted">${prevDay}</div>`;
  }

  // Current month days
  for (let d = 1; d <= totalDays; d++) {
    const cellDate = new Date(year, month, d);
    const eventsOnDay = monthEvents.filter((ev) => {
      if (!ev._startDate || !ev._endDate) return false;
      const startD = new Date(ev._startDate);
      const endD = new Date(ev._endDate);
      if (isNaN(startD.getTime()) || isNaN(endD.getTime())) return false;

      const start = new Date(startD.getFullYear(), startD.getMonth(), startD.getDate()).getTime();
      const end = new Date(endD.getFullYear(), endD.getMonth(), endD.getDate()).getTime();
      const target = cellDate.getTime();

      return target >= start && target <= end;
    });

    const isSunday = cellDate.getDay() === 0;
    const isSaturday = cellDate.getDay() === 6;
    let cellClass = "mini-cal-cell";
    if (isSunday) cellClass += " sunday";
    else if (isSaturday) cellClass += " saturday";

    if (eventsOnDay.length > 0) {
      let tooltip = eventsOnDay.map((e) => e.deskripsi).join(" | ");

      if (eventsOnDay.some((e) => e.kategori === "libur")) {
        cellClass += " active-holiday";
      } else if (eventsOnDay.some((e) => e.kategori === "pondasi")) {
        cellClass += " active-foundation";
      } else {
        cellClass += " active";
      }

      html += `<div class="${cellClass}" title="${escapeHtml(tooltip)}">${d}</div>`;
    } else {
      html += `<div class="${cellClass}">${d}</div>`;
    }
  }

  // Trailing days
  const totalCellsAdded = startDayOfWeek + totalDays;
  const remainingCells = totalCellsAdded % 7 === 0 ? 0 : 7 - (totalCellsAdded % 7);
  for (let d = 1; d <= remainingCells; d++) {
    html += `<div class="mini-cal-cell muted">${d}</div>`;
  }

  html += `
      </div>
    </div>
  `;

  return html;
}

function buildPreviewHtml(d) {
  const isHidden = (id) => {
    if (!d.hiddenSections || d.hiddenSections.length === 0) return false;
    if (d.hiddenSections.includes(id)) return true;
    if (typeof SECTIONS !== 'undefined') {
      const s = SECTIONS.find(sec => sec.id === id);
      if (s && s.parent && d.hiddenSections.includes(s.parent)) return true;
    }
    return false;
  };

  const pageIfVisible = (id, html) => isHidden(id) ? '' : html;

  const isDescendantVisible = (sectionId) => {
    if (!d.dynamicSections) return false;
    return d.dynamicSections.some(ds => ds.parentId === sectionId);
  };

  const renderDynamicSubsections = (parentId) => {
    if (!d.dynamicSections) return '';
    const children = d.dynamicSections.filter(ds => ds.parentId === parentId);
    if (children.length === 0) return '';
    return children.map(ds => `
      <div class="sub-page">
        <h2 class="sec">${escapeHtml(ds.title)}</h2>
        <div class="prose">${ds.content || ''}</div>
        ${renderDynamicSubsections(ds.id)}
      </div>
    `).join('');
  };

  const renderRootDynamicSections = () => {
    if (!d.dynamicSections) return '';
    const rootItems = d.dynamicSections.filter(ds => {
      if (!ds.parentId || ds.parentId === 'none' || ds.parentId === 'cover') return true;
      if (typeof SECTIONS === 'undefined') return true;
      const parent = SECTIONS.find(s => s.id === ds.parentId);
      if (!parent) return true;
      // Exclude BAB header children — they're rendered inside their BAB block
      if (parent.isHeader) return false;
      return false;
    });
    return rootItems.map(ds => `
      <section class="page">
        <h2 class="sec">${escapeHtml(ds.title)}</h2>
        <div class="prose">${ds.content || ''}</div>
      </section>
      ${renderDynamicSubsections(ds.id)}
    `).join('');
  };



  let prokerList = [];
  if (typeof DB_CALENDAR !== 'undefined' && DB_CALENDAR?.unitsData) {
    for (const uCode in DB_CALENDAR.unitsData) {
      if (DB_CALENDAR.unitsData[uCode]?.programKerjaOptions) {
        prokerList = prokerList.concat(DB_CALENDAR.unitsData[uCode].programKerjaOptions);
      }
    }
  }
  const getProkerName = (id) => {
    for (const pk of prokerList) {
      const tgl = (pk.tanggal_pelaksanaan_kegiatan || []).find(t => String(t.id) === String(id));
      if (tgl) {
        return `${pk.nama_program_kerja} - ${tgl.nama_kegiatan || 'Kegiatan Utama'}`;
      }
      if (String(pk.id) === String(id)) {
        return pk.nama_program_kerja;
      }
    }
    return '-';
  };

  // Table of Contents Generation
  let tocHtml = '';
  if (d.showToc !== false) {
    let pageNum = 1; // Cover
    const pageMap = {};
    
    pageMap['cover'] = pageNum;
    pageNum++;
    pageMap['toc'] = pageNum;
    
    const mapSection = (id, pageSpan = 1) => {
      if (isHidden(id)) return;
      pageNum++;
      pageMap[id] = pageNum;
      const children = (d.dynamicSections || []).filter(ds => ds.parentId === id);
      children.forEach(mapDynamic);
      pageNum += pageSpan - 1 + children.length;
    };

    const mapDynamic = (ds) => {
      pageNum++;
      pageMap[ds.id] = pageNum;
      (d.dynamicSections || []).filter(child => child.parentId === ds.id).forEach(mapDynamic);
    };

    mapSection('pengantar');
    mapSection('visi_misi');

    // kaldik has 2 pages, and we also map bab_ii_header to same page as kaldik
    // Map dynamic children of bab_ii_header first so they get page numbers right after the header
    (d.dynamicSections || []).filter(ds => ds.parentId === 'bab_ii_header').forEach(mapDynamic);
    mapSection('kaldik', 2);
    pageMap['bab_ii_header'] = pageMap['kaldik'] || pageNum;

    mapSection('tim_pengajar');
    mapSection('wali_kelas');

    // kurikulum_struktur maps bab_iii_header to same page
    (d.dynamicSections || []).filter(ds => ds.parentId === 'bab_iii_header').forEach(mapDynamic);
    mapSection('kurikulum_struktur');
    pageMap['bab_iii_header'] = pageMap['kurikulum_struktur'] || pageNum;

    mapSection('jam_belajar');
    mapSection('kurikulum_fase');
    mapSection('sistem_penilaian');
    mapSection('kurikulum_lain');

    // kesiswaan_sipp maps bab_iv_header to same page
    (d.dynamicSections || []).filter(ds => ds.parentId === 'bab_iv_header').forEach(mapDynamic);
    mapSection('kesiswaan_sipp');
    pageMap['bab_iv_header'] = pageMap['kesiswaan_sipp'] || pageNum;

    mapSection('ekstrakurikuler');
    mapSection('kokurikuler');
    mapSection('budaya_sekolah');

    // peraturan_umum maps bab_vi_header to same page
    (d.dynamicSections || []).filter(ds => ds.parentId === 'bab_vi_header').forEach(mapDynamic);
    mapSection('peraturan_umum');
    pageMap['bab_vi_header'] = pageMap['peraturan_umum'] || pageNum;

    mapSection('pelanggaran_sanksi');
    mapSection('poin_prestasi');
    mapSection('apresiasi_lomba');
    mapSection('penghargaan_siswa');
    mapSection('perpustakaan');
    
    // dynamic root menus — page mapping (excludes dynamic whose parent is a bab_X_header; those are mapped inside their BAB block)
    (d.dynamicSections || []).filter(ds => {
      if (!ds.parentId || ds.parentId === 'none' || ds.parentId === 'cover') return true;
      if (typeof SECTIONS === 'undefined') return true;
      const parent = SECTIONS.find(s => s.id === ds.parentId);
      if (!parent) return true; // orphan = root
      return false;
    }).forEach((sm) => {
      pageNum++;
      pageMap[sm.id] = pageNum;
      // also map nested children recursively
      const mapNested = (ds) => {
        (d.dynamicSections || []).filter(child => child.parentId === ds.id).forEach(mapDynamic);
      };
      mapNested(sm);
    });

    let tocEntries = '';
    const renderTocDynamicTree = (parentId, depth = 0) => {
      const children = (d.dynamicSections || []).filter(ds => ds.parentId === parentId);
      if (children.length === 0) return '';
      const paddingClass = depth === 0 ? 'toc-sub' : 'toc-sub-sub';
      return children.map(sm => `
        <div class="toc-item ${paddingClass}">
          <span class="toc-title">${escapeHtml(sm.title)}</span>
          <span class="toc-dots"></span>
          <span class="toc-num">${pageMap[sm.id] || ''}</span>
        </div>
        ${renderTocDynamicTree(sm.id, depth + 1)}
      `).join('');
    };

    SECTIONS.forEach((s) => {
      if (isHidden(s.id)) return;
      const sTitle = getSectionTitle(s.id, d);
      const isHeader = s.isHeader || !s.parent;
      if (isHeader) {
        tocEntries += `<div class="toc-item toc-header">
          <span>${escapeHtml(sTitle)}</span>
          <span class="toc-dots"></span>
          <span class="toc-num">${pageMap[s.id] || ''}</span>
        </div>`;
      } else {
        tocEntries += `<div class="toc-item toc-sub">
          <span class="toc-title">${escapeHtml(sTitle)}</span>
          <span class="toc-dots"></span>
          <span class="toc-num">${pageMap[s.id] || ''}</span>
        </div>`;
      }

      tocEntries += renderTocDynamicTree(s.id, 1);
    });

    // Dynamic root menus (excludes BAB header children — those render under their parent SECTIONS entry)
    const rootDynamic = (d.dynamicSections || []).filter(ds => {
      if (!ds.parentId || ds.parentId === 'none' || ds.parentId === 'cover') return true;
      if (typeof SECTIONS === 'undefined') return true;
      const parent = SECTIONS.find(s => s.id === ds.parentId);
      if (!parent) return true;
      return false;
    });
    rootDynamic.forEach(sm => {
      tocEntries += `<div class="toc-item">
        <span class="toc-title">${escapeHtml(sm.title)}</span>
        <span class="toc-dots"></span>
        <span class="toc-num">${pageMap[sm.id] || ''}</span>
      </div>`;
      tocEntries += renderTocDynamicTree(sm.id, 1);
    });

    tocHtml = `
      <section class="page toc-page">
        <h2 class="sec"><span class="sec-no">📖</span> DAFTAR ISI</h2>
        <div class="toc-list">
          ${tocEntries}
        </div>
      </section>
    `;
  }

  // 1. Cover
  const coverImage = d.schoolInfo.coverImage || '';
  const cover = coverImage
    ? `<section class="page cover page-cover-image"><img class="cover-full-image" src="${escapeHtml(coverImage)}" alt="Cover" /></section>`
    : `
    <section class="page cover">
      <div class="cover-bg-pattern"></div>
      <div class="cover-top-accent"></div>
      <div class="cover-logo-wrap">
        <img class="cover-logo" src="/Panduan/Logo-St-Yakobus.png" alt="Logo St. Yakobus" />
      </div>
      <div class="cover-body">
        <div class="cover-stamp">${escapeHtml(d.schoolInfo.brand)}</div>
        <div class="cover-ornament"><span></span><span class="orn-dot"></span><span></span></div>
        <h1 class="cover-title">PANDUAN<br>PERSEKOLAHAN</h1>
        <div class="cover-for">UNTUK ORANG TUA SISWA</div>
        <div class="cover-divider"></div>
        <div class="cover-sub">${escapeHtml(d.schoolInfo.name)}</div>
        <div class="cover-year">TAHUN AJARAN ${escapeHtml(d.schoolInfo.academic_year)}</div>
        <div class="cover-motto">${escapeHtml(d.schoolInfo.motto)}</div>
        <div class="cover-foot">
          <p class="cover-foot-yayasan">${escapeHtml(d.schoolInfo.yayasan)}</p>
          <p>Kepala Sekolah: ${escapeHtml(d.schoolInfo.kepala_sekolah)}</p>
        </div>
      </div>
    </section>`;

  // 2. Pengantar
  const pengantar = `
    <section class="page">
      ${renderSmartSectionTitle('pengantar', d, 'A.')}
      <div class="prose">${d.pengantar || ''}</div>
    </section>`;

  // 3. BAB I. Visi Misi dan Spiritualitas Sekolah
  const visiMisi = `
    <section class="page">
      ${renderSmartSectionTitle('visi_misi', d, 'BAB I')}
      ${subTitle('I.A. Visi Sekolah')}
      <div class="lead">${d.visiMisi.visi || ''}</div>
      ${subTitle('I.B. Misi Sekolah')}
      ${Array.isArray(d.visiMisi.misi)
      ? `<ol class="ord">${d.visiMisi.misi.map((m) => `<li>${escapeHtml(m)}</li>`).join('')}</ol>`
      : `<div class="prose">${d.visiMisi.misi || ''}</div>`}
      ${subTitle('I.C. Spiritualitas Sekolah')}
      <div class="prose">${d.spiritualitas || ''}</div>
    </section>`;

  // 4. BAB II. Kalender Akademik dan Tim Pengajar
  // II.A. Kalender Akademik
  // Detail per bulan grid
  const detailEvents = (d.detailEvents || []).filter(e => d.kategoriEnabled?.[e.kategori] !== false);
  const byBulan = new Map();
  for (const ev of detailEvents) {
    if (!byBulan.has(ev.bulan)) byBulan.set(ev.bulan, []);
    byBulan.get(ev.bulan).push(ev);
  }
  const bulanList = [...byBulan.keys()].sort((a, b) => bulanSortKey(a) - bulanSortKey(b));

  const detailMonthsArr = bulanList.map((bln) => {
    const monthEvents = byBulan.get(bln);
    monthEvents.sort((a, b) => a._startDate.getTime() - b._startDate.getTime());

    const normalEvents = monthEvents.filter(ev => ev.kategori !== "libur" && ev.kategori !== "pondasi");
    const liburEvents = monthEvents.filter(ev => ev.kategori === "libur");
    const pondasiEvents = monthEvents.filter(ev => ev.kategori === "pondasi");

    if (normalEvents.length === 0) return null;

    const rows = normalEvents.map((ev) => `
      <tr>
        <td class="kal-tgl">${escapeHtml(ev.tanggal)}</td>
        <td>
          <div style="display: flex; align-items: center;">
            <span style="font-size: 12px; margin-right: 8px; flex-shrink: 0; vertical-align: middle;">•</span>
            <span>${escapeHtml(ev.deskripsi)}</span>
          </div>
        </td>
      </tr>
    `).join('');

    let miniCalHtml = generateMiniCalendarHtml(bln, monthEvents);

    if (liburEvents.length > 0 || pondasiEvents.length > 0) {
      miniCalHtml += `<div class="mini-cal-legends">`;
      liburEvents.forEach((h) => {
        miniCalHtml += `
          <div class="mini-cal-legend-item">
            <div class="mini-cal-legend-icon holiday"></div>
            <div class="mini-cal-legend-text">
              <span class="date holiday">${escapeHtml(h.tanggal)}</span>
              <span>${escapeHtml(h.deskripsi)}</span>
            </div>
          </div>`;
      });
      pondasiEvents.forEach((f) => {
        miniCalHtml += `
          <div class="mini-cal-legend-item">
            <div class="mini-cal-legend-icon foundation"></div>
            <div class="mini-cal-legend-text">
              <span class="date foundation">${escapeHtml(f.tanggal)}</span>
              <span>${escapeHtml(f.deskripsi)}</span>
            </div>
          </div>`;
      });
      miniCalHtml += `</div>`;
    }

    return `
      <div class="kal-month">
        <div class="kal-head">${escapeHtml(bln)}</div>
        <div class="kal-month-content">
          <div class="kal-mini-calendar">
            <div>
              ${miniCalHtml}
              <div class="mini-cal-tips">
                 <div class="mini-cal-tip-item"><div class="mini-cal-tip-color holiday"></div> Libur</div>
                 <div class="mini-cal-tip-item"><div class="mini-cal-tip-color foundation"></div> Tanggal Penting</div>
              </div>
            </div>
          </div>
          <div class="kal-events-list">
            <table class="kal-table"><tbody>${rows}</tbody></table>
          </div>
        </div>
      </div>`;
  }).filter(Boolean);

  const detailMonths = detailMonthsArr.join("");
  const detailMonthsPages = `
    <div class="sub-page">
      ${subTitle("Detail Kalender per Bulan")}
      <p class="muted" style="font-size:11px;margin:0 0 12px 0;">Menampilkan event dari kategori yang diaktifkan.</p>
      <div class="kal-grid">
        ${detailMonths}
      </div>
    </div>
  `;

  const kaldik = `
    <section class="page">
      ${subTitle(getSectionTitle('kaldik', d))}
    </section>
    
    ${detailMonthsPages}
    `;
 
  // II.B. Formasi Tim Pengajar
  const emps = d.employeeList || [];
  const timPengajar = `
    <section class="page">
      ${renderSmartSectionTitle('tim_pengajar', d, 'II.B.')}
      <table class="data">
        <thead>
          <tr>
            <th class="c" style="width: 50px;">No.</th>
            <th>Employee Name</th>
            <th>Job Position</th>
            <th>Structural Jobs</th>
          </tr>
        </thead>
        <tbody>${emps.length === 0 ? `<tr><td colspan="4" class="c">Tidak ada data guru untuk unit ini.</td></tr>` : emps.map((emp, i) => `
          <tr>
            <td class="c">${i + 1}</td>
            <td><b>${escapeHtml(emp.nama)}</b></td>
            <td>${escapeHtml(emp.job_position || '-')}</td>
            <td>${escapeHtml(emp.job_level || '-')}</td>
          </tr>`).join('')}
        </tbody>
      </table>
      ${d.timPengajarExtra ? `<div class="prose" style="margin-top: 16px;">${d.timPengajarExtra}</div>` : ''}
    </section>`;
 
  // II.C. Formasi Wali Kelas
  const waliKelas = `
    <section class="page">
      ${renderSmartSectionTitle('wali_kelas', d, 'II.C.')}
      <table class="data">
        <thead><tr><th>No</th><th>Kelas</th><th>L</th><th>P</th><th>Jml</th><th>Wali Kelas</th></tr></thead>
        <tbody>${d.waliKelas.map((r, i) => `
          <tr><td class="c">${i + 1}</td><td><b>${escapeHtml(r.kelas)}</b></td><td class="c">${escapeHtml(r.l)}</td><td class="c">${escapeHtml(r.p)}</td><td class="c"><b>${escapeHtml(r.jml)}</b></td><td>${escapeHtml(r.wali)}</td></tr>`).join('')}
        </tbody>
      </table>
      ${d.waliKelasExtra ? `<div class="prose" style="margin-top: 16px;">${d.waliKelasExtra}</div>` : ''}
    </section>`;
 
  // 5. BAB III. Program Kurikulum
  // III.A. Struktur Pembelajaran (Struktur Kurikulum & Alokasi Waktu)
  const classes = d.classes || [];
  const rows = Array.isArray(d.strukturKurikulum) ? d.strukturKurikulum : [];
 
  const kurikulumStruktur = `
    <section class="page">
      ${subTitle(getSectionTitle('kurikulum_struktur', d) + ' — Semester Gasal')}
      <table class="data compact">
        <thead><tr><th>Bulan</th><th>Minggu</th><th>TE</th><th>Efektif</th><th>Kegiatan</th><th>Waktu</th></tr></thead>
        <tbody>${d.alokasiWaktu.gasal.map((r) => `<tr><td><b>${escapeHtml(r.bulan)}</b></td><td class="c">${escapeHtml(r.minggu)}</td><td class="c">${escapeHtml(r.te)}</td><td class="c"><b>${escapeHtml(r.efektif)}</b></td><td>${escapeHtml(r.kegiatan)}</td><td class="muted">${escapeHtml(r.waktu)}</td></tr>`).join('')}</tbody>
      </table>

      ${subTitle(getSectionTitle('kurikulum_struktur', d) + ' — Semester Genap')}
      <table class="data compact">
        <thead><tr><th>Bulan</th><th>Minggu</th><th>TE</th><th>Efektif</th><th>Kegiatan</th><th>Waktu</th></tr></thead>
        <tbody>${d.alokasiWaktu.genap.map((r) => `<tr><td><b>${escapeHtml(r.bulan)}</b></td><td class="c">${escapeHtml(r.minggu)}</td><td class="c">${escapeHtml(r.te)}</td><td class="c"><b>${escapeHtml(r.efektif)}</b></td><td>${escapeHtml(r.kegiatan)}</td><td class="muted">${escapeHtml(r.waktu)}</td></tr>`).join('')}</tbody>
      </table>
 
      ${subTitle(getSectionTitle('kurikulum_struktur', d) + ' — Struktur Kurikulum')}
      <table class="data compact">
        <thead>
          <tr>
            <th style="width: 50px;" class="c">No.</th>
            <th>Mata Pelajaran</th>
            ${classes.map(c => `<th class="c">${escapeHtml(c.nama_kelas)}</th>`).join('')}
          </tr>
        </thead>
        <tbody>
          ${rows.map((row, i) => `
            <tr>
              <td class="c">${i + 1}</td>
              <td><b>${escapeHtml(row.mapel)}</b></td>
              ${classes.map(c => {
    const checked = (row.classes || []).includes(c.id) ? '✔' : '—';
    return `<td class="c">${checked}</td>`;
  }).join('')}
            </tr>
          `).join('')}
        </tbody>
      </table>
      ${d.kurikulumStrukturExtra ? `<div class="prose" style="margin-top: 16px;">${d.kurikulumStrukturExtra}</div>` : ''}
    </section>`;
 
  // III.B. Jam Pembelajaran Sekolah
  const groupedJam = {};
  (d.jamBelajar.rows || []).forEach((r) => {
    const cls = r.kelas || 'Umum';
    if (!groupedJam[cls]) groupedJam[cls] = [];
    groupedJam[cls].push(r);
  });
 
  let jamTablesHtml = '';
  for (const cls in groupedJam) {
    const rows = groupedJam[cls];
    jamTablesHtml += `
      <div style="margin-bottom: 24px;">
        <h4 class="sub" style="margin-top: 16px; margin-bottom: 8px;">Jadwal Kelas: ${escapeHtml(cls)}</h4>
        <table class="data compact">
          <thead>
            <tr>
              <th>Hari</th>
              <th class="c" style="width: 15%;">Jam Masuk</th>
              <th class="c" style="width: 15%;">Jam Pulang</th>
              <th class="c" style="width: 30%;">Efektif Pembelajaran</th>
              <th>Jam Istirahat</th>
            </tr>
          </thead>
          <tbody>${rows.map((r) => `
            <tr>
              <td><b>${escapeHtml(r.hari)}</b></td>
              <td class="c">${escapeHtml(r.masuk || '-')}</td>
              <td class="c">${escapeHtml(r.pulang || '-')}</td>
              <td class="c">${escapeHtml(r.efektif_mulai || '-')} - ${escapeHtml(r.efektif_selesai || '-')}</td>
              <td>${escapeHtml(r.istirahat || '-')}</td>
            </tr>`).join('')}
          </tbody>
        </table>
      </div>
    `;
  }
 
  const jamBelajar = `
    <section class="page">
      ${renderSmartSectionTitle('jam_belajar', d, 'III.B.')}
      ${jamTablesHtml}
      ${d.jamBelajar.catatan ? `<div class="note">${d.jamBelajar.catatan}</div>` : ''}
    </section>`;
 
  // III.C. Fase pembelajaran dan Syarat Kelanjutan Fase
  const kurikulumFase = `
    <section class="page">
      ${renderSmartSectionTitle('kurikulum_fase', d, 'III.C.')}
      <div class="prose">${d.kurikulumFase || ''}</div>
    </section>`;

  // III.D. Sistem Penilaian
  const sistemPenilaian = `
    <section class="page">
      ${renderSmartSectionTitle('sistem_penilaian', d, 'III.D.')}
      <div class="prose">${d.sistemPenilaian || ''}</div>
    </section>`;
 
  // III.E. Lain-lain
  const kurikulumLain = `
    <section class="page">
      ${renderSmartSectionTitle('kurikulum_lain', d, 'III.E.')}
      <div class="prose">${d.kurikulumLain || ''}</div>
    </section>`;
 
  // 6. BAB IV. Program Kesiswaan
  // IV.A. Program Pengembangan Karakter (SIPP)
  const sippTableRows = (d.kesiswaanSippTable || []).map((row, i) => `
    <tr>
      <td class="c">${i + 1}</td>
      <td><b>${escapeHtml(getProkerName(row.id_program_kerja))}</b></td>
      <td>${escapeHtml(row.catatan || '-')}</td>
    </tr>
  `).join('');
 
  const sippTableHtml = (d.kesiswaanSippTable && d.kesiswaanSippTable.length > 0) ? `
    <table class="data" style="margin-top: 16px;">
      <thead>
        <tr>
          <th class="c" style="width: 50px;">No.</th>
          <th style="width: 50%;">Program Kerja</th>
          <th>Catatan</th>
        </tr>
      </thead>
      <tbody>
        ${sippTableRows}
      </tbody>
    </table>
  ` : '';
 
  const kokurikulerTableRows = (d.kokurikulerTable || []).map((row, i) => `
    <tr>
      <td class="c">${i + 1}</td>
      <td><b>${escapeHtml(getProkerName(row.id_program_kerja))}</b></td>
      <td>${escapeHtml(row.catatan || '-')}</td>
    </tr>
  `).join('');
 
  const kokurikulerTableHtml = (d.kokurikulerTable && d.kokurikulerTable.length > 0) ? `
    <table class="data" style="margin-top: 16px;">
      <thead>
        <tr>
          <th class="c" style="width: 50px;">No.</th>
          <th style="width: 50%;">Program Kerja</th>
          <th>Catatan</th>
        </tr>
      </thead>
      <tbody>
        ${kokurikulerTableRows}
      </tbody>
    </table>
  ` : '';
 
  const kesiswaanSipp = `
    <section class="page">
      ${subTitle(getSectionTitle('kesiswaan_sipp', d))}
      <div class="prose">${d.kesiswaanSipp || ''}</div>
      ${sippTableHtml}
    </section>`;
 
  // IV.B. Program Ekstrakurikuler
  const ekstrakurikuler = `
    <section class="page">
      ${renderSmartSectionTitle('ekstrakurikuler', d, 'IV.B.')}
      <table class="data compact">
        <thead>
          <tr>
            <th style="width: 50px" class="c">No</th>
            <th>Ekstrakurikuler</th>
            <th>Pembina / Pelatih</th>
            <th>Jabatan / Peran</th>
          </tr>
        </thead>
        <tbody>${(d.ekstrakurikuler || []).map((e, i) => {
          const name = e.extracurricular_name || e.nama_ekskul || e.nama || '-';
          const tutor = e.employee_name || '-';
          const pos = e.position || '-';
          return `
            <tr>
              <td class="c">${i + 1}</td>
              <td><b>${escapeHtml(name)}</b></td>
              <td>${escapeHtml(tutor)}</td>
              <td>${escapeHtml(pos)}</td>
            </tr>`;
        }).join('')}
        </tbody>
      </table>
      ${d.ekstrakurikulerExtra ? `<div class="prose" style="margin-top: 16px;">${d.ekstrakurikulerExtra}</div>` : ''}
    </section>`;

  // IV.C. Program Kokurikuler
  const kokurikuler = `
    <section class="page">
      ${renderSmartSectionTitle('kokurikuler', d, 'IV.C.')}
      ${kokurikulerTableHtml}
      ${d.kokurikulerExtra ? `<div class="prose" style="margin-top: 16px;">${d.kokurikulerExtra}</div>` : ''}
    </section>`;
 
  // 7. BAB V. Budaya Sekolah: GREAT YAKOBIAN
  const budayaSekolah = `
    <section class="page">
      ${renderSmartSectionTitle('budaya_sekolah', d, 'BAB V')}
      
      <div class="great-grid" style="margin-bottom: 24px;">
        ${d.greatYakobian.map((g) => `
          <div class="great-card">
            <div class="great-letter">${escapeHtml(g.key)}</div>
            <div>
              <div class="great-title">${escapeHtml(g.title)}</div>
              <p>${escapeHtml(g.desc)}</p>
            </div>
          </div>`).join('')}
      </div>
 
      ${subTitle('Pembiasaan Budaya Sekolah')}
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
 
  // 8. BAB VI. Peraturan Sekolah
  // VI.A. Peraturan dan Tata Tertib Sekolah
  const peraturanUmum = `
    <section class="page">
      ${subTitle(getSectionTitle('peraturan_umum', d))}
      
      ${subTitle('Kewajiban Orang Tua dan Siswa')}
      ${Array.isArray(d.tataTertib.kewajiban)
      ? `<ol class="ord">${d.tataTertib.kewajiban.map((s) => `<li>${escapeHtml(s)}</li>`).join('')}</ol>`
      : `<div class="prose">${d.tataTertib.kewajiban || ''}</div>`}
        
      ${subTitle('Hak Orang Tua dan Siswa')}
      ${Array.isArray(d.tataTertib.hak)
      ? `<ol class="ord">${d.tataTertib.hak.map((s) => `<li>${escapeHtml(s)}</li>`).join('')}</ol>`
      : `<div class="prose">${d.tataTertib.hak || ''}</div>`}
        
      ${subTitle('Larangan')}
      ${Array.isArray(d.tataTertib.larangan)
      ? `<ol class="ord">${d.tataTertib.larangan.map((s) => `<li>${escapeHtml(s)}</li>`).join('')}</ol>`
      : `<div class="prose">${d.tataTertib.larangan || ''}</div>`}
    </section>`;
 
  // VI.B. Pelanggaran dan Sanksi
  const pelanggaranSanksi = `
    <section class="page">
      ${renderSmartSectionTitle('pelanggaran_sanksi', d, 'VI.B.')}
      <div class="prose">${d.pelanggaranSanksi || ''}</div>
      ${d.tataTertib.sanksi && d.tataTertib.sanksi.length ? `
        <h4 class="sub" style="margin-top: 15px">Sanksi Kategori</h4>
        ${Array.isArray(d.tataTertib.sanksi)
        ? `<ol class="ord">${d.tataTertib.sanksi.map((s) => `<li>${escapeHtml(s)}</li>`).join('')}</ol>`
        : `<div class="prose">${d.tataTertib.sanksi}</div>`}
      ` : ''}
    </section>`;
 
  // VI.C. Poin Prestasi
  const poinPrestasi = `
    <section class="page">
      ${renderSmartSectionTitle('poin_prestasi', d, 'VI.C.')}
      <div class="prose">${d.poinPrestasi || ''}</div>
    </section>`;
 
  // VI.D. Peraturan Sistem Apresiasi Lomba dan Seminar
  const apresiasiLomba = `
    <section class="page">
      ${renderSmartSectionTitle('apresiasi_lomba', d, 'VI.D.')}
      <div class="prose">${d.apresiasiLomba || ''}</div>
    </section>`;
 
  // 9. BAB VII. Penetapan Penghargaan Siswa Berprestasi
  const penghargaanSiswa = `
    <section class="page">
      ${renderSmartSectionTitle('penghargaan_siswa', d, 'BAB VII')}
      <div class="prose">${d.penghargaanSiswa || ''}</div>
    </section>`;
 
  // 10. BAB VIII. Perpustakaan
  const perpustakaan = `
    <section class="page">
      ${renderSmartSectionTitle('perpustakaan', d, 'BAB VIII')}
      <div class="prose">${d.perpustakaan || ''}</div>
    </section>`;

  let cssUrl = "/Kalender/css/preview.css";
  const STYLE = `
    * { box-sizing: border-box; }
    body { font-family: 'Inter', 'Calibri', sans-serif; color: #1f2937; line-height: 1.6; margin: 0; background: #f3f4f6; }
    .wrap { max-width: 880px; margin: 0 auto; padding: 24px 0; }
    .toolbar { position: sticky; top: 0; background: white; border-bottom: 2px solid #e5e7eb; padding: 12px 24px; display: flex; gap: 12px; align-items: center; z-index: 100; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
    .toolbar h1 { font-size: 15px; margin: 0; flex: 1; color: #111827; }
    .toolbar button { background: #050F54; color: white; border: 0; padding: 8px 16px; border-radius: 6px; font-weight: 600; font-size: 13px; cursor: pointer; }
    .toolbar button:hover { background: #0c1c8a; }
    .toolbar button.sec-btn { background: #6b7280; }
    
    .page { background: white; padding: 56px 56px 44px 56px; margin: 24px auto; max-width: 210mm; min-height: 297mm; box-shadow: 0 4px 16px rgba(0,0,0,0.08); page-break-after: always; box-sizing: border-box; }
    
    .cover { height: 297mm; display: flex; flex-direction: column; align-items: center; justify-content: center; background: linear-gradient(160deg, #030b3a 0%, #071760 30%, #0a1f7a 60%, #050F54 100%); color: white; padding: 0; position: relative; overflow: hidden; border-top: 12px solid #FFD100; }
    .page-cover-image { background: white; border-top: none; }
    .cover-full-image { display: block; width: 100%; height: 100%; object-fit: cover; }
    .cover-bg-pattern { position: absolute; inset: 0; background: radial-gradient(circle at 20% 80%, rgba(193,8,0,0.18) 0%, transparent 50%), radial-gradient(circle at 85% 15%, rgba(255,209,0,0.08) 0%, transparent 40%), radial-gradient(circle at 60% 60%, rgba(255,255,255,0.03) 0%, transparent 30%); pointer-events: none; }
    .cover-top-accent { position: absolute; top: 0; left: 0; right: 0; height: 6px; background: linear-gradient(90deg, #FFD100 0%, #FFD100 30%, #C10800 70%, #C10800 100%); pointer-events: none; }
    .cover-logo-wrap { position: absolute; top: 32px; right: 44px; z-index: 2; background: rgba(255,255,255,0.12); backdrop-filter: blur(6px); border-radius: 14px; padding: 14px 18px; border: 1px solid rgba(255,255,255,0.2); }
    .cover-logo { display: block; width: 95px; height: auto; filter: drop-shadow(0 2px 6px rgba(0,0,0,0.3)); }
    .cover-body { text-align: center; padding: 40px 48px; position: relative; z-index: 1; max-width: 85%; }
    .cover-stamp { display: inline-block; padding: 6px 22px; border: 2px solid rgba(255,209,0,0.7); color: #FFD100; border-radius: 999px; font-weight: 700; letter-spacing: 5px; margin-bottom: 28px; font-size: 13px; text-transform: uppercase; background: rgba(255,209,0,0.08); }
    .cover-ornament { display: flex; align-items: center; gap: 12px; justify-content: center; margin-bottom: 28px; }
    .cover-ornament span:first-child,
    .cover-ornament span:last-child { display: block; width: 50px; height: 1px; background: linear-gradient(90deg, transparent, rgba(255,209,0,0.6), transparent); }
    .cover-ornament .orn-dot { display: block; width: 7px; height: 7px; background: #FFD100; border-radius: 50%; flex-shrink: 0; }
    .cover-title { font-size: 46px; font-weight: 900; letter-spacing: 6px; margin: 0 0 16px 0; color: white; line-height: 1.15; text-shadow: 0 3px 12px rgba(0,0,0,0.25); }
    .cover-for { font-size: 17px; font-weight: 600; letter-spacing: 4px; color: #FFD100; margin-bottom: 28px; text-shadow: 0 1px 2px rgba(0,0,0,0.2); }
    .cover-divider { width: 80px; height: 3px; background: #C10800; margin: 0 auto 28px auto; border-radius: 2px; }
    .cover-sub { font-size: 24px; font-weight: 700; margin-bottom: 14px; color: white; letter-spacing: 1px; }
    .cover-year { font-size: 17px; opacity: 0.9; margin-bottom: 36px; letter-spacing: 3px; color: rgba(255,255,255,0.85); font-weight: 500; }
    .cover-motto { font-style: italic; opacity: 0.9; font-size: 13px; border-top: 1px solid rgba(255,255,255,0.3); border-bottom: 1px solid rgba(255,255,255,0.3); padding: 16px 24px; margin-bottom: 36px; color: rgba(255,255,255,0.8); line-height: 1.6; }
    .cover-foot { font-size: 13px; opacity: 0.85; }
    .cover-foot p { margin: 4px 0; }
    .cover-foot-yayasan { font-weight: 700; letter-spacing: 2px; color: #FFD100; font-size: 14px; margin-bottom: 6px !important; }
    
    .sec { font-size: 22px; color: #050F54; border-bottom: 3px solid #FFD100; padding-bottom: 8px; margin: 0 0 24px 0; display: flex; align-items: baseline; gap: 12px; }
    .sec-no { background: #050F54; color: white; padding: 4px 10px; border-radius: 6px; font-size: 14px; font-weight: 700; letter-spacing: 1px; }
    .sub { font-size: 17px; color: #050F54; margin: 24px 0 12px 0; font-weight: 700; border-left: 4px solid #C10800; padding-left: 10px; }
    .prose { text-align: justify; font-size: 13.5px; }
    .prose p { margin: 0 0 8px 0; line-height: 1.6; }
    .prose p:last-child { margin-bottom: 0; }
    .lead { font-size: 16px; font-style: italic; color: #4b5563; padding-left: 16px; border-left: 4px solid #FFD100; }
    .ord, .bul { margin: 8px 0 8px 24px; padding: 0; font-size: 13.5px; }
    .ord li, .bul li { margin: 4px 0; }
    .ord.small li, .ord.small { font-size: 11.5px; }
    
    table.data { width: 100%; border-collapse: collapse; font-size: 12.5px; margin: 12px 0; }
    table.data.compact { font-size: 11.5px; }
    table.data th { background: #050F54; color: white; padding: 8px 10px; text-align: left; font-weight: 600; border-bottom: 2px solid #FFD100; }
    table.data td { padding: 7px 10px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
    table.data tr:nth-child(even) td { background: #f8fafc; }
    
    .c { text-align: center; }
    .muted { color: #9ca3af; font-size: 11px; }
    .badge { background: #e0f2fe; color: #0369a1; padding: 2px 8px; border-radius: 4px; font-family: monospace; font-size: 11px; font-weight: 600; }
    .total td { background: #fef3c7 !important; font-weight: 700; border-top: 1px solid #FFD100; }
    
    .great-grid { display: grid; gap: 12px; }
    .great-card { display: flex; gap: 16px; padding: 16px; background: #f8fafc; border-left: 6px solid #C10800; border-radius: 6px; }
    .great-letter { font-size: 48px; font-weight: 800; color: #050F54; line-height: 1; flex-shrink: 0; width: 48px; text-align: center; }
    .great-title { font-weight: 700; color: #050F54; margin-bottom: 6px; }
    .great-card p { margin: 0; font-size: 13px; text-align: justify; }
    
    .kal-stats { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px; margin: 8px 0 14px 0; }
    .kal-stat-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; text-align: center; border-bottom: 3px solid #FFD100; }
    .kal-stat-num { font-size: 26px; font-weight: 800; color: #050F54; line-height: 1.1; }
    .kal-stat-lbl { font-size: 10px; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600; margin-top: 4px; }
    
    .note { background: #fffbeb; border-left: 4px solid #FFD100; padding: 10px 14px; border-radius: 6px; margin: 12px 0; font-size: 12.5px; }
    
    .bud-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .bud-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px; border-left: 4px solid #050F54; }
    .bud-head { border-bottom: 1px dashed #e2e8f0; padding-bottom: 6px; margin-bottom: 8px; }
    .bud-name { font-weight: 800; color: #C10800; font-size: 16px; letter-spacing: 1px; }
    .bud-full { font-size: 11px; color: #64748b; font-style: italic; }
    .bud-card p { font-size: 12.5px; margin: 0; text-align: justify; }
    
    /* Prose styles for CKEditor content in preview */
    .prose img {
      max-width: 100% !important;
      height: auto !important;
    }
    .prose table {
      width: 100% !important;
      border-collapse: collapse !important;
      margin: 16px 0 !important;
      font-size: 13px;
      font-style: normal !important;
    }
    .prose table th, .prose table td {
      border: 1px solid #d1d5db !important;
      padding: 8px 12px !important;
      text-align: left !important;
      font-style: normal !important;
    }
    .prose table th {
      background-color: #f3f4f6 !important;
      font-weight: bold !important;
    }
    .prose table em, .prose table i {
      font-style: italic;
    }
    .prose ol, .prose ul {
      padding-left: 2.5rem !important;
      margin: 1em 0 !important;
    }
    .prose ul {
      list-style-type: disc !important;
    }
    .prose ol {
      list-style-type: decimal !important;
    }
    
    /* Table of Contents Styling */
    .toc-page { page-break-after: always; }
    .toc-list { margin-top: 16px; display: flex; flex-direction: column; gap: 4px; }
    .toc-item { display: flex; align-items: baseline; font-size: 12.5px; line-height: 1.4; color: #374151; }
    .toc-item.toc-header { font-weight: 700; color: #050F54; margin-top: 10px; margin-bottom: 2px; font-size: 13px; text-transform: uppercase; border-left: 0; padding-left: 0; }
    .toc-item.toc-sub { padding-left: 20px; font-size: 12px; color: #4b5563; border-left: 0; }
    .toc-item.toc-sub-sub { padding-left: 40px; font-size: 11.5px; color: #6b7280; }
    .toc-title { flex-shrink: 0; }
    .toc-dots { flex-grow: 1; border-bottom: 1px dotted #9ca3af; margin: 0 8px; }
    .toc-num { flex-shrink: 0; font-weight: 600; width: 24px; text-align: right; }
    
    /* Sub-section flow styles (normal document style) */
    .sub-page { margin-top: 40px; padding-top: 24px; border-top: 2px dashed #e5e7eb; }
    .page > .sub-page:first-of-type { margin-top: 0; padding-top: 0; border-top: none; }

    /* Page Number — CSS counter on inline DOM element injected via JS after load */
    body { counter-reset: page-counter; }
    .page { position: relative; }
    .page:not(.cover) { counter-increment: page-counter; }
    .page .page-num { position: absolute; bottom: 14px; right: 56px; font-family: 'Calibri', 'Inter', sans-serif; font-size: 10px; color: #6b7280; z-index: 5; }
    .page .page-num::before { content: counter(page-counter); }
    .page .page-num.center { right: auto; left: 50%; transform: translateX(-50%); }
    .page .page-num.left { right: auto; left: 56px; }
    .page .page-num.top { bottom: auto; top: 14px; }
    .page.cover .page-num { display: none; }
    
    @media print {
      @page {
        size: A4;
        margin: 20mm;
      }
      @page :first {
        margin: 0;
      }
      .toolbar { display: none; }
      body { background: white; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
      .wrap { padding: 0; max-width: none; width: 100%; }
      .page {
        box-shadow: none;
        margin: 0;
        padding: 15mm 18mm;
        width: 100%;
        min-height: calc(297mm - 40mm);
        box-sizing: border-box;
        position: relative;
        page-break-after: always;
      }
      .page.cover {
        padding: 0;
        width: 100%;
        height: 297mm;
        min-height: 297mm;
      }
      .page-cover-image { border-top: none !important; background: white !important; }
      .page::after {
        font-size: 9pt;
      }
      .page-num-bottom-left .page::after,
      .page-num-bottom-center .page::after,
      .page-num-bottom-right .page::after {
        bottom: 10mm;
      }
      .page-num-top-left .page::after,
      .page-num-top-center .page::after,
      .page-num-top-right .page::after {
        top: 10mm;
      }
      .sub-page {
        margin-top: 30px;
        padding-top: 15px;
        border-top: 1px solid #e5e7eb;
        page-break-inside: avoid;
      }
      .page > .sub-page:first-of-type {
        margin-top: 0;
        padding-top: 0;
        border-top: none;
      }
    }
  `;

  const toSubPage = (html) => {
    // Convert outer <section class="page">...</section> wrapper to <div class="sub-page">
    // Only the first occurrence — inner sections belong to nested content
    const openMatch = html.match(/<section class="page">/);
    if (!openMatch) return html;
    const openIdx = html.indexOf('<section class="page">');
    const closeIdx = html.indexOf('</section>', openIdx);
    if (closeIdx === -1) return html;
    return html.substring(0, openIdx) +
           '<div class="sub-page">' +
           html.substring(openIdx + '<section class="page">'.length, closeIdx) +
           '</div>' +
           html.substring(closeIdx + '</section>'.length);
  };

  const pageNumClass = (() => {
    const pos = d.pageNumberPosition || 'bottom-right';
    let cls = 'page-num';
    if (pos.includes('center')) cls += ' center';
    if (pos.includes('left')) cls += ' left';
    if (pos.includes('top')) cls += ' top';
    return cls;
  })();
  const pageNumHtml = `<div class="${pageNumClass}"></div>`;

  return `<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Panduan Orang Tua ${escapeHtml(d.schoolInfo.name)} T.A. ${escapeHtml(d.schoolInfo.academic_year)}</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="${cssUrl}" rel="stylesheet">
<style>${STYLE}</style>
</head>
<body class="page-num-${d.pageNumberPosition || 'bottom-right'}">
  <div class="toolbar">
    <h1>📘 Panduan Orang Tua ${escapeHtml(d.schoolInfo.name)} T.A. ${escapeHtml(d.schoolInfo.academic_year)}</h1>
    <button onclick="window.print()">🖨️ Print / Save PDF</button>
    <button class="sec-btn" onclick="window.close()">✖ Tutup</button>
  </div>
  <div class="wrap">
    ${cover}
    ${tocHtml}
    
    <!-- Pengantar -->
    ${!isHidden('pengantar') ? `<section class="page">
      ${toSubPage(pengantar)}
      ${renderDynamicSubsections('pengantar')}
    </section>` : ''}

    <!-- BAB I -->
    ${!isHidden('visi_misi') ? `<section class="page">
      ${toSubPage(visiMisi)}
      ${renderDynamicSubsections('visi_misi')}
    </section>` : ''}

    <!-- BAB II -->
    ${(() => {
      const headerId = 'bab_ii_header';
      const childrenIds = ['kaldik', 'tim_pengajar', 'wali_kelas'];
      const childrenVisible = childrenIds.some(id => !isHidden(id));
      const hasDynamicChildren = [headerId, ...childrenIds].some(id =>
        (d.dynamicSections || []).some(ds => ds.parentId === id)
      );
      if (!childrenVisible && !hasDynamicChildren) return '';
      return `<section class="page">
        ${renderSmartSectionTitle(headerId, d, 'BAB II')}
        ${renderDynamicSubsections(headerId)}
        ${pageIfVisible('kaldik', toSubPage(kaldik))}
        ${renderDynamicSubsections('kaldik')}
        ${pageIfVisible('tim_pengajar', toSubPage(timPengajar))}
        ${renderDynamicSubsections('tim_pengajar')}
        ${pageIfVisible('wali_kelas', toSubPage(waliKelas))}
        ${renderDynamicSubsections('wali_kelas')}
      </section>`;
    })()}

    <!-- BAB III -->
    ${(() => {
      const headerId = 'bab_iii_header';
      const childrenIds = ['kurikulum_struktur', 'jam_belajar', 'kurikulum_fase', 'sistem_penilaian', 'kurikulum_lain'];
      const childrenVisible = childrenIds.some(id => !isHidden(id));
      const hasDynamicChildren = [headerId, ...childrenIds].some(id =>
        (d.dynamicSections || []).some(ds => ds.parentId === id)
      );
      if (!childrenVisible && !hasDynamicChildren) return '';
      return `<section class="page">
        ${renderSmartSectionTitle(headerId, d, 'BAB III')}
        ${renderDynamicSubsections(headerId)}
        ${pageIfVisible('kurikulum_struktur', toSubPage(kurikulumStruktur))}
        ${renderDynamicSubsections('kurikulum_struktur')}
        ${pageIfVisible('jam_belajar', toSubPage(jamBelajar))}
        ${renderDynamicSubsections('jam_belajar')}
        ${pageIfVisible('kurikulum_fase', toSubPage(kurikulumFase))}
        ${renderDynamicSubsections('kurikulum_fase')}
        ${pageIfVisible('sistem_penilaian', toSubPage(sistemPenilaian))}
        ${renderDynamicSubsections('sistem_penilaian')}
        ${pageIfVisible('kurikulum_lain', toSubPage(kurikulumLain))}
        ${renderDynamicSubsections('kurikulum_lain')}
        ${renderDynamicSubsections('kurikulum_fase')}
        ${renderDynamicSubsections('sistem_penilaian')}
        ${renderDynamicSubsections('kurikulum_lain')}
      </section>`;
    })()}

    <!-- BAB IV -->
    ${(() => {
      const headerId = 'bab_iv_header';
      const childrenIds = ['kesiswaan_sipp', 'ekstrakurikuler', 'kokurikuler'];
      const childrenVisible = childrenIds.some(id => !isHidden(id));
      const hasDynamicChildren = [headerId, ...childrenIds].some(id =>
        (d.dynamicSections || []).some(ds => ds.parentId === id)
      );
      if (!childrenVisible && !hasDynamicChildren) return '';
      return `<section class="page">
        ${renderSmartSectionTitle(headerId, d, 'BAB IV')}
        ${renderDynamicSubsections(headerId)}
        ${pageIfVisible('kesiswaan_sipp', toSubPage(kesiswaanSipp))}
        ${renderDynamicSubsections('kesiswaan_sipp')}
        ${pageIfVisible('ekstrakurikuler', toSubPage(ekstrakurikuler))}
        ${renderDynamicSubsections('ekstrakurikuler')}
        ${pageIfVisible('kokurikuler', toSubPage(kokurikuler))}
        ${renderDynamicSubsections('kokurikuler')}
      </section>`;
    })()}

    <!-- BAB V -->
    ${!isHidden('budaya_sekolah') ? `<section class="page">
      ${toSubPage(budayaSekolah)}
      ${renderDynamicSubsections('budaya_sekolah')}
    </section>` : ''}

    <!-- BAB VI -->
    ${(() => {
      const headerId = 'bab_vi_header';
      const childrenIds = ['peraturan_umum', 'pelanggaran_sanksi', 'poin_prestasi', 'apresiasi_lomba'];
      const childrenVisible = childrenIds.some(id => !isHidden(id));
      const hasDynamicChildren = [headerId, ...childrenIds].some(id =>
        (d.dynamicSections || []).some(ds => ds.parentId === id)
      );
      if (!childrenVisible && !hasDynamicChildren) return '';
      return `<section class="page">
        ${renderSmartSectionTitle(headerId, d, 'BAB VI')}
        ${renderDynamicSubsections(headerId)}
        ${pageIfVisible('peraturan_umum', toSubPage(peraturanUmum))}
        ${renderDynamicSubsections('peraturan_umum')}
        ${pageIfVisible('pelanggaran_sanksi', toSubPage(pelanggaranSanksi))}
        ${renderDynamicSubsections('pelanggaran_sanksi')}
        ${pageIfVisible('poin_prestasi', toSubPage(poinPrestasi))}
        ${renderDynamicSubsections('poin_prestasi')}
        ${pageIfVisible('apresiasi_lomba', toSubPage(apresiasiLomba))}
        ${renderDynamicSubsections('apresiasi_lomba')}
      </section>`;
    })()}

    <!-- BAB VII -->
    ${!isHidden('penghargaan_siswa') ? `<section class="page">
      ${toSubPage(penghargaanSiswa)}
      ${renderDynamicSubsections('penghargaan_siswa')}
    </section>` : ''}

    <!-- BAB VIII -->
    ${!isHidden('perpustakaan') ? `<section class="page">
      ${toSubPage(perpustakaan)}
      ${renderDynamicSubsections('perpustakaan')}
    </section>` : ''}

    ${renderRootDynamicSections()}
  </div>
  <script>
    (function() {
      var pos = '${d.pageNumberPosition || "bottom-right"}';
      var cls = 'page-num';
      if (pos.indexOf('center') >= 0) cls += ' center';
      if (pos.indexOf('left') >= 0) cls += ' left';
      if (pos.indexOf('top') >= 0) cls += ' top';
      var pages = document.querySelectorAll('.page');
      for (var i = 0; i < pages.length; i++) {
        var div = document.createElement('div');
        div.className = cls;
        pages[i].appendChild(div);
      }
    })();
  </script>
</body>
</html>`;
}
