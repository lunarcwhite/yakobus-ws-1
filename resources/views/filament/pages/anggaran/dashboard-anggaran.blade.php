<x-filament-panels::page data-budget-dashboard x-data="budgetDashboardLoading()" x-bind:aria-busy="busy">
    @include('filament.widgets.anggaran.budget-loading-status')
    @include('filament.widgets.anggaran.budget-reconciliation', [
        'summary' => \App\Utils\Budget\BudgetReconciliation::summarize(\App\Utils\Budget\BudgetReconciliation::dashboardFilters($this->filters ?? [])),
        'scope' => 'Ringkasan mengikuti tahun, unit dan sumber/kategori yang dipilih. Status project: '.(($this->filters['only_approved_plh'] ?? true) ? 'Approved Executive Director' : 'semua status').'. Approved Planning mengikuti persetujuan proposal event, berbeda dari approval project. Pilih cakupan yang sama pada halaman Project, cetak dan Excel untuk membandingkan angka.',
        'strictPlanning' => (bool) ($this->filters['strict_planning'] ?? false),
    ])
    <div id="sticky-filter-wrapper" style="position: sticky; top: 4rem; z-index: 40; padding-bottom: 0.75rem; margin-top: -1rem; padding-top: 1rem; border-bottom: 1px solid var(--gray-200, #e5e7eb); margin-bottom: 1rem; transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1); max-width: 100%;">

        <!-- Floating trigger handle (only visible when scrolled & collapsed) -->
        <div id="filter-trigger" style="display: none; align-items: center; justify-content: center; width: 48px; height: 48px; background-color: var(--primary-600, #4f46e5); color: #ffffff; border-radius: 9999px; box-shadow: 0 10px 15px -3px rgba(79, 70, 229, 0.4); cursor: pointer; transition: all 0.2s ease;">
            <svg style="width: 1.25rem; height: 1.25rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
            </svg>
        </div>

        <!-- The actual filter form container -->
        <div id="filter-content">
            {{ $this->filtersForm }}

            @if($orgId = ($this->filters['organization_id'] ?? null))
            <div style="margin-top: 0.75rem; padding: 0.75rem 1rem; background-color: var(--gray-50, #f9fafb); border-radius: 0.75rem; border: 1px solid var(--gray-200, #e5e7eb); display: flex; align-items: center; justify-content: space-between; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); flex-wrap: wrap; gap: 0.5rem;">
                <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                    <span style="font-size: 0.875rem; font-weight: 500; color: var(--gray-500, #6b7280);">Status Plafon:</span>
                    {{ \App\Utils\Budget\PlafonBadgeHelper::make($orgId) }}
                </div>
            </div>
            @endif
        </div>
    </div>

    <style>
        /* Scrolled state */
        #sticky-filter-wrapper.scrolled {
            position: fixed !important;
            top: 4.5rem !important;
            right: 1.5rem !important;
            left: auto !important;
            width: 48px !important;
            height: 48px !important;
            padding: 0 !important;
            margin: 0 !important;
            border-radius: 9999px !important;
            border: none !important;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15), 0 8px 10px -6px rgba(0, 0, 0, 0.15) !important;
            background-color: transparent !important;
            overflow: hidden !important;
        }

        #sticky-filter-wrapper.scrolled #filter-trigger {
            display: flex !important;
        }

        #sticky-filter-wrapper.scrolled #filter-content {
            display: none !important;
        }

        /* Hover expansion when scrolled */
        #sticky-filter-wrapper.scrolled:hover {
            width: min(95vw, 780px) !important;
            height: auto !important;
            border-radius: 1rem !important;
            background-color: var(--gray-50, #ffffff) !important;
            border: 1px solid var(--gray-200, #e5e7eb) !important;
            padding: 1.25rem !important;
            overflow: visible !important;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15), 0 10px 10px -5px rgba(0, 0, 0, 0.04) !important;
        }

        /* Dark mode support when expanded */
        .dark #sticky-filter-wrapper.scrolled:hover {
            background-color: var(--gray-900, #18181b) !important;
            border-color: var(--gray-800, #27272a) !important;
        }

        #sticky-filter-wrapper.scrolled:hover #filter-trigger {
            display: none !important;
        }

        #sticky-filter-wrapper.scrolled:hover #filter-content {
            display: block !important;
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const wrapper = document.getElementById('sticky-filter-wrapper');

            function handleScroll() {
                if (window.scrollY > 120) {
                    wrapper.classList.add('scrolled');
                } else {
                    wrapper.classList.remove('scrolled');
                }
            }

            window.addEventListener('scroll', handleScroll);
            // Run initially in case of refresh at scrolled position
            handleScroll();
        });
    </script>
</x-filament-panels::page>
