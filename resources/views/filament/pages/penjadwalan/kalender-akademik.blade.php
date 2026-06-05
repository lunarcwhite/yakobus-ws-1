<x-filament-panels::page>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
    <script>
      tailwind.config = {
        darkMode: 'class',
        corePlugins: {
          preflight: false,
        },
        theme: {
          extend: {
            fontFamily: { sans: ['Inter', 'ui-sans-serif', 'system-ui'] },
            colors: {
              primary: {
                50:  '#fffbeb',
                100: '#fef3c7',
                200: '#fde68a',
                300: '#fcd34d',
                400: '#fbbf24',
                500: '#f59e0b',
                600: '#d97706',
                700: '#b45309',
                800: '#92400e',
                900: '#78350f',
              },
            },
            boxShadow: {
              'panel': '0 1px 2px rgb(0 0 0 / 0.05), 0 1px 3px rgb(0 0 0 / 0.1)',
            }
          }
        }
      }
    </script>
    <style>
      .scrollbar-thin::-webkit-scrollbar { width: 8px; }
      .scrollbar-thin::-webkit-scrollbar-track { background: transparent; }
      .scrollbar-thin::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 4px; }
      .scrollbar-thin::-webkit-scrollbar-thumb:hover { background: #9ca3af; }
      .field-input {
        width: 100%; padding: 9px 12px;
        background: #fff; border: 1px solid #d1d5db;
        border-radius: 8px; font-size: 14px; transition: all 0.15s;
      }
      .field-input:focus {
        outline: none; border-color: #f59e0b;
        box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.15);
      }
      .field-label {
        display: block; font-size: 12px; font-weight: 600;
        color: #374151; margin-bottom: 6px;
      }
      textarea.field-input { resize: vertical; min-height: 80px; line-height: 1.5; }
      .nav-item {
        display: flex; align-items: center; gap: 10px;
        padding: 8px 12px; border-radius: 8px;
        font-size: 13.5px; font-weight: 500;
        color: #4b5563; cursor: pointer;
        transition: all 0.15s;
      }
      .nav-item:hover { background: #f3f4f6; color: #111827; }
      .nav-item.active { background: #fef3c7; color: #92400e; font-weight: 600; }
      .nav-icon { width: 18px; height: 18px; flex-shrink: 0; }
      .btn {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 8px 16px; border-radius: 8px;
        font-size: 13px; font-weight: 600;
        cursor: pointer; transition: all 0.15s; border: 0;
        line-height: 1;
      }
      .btn-primary { background: #f59e0b; color: white; }
      .btn-primary:hover { background: #d97706; }
      .btn-secondary { background: white; color: #374151; border: 1px solid #d1d5db; }
      .btn-secondary:hover { background: #f9fafb; }
      .btn-danger { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
      .btn-danger:hover { background: #fecaca; }
      .btn-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
      .btn-success:hover { background: #a7f3d0; }
      .btn-info { background: #dbeafe; color: #1e3a8a; border: 1px solid #bfdbfe; }
      .btn-info:hover { background: #bfdbfe; }
      .card {
        background: white; border-radius: 12px;
        border: 1px solid #e5e7eb; padding: 20px;
        margin-bottom: 16px;
      }
      .card-title {
        font-size: 16px; font-weight: 700; color: #111827;
        margin-bottom: 16px; padding-bottom: 12px;
        border-bottom: 1px solid #f3f4f6;
      }
      table.editor-table {
        width: 100%; border-collapse: separate; border-spacing: 0;
        font-size: 13px;
      }
      table.editor-table th {
        background: #f9fafb; padding: 8px 12px;
        text-align: left; font-weight: 600;
        color: #6b7280; font-size: 11px;
        text-transform: uppercase; letter-spacing: 0.5px;
        border-bottom: 1px solid #e5e7eb;
      }
      table.editor-table td {
        padding: 4px 6px;
        border-bottom: 1px solid #f3f4f6;
      }
      table.editor-table td input, table.editor-table td select {
        width: 100%; padding: 6px 10px; font-size: 13px;
        border: 1px solid transparent; background: transparent;
        border-radius: 6px;
      }
      table.editor-table td input:focus, table.editor-table td select:focus {
        outline: none; background: white; border-color: #f59e0b;
        box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.1);
      }
      table.editor-table td input:hover, table.editor-table td select:hover {
        background: #fffbeb;
      }
      .toast {
        position: fixed; top: 20px; right: 20px; z-index: 1000;
        padding: 12px 18px; border-radius: 8px; color: white;
        font-weight: 600; font-size: 13px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        animation: slideIn 0.2s ease-out;
      }
      @keyframes slideIn { from { transform: translateX(20px); opacity: 0; } }
      .badge {
        display: inline-block; padding: 2px 8px;
        background: #fef3c7; color: #92400e;
        border-radius: 999px; font-size: 11px; font-weight: 600;
      }
      details > summary { cursor: pointer; }
      details[open] > summary .chevron { transform: rotate(90deg); }
      .chevron { transition: transform 0.15s; display: inline-block; }
      
      /* Dark Mode Overrides */
      .dark .field-input { background: #374151; border-color: #4b5563; color: #f3f4f6; }
      .dark .field-input:focus { background: #1f2937; border-color: #f59e0b; }
      .dark .field-label { color: #d1d5db; }
      .dark .nav-item { color: #9ca3af; }
      .dark .nav-item:hover { background: #374151; color: #f3f4f6; }
      .dark .nav-item.active { background: #78350f; color: #fef3c7; }
      .dark .btn-secondary { background: #1f2937; color: #d1d5db; border-color: #4b5563; }
      .dark .btn-secondary:hover { background: #374151; }
      .dark .btn-info { background: #1e3a8a; color: #bfdbfe; border-color: #1e40af; }
      .dark .btn-info:hover { background: #1e40af; }
      .dark .card { background: #18181b; border-color: #374151; }
      .dark .card-title { color: #f3f4f6; border-bottom-color: #374151; }
      .dark table.editor-table th { background: #111827; color: #9ca3af; border-bottom-color: #374151; }
      .dark table.editor-table td { border-bottom-color: #374151; }
      .dark table.editor-table td input, .dark table.editor-table td select { color: #f3f4f6; }
      .dark table.editor-table td input:focus, .dark table.editor-table td select:focus { background: #111827; }
      .dark table.editor-table td input:hover, .dark table.editor-table td select:hover { background: #374151; }
      .dark .bg-amber-50 { background-color: rgba(120, 53, 15, 0.3) !important; border-color: rgba(146, 64, 14, 0.5) !important; color: #fef3c7; }
      .dark .text-amber-900 { color: #fde68a !important; }
      .dark .text-amber-700 { color: #fcd34d !important; }
      .dark .bg-gray-50 { background-color: #000000ff !important; }
      .dark .text-gray-900 { color: #f3f4f6 !important; }
      .dark .text-gray-500 { color: #9ca3af !important; }
      .dark .border-gray-200 { border-color: #374151 !important; }
      .dark .border-gray-100 { border-color: #1f2937 !important; }
      .dark .bg-white { background-color: #000000ff !important; }
    </style>

    <div id="toast-container"></div>

    <div class="bg-gray-50 dark:bg-gray-900 -mx-4 md:-mx-8 -mt-4 md:-mt-8 min-h-screen text-gray-900 dark:text-gray-100" style="font-family: 'Inter', sans-serif;">
        <!-- Top Header -->
        <header class="bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
          <div class="px-4 md:px-8 py-4 flex flex-col xl:flex-row xl:items-center justify-between gap-4">
            <div>
              <div class="text-[11px] text-gray-500 dark:text-gray-400 mb-0.5">Dokumen / Kalender Pendidikan</div>
              <h1 class="text-xl font-bold text-gray-900 dark:text-gray-100">📅 Kalender Pendidikan</h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
              <button class="btn btn-info" onclick="uploadXlsx()" title="Upload spreadsheet untuk feed data">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                Upload Spreadsheet
              </button>
              <!-- Hidden file input for Excel upload -->
              <input type="file" id="upload-excel" accept=".xlsx, .xls, .csv" style="display:none" onchange="handleExcelUpload(event)">

              <button class="btn btn-success" onclick="downloadXlsx()" title="Download spreadsheet template untuk feed data">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Download Spreadsheet
              </button>
              <button class="btn btn-secondary" onclick="revertToSaved()" title="Kembalikan semua perubahan ke data yang terakhir disimpan di database">↺ Batal Ubah</button>
              <button class="btn btn-danger" onclick="resetConfig()">↺ Reset</button>
              <button class="btn btn-secondary" onclick="saveKalender()" wire:loading.attr="disabled">💾 Simpan</button>
              <button class="btn btn-primary" onclick="openPreview()" wire:loading.attr="disabled">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                Preview &amp; Print
              </button>
            </div>
          </div>
          <div class="px-8 pb-3 flex items-center gap-3 text-xs text-gray-500">
            <span class="badge">T.A. <span id="header-ay">{{ $tahunPelajaranOptions[$selectedTahunPelajaran] ?? 'Belum Dipilih' }}</span></span>
            <span>•</span>
            <span id="last-saved">Tersimpan</span>
          </div>
        </header>

        <!-- Livewire Data Injection via DOM dataset to survive morphdom -->
        <div id="livewire-data" class="hidden" 
             data-kategori="{{ json_encode($kategoriOptions) }}"
             data-program="{{ json_encode($programKerjaOptions) }}"
             data-school="{{ json_encode($schoolInfo) }}"
             data-conflicts="{{ json_encode($showConflicts) }}"
             data-enabled="{{ json_encode($kategoriEnabled) }}"
             data-selected-program="{{ json_encode($selectedProgramKerja) }}"
             data-tahun-options="{{ json_encode($tahunPelajaranOptions) }}"
             data-selected-tahun="{{ json_encode($selectedTahunPelajaran) }}"
             data-tahun-label="{{ json_encode($tahunPelajaranOptions[$selectedTahunPelajaran] ?? '') }}"
             data-event-config="{{ json_encode($eventConfig) }}"
             data-libur="{{ json_encode($liburOptions) }}"
             data-pondasi="{{ json_encode($pondasiOptions) }}">
        </div>

        <!-- Content -->
        <div class="px-4 md:px-8 py-6 grid gap-6" style="grid-template-columns: 240px 1fr;">
    
          <!-- Section navigation -->
          <aside class="card !p-3 h-fit" style="position: sticky; top: 20px;">
            <div class="text-[10px] font-bold text-gray-400 px-2 mb-2 tracking-wider">BAGIAN DOKUMEN</div>
            <div id="section-nav"></div>

            <div class="text-[10px] font-bold text-gray-400 px-2 mt-5 mb-2 tracking-wider">FEED DATA</div>
            <div class="px-2 text-[12px] text-gray-600 leading-relaxed">
              <p class="mb-2">📊 <b>Spreadsheet</b> = sumber data utama.</p>
              <ol class="list-decimal pl-4 space-y-1">
                <li>Klik <b>Download Spreadsheet</b> untuk dapat template berisi data sekarang.</li>
                <li>Edit di Excel / Google Sheets.</li>
                <li>Klik <b>Upload Spreadsheet</b> untuk feed data ke halaman ini.</li>
              </ol>
            </div>
          </aside>
    
          <!-- Active section content -->
          <section id="section-content"></section>
    
        </div>
    </div>

    <input type="file" id="xlsx-input" accept=".xlsx,.xls,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel" hidden>

    <script src="{{ asset('Kalender/data/panduan-data.js') }}?v={{ time() }}"></script>
    <script src="{{ asset('Kalender/data/render-preview.js') }}?v={{ time() }}"></script>
    <script src="{{ asset('Kalender/js/app.js') }}?v={{ time() }}"></script>

    <script>
        document.addEventListener('livewire:initialized', () => {
          
            // Removed kalender-saved listener since we use direct return now
            // Re-initialize app.js state when Livewire DOM updates
            Livewire.hook('commit', ({ component, commit, respond, succeed, fail }) => {
                succeed(({ snapshot, effect }) => {
                    setTimeout(() => {
                        if (typeof initApp === 'function') initApp();
                    }, 50);
                });
            });
        });

        async function saveKalender() {
            if (typeof CONFIG === 'undefined') return;
            try {
                const res = await @this.saveKalender({
                    schoolInfo: CONFIG.schoolInfo,
                    showConflicts: CONFIG.showConflicts,
                    kategoriEnabled: CONFIG.kategoriEnabled,
                    selectedProgramKerja: CONFIG.selectedProgramKerja || [],
                    eventConfig: CONFIG.eventConfig || {}
                });
                
                if (res) {
                    if (typeof showToast === 'function') {
                        showToast(res.message, res.success ? 'success' : 'error');
                    }
                    if (res.success && typeof markAsSaved === 'function') {
                        markAsSaved();
                    }
                }
            } catch (err) {
                console.error(err);
                if (typeof showToast === 'function') {
                    showToast('Gagal terhubung ke server.', 'error');
                }
            }
        }
        
        function changeTahunPelajaran(val) {
            @this.set('selectedTahunPelajaran', val);
        }

        async function revertToSaved() {
            if (!confirm('Kembalikan ke data terakhir yang disimpan di database? Semua perubahan yang belum di-simpan akan hilang.')) return;
            await @this.loadKalender();
            if (typeof markAsSaved === 'function') markAsSaved();
            if (typeof showToast === 'function') showToast('Dikembalikan ke data tersimpan', 'info');
        }

        document.addEventListener('livewire:navigated', () => {
            if (typeof initApp === 'function') initApp();
        });
    </script>
</x-filament-panels::page>
