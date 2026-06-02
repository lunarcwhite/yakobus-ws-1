// Generate full HTML preview document untuk Panduan Guru
// Hanya 1 section: II.F. Kalender Pendidikan

function escapeHtml(s) {
    return String(s ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/\n/g, "<br/>");
}

const INDO_MONTH_MAP = {
    Januari: 0,
    Februari: 1,
    Maret: 2,
    April: 3,
    Mei: 4,
    Juni: 5,
    Juli: 6,
    Agustus: 7,
    September: 8,
    Oktober: 9,
    November: 10,
    Desember: 11,
};

function parseMonthYear(bulanStr) {
    const parts = String(bulanStr || "")
        .trim()
        .split(/\s+/);
    const monthName = parts[0] || "";
    const year = parseInt(parts[1] || "0", 10);
    const month = INDO_MONTH_MAP[monthName] ?? 0;
    return { month, year };
}

const CATEGORY_COLORS = [
    { bg: "#fee2e2", text: "#991b1b", border: "#fecaca" }, // Red
    { bg: "#d1fae5", text: "#065f46", border: "#a7f3d0" }, // Green
    { bg: "#dbeafe", text: "#1e3a8a", border: "#bfdbfe" }, // Blue
    { bg: "#fef3c7", text: "#92400e", border: "#fde68a" }, // Amber
    { bg: "#f3e8ff", text: "#581c87", border: "#e9d5ff" }, // Purple
    { bg: "#e0f2fe", text: "#0369a1", border: "#bae6fd" }, // Sky
    { bg: "#ccfbf1", text: "#0f766e", border: "#99f6e4" }, // Teal
    { bg: "#ffedd5", text: "#c2410c", border: "#fed7aa" }, // Orange
];

function getCategoryColor(kategoriId) {
    if (kategoriId === "none") {
        return { bg: "#f3f4f6", text: "#374151", border: "#e5e7eb" };
    }
    const idNum = parseInt(kategoriId, 10);
    if (isNaN(idNum)) {
        let hash = 0;
        for (let i = 0; i < kategoriId.length; i++) {
            hash = kategoriId.charCodeAt(i) + ((hash << 5) - hash);
        }
        const index = Math.abs(hash) % CATEGORY_COLORS.length;
        return CATEGORY_COLORS[index];
    } else {
        const index = idNum % CATEGORY_COLORS.length;
        return CATEGORY_COLORS[index];
    }
}

function getEventForDate(cellDate, events) {
    const targetTime = new Date(
        cellDate.getFullYear(),
        cellDate.getMonth(),
        cellDate.getDate(),
    ).getTime();
    return events.find((ev) => {
        if (!ev._startDate || !ev._endDate) return false;
        const startD = new Date(ev._startDate);
        const endD = new Date(ev._endDate);
        if (isNaN(startD.getTime()) || isNaN(endD.getTime())) return false;

        const start = new Date(
            startD.getFullYear(),
            startD.getMonth(),
            startD.getDate(),
        ).getTime();
        const end = new Date(
            endD.getFullYear(),
            endD.getMonth(),
            endD.getDate(),
        ).getTime();
        return targetTime >= start && targetTime <= end;
    });
}

