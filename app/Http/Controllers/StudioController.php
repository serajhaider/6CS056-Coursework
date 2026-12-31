<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudioRequest;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Location;
use App\Models\Package;
use App\Models\Review;
use App\Services\StudioRecords;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StudioController extends Controller
{
    public function __construct(private StudioRecords $records) {}

    public function dashboard(): View
    {
        return view('studio.dashboard', ['sections' => array_keys(StudioRecords::SECTIONS), 'bookings' => Booking::orderByRaw("case when status='pending' then 0 when status='approved' then 1 else 2 end")->orderByDesc('id')->paginate(10), 'reviews' => Review::with('booking')->latest()->paginate(10, ['*'], 'reviews')]);
    }

    public function index(string $section): View
    {
        $q = $this->records->record($section)->newQuery();
        if ($section === 'photos') {
            $q->with('package');
        }
        if ($section === 'slots') {
            $q->with(['bookings' => fn ($q) => $q->whereIn('status', ['pending', 'approved'])])->orderBy('start');
        }

        return view('studio.index', ['section' => $section, 'records' => $q->orderByDesc('id')->paginate(12)]);
    }

    public function show(string $section, int $record): View
    {
        return view('studio.show', ['section' => $section, 'row' => $this->records->record($section, $record)]);
    }

    public function create(string $section): View
    {
        return $this->form($section);
    }

    public function edit(string $section, int $record): View
    {
        return $this->form($section, $record);
    }

    private function form(string $section, ?int $id = null): View
    {
        return view('studio.form', ['section' => $section, 'row' => $this->records->record($section, $id), 'categories' => Category::orderBy('name')->pluck('name', 'id'), 'locations' => Location::orderBy('name')->pluck('name', 'id'), 'packages' => Package::orderBy('title')->pluck('title', 'id')]);
    }

    public function store(StudioRequest $request, string $section): RedirectResponse
    {
        return $this->update($request, $section, null);
    }

    public function update(StudioRequest $request, string $section, ?int $record): RedirectResponse
    {
        $row = $this->records->save($request->user(), $section, $record, $request->validated());

        return to_route('records.show', [$section, $row])->with('status', 'Changes saved.');
    }

    public function destroy(string $section, int $record): RedirectResponse
    {
        $this->records->delete(auth()->user(), $section, $record);

        return to_route('records.index', $section)->with('status', 'Record deleted.');
    }
}
