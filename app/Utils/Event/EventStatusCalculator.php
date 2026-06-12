<?php

namespace App\Utils\Event;

use Carbon\Carbon;
use Illuminate\Support\Collection;

class EventStatusCalculator
{
    /**
     * Menghitung status planning event berdasarkan linimasa
     *
     * @param mixed $planningTasks
     * @return string
     */
    public static function calculatePlanningStatus($planningTasks): string
    {
        if ($planningTasks instanceof \Illuminate\Database\Eloquent\Relations\Relation || 
            $planningTasks instanceof \Illuminate\Database\Eloquent\Builder) {
            $planningTasks = $planningTasks->get();
        }

        if ($planningTasks instanceof Collection) {
            $first = $planningTasks->first();
            if ($first && isset($first->input_phase)) {
                $planningTasks = $planningTasks->where('input_phase', 'Planning');
            }
        }

        if (empty($planningTasks) || count($planningTasks) === 0) {
            return 'Not Started';
        }

        $today = Carbon::today();
        $hasOverdue = false;
        $allNotStarted = true;

        foreach ($planningTasks as $task) {
            $isCompleted = (int)$task->status === 1 || !empty($task->aktual_selesai);
            $rencanaMulai = $task->rencana_mulai ? Carbon::parse($task->rencana_mulai)->startOfDay() : null;
            $rencanaSelesai = $task->rencana_selesai ? Carbon::parse($task->rencana_selesai)->endOfDay() : null;

            if (!$isCompleted) {
                if ($rencanaSelesai && $rencanaSelesai->isBefore($today)) {
                    $hasOverdue = true;
                }
                if ($rencanaMulai && $rencanaMulai->isBefore($today)) {
                    $allNotStarted = false;
                }
            } else {
                $allNotStarted = false;
            }
        }

        if ($hasOverdue) {
            return 'Overdue';
        } elseif ($allNotStarted) {
            return 'Not Started';
        } else {
            return 'On time';
        }
    }

    /**
     * Mendapatkan warna status event
     *
     * @param string $state
     * @return string
     */
    public static function getStatusColor(string $state): string
    {
        return match ($state) {
            'Overdue' => 'danger',
            'Not Started' => 'gray',
            'On time' => 'success',
            default => 'gray',
        };
    }
}