function generateMiniCalendarHtml(
    monthNameWithYear,
    monthEvents,
    holidays = [],
    foundationDays = [],
) {
    const { month, year } = parseMonthYear(monthNameWithYear);
    const firstDay = new Date(year, month, 1);
    const startDayOfWeek = firstDay.getDay(); // 0 = Sun, 1 = Mon, etc.

    const totalDays = new Date(year, month + 1, 0).getDate();
    const prevMonthTotalDays = new Date(year, month, 0).getDate();

    const headers = ["Min", "Sen", "Sel", "Rab", "Kam", "Jum", "Sab"];
    let html = `
    <div class="mini-cal-container">
      <div class="mini-cal-title">${escapeHtml(monthNameWithYear.toUpperCase())}</div>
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

    // Helper for extra events
    const getExtraEvent = (cellDate, extras) => {
        const targetTime = cellDate.getTime();
        return extras.find((ev) => {
            const startD = new Date(ev.start_date || ev.startDate);
            const endD = new Date(
                ev.end_date || ev.endDate || ev.start_date || ev.startDate,
            );
            if (isNaN(startD.getTime())) return false;
            const start = new Date(
                startD.getFullYear(),
                startD.getMonth(),
                startD.getDate(),
            ).getTime();
            const end = new Date(
                endD.getFullYear(),
                endD.getMonth(),
                endD.getDate(),
            ).getTime();
            return targetTime >= start && targetTime <= end;
        });
    };

    // Current month days
    for (let d = 1; d <= totalDays; d++) {
        const cellDate = new Date(year, month, d);
        // Find all events for this cell date
        const eventsOnDay = monthEvents.filter((ev) => {
            if (!ev._startDate || !ev._endDate) return false;
            const startD = new Date(ev._startDate);
            const endD = new Date(ev._endDate);
            if (isNaN(startD.getTime()) || isNaN(endD.getTime())) return false;

            const start = new Date(
                startD.getFullYear(),
                startD.getMonth(),
                startD.getDate(),
            ).getTime();
            const end = new Date(
                endD.getFullYear(),
                endD.getMonth(),
                endD.getDate(),
            ).getTime();
            const target = new Date(year, month, d).getTime();

            return target >= start && target <= end;
        });

        if (eventsOnDay.length > 0) {
            let cellClass = "mini-cal-cell";
            let tooltip = eventsOnDay.map((e) => e.deskripsi).join(" | ");

            // Prioritize colors
            if (eventsOnDay.some((e) => e.kategori === "libur")) {
                cellClass += " active-holiday";
            } else if (eventsOnDay.some((e) => e.kategori === "pondasi")) {
                cellClass += " active-foundation";
            } else {
                cellClass += " active";
            }

            html += `<div class="${cellClass}" title="${escapeHtml(tooltip)}">${d}</div>`;
        } else {
            const isSunday = cellDate.getDay() === 0;
            const isSaturday = cellDate.getDay() === 6;
            let cellClass = "";
            if (isSunday) cellClass = "sunday";
            else if (isSaturday) cellClass = "saturday";

            html += `<div class="mini-cal-cell ${cellClass}">${d}</div>`;
        }
    }

    // Trailing days
    const totalCellsAdded = startDayOfWeek + totalDays;
    const remainingCells =
        totalCellsAdded % 7 === 0 ? 0 : 7 - (totalCellsAdded % 7);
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
    const sectionTitle = (no, title) =>
        `<h2 class="sec"><span class="sec-no">${escapeHtml(no)}</span>${escapeHtml(title)}</h2>`;
    const subTitle = (t) => `<h3 class="sub">${escapeHtml(t)}</h3>`;

    const events = (d.events || []).filter(
        (e) => d.kategoriEnabled?.[e.kategori] !== false,
    );
    const enabled = KATEGORI_MASTER.filter((k) => d.kategoriEnabled?.[k.id]);
    const grouped = aggregateByKategori(events);

    const kategoriRows = enabled
        .map((k, i) => {
            const bucket = grouped.get(k.id) || [];
            return `
      <tr>
        <td class="c">${i + 1}</td>
        <td>${escapeHtml(k.icon)} <b>${escapeHtml(k.label)}</b></td>
        <td class="muted">${escapeHtml(rangeLabel(bucket))}</td>
        <td class="c"><span class="badge">${bucket.length} event</span></td>
      </tr>`;
        })
        .join("");

    // Detail per bulan (chronological)
    const detailEvents = (d.detailEvents || []).filter(
        (e) => d.kategoriEnabled?.[e.kategori] !== false,
    );
    const byBulan = new Map();
    for (const ev of detailEvents) {
        if (!byBulan.has(ev.bulan)) byBulan.set(ev.bulan, []);
        byBulan.get(ev.bulan).push(ev);
    }
    const bulanList = [...byBulan.keys()].sort(
        (a, b) => bulanSortKey(a) - bulanSortKey(b),
    );
    const detailMonths = bulanList
        .map((bln) => {
            const monthEvents = byBulan.get(bln);
            monthEvents.sort(
                (a, b) => a._startDate.getTime() - b._startDate.getTime(),
            );

            // Separate normal events from holidays/foundations
            const normalEvents = monthEvents.filter(
                (ev) => ev.kategori !== "libur" && ev.kategori !== "pondasi",
            );
            const liburEvents = monthEvents.filter(
                (ev) => ev.kategori === "libur",
            );
            const pondasiEvents = monthEvents.filter(
                (ev) => ev.kategori === "pondasi",
            );

            // If there are no normal events in this month, don't show the month block at all
            if (normalEvents.length === 0) {
                return "";
            }

            const rows = normalEvents
                .map((ev) => {
                    const kat = KATEGORI_MASTER.find(
                        (k) => k.id === ev.kategori,
                    );
                    const icon = kat ? kat.icon : "•";

                    return `
        <tr>
          <td class="kal-tgl">${escapeHtml(ev.tanggal)}</td>
          <td>
            <div style="display: flex; align-items: center;">
              <span style="font-size: 12px; margin-right: 8px; flex-shrink: 0; vertical-align: middle;">${icon}</span>
              <span>${escapeHtml(ev.deskripsi)}</span>
            </div>
          </td>
        </tr>`;
                })
                .join("");

            let miniCalHtml = generateMiniCalendarHtml(bln, monthEvents);

            // Add legend below calendar
            if (liburEvents.length > 0 || pondasiEvents.length > 0) {
                miniCalHtml += `<div class="mini-cal-legends" style="padding: 8px 12px; background: white; border-top: 1px solid #fde68a;">`;
                liburEvents.forEach((h) => {
                    miniCalHtml += `
                        <div style="font-size: 9px; margin-bottom: 4px; display: flex; align-items: flex-start; gap: 6px;">
                            <div style="width: 10px; height: 10px; background: #fee2e2; border: 1px solid #fca5a5; border-radius: 2px; flex-shrink: 0; margin-top: 1px;"></div>
                            <div style="flex: 1; color: #374151; line-height: 1.2;">
                                <span style="font-weight: 700; color: #991b1b; display: inline-block; width: 65px;">${escapeHtml(h.tanggal)}</span>
                                <span>${escapeHtml(h.deskripsi)}</span>
                            </div>
                        </div>`;
                });
                pondasiEvents.forEach((f) => {
                    miniCalHtml += `
                        <div style="font-size: 9px; margin-bottom: 4px; display: flex; align-items: flex-start; gap: 6px;">
                            <div style="width: 10px; height: 10px; background: #e0f2fe; border: 1px solid #7dd3fc; border-radius: 2px; flex-shrink: 0; margin-top: 1px;"></div>
                            <div style="flex: 1; color: #374151; line-height: 1.2;">
                                <span style="font-weight: 700; color: #0369a1; display: inline-block; width: 65px;">${escapeHtml(f.tanggal)}</span>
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
              <div style="font-size: 10px; margin-top: 12px; display: flex; gap: 12px; justify-content: center; font-weight: 500; color: #4b5563;">
                 <div style="display: flex; align-items: center; gap: 6px;"><div style="width: 12px; height: 12px; background: #fee2e2; border: 1px solid #fca5a5; border-radius: 2px;"></div> Libur</div>
                 <div style="display: flex; align-items: center; gap: 6px;"><div style="width: 12px; height: 12px; background: #e0f2fe; border: 1px solid #7dd3fc; border-radius: 2px;"></div> Pondasi</div>
              </div>
            </div>
          </div>
          <div class="kal-events-list">
            <table class="kal-table"><tbody>${rows}</tbody></table>
          </div>
        </div>
      </div>`;
        })
        .join("");

    const conflictsBlock =
        d.showConflicts && d.conflicts && d.conflicts.length
            ? `
    <h3 class="sub" style="margin-top:18px;">Potensi Bentrok Jadwal</h3>
    <table class="data compact">
      <thead><tr><th style="width:28%;">Periode</th><th>Kegiatan yang Berimpit</th></tr></thead>
      <tbody>${d.conflicts
          .map(
              (cf) => `
        <tr>
          <td><b>${escapeHtml(cf.periode)}</b></td>
          <td><ul class="bul" style="margin:0;padding-left:16px;">${cf.events.map((e) => `<li>${escapeHtml(e)}</li>`).join("")}</ul></td>
        </tr>
      `,
          )
          .join("")}</tbody>
    </table>
  `
            : "";

    const periodeStr = bulanList.length
        ? shortBulan(bulanList[0]) +
          " — " +
          shortBulan(bulanList[bulanList.length - 1])
        : "—";

    const cover = `
    <section class="page cover">
      <div class="cover-frame">
        <div class="cover-stamp">KALENDER PENDIDIKAN</div>
        <h1 class="cover-title">PANDUAN GURU</h1>
        <div class="cover-sub">${escapeHtml(d.schoolInfo.name)}</div>
        <div class="cover-year">TAHUN AJARAN ${escapeHtml(d.schoolInfo.academic_year)}</div>
        <div class="cover-foot">
          <p>${escapeHtml(d.schoolInfo.yayasan)}</p>
        </div>
      </div>
    </section>`;

    const kaldik = `
    <section class="page">
      ${sectionTitle("II.F.", "Kalender Pendidikan (Tentatif)")}
      <p class="muted" style="font-size:11px;margin:0 0 12px 0;">
        Ringkasan kategori kegiatan tahun pelajaran <b>${escapeHtml(d.schoolInfo.academic_year)}</b>.
      </p>

      <div class="kal-stats">
        <div class="kal-stat-box"><div class="kal-stat-num">${enabled.length}</div><div class="kal-stat-lbl">Kategori Aktif</div></div>
        <div class="kal-stat-box"><div class="kal-stat-num">${events.length}</div><div class="kal-stat-lbl">Total Event</div></div>
        <div class="kal-stat-box"><div class="kal-stat-num" style="font-size:14px;">${escapeHtml(periodeStr)}</div><div class="kal-stat-lbl">Periode</div></div>
      </div>

      ${subTitle("Kategori Kegiatan yang Akan Berlangsung")}
      <table class="data compact">
        <thead><tr><th style="width:5%;" class="c">No</th><th>Kategori</th><th style="width:28%;">Rentang Waktu</th><th style="width:12%;" class="c">Jumlah</th></tr></thead>
        <tbody>${kategoriRows}</tbody>
      </table>

      ${conflictsBlock}
    </section>

    <section class="page">
      ${sectionTitle("II.F.", "Detail Kalender per Bulan")}
      <p class="muted" style="font-size:11px;margin:0 0 12px 0;">Hanya menampilkan event dari kategori yang aktif.</p>
      <div class="kal-grid">${detailMonths}</div>
    </section>`;

    let cssUrl = "/Kalender/css/preview.css";
    const scriptEl = document.querySelector('script[src*="render-preview.js"]');
    if (scriptEl) {
        const scriptSrc = scriptEl.getAttribute('src');
        cssUrl = scriptSrc.replace(/(^|\/)data\/render-preview\.js(\?.*)?$/, '$1css/preview.css$2');
    }

    return `<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Kalender Pendidikan ${escapeHtml(d.schoolInfo.name)} T.A. ${escapeHtml(d.schoolInfo.academic_year)}</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="${cssUrl}" rel="stylesheet">
</head>
<body>
  <div class="toolbar">
    <h1>📅 Kalender Pendidikan ${escapeHtml(d.schoolInfo.name)} T.A. ${escapeHtml(d.schoolInfo.academic_year)}</h1>
    <button onclick="window.print()">🖨️ Print / Save PDF</button>
    <button class="sec-btn" onclick="window.close()">✖ Tutup</button>
  </div>
  <div class="wrap">
    ${cover}${kaldik}
  </div>
</body>
</html>`;
}
