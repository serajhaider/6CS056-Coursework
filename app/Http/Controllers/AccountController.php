<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Package;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function update(Request $r): RedirectResponse
    {
        $r->user()->update($r->validate(['name' => 'required|string|max:80', 'phone' => ['nullable', 'regex:/^\+?[0-9][0-9 ()-]{6,23}$/']]));

        return back()->with('status', 'Profile updated.');
    }

    public function saved(Request $r): View
    {
        return view('saved', ['packages' => $r->user()->favourites()->whereActive(true)->with('location', 'photos')->paginate(12), 'places' => $r->user()->savedLocations]);
    }

    public function toggle(Request $r, string $kind, int $id): JsonResponse|RedirectResponse
    {
        if ($kind === 'shoots') {
            Package::whereActive(true)->findOrFail($id);
            $items = $r->user()->favourites();
        } else {
            Location::findOrFail($id);
            $items = $r->user()->savedLocations();
        }
        $saved = (bool) $items->toggle([$id])['attached'];

        return $r->expectsJson() ? response()->json(compact('saved')) : back()->with('status', $saved ? 'Saved.' : 'Removed from saved.');
    }
}
