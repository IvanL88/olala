<?php

namespace App\Console\Commands;

use App\Services\ReservationService;
use Illuminate\Console\Command;

class ReleaseExpiredReservations extends Command
{
    protected $signature = 'orders:release-expired-reservations';

    protected $description = 'Libera reservas de pedidos pendientes de pago vencidos';

    public function handle(ReservationService $reservations): int
    {
        $count = $reservations->releaseExpired();
        $this->info("Pedidos liberados: {$count}");

        return self::SUCCESS;
    }
}