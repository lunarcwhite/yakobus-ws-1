<x-filament-panels::page>
  <style>
    :root {
      --ps-bg: #f8fafc;
      --ps-card-bg: #ffffff;
      --ps-card-border: #e2e8f0;
      --ps-card-hover: #f1f5f9;
      --ps-text-main: #0f172a;
      --ps-text-muted: #64748b;
      --ps-text-subtle: #94a3b8;
      --ps-primary: #d97706;
      --ps-primary-light: #fef3c7;
      --ps-primary-border: #fde68a;
      --ps-primary-text: #92400e;
      --ps-accent: #2563eb;
      --ps-accent-light: #eff6ff;
      --ps-accent-border: #bfdbfe;
      --ps-code-bg: #f1f5f9;
      --ps-code-border: #cbd5e1;
      --ps-table-stripe: #f8fafc;
      --ps-table-border: #e2e8f0;
      --ps-callout-bg: #fffbeb;
      --ps-callout-border: #fcd34d;
      --ps-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.05);
      --ps-shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.08), 0 2px 4px -2px rgba(0, 0, 0, 0.04);
      --ps-radius: 10px;
    }

    .dark {
      --ps-bg: #09090b;
      --ps-card-bg: #18181b;
      --ps-card-border: #27272a;
      --ps-card-hover: #202023;
      --ps-text-main: #f4f4f5;
      --ps-text-muted: #a1a1aa;
      --ps-text-subtle: #71717a;
      --ps-primary: #f59e0b;
      --ps-primary-light: rgba(245, 158, 11, 0.15);
      --ps-primary-border: rgba(245, 158, 11, 0.3);
      --ps-primary-text: #fde68a;
      --ps-accent: #60a5fa;
      --ps-accent-light: rgba(37, 99, 235, 0.15);
      --ps-accent-border: rgba(37, 99, 235, 0.3);
      --ps-code-bg: #27272a;
      --ps-code-border: #3f3f46;
      --ps-table-stripe: #202023;
      --ps-table-border: #27272a;
      --ps-callout-bg: rgba(245, 158, 11, 0.08);
      --ps-callout-border: rgba(245, 158, 11, 0.25);
      --ps-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.3);
      --ps-shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.4);
    }

    .panduan-wrapper {
      font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
      color: var(--ps-text-main);
      display: flex;
      flex-direction: column;
      gap: 20px;
      margin-top: -10px;
    }

    /* Header Bar */
    .panduan-header {
      background: var(--ps-card-bg);
      border: 1px solid var(--ps-card-border);
      border-radius: var(--ps-radius);
      padding: 24px;
      box-shadow: var(--ps-shadow-sm);
    }

    .panduan-header-top {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 16px;
      margin-bottom: 20px;
    }

    .panduan-title-group h1 {
      font-size: 22px;
      font-weight: 800;
      color: var(--ps-text-main);
      margin: 0 0 6px 0;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .panduan-title-group p {
      font-size: 13.5px;
      color: var(--ps-text-muted);
      margin: 0;
      line-height: 1.5;
    }

    /* Search & Filter Bar */
    .panduan-filter-bar {
      display: flex;
      flex-direction: column;
      gap: 14px;
    }

    .panduan-search-box {
      position: relative;
      width: 100%;
    }

    .panduan-search-input {
      width: 100%;
      padding: 10px 16px 10px 42px;
      font-size: 14px;
      background: var(--ps-bg);
      border: 1px solid var(--ps-card-border);
      border-radius: 8px;
      color: var(--ps-text-main);
      transition: all 0.2s;
    }

    .panduan-search-input:focus {
      outline: none;
      border-color: var(--ps-primary);
      box-shadow: 0 0 0 3px var(--ps-primary-light);
      background: var(--ps-card-bg);
    }

    .panduan-search-icon {
      position: absolute;
      left: 14px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--ps-text-subtle);
      pointer-events: none;
    }

    .panduan-clear-search {
      position: absolute;
      right: 12px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      color: var(--ps-text-subtle);
      cursor: pointer;
      font-size: 13px;
      padding: 4px;
    }

    .panduan-pills-row {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      align-items: center;
    }

    .panduan-pill-label {
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: var(--ps-text-subtle);
      margin-right: 4px;
    }

    .panduan-pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 12px;
      border-radius: 20px;
      font-size: 12.5px;
      font-weight: 500;
      background: var(--ps-bg);
      border: 1px solid var(--ps-card-border);
      color: var(--ps-text-muted);
      cursor: pointer;
      transition: all 0.15s;
    }

    .panduan-pill:hover {
      background: var(--ps-card-hover);
      color: var(--ps-text-main);
      border-color: var(--ps-primary-border);
    }

    .panduan-pill.active {
      background: var(--ps-primary-light);
      border-color: var(--ps-primary-border);
      color: var(--ps-primary-text);
      font-weight: 600;
    }

    /* Main Grid Layout */
    .panduan-layout {
      display: grid;
      grid-template-columns: 340px 1fr;
      gap: 20px;
      align-items: start;
    }

    @media (max-width: 1024px) {
      .panduan-layout {
        grid-template-columns: 1fr;
      }
    }

    /* Left Sidebar */
    .panduan-sidebar {
      display: flex;
      flex-direction: column;
      gap: 10px;
      position: sticky;
      top: 20px;
      max-height: calc(100vh - 40px);
      overflow-y: auto;
      padding-right: 4px;
    }

    .panduan-sidebar::-webkit-scrollbar {
      width: 5px;
    }

    .panduan-sidebar::-webkit-scrollbar-thumb {
      background: var(--ps-card-border);
      border-radius: 4px;
    }

    .panduan-sidebar-meta {
      font-size: 12px;
      font-weight: 600;
      color: var(--ps-text-muted);
      padding: 0 4px 6px 4px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      border-bottom: 1px solid var(--ps-card-border);
    }

    .panduan-topic-item {
      background: var(--ps-card-bg);
      border: 1px solid var(--ps-card-border);
      border-radius: 8px;
      padding: 12px 14px;
      cursor: pointer;
      transition: all 0.15s;
      display: flex;
      flex-direction: column;
      gap: 6px;
      text-align: left;
      position: relative;
    }

    .panduan-topic-item:hover {
      background: var(--ps-card-hover);
      border-color: var(--ps-primary-border);
      transform: translateY(-1px);
      box-shadow: var(--ps-shadow-sm);
    }

    .panduan-topic-item.active {
      background: var(--ps-primary-light);
      border-color: var(--ps-primary);
      box-shadow: 0 0 0 1px var(--ps-primary);
    }

    .panduan-topic-item-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 8px;
    }

    .panduan-topic-badge {
      font-size: 10.5px;
      font-weight: 700;
      padding: 2px 7px;
      border-radius: 4px;
      background: var(--ps-bg);
      color: var(--ps-text-muted);
      border: 1px solid var(--ps-card-border);
      white-space: nowrap;
    }

    .panduan-topic-item.active .panduan-topic-badge {
      background: #ffffff;
      color: var(--ps-primary-text);
      border-color: var(--ps-primary-border);
    }

    .dark .panduan-topic-item.active .panduan-topic-badge {
      background: #27272a;
      color: #fde68a;
      border-color: rgba(245, 158, 11, 0.4);
    }

    .panduan-topic-title {
      font-size: 13.5px;
      font-weight: 600;
      color: var(--ps-text-main);
      line-height: 1.4;
      margin: 0;
    }

    .panduan-topic-item.active .panduan-topic-title {
      color: var(--ps-primary-text);
      font-weight: 700;
    }

    .panduan-topic-snippet {
      font-size: 11.5px;
      color: var(--ps-text-muted);
      line-height: 1.4;
      display: block;
      overflow-wrap: anywhere;
    }

    .panduan-topic-roles {
      display: flex;
      flex-wrap: wrap;
      gap: 4px;
      margin-top: 2px;
    }

    .panduan-role-tag {
      font-size: 10px;
      font-weight: 600;
      padding: 1px 5px;
      border-radius: 3px;
      background: var(--ps-bg);
      color: var(--ps-text-muted);
      border: 1px solid var(--ps-card-border);
    }

    /* Right Main Article */
    .panduan-article {
      background: var(--ps-card-bg);
      border: 1px solid var(--ps-card-border);
      border-radius: var(--ps-radius);
      padding: 32px;
      box-shadow: var(--ps-shadow-sm);
      min-width: 0;
    }

    .panduan-article-header {
      border-bottom: 1px solid var(--ps-card-border);
      padding-bottom: 24px;
      margin-bottom: 24px;
    }

    .panduan-article-meta {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      align-items: center;
      margin-bottom: 12px;
    }

    .panduan-article-title {
      font-size: 26px;
      font-weight: 800;
      color: var(--ps-text-main);
      margin: 0 0 10px 0;
      line-height: 1.3;
    }

    .panduan-article-summary {
      font-size: 15px;
      color: var(--ps-text-muted);
      line-height: 1.6;
      margin: 0 0 16px 0;
    }

    .panduan-article-stats {
      display: flex;
      flex-wrap: wrap;
      gap: 16px;
      font-size: 12.5px;
      color: var(--ps-text-muted);
    }

    .panduan-stat-item {
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }

    /* Quick Takeaways Box */
    .panduan-takeaways-box {
      background: var(--ps-callout-bg);
      border: 1px solid var(--ps-callout-border);
      border-left: 4px solid var(--ps-primary);
      border-radius: 8px;
      padding: 18px 20px;
      margin-bottom: 28px;
    }

    .panduan-takeaways-title {
      font-size: 14px;
      font-weight: 700;
      color: var(--ps-primary-text);
      margin: 0 0 10px 0;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .panduan-takeaways-list {
      margin: 0;
      padding-left: 20px;
      font-size: 13.5px;
      color: var(--ps-text-main);
      line-height: 1.6;
    }

    .panduan-takeaways-list li {
      margin-bottom: 4px;
    }

    /* Table of Contents (TOC) Box */
    .panduan-toc-box {
      background: var(--ps-bg);
      border: 1px solid var(--ps-card-border);
      border-radius: 8px;
      padding: 16px 20px;
      margin-bottom: 28px;
    }

    .panduan-toc-title {
      font-size: 12px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: var(--ps-text-subtle);
      margin: 0 0 10px 0;
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .panduan-toc-list {
      list-style: none;
      padding: 0;
      margin: 0;
      display: flex;
      flex-direction: column;
      gap: 6px;
    }

    .panduan-toc-link {
      font-size: 13px;
      color: var(--ps-accent);
      text-decoration: none;
      display: block;
      transition: all 0.15s;
    }

    .panduan-toc-link:hover {
      text-decoration: underline;
      color: var(--ps-primary);
    }

    .panduan-toc-link.level-3 {
      padding-left: 18px;
      font-size: 12.5px;
      color: var(--ps-text-muted);
    }

    /* Formatted Markdown Body */
    .panduan-markdown-body {
      font-size: 14.5px;
      line-height: 1.7;
      color: var(--ps-text-main);
    }

    .panduan-markdown-body h1,
    .panduan-markdown-body h2,
    .panduan-markdown-body h3,
    .panduan-markdown-body h4 {
      color: var(--ps-text-main);
      font-weight: 700;
      margin-top: 32px;
      margin-bottom: 14px;
      line-height: 1.35;
      scroll-margin-top: 80px;
    }

    .panduan-markdown-body h2 {
      font-size: 20px;
      border-bottom: 1px solid var(--ps-card-border);
      padding-bottom: 8px;
    }

    .panduan-markdown-body h3 {
      font-size: 17px;
    }

    .panduan-markdown-body h4 {
      font-size: 15px;
    }

    .panduan-anchor {
      color: var(--ps-text-subtle);
      text-decoration: none;
      opacity: 0;
      margin-left: 6px;
      font-size: 0.85em;
      transition: opacity 0.15s;
    }

    .panduan-heading:hover .panduan-anchor {
      opacity: 1;
    }

    .panduan-markdown-body p {
      margin-bottom: 16px;
    }

    .panduan-markdown-body ul,
    .panduan-markdown-body ol {
      margin-bottom: 16px;
      padding-left: 24px;
    }

    .panduan-markdown-body li {
      margin-bottom: 6px;
    }

    .panduan-markdown-body blockquote {
      margin: 16px 0;
      padding: 12px 18px;
      background: var(--ps-callout-bg);
      border-left: 4px solid var(--ps-callout-border);
      border-radius: 0 6px 6px 0;
      color: var(--ps-text-main);
      font-size: 13.5px;
    }

    .panduan-markdown-body blockquote p:last-child {
      margin-bottom: 0;
    }

    .panduan-markdown-body table {
      width: 100%;
      border-collapse: collapse;
      margin: 20px 0;
      font-size: 13.5px;
      overflow-x: auto;
      display: block;
    }

    .panduan-markdown-body th,
    .panduan-markdown-body td {
      padding: 10px 14px;
      border: 1px solid var(--ps-table-border);
      text-align: left;
    }

    .panduan-markdown-body th {
      background: var(--ps-bg);
      font-weight: 600;
      color: var(--ps-text-main);
    }

    .panduan-markdown-body tr:nth-child(even) td {
      background: var(--ps-table-stripe);
    }

    .panduan-markdown-body code {
      font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
      font-size: 12.5px;
      background: var(--ps-code-bg);
      border: 1px solid var(--ps-code-border);
      padding: 2px 6px;
      border-radius: 4px;
      color: var(--ps-primary-text);
    }

    .panduan-markdown-body pre {
      background: var(--ps-code-bg);
      border: 1px solid var(--ps-code-border);
      padding: 16px;
      border-radius: 8px;
      overflow-x: auto;
      margin: 18px 0;
    }

    .panduan-markdown-body pre code {
      background: transparent;
      border: none;
      padding: 0;
      color: inherit;
      font-size: 13px;
    }

    .panduan-markdown-body a {
      color: var(--ps-accent);
      text-decoration: underline;
      text-underline-offset: 2px;
      cursor: pointer;
    }

    .panduan-markdown-body a:hover {
      color: var(--ps-primary);
    }

    /* Mermaid Flowchart Diagrams */
    .mermaid-diagram-box {
      margin: 24px 0;
      padding: 20px;
      background: var(--ps-bg);
      border: 1px solid var(--ps-card-border);
      border-radius: 10px;
      display: flex;
      justify-content: center;
      align-items: center;
      overflow-x: auto;
    }

    /* Bottom Navigation */
    .panduan-footer-nav {
      margin-top: 40px;
      padding-top: 24px;
      border-top: 1px solid var(--ps-card-border);
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 16px;
      flex-wrap: wrap;
    }

    .panduan-nav-btn {
      display: inline-flex;
      flex-direction: column;
      gap: 4px;
      padding: 12px 18px;
      border-radius: 8px;
      background: var(--ps-bg);
      border: 1px solid var(--ps-card-border);
      color: var(--ps-text-main);
      text-decoration: none;
      cursor: pointer;
      transition: all 0.15s;
      min-width: 180px;
    }

    .panduan-nav-btn:hover {
      background: var(--ps-card-hover);
      border-color: var(--ps-primary-border);
      transform: translateY(-1px);
    }

    .panduan-nav-btn.next {
      text-align: right;
      margin-left: auto;
    }

    .panduan-nav-label {
      font-size: 11px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: var(--ps-text-subtle);
    }

    .panduan-nav-title {
      font-size: 13px;
      font-weight: 700;
      color: var(--ps-primary-text);
    }

    .panduan-topic-item { width: 100%; text-align: left; font: inherit; }
    .panduan-topic-item:focus-visible { outline: 2px solid var(--ps-primary); outline-offset: 3px; }
  </style>

  <div class="panduan-wrapper">
    <!-- Top Header Bar -->
    <header class="panduan-header">
      <div class="panduan-header-top">
        <div class="panduan-title-group">
          <h1>
            <span>📚</span>
            <span>Pusat Panduan &amp; Bantuan Sistem</span>
          </h1>
          <p>
            Temukan langkah kerja sesuai halaman dan peran Anda. Panduan halaman mencakup Perencanaan, pencairan, LPJ, Cash In, Defisit dan Honor; referensi alur lengkap tetap tersedia.
          </p>
        </div>
        <div>
          <button type="button" wire:click="resetFilters" class="panduan-pill" title="Reset pencarian dan filter">
            <span>↺</span>
            <span>Reset Filter</span>
          </button>
        </div>
      </div>

      <!-- Search & Filters -->
      <div class="panduan-filter-bar">
        <!-- Search Input -->
        <div class="panduan-search-box">
          <svg class="panduan-search-icon" width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
          <input
            type="text"
            wire:model.live.debounce.250ms="search"
            class="panduan-search-input"
            aria-label="Cari panduan" maxlength="250"
            placeholder="Cari tugas atau kendala, misalnya Submit, nomor cek, invoice..."
          />
          @if(!empty($search))
            <button type="button" wire:click="$set('search', '')" class="panduan-clear-search" title="Hapus teks pencarian">✕</button>
          @endif
        </div>

        <!-- Category Pills -->
        <div class="panduan-pills-row">
          <span class="panduan-pill-label">Kategori:</span>
          @foreach($this->categories as $cKey => $cData)
            <button
              type="button"
              wire:click="setCategory('{{ $cKey }}')"
              class="panduan-pill {{ $category === $cKey ? 'active' : '' }}"
            >
              {{ $cData['label'] }}
            </button>
          @endforeach
        </div>

        <!-- Role Filter Pills -->
        <div class="panduan-pills-row">
          <span class="panduan-pill-label">Peran Target:</span>
          @foreach(\App\Filament\Pages\Panduan\PanduanSistem::roleLabels() as $rKey => $rLabel)
            <button
              type="button"
              wire:click="setRole('{{ $rKey }}')"
              class="panduan-pill {{ $role === $rKey ? 'active' : '' }}"
            >
              {{ $rLabel }}
            </button>
          @endforeach
        </div>
      </div>
    </header>

    <!-- Main Two-Column Layout -->
    <div class="panduan-layout">
      <!-- Left Sidebar: Topic Selector -->
      <aside class="panduan-sidebar">
        <div class="panduan-sidebar-meta">
          <span>DAFTAR TOPIK</span>
          <span>{{ count($this->topics) }} Topik Tersedia</span>
        </div>

        @forelse($this->topics as $tKey => $topic)
          <button
            type="button"
            aria-pressed="{{ $activeTopicKey === $tKey ? 'true' : 'false' }}"
            wire:click="selectTopic('{{ $tKey }}')"
            class="panduan-topic-item {{ $activeTopicKey === $tKey ? 'active' : '' }}"
          >
            <span class="panduan-topic-item-header">
              <span class="panduan-topic-badge">{{ $topic['badge'] ?? 'Umum' }}</span>
              <span style="font-size: 11px; color: var(--ps-text-subtle);">
                @if($activeTopicKey === $tKey)
                  ▶ Sedang Dibaca
                @endif
              </span>
            </span>

            <span class="panduan-topic-title">{{ $topic['title'] }}</span>
            <span class="panduan-topic-snippet">{{ $topic['summary'] }}</span>

            <span class="panduan-topic-roles">
              @foreach($topic['roles'] as $rTag)
                <span class="panduan-role-tag">{{ $rTag }}</span>
              @endforeach
            </span>
          </button>
        @empty
          <div style="padding: 24px; text-align: center; color: var(--ps-text-muted); background: var(--ps-card-bg); border: 1px dashed var(--ps-card-border); border-radius: 8px;">
            <p style="font-weight: 600; margin-bottom: 6px;">Tidak ada topik yang cocok</p>
            <p style="font-size: 12px; margin-bottom: 12px;">Coba ubah kata kunci atau reset filter pencarian.</p>
            <button type="button" wire:click="resetFilters" class="panduan-pill">Reset Filter</button>
          </div>
        @endforelse
      </aside>

      <!-- Right Main: Article Viewer -->
      <main class="panduan-article" id="article-reader">
        @if($this->article)
          <!-- Article Header -->
          <div class="panduan-article-header">
            <div class="panduan-article-meta">
              <span class="panduan-topic-badge">{{ $this->article['badge'] ?? 'Panduan' }}</span>
              <span class="panduan-role-tag" style="background: var(--ps-accent-light); color: var(--ps-accent); border-color: var(--ps-accent-border);">
                {{ $this->categories[$this->article['category']]['label'] ?? $this->article['category'] }}
              </span>
              @foreach($this->article['roles'] as $rTag)
                <span class="panduan-role-tag">{{ $rTag }}</span>
              @endforeach
            </div>

            <h1 class="panduan-article-title">{{ $this->article['title'] }}</h1>
            <p class="panduan-article-summary">{{ $this->article['summary'] }}</p>

            <div class="panduan-article-stats">
              <span class="panduan-stat-item">
                <span>⏱️</span>
                <span>Waktu baca: {{ $this->article['reading_time'] }} ({{ number_format($this->article['word_count']) }} kata)</span>
              </span>
              <span class="panduan-stat-item">
                @if(($this->article['audience'] ?? null) === 'operasional')
                    Ditinjau {{ $this->article['verified_at'] }} · {{ $this->article['owner'] }}
                @else
                    Referensi alur dan implementasi sistem
                @endif
              </span>
            </div>
          </div>

          @include('filament.components.panduan.role-guidance', ['guidance' => $this->roleGuidance])

          <!-- Quick Takeaways Callout -->
          @if(!empty($this->article['quick_takeaways']))
            <div class="panduan-takeaways-box">
              <div class="panduan-takeaways-title">
                <span>💡</span>
                <span>Poin-Poin Kunci &amp; Aturan Utama</span>
              </div>
              <ul class="panduan-takeaways-list">
                @foreach($this->article['quick_takeaways'] as $point)
                  <li>{{ $point }}</li>
                @endforeach
              </ul>
            </div>
          @endif

          <!-- Table of Contents (TOC) -->
          @if(!empty($this->article['toc']) && count($this->article['toc']) > 1)
            <div class="panduan-toc-box">
              <div class="panduan-toc-title">
                <span>📑</span>
                <span>Daftar Isi Bagian Dokumen</span>
              </div>
              <ul class="panduan-toc-list">
                @foreach($this->article['toc'] as $item)
                  <li>
                    <a href="#{{ $item['slug'] }}" class="panduan-toc-link {{ $item['level'] === 3 ? 'level-3' : '' }}">
                      {{ $item['level'] === 3 ? '↳ ' : '• ' }}{{ $item['title'] }}
                    </a>
                  </li>
                @endforeach
              </ul>
            </div>
          @endif

          <!-- Formatted Markdown Article Body -->
          <div class="panduan-markdown-body" id="panduan-markdown-content">
            {!! $this->article['html'] !!}
          </div>

          <!-- Article Footer Navigation -->
          <div class="panduan-footer-nav">
            @if($this->article['prev'])
              <button
                type="button"
                wire:click="selectTopic('{{ $this->article['prev']['key'] }}')"
                class="panduan-nav-btn"
              >
                <span class="panduan-nav-label">← Topik Sebelumnya</span>
                <span class="panduan-nav-title">{{ $this->article['prev']['title'] }}</span>
              </button>
            @else
              <div></div>
            @endif

            @if($this->article['next'])
              <button
                type="button"
                wire:click="selectTopic('{{ $this->article['next']['key'] }}')"
                class="panduan-nav-btn next"
              >
                <span class="panduan-nav-label">Topik Selanjutnya →</span>
                <span class="panduan-nav-title">{{ $this->article['next']['title'] }}</span>
              </button>
            @endif
          </div>
        @else
          <div style="padding: 40px; text-align: center; color: var(--ps-text-muted);">
            <p>Silakan pilih topik di bilah navigasi kiri untuk membaca panduan.</p>
          </div>
        @endif
      </main>
    </div>
  </div>

  <!-- Mermaid.js ESM initialization for interactive flowcharts -->
  <script type="module">
    import mermaid from 'https://cdn.jsdelivr.net/npm/mermaid@10/dist/mermaid.esm.min.mjs';

    function initMermaidDiagrams() {
      try {
        const isDark = document.documentElement.classList.contains('dark') || document.body.classList.contains('dark');
        mermaid.initialize({
          startOnLoad: false,
          theme: isDark ? 'dark' : 'default',
          securityLevel: 'strict',
          fontFamily: 'Inter, system-ui, sans-serif'
        });

        const codeBlocks = document.querySelectorAll('#panduan-markdown-content pre code.language-mermaid');
        codeBlocks.forEach(async (codeEl, idx) => {
          const preEl = codeEl.closest('pre');
          if (!preEl || preEl.dataset.mermaidRendered) return;

          const rawCode = codeEl.textContent.trim();
          const container = document.createElement('div');
          container.className = 'mermaid-diagram-box';
          const diagramId = 'mermaid-chart-' + Date.now() + '-' + idx;

          try {
            const { svg } = await mermaid.render(diagramId, rawCode);
            container.innerHTML = svg;
            preEl.replaceWith(container);
          } catch (err) {
            console.warn('Mermaid rendering notice:', err);
            // Fallback: keep code block visible
          }
        });
      } catch (e) {
        console.warn('Mermaid init skipped:', e);
      }
    }

    document.addEventListener('DOMContentLoaded', initMermaidDiagrams);
    document.addEventListener('livewire:navigated', initMermaidDiagrams);
    window.addEventListener('topic-changed', () => {
      setTimeout(initMermaidDiagrams, 100);
      const reader = document.getElementById('article-reader');
      if (reader) {
        reader.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  </script>
</x-filament-panels::page>
