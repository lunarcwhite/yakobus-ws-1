<div class="contextual-panduan-modal">
  <style>
    .contextual-panduan-modal {
      font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
      display: flex;
      flex-direction: column;
      gap: 16px;
      color: #1e293b;
    }

    .dark .contextual-panduan-modal {
      color: #f1f5f9;
    }

    .cpm-roles-row {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      align-items: center;
      margin-bottom: 4px;
    }

    .cpm-role-pill {
      font-size: 11px;
      font-weight: 700;
      padding: 3px 8px;
      border-radius: 999px;
      background: #eff6ff;
      color: #1d4ed8;
      border: 1px solid #bfdbfe;
    }

    .dark .cpm-role-pill {
      background: rgba(30, 58, 138, 0.4);
      color: #93c5fd;
      border-color: rgba(59, 130, 246, 0.4);
    }

    .cpm-takeaways-card {
      background: #fffbeb;
      border: 1px solid #fef3c7;
      border-left: 4px solid #f59e0b;
      border-radius: 8px;
      padding: 16px;
    }

    .dark .cpm-takeaways-card {
      background: rgba(120, 53, 15, 0.15);
      border-color: rgba(245, 158, 11, 0.3);
      border-left-color: #f59e0b;
    }

    .cpm-takeaways-heading {
      font-size: 13.5px;
      font-weight: 700;
      color: #92400e;
      margin: 0 0 10px 0;
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .dark .cpm-takeaways-heading {
      color: #fde68a;
    }

    .cpm-takeaways-list {
      margin: 0;
      padding-left: 20px;
      font-size: 13px;
      line-height: 1.6;
      color: #334155;
    }

    .dark .cpm-takeaways-list {
      color: #e2e8f0;
    }

    .cpm-takeaways-list li {
      margin-bottom: 6px;
    }

    .cpm-takeaways-list li:last-child {
      margin-bottom: 0;
    }

    .cpm-cta-card {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 8px;
      padding: 16px;
      display: flex;
      flex-direction: column;
      gap: 12px;
      align-items: flex-start;
    }

    .dark .cpm-cta-card {
      background: #18181b;
      border-color: #27272a;
    }

    .cpm-cta-text {
      font-size: 12.5px;
      color: #64748b;
      margin: 0;
      line-height: 1.5;
    }

    .dark .cpm-cta-text {
      color: #a1a1aa;
    }

    .cpm-cta-btn {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 14px;
      border-radius: 6px;
      background: #f59e0b;
      color: #ffffff !important;
      font-size: 13px;
      font-weight: 600;
      text-decoration: none !important;
      transition: all 0.15s;
    }

    .cpm-cta-btn:hover {
      background: #d97706;
      transform: translateY(-1px);
    }
  </style>

  @if($topic)
    <div class="cpm-roles-row">
      <span style="font-size: 11px; font-weight: 600; color: #64748b;">Peran Terkait:</span>
      @foreach($topic['roles'] as $role)
        <span class="cpm-role-pill">{{ $role }}</span>
      @endforeach
    </div>

    @if(!empty($topic['quick_takeaways']))
      <div class="cpm-takeaways-card">
        <div class="cpm-takeaways-heading">
          <span>💡</span>
          <span>Aturan Utama &amp; Tahapan Alur</span>
        </div>
        <ul class="cpm-takeaways-list">
          @foreach($topic['quick_takeaways'] as $point)
            <li>{{ $point }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <div class="cpm-cta-card">
      <p class="cpm-cta-text">
        Butuh informasi lengkap tentang alur approval, diagram state machine, atau integrasi antar modul?
      </p>
      <a
        href="{{ url('/admin/panduan-sistem?topic=' . $topicKey) }}"
        target="_blank"
        class="cpm-cta-btn"
      >
        <span>📖</span>
        <span>Buka Panduan Lengkap di Pusat Bantuan ↗</span>
      </a>
    </div>
  @else
    <p style="font-size: 13px; color: #64748b;">Informasi panduan untuk modul ini sedang disiapkan.</p>
  @endif
</div>
