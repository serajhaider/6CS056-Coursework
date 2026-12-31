<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ReviewController extends Controller
{
    private function data(Request $r): array
    {
        return $r->validate(['rating' => 'required|integer|between:1,5', 'comment' => 'required|string|max:500']);
    }

    public function store(Request $r, Booking $booking): RedirectResponse
    {
        Gate::authorize('review', $booking);
        $data = $this->data($r);
        DB::transaction(function () use ($booking, $data) {
            $locked = Booking::lockForUpdate()->findOrFail($booking->id);
            abort_if($locked->review()->exists(), 409, 'You already reviewed this shoot.');
            $locked->review()->create($data);
        });

        return back()->with('status', 'Review awaiting moderation.');
    }

    public function update(Request $r, Review $review): RedirectResponse
    {
        Gate::authorize('change', $review);
        $review->fill($this->data($r));
        $review->published = false;
        $review->save();

        return back()->with('status', 'Updated review awaiting moderation.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        Gate::authorize('change', $review);
        $review->delete();

        return back()->with('status', 'Review removed.');
    }

    public function moderate(Request $r, Review $review): RedirectResponse
    {
        Gate::authorize('moderate', $review);
        $review->published = $r->validate(['published' => 'required|boolean'])['published'];
        $review->save();

        return back()->with('status', 'Review visibility updated.');
    }
}
