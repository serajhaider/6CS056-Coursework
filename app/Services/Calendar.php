<?php

namespace App\Services;

use App\Models\AvailabilitySlot;
use App\Models\Package;
use App\Models\PhotoWalk;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class Calendar
{
    public const ZONE = 'Asia/Kathmandu';

    /** A slot offers one start. Its end limits which packages can use it. */
    private function openings(?string $date, ?Package $package = null): Builder
    {
        $minutes = $package ? (string) (int) $package->duration : 'packages.duration';
        $end = DB::getDriverName() === 'mysql' ? "DATE_ADD(availability_slots.start, INTERVAL $minutes MINUTE)" : "datetime(availability_slots.start, '+' || $minutes || ' minutes')";
        $q = AvailabilitySlot::whereStatus('open')->where('start', '>', now())->whereRaw("availability_slots.end >= $end")
            ->whereDoesntHave('bookings', fn ($b) => $b->whereIn('status', ['pending', 'approved']))
            ->whereNotExists(PhotoWalk::selectRaw('1')->whereStatus('published')->whereColumn('photo_walks.photographer_id', 'availability_slots.photographer_id')->whereColumn('photo_walks.end', '>', 'availability_slots.start')->whereRaw("photo_walks.start < $end")->toBase());
        if ($date) {
            $day = CarbonImmutable::parse($date, self::ZONE)->startOfDay()->utc();
            $q->where('start', '>=', $day)->where('start', '<', $day->addDay());
        }
        if ($package) {
            $q->where('photographer_id', $package->photographer_id)->where(fn ($q) => $q->whereNull('package_id')->orWhere('package_id', $package->id));
        } else {
            $q->whereColumn('photographer_id', 'packages.photographer_id')->where(fn ($q) => $q->whereNull('package_id')->orWhereColumn('package_id', 'packages.id'));
        }

        return $q;
    }

    public function filterPackages(Builder $query, string $date): void
    {
        $query->whereExists($this->openings($date)->selectRaw('1')->toBase());
    }

    public function slots(Package $p, ?string $date = null): Builder
    {
        return $this->openings($date, $p)->orderBy('start');
    }
}
