<?php

namespace App\Domain\Deal\Events;

use App\Domain\Deal\Deal;
use App\Domain\Deal\DealStatus;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DealStatusChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Deal $deal,
        public DealStatus $oldStatus,
        public DealStatus $newStatus,
        public int $movedBy
    ) {}
}
