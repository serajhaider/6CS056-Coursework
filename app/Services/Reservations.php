<?php

namespace App\Services;

use App\Models\AvailabilitySlot;
use App\Models\Booking;
use App\Models\Package;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Reservations
{
    public function __construct(private Calendar $calendar) {}

    public function quote(Package $package, AvailabilitySlot $slot): array
    {
        $place = $package->location;

        return [
            'title' => $package->title, 'price' => $package->price, 'edits' => $package->edits,
            'meeting' => "$place->name, $place->address, $place->city. $place->instructions ($place->latitude, $place->longitude)",
            'start' => $slot->start->toDateTimeString(), 'end' => $slot->start->addMinutes($package->duration)->toDateTimeString(),
        ];
    }

    /** All calendar writers acquire the photographer lock before reading reservations. */
    public function reserve(User $customer, Package $package, string $token, array $draft): Booking
    {
        return DB::transaction(function () use ($customer, $package, $token, $draft) {
            User::lockForUpdate()->findOrFail($package->photographer_id);
            $existing = $customer->bookings()->whereToken($token)->wherePackageId($package->id)->first();
            if ($existing) {
                return $existing;
            }
            abort_unless(($draft['package'] ?? null) === $package->id && ($draft['user'] ?? null) === $customer->id, 409, 'Review your booking again.');
            $p = Package::whereActive(true)->lockForUpdate()->find($package->id);
            abort_unless($p, 409, 'This package is no longer available.');
            $data = $draft['data'];
            $slot = $this->calendar->slots($p, $data['date'])->whereKey($data['slot'])->lockForUpdate()->first();
            abort_unless($slot, 409, 'This time is no longer available. Choose another slot.');
            $quote = $this->quote($p, $slot);
            abort_if($draft['quote'] !== $quote, 409, 'The shoot details changed. Review your booking again.');
            abort_if(Booking::whereIn('status', ['pending', 'approved'])->where('start', '<', $quote['end'])->where('end', '>', $quote['start'])->exists(), 409, 'Another request holds that time.');

            return $customer->bookings()->create($quote + [
                'package_id' => $p->id, 'availability_slot_id' => $slot->id, 'token' => $token, 'reference' => 'FW-'.strtoupper(Str::random(10)),
                'name' => $data['name'], 'phone' => $data['phone'], 'note' => $data['note'] ?? null, 'status' => 'pending',
            ]);
        }, 3);
    }

    public function transition(Booking $booking, string $target): void
    {
        DB::transaction(function () use ($booking, $target) {
            User::lockForUpdate()->findOrFail($booking->package->photographer_id);
            AvailabilitySlot::lockForUpdate()->findOrFail($booking->availability_slot_id);
            $row = Booking::lockForUpdate()->findOrFail($booking->id);
            $valid = match ($target) {
                'approved' => $row->status === 'pending' && $row->start->isFuture(),
                'declined' => $row->status === 'pending',
                'completed' => $row->status === 'approved' && $row->end->lte(now()),
                'cancelled' => $row->held() && $row->start->isFuture(),
                default => false
            };
            abort_unless($valid, 409, 'This booking cannot be changed to that status.');
            $row->status = $target;
            $row->{$target.'_at'} = now();
            $row->save();
        });
    }
}
