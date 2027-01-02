<?php

namespace App\Http\Controllers;

use App\Http\Requests\BookingRequest;
use App\Models\Booking;
use App\Models\Package;
use App\Services\Calendar;
use App\Services\Reservations;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private Calendar $calendar, private Reservations $reservations) {}

    public function create(Request $r, Package $package): View
    {
        abort_unless($package->active, 404);
        $slots = $this->calendar->slots($package)->get();
        $dates = $slots->map(fn ($s) => $s->start->setTimezone(Calendar::ZONE)->toDateString())->unique();

        return view('bookings.create', ['p' => $package, 'slots' => $slots, 'dates' => $dates, 'draft' => $r->session()->get("edit.$package->id", [])]);
    }

    public function slots(Request $r, Package $package): JsonResponse
    {
        abort_unless($package->active, 404);
        $data = $r->validate(['date' => 'required|date_format:Y-m-d']);
        $slots = $this->calendar->slots($package, $data['date'])->get();

        return response()->json(['html' => view('bookings.times', compact('slots') + ['p' => $package, 'draft' => []])->render(), 'count' => $slots->count()]);
    }

    public function review(BookingRequest $r, Package $package): View
    {
        abort_unless($package->active, 404);
        $data = $r->validated();
        $slot = $this->calendar->slots($package, $data['date'])->find($data['slot']);
        if (! $slot) {
            throw ValidationException::withMessages(['slot' => 'Choose a time available on the selected date.']);
        }
        $quote = $this->reservations->quote($package, $slot);
        $token = (string) Str::uuid();
        $r->session()->put("edit.$package->id", $data);
        $r->session()->put('requestDraft', compact('data', 'quote', 'token') + ['user' => $r->user()->id, 'package' => $package->id]);

        return view('bookings.review', compact('data', 'quote', 'token', 'slot') + ['p' => $package]);
    }

    public function store(Request $r, Package $package): JsonResponse|RedirectResponse
    {
        $token = $r->validate(['token' => 'required|uuid'])['token'];
        $draft = $r->session()->get('requestDraft', []);
        $booking = $this->reservations->reserve($r->user(), $package, $token, ($draft['token'] ?? null) === $token ? $draft : []);
        $r->session()->forget(['requestDraft', "edit.$package->id"]);
        $r->session()->flash('status', 'Booking request sent. Check the decision in My bookings.');

        return $r->expectsJson() ? response()->json(['redirect' => route('bookings.show', $booking), 'reference' => $booking->reference], $booking->wasRecentlyCreated ? 201 : 200) : to_route('bookings.show', $booking);
    }

    public function discard(Request $r, Package $package): RedirectResponse
    {
        $r->session()->forget(['requestDraft', "edit.$package->id"]);

        return to_route('package', $package->slug);
    }

    public function index(Request $r): View|RedirectResponse
    {
        if ($r->user()->isStudio()) {
            return to_route('studio');
        }

        $filter = $r->validate(['status' => 'nullable|in:pending,approved,completed,cancelled,declined'])['status'] ?? '';
        $customer = $r->user();
        $counts = $customer->bookings()->selectRaw('status, count(*) as tally')->groupBy('status')->pluck('tally', 'status');
        $bookings = $customer->bookings()->with('package.photos')
            ->when($filter, fn ($q) => $q->whereStatus($filter))
            ->latest('id')->paginate(10)->appends(['status' => $filter]);

        return view('bookings.index', [
            'bookings' => $bookings,
            'filter' => $filter,
            'counts' => $counts,
            'registrations' => $customer->registrations()->with('walk.location')->get(),
            'suggestions' => Package::whereActive(true)->with('photos', 'location')
                ->whereDoesntHave('bookings', fn ($q) => $q->where('user_id', $customer->id)
                    ->whereIn('status', ['pending', 'approved']))
                ->orderByDesc('featured')->orderBy('id')->limit(3)->get(),
        ]);
    }

    public function show(Booking $booking): View
    {
        Gate::authorize('view', $booking);

        return view('bookings.show', compact('booking'));
    }

    public function decide(Request $r, Booking $booking): RedirectResponse
    {
        $target = $r->validate(['decision' => 'required|in:approved,declined,cancelled,completed'])['decision'];
        Gate::authorize('decide', [$booking, $target]);
        $this->reservations->transition($booking, $target);

        return back()->with('status', 'Booking '.$target.'.');
    }
}
