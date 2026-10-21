<?php

namespace App\Models\Scopes;

use App\Models\TahunPelajaran;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class ActiveTahunPelajaranScope implements Scope
{
    /** Path relasi menuju ProgramKerja / model ber-tahun_pelajaran. */
    protected ?string $relationPath;

    /** Kolom tahun pelajaran pada model itu sendiri (jika kolom langsung). */
    protected ?string $column;

    /** Custom filter callback (jika ada logika khusus seperti multi-FK). */
    protected ?Closure $customCallback;

    public function __construct(?string $relationPath = null, ?string $column = null, ?Closure $customCallback = null)
    {
        $this->relationPath = $relationPath;
        $this->column = $column;
        $this->customCallback = $customCallback;
    }

    public function apply(Builder $builder, Model $model): void
    {
        $currentId = TahunPelajaran::currentId();
        if (! $currentId) {
            return;
        }

        if ($this->customCallback) {
            ($this->customCallback)($builder, $currentId, $model);

            return;
        }

        if ($this->column) {
            if (app(\App\Utils\Database\ReadQueryContext::class)->hasColumn($model->getTable(), $this->column, $model->getConnection())) {
                $builder->where($model->getTable().'.'.$this->column, $currentId);
            }

            return;
        }

        if ($this->relationPath) {
            $builder->whereHas($this->relationPath, function (Builder $q) use ($currentId) {
                $relatedModel = $q->getModel();
                $table = $relatedModel->getTable();
                $context = app(\App\Utils\Database\ReadQueryContext::class);
                if ($context->hasColumn($table, 'id_tahun_pelajaran', $relatedModel->getConnection())) {
                    $q->where($table.'.id_tahun_pelajaran', $currentId);
                } elseif ($context->hasColumn($table, 'tahun_pelajaran_id', $relatedModel->getConnection())) {
                    $q->where($table.'.tahun_pelajaran_id', $currentId);
                }
            });

            return;
        }
    }
}
