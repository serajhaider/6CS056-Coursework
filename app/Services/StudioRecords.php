<?php

namespace App\Services;

use App\Models\AvailabilitySlot;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Location;
use App\Models\Package;
use App\Models\Photo;
use App\Models\PhotoWalk;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StudioRecords
{
    public const SECTIONS = ['categories' => Category::class, 'locations' => Location::class, 'packages' => Package::class, 'photos' => Photo::class, 'slots' => AvailabilitySlot::class, 'walks' => PhotoWalk::class];

    public function __construct(private Portfolio $portfolio) {}

    public function record(string $section, ?int $id = null, bool $lock = false): Model
    {
        $class = self::SECTIONS[$section] ?? abort(404);
        $row = $id !== null ? $class::query()->when($lock, fn ($q) => $q->lockForUpdate())->findOrFail($id) : new $class;
        Gate::authorize('manage', $row);

        return $row;
    }

    public function save(User $owner, string $section, ?int $id, array $data): Model
    {
        $upload = isset($data['image']) ? $this->portfolio->store($data['image']) : null;
        unset($data['image']);
        $old = null;
        try {
            $row = DB::transaction(function () use ($owner, $section, $id, $data, $upload, &$old) {
                User::lockForUpdate()->findOrFail($owner->id);
                $row = $this->record($section, $id, true);
                if ($row instanceof Package || $row instanceof PhotoWalk || $row instanceof AvailabilitySlot) {
                    $row->photographer_id = $owner->id;
                }
                if ($row instanceof Package && ! $id) {
                    $row->slug = (Str::slug($data['title']) ?: 'shoot').'-'.Str::lower(Str::random(6));
                }
                if ($row instanceof Photo) {
                    if ($upload) {
                        $old = $row->path;
                        $data['path'] = $upload;
                    }
                    if ($data['cover']) {
                        Photo::wherePackageId($data['package_id'])->update(['cover' => false]);
                    }
                }
                if (isset($data['start'])) {
                    foreach (['start', 'end'] as $key) {
                        $data[$key] = CarbonImmutable::parse($data[$key], Calendar::ZONE)->utc();
                    }
                    $this->checkTime($row, $data);
                }
                $row->fill($data)->save();

                return $row;
            });
        } catch (\Throwable $e) {
            $this->portfolio->remove($upload);
            throw $e;
        }
        $this->portfolio->remove($old);

        return $row;
    }

    private function checkTime(AvailabilitySlot|PhotoWalk $row, array $data): void
    {
        $start = $data['start'];
        $end = $data['end'];
        $overlap = fn ($q) => $q->where('start', '<', $end)->where('end', '>', $start);
        if ($row instanceof AvailabilitySlot) {
            if ($row->exists && $row->bookings()->whereIn('status', ['pending', 'approved'])->exists()) {
                throw ValidationException::withMessages(['start' => 'This slot has a reservation.']);
            }
            if ($start->isPast() || AvailabilitySlot::where($overlap)->when($row->exists, fn ($q) => $q->whereKeyNot($row->id))->exists()) {
                throw ValidationException::withMessages(['start' => 'Choose a future time that does not overlap another slot.']);
            }
            if ($data['status'] === 'blocked' && PhotoWalk::whereStatus('published')->where($overlap)->exists()) {
                throw ValidationException::withMessages(['start' => 'A walk is already published for this time.']);
            }
            if (($data['package_id'] ?? null) && $start->addMinutes(Package::findOrFail($data['package_id'])->duration)->gt($end)) {
                throw ValidationException::withMessages(['end' => 'This slot is too short for the package.']);
            }

            return;
        }
        $count = $row->exists ? $row->registrations()->count() : 0;
        if ($count > $data['capacity'] || ($count && $data['status'] === 'draft') || ($row->status === 'cancelled' && $data['status'] !== 'cancelled')) {
            throw ValidationException::withMessages(['capacity' => 'Preserve existing registrations and cancelled walks.']);
        }
        if ($data['status'] !== 'published') {
            return;
        }
        $conflict = AvailabilitySlot::where($overlap)->whereStatus('blocked')->orderBy('id')->lockForUpdate()->get()->isNotEmpty()
        || Booking::where($overlap)->whereIn('status', ['approved', 'pending'])->exists()
        || PhotoWalk::where($overlap)->whereStatus('published')->when($row->exists, fn ($q) => $q->whereKeyNot($row->id))->exists();
        if ($start->isPast() || $conflict) {
            throw ValidationException::withMessages(['start' => 'Choose an unreserved future time.']);
        }
    }

    public function delete(User $owner, string $section, int $id): void
    {
        $path = DB::transaction(function () use ($owner, $section, $id) {
            User::lockForUpdate()->findOrFail($owner->id);
            $row = $this->record($section, $id, true);
            $used = match ($section) {
                'categories' => $row->packages()->exists(),
                'locations' => $row->packages()->exists() || $row->walks()->exists() || DB::table('saved_locations')->whereLocationId($id)->exists(),
                'packages' => $row->photos()->exists() || $row->slots()->exists() || $row->bookings()->exists() || DB::table('favourites')->wherePackageId($id)->exists(),
                'slots' => $row->bookings()->exists(),
                'walks' => $row->registrations()->exists(),
                default => false
            };
            if ($used) {
                throw ValidationException::withMessages(['record' => 'This record is still in use. Keep booking history, deactivate the package or cancel the walk instead.']);
            }
            $row->delete();

            return $row instanceof Photo ? $row->path : null;
        });
        $this->portfolio->remove($path);
    }
}
