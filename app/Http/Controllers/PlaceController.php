<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Services\Places;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlaceController extends Controller
{
    public function index(Request $r): View
    {
        $q = $r->validate(['q' => 'nullable|string|max:100'])['q'] ?? '';

        return view('places.index', ['places' => Location::withShootPreview()->where('city', 'like', "%$q%")->orWhere('name', 'like', "%$q%")->orWhere('address', 'like', "%$q%")->orderBy('name')->get()]);
    }

    public function show(Location $location, Request $r): View
    {
        $packages = $location->packages()->whereActive(true)->with('photos', 'location')->get();
        $p = $packages->firstWhere('id', $r->integer('shoot')) ?? $packages->first();

        return view('places.show', ['place' => $location, 'packages' => $packages, 'p' => $p, 'nearby' => Location::withShootPreview()->whereKeyNot($location->id)->orderBy('name')->get()]);
    }

    public function geocode(Request $r, Places $places): JsonResponse
    {
        $query = $r->validate(['q' => 'required|string|min:3|max:120']);
        $items = $places->search($query['q']);

        return $items === null ? response()->json(['message' => 'Lookup unavailable. Enter coordinates manually.'], 503) : response()->json(['items' => $items]);
    }
}
