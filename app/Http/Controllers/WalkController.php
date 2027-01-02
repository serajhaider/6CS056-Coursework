<?php

namespace App\Http\Controllers;

use App\Models\PhotoWalk;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WalkController extends Controller
{
    public function register(Request $r, PhotoWalk $walk): RedirectResponse|JsonResponse
    {
        DB::transaction(function () use ($walk, $r) {
            User::lockForUpdate()->findOrFail($walk->photographer_id);
            $current = PhotoWalk::lockForUpdate()->findOrFail($walk->id);
            abort_unless($current->status === 'published' && $current->start->isFuture(), 409, 'Registration closed.');
            abort_if($current->registrations()->whereUserId($r->user()->id)->exists(), 409, 'Already registered.');
            abort_if($current->registrations()->count() >= $current->capacity, 409, 'This walk is full.');
            $current->registrations()->create(['user_id' => $r->user()->id]);
        });

        if ($r->expectsJson()) {
            return response()->json(['message' => 'Walk registration confirmed.', 'url' => route('bookings')]);
        }

        return to_route('bookings')->with('status', 'Walk registration confirmed.');
    }

    public function withdraw(Request $r, PhotoWalk $walk): RedirectResponse|JsonResponse
    {
        DB::transaction(function () use ($walk, $r) {
            User::lockForUpdate()->findOrFail($walk->photographer_id);
            $current = PhotoWalk::lockForUpdate()->findOrFail($walk->id);
            abort_unless($current->start->isFuture(), 409, 'This walk has started.');
            $current->registrations()->whereUserId($r->user()->id)->firstOrFail()->delete();
        });

        if ($r->expectsJson()) {
            return response()->json(['message' => 'Walk registration withdrawn.', 'url' => route('explore')]);
        }

        return to_route('bookings')->with('status', 'Walk registration withdrawn.');
    }
}
