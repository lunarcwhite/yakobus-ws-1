<?php

namespace App\Filament\Filters;

use App\Enums\StatusApprovalProposal;
use App\Enums\StatusPerencanaan;
use App\Models\ApprovalProposal;
use App\Models\ProgramKerja;
use App\Models\QuartalDate;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

class QuartalSelectFilter extends SelectFilter
{
    protected ?string $targetRelationship = null;
    protected string $targetDateColumn = 'tanggal_mulai';
    protected bool $includeUnfinishedPrevious = true;
    protected bool $includeUnsetQuartal = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Filter Quartal');
        $this->indicator('Quartal');
        $this->options(fn () => QuartalDate::getFilterOptions());
        $this->default(fn () => QuartalDate::getAutoSelectId());

        $this->query(function (Builder $query, array $data): Builder {
            if (empty($data['value'])) {
                return $query;
            }

            $quartal = QuartalDate::find($data['value']);
            if (!$quartal) {
                return $query;
            }

            return $this->applyQuartalFilter($query, $quartal);
        });
    }

    public static function make(?string $name = 'quartal_filter'): static
    {
        return parent::make($name);
    }

    /**
     * Tentukan relasi Eloquent ke model yang menyimpan kolom tanggal.
     * Contoh: 'tanggalFrekuensiPelaksanaanProject', 'tanggalPelaksanaanKegiatan', dll.
     */
    public function forRelationship(?string $relationship, string $dateColumn = 'tanggal_mulai'): static
    {
        $this->targetRelationship = $relationship;
        $this->targetDateColumn = $dateColumn;

        return $this;
    }

    /**
     * Tentukan nama kolom tanggal jika bukan 'tanggal_mulai'.
     */
    public function targetDateColumn(string $dateColumn): static
    {
        $this->targetDateColumn = $dateColumn;

        return $this;
    }

    /**
     * Matikan auto-select default (menampilkan seluruh kuartal tanpa filter awal).
     */
    public function withoutDefault(): static
    {
        $this->default(null);

        return $this;
    }

    /**
     * Tentukan apakah event kuartal sebelumnya yang perencanaannya belum selesai diikutsertakan.
     */
    public function includeUnfinishedPrevious(bool $include = true): static
    {
        $this->includeUnfinishedPrevious = $include;

        return $this;
    }

    /**
     * Tentukan apakah event yang status kuartalnya belum diatur diikutsertakan.
     */
    public function includeUnsetQuartal(bool $include = true): static
    {
        $this->includeUnsetQuartal = $include;

        return $this;
    }

    /**
     * Mode strict: hanya memfilter persis dalam rentang tanggal kuartal terpilih tanpa carryover.
     */
    public function strict(bool $strict = true): static
    {
        $this->includeUnfinishedPrevious = !$strict;
        $this->includeUnsetQuartal = !$strict;

        return $this;
    }

    /**
     * Terapkan logika query filter kuartal multi-model.
     */
    protected function applyQuartalFilter(Builder $query, QuartalDate $quartal): Builder
    {
        $model = $query->getModel();
        $relationship = $this->targetRelationship;
        $dateColumn = $this->targetDateColumn;
        $allQuartals = QuartalDate::all();

        // Mode strict murni (hanya rentang kuartal terpilih)
        if (!$this->includeUnfinishedPrevious && !$this->includeUnsetQuartal) {
            if ($relationship) {
                return $query->whereHas($relationship, function (Builder $q) use ($quartal, $dateColumn) {
                    $q->whereBetween($dateColumn, [
                        $quartal->tanggal_mulai,
                        $quartal->tanggal_selesai,
                    ]);
                });
            }

            return $query->whereBetween($dateColumn, [
                $quartal->tanggal_mulai,
                $quartal->tanggal_selesai,
            ]);
        }

        // Case 1: Model ProgramKerja (contoh: PerencanaanProgramKerja)
        if ($model instanceof ProgramKerja) {
            return $query->where(function (Builder $q) use ($quartal, $allQuartals) {
                // 1. Memiliki event dalam kuartal terpilih
                $q->whereHas('tanggalPelaksanaanKegiatan', function (Builder $kq) use ($quartal) {
                    $kq->where(function (Builder $sub) use ($quartal) {
                        $sub->whereHas('tanggalFrekuensiPelaksanaanProject', function (Builder $fq) use ($quartal) {
                            $fq->whereBetween('tanggal_mulai', [$quartal->tanggal_mulai, $quartal->tanggal_selesai]);
                        })->orWhereBetween('tanggal_mulai_kegiatan', [$quartal->tanggal_mulai, $quartal->tanggal_selesai]);
                    });
                });

                // 2. Kuartal sebelumnya yang perencanaannya belum selesai
                if ($this->includeUnfinishedPrevious) {
                    $q->orWhereHas('tanggalPelaksanaanKegiatan', function (Builder $kq) use ($quartal) {
                        $kq->where(function (Builder $dq) use ($quartal) {
                            $dq->whereHas('tanggalFrekuensiPelaksanaanProject', function (Builder $fq) use ($quartal) {
                                $fq->where('tanggal_mulai', '<', $quartal->tanggal_mulai);
                            })->orWhere('tanggal_mulai_kegiatan', '<', $quartal->tanggal_mulai);
                        })->where(function (Builder $uq) {
                            $this->applyUnfinishedPlanningCondition($uq);
                        });
                    });
                }

                // 3. Status kuartal belum diatur (belum ada event atau event belum ada kuartal)
                if ($this->includeUnsetQuartal) {
                    $q->orWhereDoesntHave('tanggalPelaksanaanKegiatan')
                      ->orWhereHas('tanggalPelaksanaanKegiatan', function (Builder $kq) use ($allQuartals) {
                          $this->applyUnsetQuartalCondition($kq, $allQuartals);
                      });
                }
            });
        }

        // Case 2: Model TanggalPelaksanaanKegiatan (contoh: TanggalPelaksanaanKegiatansTable)
        if ($model instanceof TanggalPelaksanaanKegiatan) {
            return $query->where(function (Builder $q) use ($quartal, $relationship, $dateColumn, $allQuartals) {
                // 1. Dalam kuartal terpilih
                $q->where(function (Builder $curr) use ($quartal, $relationship, $dateColumn) {
                    if ($relationship) {
                        $curr->whereHas($relationship, function (Builder $fq) use ($quartal, $dateColumn) {
                            $fq->whereBetween($dateColumn, [$quartal->tanggal_mulai, $quartal->tanggal_selesai]);
                        });
                    }
                    $curr->orWhereBetween('tanggal_mulai_kegiatan', [$quartal->tanggal_mulai, $quartal->tanggal_selesai]);
                });

                // 2. Kuartal sebelumnya dengan perencanaan belum selesai
                if ($this->includeUnfinishedPrevious) {
                    $q->orWhere(function (Builder $prev) use ($quartal, $relationship, $dateColumn) {
                        $prev->where(function (Builder $dq) use ($quartal, $relationship, $dateColumn) {
                            if ($relationship) {
                                $dq->whereHas($relationship, function (Builder $fq) use ($quartal, $dateColumn) {
                                    $fq->where($dateColumn, '<', $quartal->tanggal_mulai);
                                });
                            }
                            $dq->orWhere('tanggal_mulai_kegiatan', '<', $quartal->tanggal_mulai);
                        })->where(function (Builder $uq) {
                            $this->applyUnfinishedPlanningCondition($uq);
                        });
                    });
                }

                // 3. Status kuartal belum diatur
                if ($this->includeUnsetQuartal) {
                    $q->orWhere(function (Builder $unset) use ($allQuartals) {
                        $this->applyUnsetQuartalCondition($unset, $allQuartals);
                    });
                }
            });
        }

        // Case 3: Model TanggalFrekuensiPelaksanaanProject (contoh: TanggalFrekuensiPelaksanaanProjectsTable)
        if ($model instanceof TanggalFrekuensiPelaksanaanProject) {
            return $query->where(function (Builder $q) use ($quartal, $dateColumn, $allQuartals) {
                // 1. Dalam kuartal terpilih
                $q->whereBetween($dateColumn, [$quartal->tanggal_mulai, $quartal->tanggal_selesai]);

                // 2. Kuartal sebelumnya dengan perencanaan belum selesai
                if ($this->includeUnfinishedPrevious) {
                    $q->orWhere(function (Builder $prev) use ($quartal, $dateColumn) {
                        $prev->where($dateColumn, '<', $quartal->tanggal_mulai)
                            ->where(function (Builder $uq) {
                                $uq->whereNull('status_perencanaan')
                                   ->orWhere('status_perencanaan', '!=', StatusPerencanaan::APPROVED->value)
                                   ->orWhereHas('tanggalPelaksanaanKegiatan', function (Builder $kq) {
                                       $this->applyUnfinishedPlanningCondition($kq);
                                   });
                            });
                    });
                }

                // 3. Kuartal belum diatur (tanggal_mulai null atau tidak masuk kuartal manapun)
                if ($this->includeUnsetQuartal) {
                    $q->orWhere(function (Builder $unset) use ($dateColumn, $allQuartals) {
                        $unset->whereNull($dateColumn);
                        if ($allQuartals->isNotEmpty()) {
                            $unset->orWhere(function (Builder $outQ) use ($dateColumn, $allQuartals) {
                                foreach ($allQuartals as $qd) {
                                    $outQ->whereNotBetween($dateColumn, [$qd->tanggal_mulai, $qd->tanggal_selesai]);
                                }
                            });
                        } else {
                            $unset->orWhereNotNull($dateColumn);
                        }
                    });
                }
            });
        }

        // Case 4: Model ApprovalProposal (contoh: ApprovalProposalsTable, ApprovalEvent)
        if ($model instanceof ApprovalProposal) {
            return $query->where(function (Builder $q) use ($quartal, $relationship, $dateColumn, $allQuartals) {
                // 1. Dalam kuartal terpilih
                $q->whereHas('tanggalPelaksanaanKegiatan', function (Builder $kq) use ($quartal, $dateColumn) {
                    $kq->whereBetween($dateColumn, [$quartal->tanggal_mulai, $quartal->tanggal_selesai]);
                });

                // 2. Kuartal sebelumnya yang belum disetujui
                if ($this->includeUnfinishedPrevious) {
                    $q->orWhere(function (Builder $prev) use ($quartal, $dateColumn) {
                        $prev->whereHas('tanggalPelaksanaanKegiatan', function (Builder $kq) use ($quartal, $dateColumn) {
                            $kq->where($dateColumn, '<', $quartal->tanggal_mulai);
                        })->where(function (Builder $uq) {
                            $uq->whereNotIn('status_approved', StatusApprovalProposal::readyForPersiapan())
                               ->orWhereNull('status_approved');
                        });
                    });
                }

                // 3. Kuartal belum diatur
                if ($this->includeUnsetQuartal) {
                    $q->orWhere(function (Builder $unset) use ($allQuartals, $dateColumn) {
                        $unset->whereDoesntHave('tanggalPelaksanaanKegiatan')
                              ->orWhereHas('tanggalPelaksanaanKegiatan', function (Builder $kq) use ($allQuartals, $dateColumn) {
                                  $kq->whereNull($dateColumn);
                                  if ($allQuartals->isNotEmpty()) {
                                      $kq->orWhere(function (Builder $outQ) use ($dateColumn, $allQuartals) {
                                          foreach ($allQuartals as $qd) {
                                              $outQ->whereNotBetween($dateColumn, [$qd->tanggal_mulai, $qd->tanggal_selesai]);
                                          }
                                      });
                                  } else {
                                      $kq->orWhereNotNull($dateColumn);
                                  }
                              });
                    });
                }
            });
        }

        // Case 5: Generic fallback untuk model lainnya
        return $query->where(function (Builder $q) use ($quartal, $relationship, $dateColumn) {
            if ($relationship) {
                $q->whereHas($relationship, function (Builder $relQ) use ($quartal, $dateColumn) {
                    $relQ->whereBetween($dateColumn, [$quartal->tanggal_mulai, $quartal->tanggal_selesai]);
                });
            } else {
                $q->whereBetween($dateColumn, [$quartal->tanggal_mulai, $quartal->tanggal_selesai]);
            }
        });
    }

    /**
     * Syarat perencanaan belum selesai pada TanggalPelaksanaanKegiatan.
     */
    protected function applyUnfinishedPlanningCondition(Builder $query): void
    {
        $query->where(function (Builder $uq) {
            // Belum ada linimasa
            $uq->whereDoesntHave('linimasaProgramKerja')
               // Atau ada kegiatan linimasa fase Planning yang belum aktual_selesai
               ->orWhereHas('linimasaProgramKerja', function (Builder $lq) {
                   $lq->where('input_phase', 'Planning')
                      ->whereNull('aktual_selesai');
               })
               // Atau proposal belum berstatus disetujui (readyForPersiapan)
               ->orWhereDoesntHave('approvalProposal', function (Builder $aq) {
                   $aq->whereIn('status_approved', StatusApprovalProposal::readyForPersiapan());
               });
        });
    }

    /**
     * Syarat kuartal belum diatur pada TanggalPelaksanaanKegiatan.
     */
    protected function applyUnsetQuartalCondition(Builder $query, $allQuartals): void
    {
        $query->where(function (Builder $uq) use ($allQuartals) {
            $uq->whereNull('tanggal_mulai_kegiatan');

            if ($allQuartals->isNotEmpty()) {
                $uq->orWhere(function (Builder $outQ) use ($allQuartals) {
                    foreach ($allQuartals as $qd) {
                        $outQ->whereNotBetween('tanggal_mulai_kegiatan', [$qd->tanggal_mulai, $qd->tanggal_selesai]);
                    }
                });
            }
        });
    }
}
