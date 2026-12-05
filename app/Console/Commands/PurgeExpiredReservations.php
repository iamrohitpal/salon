<?php

namespace App\Console\Commands;

use App\Services\SlotReservationService;
use Illuminate\Console\Command;

class PurgeExpiredReservations extends Command
{
    protected $signature = 'salonhub:purge-expired-reservations';

    protected $description = 'Release expired temporary slot reservations so slots become bookable again.';

    public function handle(SlotReservationService $reservations): int
    {
        $count = $reservations->purgeExpired();
        $this->info("Purged {$count} expired slot reservation(s).");

        return self::SUCCESS;
    }
}
