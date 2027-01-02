<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExploreRequest;
use App\Models\Category;
use App\Models\Location;
use App\Models\Package;
use App\Models\Photo;
use App\Models\PhotoWalk;
use App\Services\Calendar;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DiscoveryController extends Controller
{
    private function styles(): Collection
    {
        return Category::with(['packages' => fn ($q) => $q->whereActive(true)->with('photos')->orderBy('id')->limit(1)])->orderBy('id')->get();
    }

    public function home(): View
    {
        return view('home', [
            'styles' => $this->styles(),
            'shoots' => Package::whereActive(true)->with('photos', 'location')
                ->orderByDesc('featured')->orderBy('id')->limit(6)->get(),
            'destinations' => Location::withShootPreview()->latest('id')->limit(8)->get(),
            'walks' => PhotoWalk::whereStatus('published')->where('start', '>', now())
                ->with('location')->withCount('registrations')->orderBy('start')->limit(2)->get(),
        ]);
    }

    public function index(ExploreRequest $request, Calendar $calendar): View|JsonResponse
    {
        $f = $request->validated();
        $query = Package::with(['photos', 'location', 'category'])->whereActive(true);
        if ($term = $f['q'] ?? null) {
            $search = match (strtolower($term)) {
                'heritage' => 'Famous destinations',
                'tours' => 'Travel & tours',
                default => $term,
            };
            $like = '%'.addcslashes($term, '%_\\').'%';
            $styleLike = '%'.addcslashes($search, '%_\\').'%';
            $query->where(fn ($q) => $q->where('title', 'like', $like)->orWhereHas('location', fn ($q) => $q->where('city', 'like', $like)->orWhere('name', 'like', $like))->orWhereHas('category', fn ($q) => $q->where('name', 'like', $styleLike)));
        }
        foreach (['category', 'location'] as $key) {
            if (! empty($f[$key])) {
                $query->where($key.'_id', $f[$key]);
            }
        }
        if (! empty($f['budget'])) {
            $query->where('price', '<=', $f['budget']);
        }
        if (! empty($f['date'])) {
            $calendar->filterPackages($query, $f['date']);
        }
        match ($f['sort'] ?? null) {
            'low' => $query->orderBy('price'),'high' => $query->orderByDesc('price'),default => $query->orderByDesc('featured')
        };
        $packages = $query->orderBy('id')->paginate(6)->appends($f);
        if ($request->expectsJson()) {
            $suggestions = $packages->getCollection()->flatMap(fn (Package $p) => [$p->location->city, $p->location->name, $p->title, $p->category->name, $p->category->label()])->unique()->filter(fn ($s) => stripos($s, $term ?? '') !== false)->take(6)->values();

            return response()->json(['html' => view('results', compact('packages'))->render(), 'total' => $packages->total(), 'suggestions' => $suggestions]);
        }

        return view('explore', compact('packages', 'f') + ['styles' => $this->styles(), 'locations' => Location::orderBy('name')->get(), 'walks' => PhotoWalk::whereStatus('published')->where('start', '>', now())->with('location')->withCount('registrations')->orderBy('start')->get()]);
    }

    public function show(Package $package, Calendar $calendar): View
    {
        abort_unless($package->active, 404);
        $package->load('photos', 'category', 'location', 'photographer')->loadAvg('reviews', 'rating')->loadCount('reviews');

        $openings = $calendar->slots($package)->limit(6)->get();

        return view('package', ['p' => $package, 'openings' => $openings, 'reviews' => $package->reviews()->latest()->paginate(6)]);
    }

    public function image(Photo $photo): StreamedResponse
    {
        abort_unless(($photo->package->active || auth()->user()?->isStudio()) && preg_match('~^portfolio/[a-f0-9-]+\.webp$~', $photo->path) && Storage::disk('local')->exists($photo->path), 404);

        return Storage::disk('local')->response($photo->path, null, ['Content-Type' => 'image/webp', 'X-Content-Type-Options' => 'nosniff']);
    }
}
