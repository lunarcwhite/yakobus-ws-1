<x-filament-panels::page>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.2/tinymce.min.js"></script>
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
              50: '#fffbeb',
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
    .scrollbar-thin::-webkit-scrollbar {
      width: 8px;
    }

    .scrollbar-thin::-webkit-scrollbar-track {
      background: transparent;
    }

    .scrollbar-thin::-webkit-scrollbar-thumb {
      background: #d1d5db;
      border-radius: 4px;
    }

    .scrollbar-thin::-webkit-scrollbar-thumb:hover {
      background: #9ca3af;
    }

    .field-input {
      width: 100%;
      padding: 9px 12px;
      background: #fff;
      border: 1px solid #d1d5db;
      border-radius: 8px;
      font-size: 14px;
      transition: all 0.15s;
    }

    .field-input:focus {
      outline: none;
      border-color: #f59e0b;
      box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.15);
    }

    .field-label {
      display: block;
      font-size: 12px;
      font-weight: 600;
      color: #374151;
      margin-bottom: 6px;
    }

    textarea.field-input {
      resize: vertical;
      min-height: 80px;
      line-height: 1.5;
    }

    .nav-item {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 8px 12px;
      border-radius: 8px;
      font-size: 13.5px;
      font-weight: 500;
      color: #4b5563;
      cursor: pointer;
      transition: all 0.15s;
    }

    .nav-item:hover {
      background: #f3f4f6;
      color: #111827;
    }

    .nav-item.active {
      background: #050F54;
      color: white;
      font-weight: 600;
    }

    .nav-icon {
      width: 18px;
      height: 18px;
      flex-shrink: 0;
    }

    .btn {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 16px;
      border-radius: 8px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.15s;
      border: 0;
      line-height: 1;
    }

    .btn-primary {
      background: #050F54;
      color: white;
    }

    .btn-primary:hover {
      background: #0c1c8a;
    }

    .btn-secondary {
      background: white;
      color: #374151;
      border: 1px solid #d1d5db;
    }

    .btn-secondary:hover {
      background: #f9fafb;
    }

    .btn-danger {
      background: #fee2e2;
      color: #991b1b;
      border: 1px solid #fecaca;
    }

    .btn-danger:hover {
      background: #fecaca;
    }

    .btn-success {
      background: #d1fae5;
      color: #065f46;
      border: 1px solid #a7f3d0;
    }

    .btn-success:hover {
      background: #a7f3d0;
    }

    .card {
      background: white;
      border-radius: 12px;
      border: 1px solid #e5e7eb;
      padding: 20px;
      margin-bottom: 16px;
    }

    .card-title {
      font-size: 16px;
      font-weight: 700;
      color: #111827;
      margin-bottom: 16px;
      padding-bottom: 12px;
      border-bottom: 1px solid #f3f4f6;
    }

    table.editor-table {
      width: 100%;
      border-collapse: separate;
      border-spacing: 0;
      font-size: 13px;
    }

    table.editor-table th {
      background: #f9fafb;
      padding: 8px 12px;
      text-align: left;
      font-weight: 600;
      color: #6b7280;
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      border-bottom: 1px solid #e5e7eb;
    }

    table.editor-table td {
      padding: 4px 6px;
      border-bottom: 1px solid #f3f4f6;
    }

    table.editor-table td input,
    table.editor-table td select {
      width: 100%;
      padding: 6px 10px;
      font-size: 13px;
      border: 1px solid transparent;
      background: transparent;
      border-radius: 6px;
    }

    table.editor-table td input:focus,
    table.editor-table td select:focus {
      outline: none;
      background: white;
      border-color: #f59e0b;
      box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.1);
    }

    table.editor-table td input:hover,
    table.editor-table td select:hover {
      background: #fffbeb;
    }

    table.editor-table td input[type="checkbox"] {
      width: 16px !important;
      height: 16px !important;
      display: block !important;
      margin: 0 auto !important;
      padding: 0 !important;
      background: transparent !important;
    }

    .toast {
      position: fixed;
      top: 20px;
      right: 20px;
      z-index: 1000;
      padding: 12px 18px;
      border-radius: 8px;
      color: white;
      font-weight: 600;
      font-size: 13px;
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
      animation: slideIn 0.2s ease-out;
    }

    @keyframes slideIn {
      from {
        transform: translateX(20px);
        opacity: 0;
      }
    }

    .badge {
      display: inline-block;
      padding: 2px 8px;
      background: #fef3c7;
      color: #92400e;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 600;
    }

    .history-modal-backdrop {
      position: fixed;
      inset: 0;
      z-index: 9998;
      background: rgba(15, 23, 42, 0.55);
    }

    .history-modal-panel {
      position: fixed;
      top: 50%;
      left: 50%;
      z-index: 9999;
      width: min(620px, calc(100vw - 32px));
      max-height: 80vh;
      overflow: hidden;
      transform: translate(-50%, -50%);
      border-radius: 12px;
      background: white;
      color: #111827;
      box-shadow: 0 24px 64px rgba(15, 23, 42, 0.3);
    }

    .history-modal-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 18px 20px;
      border-bottom: 1px solid #e5e7eb;
    }

    .history-modal-header h3 { margin: 0; font-size: 17px; font-weight: 700; }
    .history-modal-header button { border: 0; background: transparent; cursor: pointer; font-size: 18px; }
    .history-modal-body { max-height: calc(80vh - 64px); overflow-y: auto; padding: 8px 20px 20px; }
    .history-item { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 12px 0; border-bottom: 1px solid #e5e7eb; }
    .history-item > div { min-width: 0; }
    .history-item strong, .history-item small { display: block; }
    .history-item strong { font-size: 13px; }
    .history-item small { margin-top: 3px; color: #6b7280; font-size: 11px; }
    .history-item-local { margin: 8px 0; padding: 12px; border: 1px solid #fde68a; border-radius: 8px; background: #fffbeb; }
    .history-empty { padding: 24px 0; color: #6b7280; text-align: center; }

    .dark .history-modal-panel { background: #18181b; color: #f3f4f6; }
    .dark .history-modal-header, .dark .history-item { border-color: #374151; }
    .dark .history-modal-header button { color: #f3f4f6; }
    .dark .history-item-local { border-color: #92400e; background: rgba(120, 53, 15, 0.25); }

    details>summary {
      cursor: pointer;
    }

    details[open]>summary .chevron {
      transform: rotate(90deg);
    }

    .chevron {
      transition: transform 0.15s;
      display: inline-block;
    }

    /* Dark Mode Overrides */
    .dark .field-input {
      background: #374151;
      border-color: #4b5563;
      color: #f3f4f6;
    }

    .dark .field-input:focus {
      background: #1f2937;
      border-color: #050F54;
    }

    .dark .field-label {
      color: #d1d5db;
    }

    .dark .nav-item {
      color: #9ca3af;
    }

    .dark .nav-item:hover {
      background: #374151;
      color: #f3f4f6;
    }

    .dark .nav-item.active {
      background: #050F54;
      color: white;
      box-shadow: none;
    }

    .dark .btn-secondary {
      background: #1f2937;
      color: #d1d5db;
      border-color: #4b5563;
    }

    .dark .btn-secondary:hover {
      background: #374151;
    }

    .dark .card {
      background: #18181b;
      border-color: #374151;
    }

    .dark .card-title {
      color: #f3f4f6;
      border-bottom-color: #374151;
    }

    .dark table.editor-table th {
      background: #111827;
      color: #9ca3af;
      border-bottom-color: #374151;
    }

    .dark table.editor-table td {
      border-bottom-color: #374151;
    }

    .dark table.editor-table td input,
    .dark table.editor-table td select {
      color: #f3f4f6;
    }

    .dark table.editor-table td input:focus,
    .dark table.editor-table td select:focus {
      background: #111827;
    }

    .dark table.editor-table td input:hover,
    .dark table.editor-table td select:hover {
      background: #374151;
    }

    .dark .bg-amber-50 {
      background-color: rgba(120, 53, 15, 0.3) !important;
      border-color: rgba(146, 64, 14, 0.5) !important;
      color: #fef3c7;
    }

    .dark .text-amber-900 {
      color: #fde68a !important;
    }

    .dark .text-amber-700 {
      color: #fcd34d !important;
    }

    .dark .bg-gray-50 {
      background-color: #000000ff !important;
    }

    .dark .text-gray-900 {
      color: #f3f4f6 !important;
    }

    .dark .text-gray-500 {
      color: #9ca3af !important;
    }

    .dark .border-gray-200 {
      border-color: #374151 !important;
    }

    .dark .border-gray-100 {
      border-color: #1f2937 !important;
    }

    .dark .bg-white {
      background-color: #000000ff !important;
    }
    /* CKEditor Custom Styling */
    .ck-editor__editable_inline {
      min-height: 150px;
      color: #111827 !important;
    }
    .dark .ck-editor__editable_inline {
      background-color: #1f2937 !important;
      color: #f3f4f6 !important;
    }
    .dark .ck-toolbar {
      background-color: #374151 !important;
      border-color: #4b5563 !important;
    }
    .dark .ck-button {
      color: #f3f4f6 !important;
    }
    .dark .ck-button:hover {
      background-color: #4b5563 !important;
    }
    .dark .ck-button.ck-on {
      background-color: #050F54 !important;
      color: white !important;
    }
    .ck.ck-editor {
      color: #111827 !important;
    }
    /* Restoring lists inside CKEditor (Tailwind override) */
    .ck-content ol, .ck-content ul {
      padding-left: 2.5rem !important;
      margin-top: 1em !important;
      margin-bottom: 1em !important;
    }
    .ck-content ul {
      list-style-type: disc !important;
    }
    .ck-content ol {
      list-style-type: decimal !important;
    }
    /* Fix image overflow */
    .ck-content img, .prose img, .rich-text-editor img {
      max-width: 100% !important;
      height: auto !important;
    }
    /* Fix CKEditor table borders */
    .ck-content table {
      border-collapse: collapse !important;
      width: 100% !important;
      margin: 1em 0 !important;
    }
    .ck-content table td, .ck-content table th {
      border: 1px solid #bfbfbf !important;
      padding: 8px 12px !important;
    }
  </style>

  <div id="toast-container"></div>

  <div class="bg-gray-50 dark:bg-gray-900 -mx-4 md:-mx-8 -mt-4 md:-mt-8 min-h-screen text-gray-900 dark:text-gray-100"
    style="font-family: 'Inter', sans-serif; ">
    <!-- Top Header -->
    <header class="bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
      <div class="px-4 md:px-8 py-4 flex flex-col xl:flex-row xl:items-center justify-between gap-4">
        <div>
          <div class="text-[11px] text-gray-500 dark:text-gray-400 mb-0.5">Dokumen / Panduan Orang Tua</div>
          <h1 class="text-xl font-bold text-gray-900 dark:text-gray-100">📘 Panduan Orang Tua</h1>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <button type="button" class="btn btn-secondary" onclick="importJson()">
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
            </svg>
            Import
          </button>
          <button type="button" class="btn btn-secondary" onclick="exportJson()">
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
            Export
          </button>
          <button type="button" class="btn btn-danger" onclick="resetConfig()">↺ Reset</button>
          <button type="button" class="btn btn-success" onclick="saveDraft()">💾 Simpan</button>
          <button type="button" class="btn btn-secondary" onclick="openHistory()">🕐 Riwayat</button>
          <button type="button" class="btn btn-secondary" onclick="openPreview()">
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path
                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            Cetak PDF
          </button>
          <button type="button" class="btn btn-secondary" onclick="downloadWord()">
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            Download Word
          </button>
          <button type="button" class="btn btn-primary" onclick="openPreview()">
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
              <path
                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
            </svg>
            Preview &amp; Print
          </button>
        </div>
      </div>
      <div class="px-8 pb-3 flex flex-wrap items-center gap-3 text-xs text-gray-500">
        <span class="badge" wire:ignore>T.A. <span id="header-ay">2024/2025</span></span>
        <span>•</span>
        <label class="font-bold text-gray-700 dark:text-gray-300">Unit Sekolah:</label>
        <select id="unit-select" wire:ignore onchange="changeUnit(this.value)" class="bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded px-2 py-0.5 text-xs text-gray-900 dark:text-gray-100 font-bold focus:ring-1 focus:ring-blue-500 focus:outline-none">
          <option value="SMA">SMA</option>
          <option value="SMP">SMP</option>
          <option value="SD">SD</option>
          <option value="TK">TK</option>
        </select>
        <span>•</span>
        <label class="font-bold text-gray-700 dark:text-gray-300">Versi Draf (DB):</label>
        <select id="draft-select" wire:ignore onchange="changeDraft(this.value)" class="bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded px-2 py-0.5 text-xs text-gray-900 dark:text-gray-100 font-bold focus:ring-1 focus:ring-blue-500 focus:outline-none">
          <!-- Populated dynamically via JS -->
        </select>
        <button type="button" class="btn btn-secondary !py-0.5 !px-2 text-[10px]" onclick="createNewVersion()" title="Buat Versi Draf Baru">+ Baru</button>
        <button type="button" class="btn btn-danger !py-0.5 !px-2 text-[10px]" onclick="deleteCurrentVersion()" title="Hapus Versi Draf Ini">Hapus</button>
        <span>•</span>
        <span id="last-saved">Belum disimpan</span>
        <span>•</span>
        <span id="save-status" class="text-gray-500">Memuat status...</span>
        <span>•</span>
        <span class="text-blue-600">✔ Terhubung Database CRUD</span>
      </div>
    </header>

    <!-- Content -->
    <div class="px-4 md:px-8 py-6 grid gap-6" style="grid-template-columns: 240px 1fr;">

      <!-- Section navigation -->
      <aside class="card !p-3 h-fit" style="position: sticky; top: 20px;">
        <div class="text-[10px] font-bold text-gray-400 px-2 mb-2 tracking-wider">BAGIAN DOKUMEN</div>
        <div id="section-nav" wire:ignore></div>
        <div class="mt-4 pt-3 border-t border-gray-200 dark:border-gray-700 flex justify-center">
          <button type="button" onclick="addDynamicSectionPrompt()" class="btn btn-secondary !py-1.5 !px-3 text-xs w-full justify-center">
            ➕ Tambah Menu/Sub-Menu
          </button>
        </div>
      </aside>

      <!-- Active section content -->
      <section id="section-content" wire:ignore></section>

    </div>
  </div>

  <input type="file" id="json-input" accept="application/json" hidden>
  <div id="calendar-db-data" class="hidden" data-json="{{ json_encode($calendarData) }}"></div>
  <div id="initial-db-data" class="hidden"
    data-selected-draft-id="{{ $selectedDraftId }}"
    data-drafts-list="{{ json_encode($draftsList) }}"
    data-initial-config="{{ json_encode($initialConfig) }}"
    data-saved-at="{{ $savedAt }}"
  ></div>

  <script>
    window.dbActions = {
      changeUnit: async function(unitCode) {
        return await @this.changeUnitAction(unitCode);
      },
      loadDraft: async function(draftId) {
        return await @this.loadDraft(draftId);
      },
      saveDraft: async function(draftId, config) {
        return await @this.saveDraftAction(draftId, config);
      },
      createNewVersion: async function(unitCode, name, config) {
        return await @this.createNewVersionAction(unitCode, name, config);
      },
      deleteVersion: async function(unitCode, draftId) {
        return await @this.deleteVersionAction(unitCode, draftId);
      },
      getSnapshots: async function(draftId) {
        return await @this.getSnapshotsAction(draftId);
      },
      restoreSnapshot: async function(draftId, snapshotId) {
        return await @this.restoreSnapshotAction(draftId, snapshotId);
      },
      generateWordDocx: async function(draftId) {
        return await @this.generateWordDocx(draftId);
      },
      parseExcel: async function(base64Data) {
        return await @this.parseExcelAction(base64Data);
      }
    };

    async function downloadWord() {
      if (!selectedDraftId) {
        showToast('Draf tidak ditemukan atau belum disimpan.', 'error');
        return;
      }
      showToast('⏳ Memproses dokumen Word...', 'info');
      try {
        const res = await window.dbActions.generateWordDocx(selectedDraftId);
        if (res && res.success) {
          showToast('📥 Mengunduh dokumen Word...');
          window.location.href = res.url;
        } else {
          showToast('❌ Gagal: ' + (res.message || 'Gagal membuat file'), 'error');
        }
      } catch (e) {
        showToast('❌ Gagal mengunduh dokumen Word', 'error');
        console.error(e);
      }
    }
  </script>

  <!-- JS Files -->
  <script src="https://cdn.jsdelivr.net/npm/html-to-image@1.11.11/dist/html-to-image.min.js"></script>
  <script src="{{ asset('Panduan/data/panduan-orangtua-data.js') }}?v={{ time() }}"></script>
  <script src="{{ asset('Panduan/data/render-preview-orangtua.js') }}?v={{ time() }}"></script>
  <script src="{{ asset('Panduan/js/app-orangtua.js') }}?v={{ time() }}"></script>
</x-filament-panels::page>
