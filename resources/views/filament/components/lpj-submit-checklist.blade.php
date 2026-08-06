@php
    $validation = $getRecord()->getLpjSubmitValidationDetails();
    $canSubmit = $validation['can_submit'];
    $reasons = $validation['reasons'];
    $isSubmitted = $getRecord()->lpj_submitted_at !== null && !$getRecord()->approvalLpj?->status_approved?->isRejected();
@endphp

@if(!$isSubmitted)
    <div class="mb-6 rounded-xl border p-4 sm:p-5 shadow-sm transition-all duration-200 {{ $canSubmit ? 'bg-emerald-50/90 border-emerald-300 dark:bg-emerald-950/30 dark:border-emerald-700/60' : 'bg-amber-50/90 border-amber-300 dark:bg-amber-950/30 dark:border-amber-700/60' }}">
        <div class="flex items-start gap-4">
            <div class="p-2 rounded-lg shrink-0 {{ $canSubmit ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/50 dark:text-amber-300' }}">
                @if($canSubmit)
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                @else
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                @endif
            </div>

            <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between gap-2 flex-wrap mb-1">
                    <h3 class="text-base font-semibold {{ $canSubmit ? 'text-emerald-900 dark:text-emerald-200' : 'text-amber-900 dark:text-amber-200' }}">
                        {{ $canSubmit ? '✅ Syarat Submit LPJ Terpenuhi' : '⚠️ Syarat Submit LPJ Belum Lengkap' }}
                    </h3>
                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full {{ $canSubmit ? 'bg-emerald-200/80 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-200' : 'bg-amber-200/80 text-amber-800 dark:bg-amber-900 dark:text-amber-200' }}">
                        {{ $canSubmit ? 'Siap Submit' : 'Perlu Tindakan' }}
                    </span>
                </div>

                <p class="text-sm {{ $canSubmit ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300' }} mb-3">
                    {{ $canSubmit 
                        ? 'Seluruh kegiatan linimasa dan output kunci pelaksanaan telah aktual selesai. Anda dapat menekan tombol "Submit LPJ Event" di bagian kanan atas.' 
                        : 'Sebelum dapat men-submit LPJ Event, mohon selesaikan dan pastikan poin-poin berikut telah aktual selesai:' }}
                </p>

                <div class="space-y-2.5">
                    @foreach($reasons as $reason)
                        <div class="flex items-start gap-3 p-2.5 rounded-lg border text-sm transition-all {{ $reason['status'] ? 'bg-white/70 border-emerald-200/70 text-gray-800 dark:bg-gray-900/40 dark:border-emerald-900/40 dark:text-gray-200' : 'bg-white/80 border-amber-200 text-gray-900 dark:bg-gray-900/60 dark:border-amber-800/60 dark:text-gray-100 shadow-2xs' }}">
                            <div class="mt-0.5 shrink-0">
                                @if($reason['status'])
                                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-900/60 dark:text-emerald-400">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </span>
                                @else
                                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-rose-100 text-rose-600 dark:bg-rose-900/60 dark:text-rose-400">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </span>
                                @endif
                            </div>

                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2 flex-wrap">
                                    <span class="font-medium text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                        {{ $reason['label'] }}
                                    </span>
                                    @if(!empty($reason['action_url']))
                                        <a href="{{ $reason['action_url'] }}" class="inline-flex items-center gap-1 text-xs font-semibold text-amber-700 hover:text-amber-900 dark:text-amber-400 dark:hover:text-amber-200 underline transition-colors">
                                            <span>{{ $reason['action_label'] ?? 'Buka Halaman' }}</span>
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                            </svg>
                                        </a>
                                    @endif
                                </div>
                                <p class="text-sm font-normal mt-0.5 leading-snug {{ $reason['status'] ? 'text-gray-600 dark:text-gray-300' : 'text-rose-900 dark:text-rose-200 font-medium' }}">
                                    {{ $reason['message'] }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endif
