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
      <div class="sub-page" id="section-${ds.id}">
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
      <div class="chapter" id="section-${ds.id}">
        <h2 class="sec">${escapeHtml(ds.title)}</h2>
        <div class="section-block">
          <div class="prose">${ds.content || ''}</div>
        </div>
        ${renderDynamicSubsections(ds.id)}
      </div>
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
    let tocEntries = '';      
    const renderTocDynamicTree = (parentId, depth = 0) => {
        const children = (d.dynamicSections || []).filter(ds => ds.parentId === parentId);
        if (children.length === 0) return '';
        const paddingClass = depth === 0 ? 'toc-sub' : 'toc-sub-sub';
        return children.map(sm => `
          <div class="toc-item ${paddingClass}">
            <a href="#section-${sm.id}" class="toc-link">
              <span class="toc-title">${escapeHtml(sm.title)}</span>
              <span class="toc-dots"></span>
            </a>
          </div>
          ${renderTocDynamicTree(sm.id, depth + 1)}
        `).join('');
      };

    if (typeof SECTIONS !== 'undefined') {          
        SECTIONS.forEach((s) => {
            if (isHidden(s.id)) return;
            const sTitle = getSectionTitle(s.id, d);
            const isHeader = s.isHeader || !s.parent;
            if (isHeader) {
              let targetId = s.id;
              if (s.isHeader) {
                const firstChild = SECTIONS.find(child => child.parent === s.id && !isHidden(child.id));
                if (firstChild) targetId = firstChild.id;
              }
              tocEntries += `<div class="toc-item toc-header">
                <a href="#section-${targetId}" class="toc-link">
                  <span class="toc-title">${escapeHtml(sTitle)}</span>
                  <span class="toc-dots"></span>
                </a>
              </div>`;
            } else {
              tocEntries += `<div class="toc-item toc-sub">
                <a href="#section-${s.id}" class="toc-link">
                  <span class="toc-title">${escapeHtml(sTitle)}</span>
                  <span class="toc-dots"></span>
                </a>
              </div>`;
            }
            tocEntries += renderTocDynamicTree(s.id, 1);
          });
    }

    const rootDynamic = (d.dynamicSections || []).filter(ds => {
      if (!ds.parentId || ds.parentId === 'none' || ds.parentId === 'cover') return true;
      if (typeof SECTIONS === 'undefined') return true;
      const parent = SECTIONS.find(s => s.id === ds.parentId);
      if (!parent) return true;
      return false;
    });
      rootDynamic.forEach(sm => {
        tocEntries += `<div class="toc-item">
          <a href="#section-${sm.id}" class="toc-link">
            <span class="toc-title">${escapeHtml(sm.title)}</span>
            <span class="toc-dots"></span>
          </a>
        </div>`;
        tocEntries += renderTocDynamicTree(sm.id, 1);
      });

    tocHtml = `
      <div class="chapter" id="section-toc">
        <h2 class="sec"><span class="sec-no">📖</span> DAFTAR ISI</h2>
        <div class="toc-list">
          ${tocEntries}
        </div>
      </div>
    `;
  }

  // 1. Cover
  const coverImage = d.schoolInfo.coverImage || '';
  const cover = coverImage
    ? `<div class="chapter cover page-cover-image"><img class="cover-full-image" src="${escapeHtml(coverImage)}" alt="Cover" /></div>`
    : `
    <div class="chapter cover">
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
    </div>`;

  // 2. Pengantar
  const pengantar = `
    <div class="section-block" id="section-pengantar">
      ${renderSmartSectionTitle('pengantar', d, 'A.')}
      <div class="prose">${d.pengantar || ''}</div>
    </div>`;

  // 3. BAB I. Visi Misi dan Spiritualitas Sekolah
  const visiMisi = `
    <div class="section-block" id="section-visi_misi">
      ${renderSmartSectionTitle('visi_misi', d, 'BAB I')}
      ${subTitle('I.A. Visi Sekolah')}
      <div class="lead">${d.visiMisi.visi || ''}</div>
      ${subTitle('I.B. Misi Sekolah')}
      ${Array.isArray(d.visiMisi.misi)
      ? `<ol class="ord">${d.visiMisi.misi.map((m) => `<li>${escapeHtml(m)}</li>`).join('')}</ol>`
      : `<div class="prose">${d.visiMisi.misi || ''}</div>`}
      ${subTitle('I.C. Spiritualitas Sekolah')}
      <div class="prose">${d.spiritualitas || ''}</div>
    </div>`;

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
            <span style="font-size: 10px; margin-right: 5px; flex-shrink: 0; vertical-align: middle;">•</span>
            <span>${escapeHtml(ev.deskripsi)}</span>
          </div>
        </td>
      </tr>
    `).join('');

    let miniCalHtml = generateMiniCalendarHtml(bln, monthEvents);

    let legendsHtml = '';
    if (liburEvents.length > 0 || pondasiEvents.length > 0) {
      legendsHtml += `<div class="mini-cal-legends">`;
      liburEvents.forEach((h) => {
        legendsHtml += `
          <div class="mini-cal-legend-item">
            <div class="mini-cal-legend-icon holiday"></div>
            <div class="mini-cal-legend-text">
              <span class="date holiday">${escapeHtml(h.tanggal)}</span>
              <span>${escapeHtml(h.deskripsi)}</span>
            </div>
          </div>`;
      });
      pondasiEvents.forEach((f) => {
        legendsHtml += `
          <div class="mini-cal-legend-item">
            <div class="mini-cal-legend-icon foundation"></div>
            <div class="mini-cal-legend-text">
              <span class="date foundation">${escapeHtml(f.tanggal)}</span>
              <span>${escapeHtml(f.deskripsi)}</span>
            </div>
          </div>`;
      });
      legendsHtml += `</div>`;
    }

    return `
      <div class="kal-month">
        <div class="kal-head">${escapeHtml(bln)}</div>
        <div class="kal-month-content">
          <div class="kal-mini-calendar">
            <div>
              ${miniCalHtml}
              ${legendsHtml}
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
    <div class="section-block" id="section-kaldik">
      ${subTitle(getSectionTitle('kaldik', d))}
      <p class="muted" style="font-size:11px;margin:0 0 12px 0;">Menampilkan event dari kategori yang diaktifkan.</p>
      <div class="kal-grid">
        ${detailMonths}
      </div>
    </div>
    `;
 
  // II.B. Formasi Tim Pengajar
  const emps = d.employeeList || [];
  const timPengajar = `
    <div class="section-block" id="section-tim_pengajar">
      ${renderSmartSectionTitle('tim_pengajar', d, 'II.B.')}
      <table class="data">
        <thead>
          <tr>
            <th class="c" style="width: 55px;">No.</th>
            <th style="width: 35%;">Employee Name</th>
            <th style="width: 25%;">Job Position</th>
            <th style="width: auto;">Structural Jobs</th>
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
    </div>`;
 
  // II.C. Formasi Wali Kelas
  const waliKelas = `
    <div class="section-block" id="section-wali_kelas">
      ${renderSmartSectionTitle('wali_kelas', d, 'II.C.')}
      <table class="data">
        <thead><tr><th>No</th><th>Kelas</th><th>L</th><th>P</th><th>Jml</th><th>Wali Kelas</th></tr></thead>
        <tbody>${d.waliKelas.map((r, i) => `
          <tr><td class="c">${i + 1}</td><td><b>${escapeHtml(r.kelas)}</b></td><td class="c">${escapeHtml(r.l)}</td><td class="c">${escapeHtml(r.p)}</td><td class="c"><b>${escapeHtml(r.jml)}</b></td><td>${escapeHtml(r.wali)}</td></tr>`).join('')}
        </tbody>
      </table>
      ${d.waliKelasExtra ? `<div class="prose" style="margin-top: 16px;">${d.waliKelasExtra}</div>` : ''}
    </div>`;
 
  // 5. BAB III. Program Kurikulum
  // III.A. Struktur Pembelajaran (Struktur Kurikulum & Alokasi Waktu)
  const classes = d.classes || [];
  const rows = Array.isArray(d.strukturKurikulum) ? d.strukturKurikulum : [];
 
  const kurikulumStruktur = `
    <div class="section-block" id="section-kurikulum_struktur">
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
    </div>

    <div class="section-block" style="break-before: page; page-break-before: always; margin-top: 0; padding-top: 10px;">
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
    </div>`;
 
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
      <div style="margin-bottom: 24px; break-inside: avoid; page-break-inside: avoid;">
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
    <div class="section-block" id="section-jam_belajar">
      ${renderSmartSectionTitle('jam_belajar', d, 'III.B.')}
      ${jamTablesHtml}
      ${d.jamBelajar.catatan ? `<div class="note">${d.jamBelajar.catatan}</div>` : ''}
    </div>`;
 
  // III.C. Fase pembelajaran dan Syarat Kelanjutan Fase
  const kurikulumFase = `
    <div class="section-block" id="section-kurikulum_fase">
      ${renderSmartSectionTitle('kurikulum_fase', d, 'III.C.')}
      <div class="prose">${d.kurikulumFase || ''}</div>
    </div>`;

  // III.D. Sistem Penilaian
  const sistemPenilaian = `
    <div class="section-block" id="section-sistem_penilaian">
      ${renderSmartSectionTitle('sistem_penilaian', d, 'III.D.')}
      <div class="prose">${d.sistemPenilaian || ''}</div>
    </div>`;
 
  // III.E. Lain-lain
  const kurikulumLain = `
    <div class="section-block" id="section-kurikulum_lain">
      ${renderSmartSectionTitle('kurikulum_lain', d, 'III.E.')}
      <div class="prose">${d.kurikulumLain || ''}</div>
    </div>`;
 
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
    <div class="section-block" id="section-kesiswaan_sipp">
      ${subTitle(getSectionTitle('kesiswaan_sipp', d))}
      <div class="prose">${d.kesiswaanSipp || ''}</div>
      ${sippTableHtml}
    </div>`;
 
  // IV.B. Program Ekstrakurikuler
  const ekstrakurikuler = `
    <div class="section-block" id="section-ekstrakurikuler">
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
    </div>`;

  // IV.C. Program Kokurikuler
  const kokurikuler = `
    <div class="section-block" id="section-kokurikuler">
      ${renderSmartSectionTitle('kokurikuler', d, 'IV.C.')}
      ${kokurikulerTableHtml}
      ${d.kokurikulerExtra ? `<div class="prose" style="margin-top: 16px;">${d.kokurikulerExtra}</div>` : ''}
    </div>`;
 
  // 7. BAB V. Budaya Sekolah: GREAT YAKOBIAN
  const budayaSekolah = `
    <div class="section-block" id="section-budaya_sekolah">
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
    </div>`;
 
  // 8. BAB VI. Peraturan Sekolah
  // VI.A. Peraturan dan Tata Tertib Sekolah
  const peraturanUmum = `
    <div class="section-block" id="section-peraturan_umum">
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
    </div>`;
 
  // VI.B. Pelanggaran dan Sanksi
  const pelanggaranSanksi = `
    <div class="section-block" id="section-pelanggaran_sanksi">
      ${renderSmartSectionTitle('pelanggaran_sanksi', d, 'VI.B.')}
      <div class="prose">${d.pelanggaranSanksi || ''}</div>
      ${(() => {
        const s = d.tataTertib?.sanksi;
        if (!s) return '';
        if (Array.isArray(s)) {
          const filtered = s.filter(x => String(x || '').trim().length > 0);
          if (!filtered.length) return '';
          return `<h4 class="sub" style="margin-top: 15px">Sanksi Kategori</h4><ol class="ord">${filtered.map(item => `<li>${escapeHtml(item)}</li>`).join('')}</ol>`;
        }
        const textStr = String(s).trim();
        if (!textStr || textStr === '<p></p>' || textStr === '<p><br></p>') return '';
        return `<h4 class="sub" style="margin-top: 15px">Sanksi Kategori</h4><div class="prose">${s}</div>`;
      })()}
    </div>`;
 
  // VI.C. Poin Prestasi
  const poinPrestasi = `
    <div class="section-block" id="section-poin_prestasi">
      ${renderSmartSectionTitle('poin_prestasi', d, 'VI.C.')}
      <div class="prose">${d.poinPrestasi || ''}</div>
    </div>`;
 
  // VI.D. Peraturan Sistem Apresiasi Lomba dan Seminar
  const apresiasiLomba = `
    <div class="section-block" id="section-apresiasi_lomba">
      ${renderSmartSectionTitle('apresiasi_lomba', d, 'VI.D.')}
      <div class="prose">${d.apresiasiLomba || ''}</div>
    </div>`;
 
  // 9. BAB VII. Penetapan Penghargaan Siswa Berprestasi
  const penghargaanSiswa = `
    <div class="section-block" id="section-penghargaan_siswa">
      ${renderSmartSectionTitle('penghargaan_siswa', d, 'BAB VII')}
      <div class="prose">${d.penghargaanSiswa || ''}</div>
    </div>`;
 
  // 10. BAB VIII. Perpustakaan
  const perpustakaan = `
    <div class="section-block" id="section-perpustakaan">
      ${renderSmartSectionTitle('perpustakaan', d, 'BAB VIII')}
      <div class="prose">${d.perpustakaan || ''}</div>
    </div>`;

  let cssUrl = "/Kalender/css/preview.css";
  const pg = d.pageMargins || {};
  const pageMarginTop = (pg.top ?? 20) + 'mm';
  const pageMarginRight = (pg.right ?? 20) + 'mm';
  const pageMarginBottom = (pg.bottom ?? 20) + 'mm';
  const pageMarginLeft = (pg.left ?? 20) + 'mm';
  const STYLE = `
    * { box-sizing: border-box; }
    body { font-family: 'Inter', 'Calibri', sans-serif; color: #1f2937; line-height: 1.6; margin: 0; background: #f3f4f6; }

    @page {
      size: A4;
      margin: ${pageMarginTop} ${pageMarginRight} ${pageMarginBottom} ${pageMarginLeft};
      @bottom-right {
        content: ${d.pageNumberPosition === 'none' || (d.pageNumberPosition || '').startsWith('top-') ? 'none' : "counter(page)"};
        font-family: 'Calibri', 'Inter', sans-serif;
        font-size: 10px;
        color: #6b7280;
      }
      @bottom-center {
        content: ${d.pageNumberPosition === 'bottom-center' ? "counter(page)" : 'none'};
        font-family: 'Calibri', 'Inter', sans-serif;
        font-size: 10px;
        color: #6b7280;
      }
      @bottom-left {
        content: ${d.pageNumberPosition === 'bottom-left' ? "counter(page)" : 'none'};
        font-family: 'Calibri', 'Inter', sans-serif;
        font-size: 10px;
        color: #6b7280;
      }
      @top-right {
        content: ${d.pageNumberPosition === 'top-right' ? "counter(page)" : 'none'};
        font-family: 'Calibri', 'Inter', sans-serif;
        font-size: 10px;
        color: #6b7280;
      }
      @top-center {
        content: ${d.pageNumberPosition === 'top-center' ? "counter(page)" : 'none'};
        font-family: 'Calibri', 'Inter', sans-serif;
        font-size: 10px;
        color: #6b7280;
      }
      @top-left {
        content: ${d.pageNumberPosition === 'top-left' ? "counter(page)" : 'none'};
        font-family: 'Calibri', 'Inter', sans-serif;
        font-size: 10px;
        color: #6b7280;
      }
    }
    @page :first {
      margin: 0;
      @bottom-right { content: none; }
      @bottom-center { content: none; }
      @bottom-left { content: none; }
      @top-right { content: none; }
      @top-center { content: none; }
      @top-left { content: none; }
    }

    .wrap { max-width: 880px; margin: 0 auto; padding: 0; }
    .toolbar { position: fixed; top: 0; width: 100%; background: white; border-bottom: 2px solid #e5e7eb; padding: 12px 24px; display: flex; gap: 12px; align-items: center; z-index: 100; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
    .toolbar h1 { font-size: 15px; margin: 0; flex: 1; color: #111827; }
    .toolbar button { background: #050F54; color: white; border: 0; padding: 8px 16px; border-radius: 6px; font-weight: 600; font-size: 13px; cursor: pointer; }
    .toolbar button:hover { background: #0c1c8a; }
    .toolbar button.sec-btn { background: #6b7280; }
    
    .pagedjs_pages { padding-top: 60px; display: flex; flex-direction: column; align-items: center; } /* Space for fixed toolbar in screen view */
    .pagedjs_page { margin-bottom: 20px; box-shadow: 0 4px 16px rgba(0,0,0,0.08); background: white; }
    
    /* Document Flow Formatting */
    .chapter {
      break-before: page;
      padding-top: 10px;
    }
    .chapter.cover {
      padding-top: 0 !important;
    }
    .section-block {
      margin-top: 24px;
      break-inside: auto !important;
      page-break-inside: auto !important;
    }
    #section-tim_pengajar, #section-wali_kelas {
      break-before: page;
      margin-top: 0;
    }
    .chapter > .section-block:first-of-type {
      margin-top: 0;
    }
    .sub-page {
      margin-top: 30px;
      padding-top: 20px;
      border-top: 2px dashed #e5e7eb;
      break-inside: auto;
    }

    /* Page-break for sub-sections: every section-block or sub-page that follows
       another section-block or sub-page within a chapter gets a page break.
       The FIRST sub-section in each chapter flows directly after the BAB title.
       The FIRST sub-section in each chapter flows directly after the BAB title. */
    .chapter > .section-block ~ .section-block,
    .chapter > .section-block ~ .sub-page,
    .chapter > .sub-page ~ .section-block,
    .chapter > .sub-page ~ .sub-page {
      break-before: page;
      margin-top: 0;
      padding-top: 10px;
      border-top: none;
    }

    /* System tables keep rows intact. Rich-text tables are allowed to flow naturally;
       copied inline page-break/height styles must not force one row per page. */
    .wrap table { break-inside: auto; page-break-inside: auto; }
    .wrap table thead { display: table-header-group; }
    table.data tr, table.kal-table tr { break-inside: avoid; page-break-inside: avoid; }
    .wrap table.paged-columns-locked { width: 100% !important; table-layout: fixed !important; }
    .wrap table.paged-columns-locked colgroup { display: table-column-group; }
    .wrap table.paged-columns-locked col { min-width: 0 !important; }
    .wrap table.paged-columns-locked td,
    .wrap table.paged-columns-locked th {
      width: auto !important;
      min-width: 0 !important;
      overflow-wrap: anywhere;
    }
    .prose table tr {
      height: auto !important;
      min-height: 0 !important;
      max-height: none !important;
      break-before: auto !important;
      break-after: auto !important;
      break-inside: auto !important;
      page-break-before: auto !important;
      page-break-after: auto !important;
      page-break-inside: auto !important;
    }
    /* Prevent headings from being the last thing on a page. */
    .sec, .sub, h2, h3, h4 { break-after: avoid; page-break-after: avoid; }
    .lead, .ord li, .bul li { orphans: 1; widows: 1; }
    .chapter > .sub-page:first-of-type { 
      margin-top: 0; 
      padding-top: 0; 
      border-top: none; 
    }

    .cover { display: flex; flex-direction: column; align-items: center; justify-content: center; background: linear-gradient(160deg, #030b3a 0%, #071760 30%, #0a1f7a 60%, #050F54 100%); color: white; padding: 0; position: relative; overflow: hidden; border-top: 12px solid #FFD100; width: 100%; height: 297mm; }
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
    .sub { font-size: 17px; color: #050F54; margin: 24px 0 12px 0; font-weight: 700; border-left: 4px solid #C10800; padding-left: 10px; break-after: avoid; }
    .prose p { margin: 0 0 8px 0; line-height: 1.6; text-align: justify; text-align-last: left !important; }
    .prose p:last-child { margin-bottom: 0; }
    .prose ul, .prose ol, .prose li, .prose div { text-align-last: left !important; }
    .prose { font-size: 13.5px; break-inside: auto !important; page-break-inside: auto !important; }
    .prose *, .prose > * { 
      break-inside: auto !important; 
      page-break-inside: auto !important; 
      break-before: auto !important;
      page-break-before: auto !important;
      break-after: auto !important;
      page-break-after: auto !important;
      orphans: 1 !important; 
      widows: 1 !important; 
    }
    .lead { font-size: 16px; font-style: italic; color: #4b5563; padding-left: 16px; border-left: 4px solid #FFD100; }
    .ord, .bul { margin: 8px 0 8px 24px; padding: 0; font-size: 13.5px; }
    .ord li, .bul li { margin: 4px 0; break-inside: auto; page-break-inside: auto; text-align-last: left !important; }
    .ord.small li, .ord.small { font-size: 11.5px; }
    
    table.data { width: 100%; border-collapse: collapse; font-size: 12.5px; margin: 12px 0; break-inside: auto; page-break-inside: auto; }
    table.data.compact { font-size: 11.5px; }
    table.data th { background: #050F54; color: white; padding: 8px 10px; text-align: left; font-weight: 600; border-bottom: 2px solid #FFD100; }
    table.data td { padding: 7px 10px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
    table.data th.c, table.data td.c, table.kal-table .c { text-align: center; }
    .wrap table .number-column { white-space: nowrap; text-align: center; }
    table.data tr:nth-child(even) td { background: #f8fafc; }
    
    .c { text-align: center; }
    .muted { color: #9ca3af; font-size: 11px; }
    
    .great-grid { display: grid; gap: 12px; }
    .great-card { display: flex; gap: 16px; padding: 16px; background: #f8fafc; border-left: 6px solid #C10800; border-radius: 6px; break-inside: avoid; }
    .great-letter { font-size: 48px; font-weight: 800; color: #050F54; line-height: 1; flex-shrink: 0; width: 48px; text-align: center; }
    .great-title { font-weight: 700; color: #050F54; margin-bottom: 6px; }
    .great-card p { margin: 0; font-size: 13px; text-align: left; }
    
    .kal-grid { break-inside: auto; page-break-inside: auto; }
    .kal-month { break-inside: auto; page-break-inside: auto; margin-bottom: 12px; border: 1px solid #c7d2fe; border-radius: 5px; overflow: hidden; }
    .kal-head { background: #050F54; color: white; padding: 4px 10px; font-weight: 700; font-size: 12px; border-radius: 5px 5px 0 0; }
    .kal-month-content { display: flex; flex-direction: column; background: #f0f4ff; width: 100%; }
    .kal-mini-calendar { width: 100%; padding: 8px 10px; border-right: none; border-bottom: 1px solid #c7d2fe; background: white; display: flex; flex-direction: column; }
    .kal-mini-calendar > div { display: flex; flex-wrap: wrap; gap: 6px 16px; align-items: flex-start; }
    .kal-mini-calendar > div > .mini-cal-container { flex: 0 0 auto; width: 220px; }
    .kal-mini-calendar > div > .mini-cal-legends { flex: 1 1 180px; margin-top: 0; border-top: none; padding-top: 0; }
    .kal-mini-calendar > div > .mini-cal-tips { flex-basis: 100%; }
    .kal-events-list { width: 100%; padding: 4px 10px 6px; background: #f0f4ff; }
    .mini-cal-container { border-color: #050F54; border-width: 1px; }
    .mini-cal-cell { font-size: 10px; height: 20px; border-right-color: #a5b4fc; border-bottom-color: #a5b4fc; }
    .mini-cal-cell.header { background: #050F54; border-color: #050F54; border-right-color: rgba(255,255,255,0.2); font-size: 10px; height: 18px; }
    .mini-cal-cell:nth-child(7n) { border-right: none; }
    .mini-cal-legends { margin-top: 6px; display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 3px 8px; border-top: 1px dashed #cbd5e1; padding-top: 5px; width: 100%; }
    .mini-cal-legend-item { font-size: 10px; display: flex; align-items: flex-start; gap: 4px; line-height: 1.25; }
    .mini-cal-legend-icon { width: 8px; height: 8px; margin-top: 2px; }
    .mini-cal-tips { font-size: 10px; margin-top: 6px; gap: 8px; }
    .mini-cal-tip-color { width: 10px; height: 10px; }
    .kal-table { font-size: 10px; }
    .kal-table td { padding: 3px 6px; border-bottom-color: #c7d2fe; }
    .kal-tgl { color: #050F54; width: auto; font-size: 10px; line-height: 1.2; white-space: nowrap; }
    
    .bud-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .bud-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px; border-left: 4px solid #050F54; break-inside: avoid; }
    .bud-head { border-bottom: 1px dashed #e2e8f0; padding-bottom: 6px; margin-bottom: 8px; }
    .bud-name { font-weight: 800; color: #C10800; font-size: 16px; letter-spacing: 1px; }
    .bud-full { font-size: 11px; color: #64748b; font-style: italic; }
    .bud-card p { font-size: 12.5px; margin: 0; text-align: left; }
    
    .prose img {
      max-width: 100% !important;
      height: auto !important;
      display: block !important;
      margin: 12px auto !important;
      object-fit: contain !important;
    }
    .prose table {
      display: table !important;
      width: 100% !important;
      max-width: 100% !important;
      height: auto !important;
      min-height: 0 !important;
      table-layout: fixed !important;
      border-collapse: collapse !important;
      margin: 16px 0 !important;
      font-size: 13px;
      font-style: normal !important;
      overflow: visible !important;
      break-before: auto !important;
      break-after: auto !important;
      break-inside: auto !important;
      page-break-before: auto !important;
      page-break-after: auto !important;
      page-break-inside: auto !important;
    }
    .prose table[width] { width: 100% !important; }
    .prose table colgroup { display: table-column-group; }
    .prose table col { min-width: 0 !important; }
    .prose table td[width], .prose table th[width] { min-width: 0 !important; }
    .prose table.paged-columns-locked td,
    .prose table.paged-columns-locked th { width: auto !important; }
    .prose table tbody, .prose table tfoot {
      height: auto !important;
      min-height: 0 !important;
      max-height: none !important;
      break-before: auto !important;
      break-after: auto !important;
      break-inside: auto !important;
      page-break-before: auto !important;
      page-break-after: auto !important;
      page-break-inside: auto !important;
    }
    .prose table th, .prose table td {
      height: auto !important;
      min-height: 0 !important;
      max-height: none !important;
      border: 1px solid #d1d5db !important;
      padding: 6px 8px !important;
      text-align: left !important;
      vertical-align: top !important;
      font-style: normal !important;
      line-height: 1.35 !important;
      overflow: visible !important;
      break-before: auto !important;
      break-after: auto !important;
      break-inside: auto !important;
      page-break-before: auto !important;
      page-break-after: auto !important;
      page-break-inside: auto !important;
    }
    .prose table th { background-color: #f3f4f6 !important; font-weight: bold !important; }
    .prose table td > :first-child, .prose table th > :first-child { margin-top: 0 !important; }
    .prose table td > :last-child, .prose table th > :last-child { margin-bottom: 0 !important; }
    /* Ensure ALL content inside prose table cells is fully splittable by Paged.js.
       Without these, Paged.js treats <ul>/<ol>/<p> as atomic blocks and pushes
       the entire row to the next page when the list doesn't fit. */
    .prose table td ul, .prose table td ol,
    .prose table td div, .prose table td p,
    .prose table th ul, .prose table th ol {
      break-inside: auto !important;
      page-break-inside: auto !important;
      orphans: 1 !important;
      widows: 1 !important;
      margin: 4px 0 !important;
    }
    .prose table td li, .prose table th li {
      break-inside: auto !important;
      page-break-inside: auto !important;
      break-before: auto !important;
      break-after: auto !important;
    }
    .prose ol, .prose ul { padding-left: 1.5rem !important; margin: 4px 0 !important; }
    .prose ul { list-style-type: disc; }
    .prose ol { list-style-type: decimal; }
    
    /* Table of Contents Styling */
    .toc-list { margin-top: 16px; display: flex; flex-direction: column; gap: 4px; }
    .toc-item { font-size: 13px; line-height: 1.6; color: #374151; margin-bottom: 4px; }
    .toc-link { text-decoration: none; color: inherit; display: flex; width: 100%; align-items: baseline; }
    .toc-title { flex-shrink: 0; }
    .toc-dots { flex-grow: 1; border-bottom: 1px dotted #9ca3af; margin: 0 6px; }
    .toc-link::after { content: target-counter(attr(href), page); font-weight: 600; color: #050F54; flex-shrink: 0; }
    .toc-item.toc-header .toc-link { font-weight: 700; color: #050F54; margin-top: 12px; font-size: 13px; text-transform: uppercase; }
    .toc-item.toc-header .toc-dots { border-bottom-style: solid; border-bottom-color: #cbd5e1; }
    .toc-item.toc-sub .toc-link { padding-left: 20px; font-size: 12px; color: #4b5563; }
    .toc-item.toc-sub-sub .toc-link { padding-left: 40px; font-size: 11.5px; color: #6b7280; }
    
    @media print {
      .toolbar { display: none !important; }
      body { background: white; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
      .pagedjs_pages { padding-top: 0 !important; }
      .pagedjs_page { margin-bottom: 0 !important; box-shadow: none !important; }
      .wrap { padding: 0; max-width: none; }
      /* Ensure tables don't overflow page width */
      table.data, table.data.compact { max-width: 100%; word-break: break-word; }
      table.data td, table.data th { padding: 4px 6px; }
      .prose table, .prose table tr, .prose table th, .prose table td {
        height: auto !important;
        min-height: 0 !important;
        max-height: none !important;
        break-inside: auto !important;
        page-break-inside: auto !important;
      }
      .prose table tbody {
        height: auto !important;
        min-height: 0 !important;
        max-height: none !important;
        break-inside: auto !important;
        page-break-inside: auto !important;
      }
      .prose table td ul, .prose table td ol,
      .prose table td div, .prose table td p {
        break-inside: auto !important;
        page-break-inside: auto !important;
        orphans: 1 !important;
        widows: 1 !important;
      }
      .prose table td, .prose table th { word-break: normal !important; overflow-wrap: anywhere; }
      .prose img { max-width: 100% !important; height: auto !important; }
      /* Keep visual brand elements */
      .cover, .chapter { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
      .sec, .sec-no { color-adjust: exact; -webkit-print-color-adjust: exact; }
    }
`;

  const toSubPage = (html) => {
    // Convert outer <div class="chapter">...</div> wrapper to <div class="sub-page">
    // Only the first occurrence — inner sections belong to nested content
    const openMatch = html.match(/<div class="chapter">/);
    if (!openMatch) return html;
    const openIdx = html.indexOf('<div class="chapter">');
    const closeIdx = html.indexOf('</div>', openIdx);
    if (closeIdx === -1) return html;
    return html.substring(0, openIdx) +
           '<div class="sub-page">' +
           html.substring(openIdx + '<div class="chapter">'.length, closeIdx) +
           '</div>' +
           html.substring(closeIdx + '</div>'.length);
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
    <span id="paged-status" style="font-size: 12px; color: #f59e0b; margin-right: 8px;">⏳ Memproses halaman...</span>
    <button onclick="doPrint()">🖨️ Print / Save PDF</button>
    <button class="sec-btn" onclick="window.close()">✖ Tutup</button>
  </div>
  <div class="wrap">
    ${cover}
    ${tocHtml}
    
    <!-- Pengantar -->
    ${!isHidden('pengantar') ? `<div class="chapter">
      ${pengantar}
      ${renderDynamicSubsections('pengantar')}
    </div>` : ''}

    <!-- BAB I -->
    ${!isHidden('visi_misi') ? `<div class="chapter">
      ${visiMisi}
      ${renderDynamicSubsections('visi_misi')}
    </div>` : ''}

    <!-- BAB II -->
    ${(() => {
      const headerId = 'bab_ii_header';
      const childrenIds = ['kaldik', 'tim_pengajar', 'wali_kelas'];
      const childrenVisible = childrenIds.some(id => !isHidden(id));
      const hasDynamicChildren = [headerId, ...childrenIds].some(id =>
        (d.dynamicSections || []).some(ds => ds.parentId === id)
      );
      if (!childrenVisible && !hasDynamicChildren) return '';
      return `<div class="chapter">
        ${renderSmartSectionTitle(headerId, d, 'BAB II')}
        ${renderDynamicSubsections(headerId)}
        ${pageIfVisible('kaldik', kaldik)}
        ${renderDynamicSubsections('kaldik')}
        ${pageIfVisible('tim_pengajar', timPengajar)}
        ${renderDynamicSubsections('tim_pengajar')}
        ${pageIfVisible('wali_kelas', waliKelas)}
        ${renderDynamicSubsections('wali_kelas')}
      </div>`;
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
      return `<div class="chapter">
        ${renderSmartSectionTitle(headerId, d, 'BAB III')}
        ${renderDynamicSubsections(headerId)}
        ${pageIfVisible('kurikulum_struktur', kurikulumStruktur)}
        ${renderDynamicSubsections('kurikulum_struktur')}
        ${pageIfVisible('jam_belajar', jamBelajar)}
        ${renderDynamicSubsections('jam_belajar')}
        ${pageIfVisible('kurikulum_fase', kurikulumFase)}
        ${renderDynamicSubsections('kurikulum_fase')}
        ${pageIfVisible('sistem_penilaian', sistemPenilaian)}
        ${renderDynamicSubsections('sistem_penilaian')}
        ${pageIfVisible('kurikulum_lain', kurikulumLain)}
        ${renderDynamicSubsections('kurikulum_lain')}
      </div>`;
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
      return `<div class="chapter">
        ${renderSmartSectionTitle(headerId, d, 'BAB IV')}
        ${renderDynamicSubsections(headerId)}
        ${pageIfVisible('kesiswaan_sipp', kesiswaanSipp)}
        ${renderDynamicSubsections('kesiswaan_sipp')}
        ${pageIfVisible('ekstrakurikuler', ekstrakurikuler)}
        ${renderDynamicSubsections('ekstrakurikuler')}
        ${pageIfVisible('kokurikuler', kokurikuler)}
        ${renderDynamicSubsections('kokurikuler')}
      </div>`;
    })()}

    <!-- BAB V -->
    ${!isHidden('budaya_sekolah') ? `<div class="chapter">
      ${budayaSekolah}
      ${renderDynamicSubsections('budaya_sekolah')}
    </div>` : ''}

    <!-- BAB VI -->
    ${(() => {
      const headerId = 'bab_vi_header';
      const childrenIds = ['peraturan_umum', 'pelanggaran_sanksi', 'poin_prestasi', 'apresiasi_lomba'];
      const childrenVisible = childrenIds.some(id => !isHidden(id));
      const hasDynamicChildren = [headerId, ...childrenIds].some(id =>
        (d.dynamicSections || []).some(ds => ds.parentId === id)
      );
      if (!childrenVisible && !hasDynamicChildren) return '';
      return `<div class="chapter">
        ${renderSmartSectionTitle(headerId, d, 'BAB VI')}
        ${renderDynamicSubsections(headerId)}
        ${pageIfVisible('peraturan_umum', peraturanUmum)}
        ${renderDynamicSubsections('peraturan_umum')}
        ${pageIfVisible('pelanggaran_sanksi', pelanggaranSanksi)}
        ${renderDynamicSubsections('pelanggaran_sanksi')}
        ${pageIfVisible('poin_prestasi', poinPrestasi)}
        ${renderDynamicSubsections('poin_prestasi')}
        ${pageIfVisible('apresiasi_lomba', apresiasiLomba)}
        ${renderDynamicSubsections('apresiasi_lomba')}
      </div>`;
    })()}

    <!-- BAB VII -->
    ${!isHidden('penghargaan_siswa') ? `<div class="chapter">
      ${penghargaanSiswa}
      ${renderDynamicSubsections('penghargaan_siswa')}
    </div>` : ''}

    <!-- BAB VIII -->
    ${!isHidden('perpustakaan') ? `<div class="chapter">
      ${perpustakaan}
      ${renderDynamicSubsections('perpustakaan')}
    </div>` : ''}

    ${renderRootDynamicSections()}
  </div>
  <script src="https://unpkg.com/pagedjs/dist/paged.polyfill.js"></script>
  <script>
    var pagedReady = false;

    var tableColumnSpecs = {};
    var tableSequence = 0;

    function parseTableWidth(value) {
      if (!value) return 0;
      var match = String(value).match(/[0-9.]+/);
      return match ? parseFloat(match[0]) : 0;
    }

    function applyTableColumnSpec(table, spec) {
      if (!table || !spec) return;

      table.classList.add('paged-columns-locked');
      table.style.setProperty('width', '100%', 'important');
      table.style.setProperty('table-layout', 'fixed', 'important');
      table.querySelectorAll(':scope > colgroup').forEach(function(group) { group.remove(); });

      var colgroup = document.createElement('colgroup');
      spec.percentages.forEach(function(percent) {
        var col = document.createElement('col');
        col.style.setProperty('width', percent.toFixed(4) + '%', 'important');
        colgroup.appendChild(col);
      });
      table.insertBefore(colgroup, table.firstChild);

      if (spec.numberColumnIndex >= 0) {
        Array.from(table.querySelectorAll('tr')).forEach(function(row) {
          var cursor = 0;
          Array.from(row.children).filter(function(cell) { return cell.matches('th, td'); }).some(function(cell) {
            var span = Math.max(1, parseInt(cell.getAttribute('colspan') || '1', 10));
            if (cursor === spec.numberColumnIndex && span === 1) {
              cell.classList.add('number-column');
              return true;
            }
            cursor += span;
            return false;
          });
        });
      }
    }

    function syncFragmentedTables(root) {
      root.querySelectorAll('table[data-paged-table-id]').forEach(function(table) {
        applyTableColumnSpec(table, tableColumnSpecs[table.dataset.pagedTableId]);
      });
    }

    function lockDocumentTableColumns(root) {
      root.querySelectorAll('.wrap table').forEach(function(table) {
        if (table.classList.contains('paged-columns-locked')) return;


        var rows = Array.from(table.querySelectorAll('tr'));
        if (!rows.length) return;
        var sourceRow = rows.reduce(function(bestRow, row) {
          var rowCells = Array.from(row.children).filter(function(cell) { return cell.matches('th, td'); });
          var bestCells = Array.from(bestRow.children).filter(function(cell) { return cell.matches('th, td'); });
          return rowCells.length > bestCells.length ? row : bestRow;
        }, rows[0]);
        var sourceCells = Array.from(sourceRow.children).filter(function(cell) {
          return cell.matches('th, td');
        });
        if (!sourceCells.length) return;

        var columnCount = rows.reduce(function(maxColumns, row) {
          var count = Array.from(row.children).filter(function(cell) { return cell.matches('th, td'); }).reduce(function(total, cell) {
            return total + Math.max(1, parseInt(cell.getAttribute('colspan') || '1', 10));
          }, 0);
          return Math.max(maxColumns, count);
        }, 0);
        if (!columnCount) return;

        var rawWidths = [];
        sourceCells.forEach(function(cell) {
          var span = Math.max(1, parseInt(cell.getAttribute('colspan') || '1', 10));
          var renderedWidth = cell.getBoundingClientRect().width;
          var cellWidth = renderedWidth > 0
            ? renderedWidth
            : parseTableWidth(cell.style.width || cell.getAttribute('width'));
          var perColumn = cellWidth > 0 ? cellWidth / span : 0;
          for (var index = 0; index < span; index++) rawWidths.push(perColumn);
        });
        while (rawWidths.length < columnCount) rawWidths.push(0);

        var knownTotal = rawWidths.reduce(function(total, width) { return total + width; }, 0);
        var missingCount = rawWidths.filter(function(width) { return width <= 0; }).length;
        var fallbackWidth = missingCount
          ? (knownTotal > 0 ? knownTotal / Math.max(1, columnCount - missingCount) : 1)
          : 1;
        var normalized = rawWidths.map(function(width) { return width > 0 ? width : fallbackWidth; });

        // Keep a No/No. column compact but large enough for three digits.
        var headerRow = table.querySelector('thead tr') || rows[0];
        var headerCells = Array.from(headerRow.children).filter(function(cell) { return cell.matches('th, td'); });
        var headerColumn = 0;
        var numberColumnIndex = -1;
        headerCells.forEach(function(cell) {
          var span = Math.max(1, parseInt(cell.getAttribute('colspan') || '1', 10));
          if (/^no\.?$/i.test(cell.textContent.trim()) && span === 1) {
            numberColumnIndex = headerColumn;
            cell.classList.add('number-column');
            rows.forEach(function(row) {
              var cells = Array.from(row.children).filter(function(item) { return item.matches('th, td'); });
              var cursor = 0;
              cells.some(function(item) {
                var itemSpan = Math.max(1, parseInt(item.getAttribute('colspan') || '1', 10));
                if (cursor === headerColumn && itemSpan === 1) {
                  item.classList.add('number-column');
                  return true;
                }
                cursor += itemSpan;
                return false;
              });
            });
          }
          headerColumn += span;
        });

        var totalWidth = normalized.reduce(function(total, width) { return total + width; }, 0) || columnCount;
        var percentages = normalized.slice(0, columnCount).map(function(width) {
          return (width / totalWidth) * 100;
        });

        if (numberColumnIndex >= 0) {
          var numberPercent = 6;
          var remainingOriginal = 100 - percentages[numberColumnIndex];
          percentages = percentages.map(function(percent, index) {
            if (index === numberColumnIndex) return numberPercent;
            return remainingOriginal > 0 ? (percent / remainingOriginal) * (100 - numberPercent) : (100 - numberPercent) / Math.max(1, columnCount - 1);
          });
        }

        var tableId = table.dataset.pagedTableId || 'paged-table-' + (++tableSequence);
        table.dataset.pagedTableId = tableId;
        tableColumnSpecs[tableId] = {
          percentages: percentages,
          numberColumnIndex: numberColumnIndex,
        };
        applyTableColumnSpec(table, tableColumnSpecs[tableId]);
      });
    }

    // Strip problematic inline styles from TinyMCE rich-text content so that
    // Paged.js can split elements across page boundaries without leaving gaps.
    function normalizeProseForPaging(root) {
      root.querySelectorAll('.prose').forEach(function(prose) {
        prose.querySelectorAll('*').forEach(function(el) {
          var tag = el.tagName.toLowerCase();
          // Remove height constraints that TinyMCE / paste-from-Word may inject
          el.style.removeProperty('height');
          el.style.removeProperty('min-height');
          el.style.removeProperty('max-height');
          // Remove explicit break rules that might block page flow
          el.style.removeProperty('page-break-before');
          el.style.removeProperty('page-break-after');
          el.style.removeProperty('page-break-inside');
          el.style.removeProperty('break-before');
          el.style.removeProperty('break-after');
          el.style.removeProperty('break-inside');
          // Remove the HTML height attribute on tables/cells
          if (tag === 'table' || tag === 'td' || tag === 'th' || tag === 'tr' || tag === 'tbody' || tag === 'div') {
            el.removeAttribute('height');
          }
          // Ensure "Keterangan" sticks to the list below it
          if (tag === 'p' && el.textContent.trim().toLowerCase().startsWith('keterangan')) {
            el.style.setProperty('break-after', 'avoid', 'important');
            el.style.setProperty('page-break-after', 'avoid', 'important');
          }
        });
      });
    }

    normalizeProseForPaging(document);

    // Measure the actual visible document before Paged.js clones it. Measuring the
    // detached beforeParsed clone returns zero widths and corrupts column ratios.
    lockDocumentTableColumns(document);

    class PrintButtonHandler extends Paged.Handler {
      beforeParsed(content) {
        normalizeProseForPaging(content);
        syncFragmentedTables(content);
      }

      afterPageLayout(pageElement) {
        syncFragmentedTables(pageElement);
      }

      afterRendered(pages) {
        syncFragmentedTables(document);
        pagedReady = true;
        var statusEl = document.getElementById('paged-status');
        if (statusEl) {
          statusEl.textContent = '✔ ' + pages.length + ' halaman siap';
          statusEl.style.color = '#059669';
        }
      }
    }
    Paged.registerHandlers(PrintButtonHandler);
    function doPrint() {
      if (pagedReady) {
        window.print();
      } else {
        var statusEl = document.getElementById('paged-status');
        if (statusEl) {
          statusEl.textContent = '⏳ Menunggu layout selesai...';
          statusEl.style.color = '#d97706';
        }
        setTimeout(function() {
          if (pagedReady) window.print();
          else alert('Dokumen masih diproses. Tunggu sebentar lalu coba lagi.');
        }, 2000);
      }
    }
  </script>

</body>
</html>`;
}
