<?php

namespace App\Utils\ScheduleConflict;

use Carbon\Carbon;

class Slot
{
    public function __construct(
        public Carbon $startAt,
        public Carbon $endAt,
        public string $sourceType,               // event|holiday|foundation|school_hours
        public ?int $sourceId = null,
        public ?int $participantJenjangId = null, // null untuk global (libur/pondasi)
        public array $meta = [],
    ) {}
}
