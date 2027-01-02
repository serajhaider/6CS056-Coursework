<?php

namespace App\Http\Controllers;

use App\Models\Category;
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
        $customer = $r->user();
        $packages = $customer->favourites()->whereActive(true)->with('location', 'photos')
            ->orderByPivot('created_at', 'desc')->orderByDesc('packages.id')->paginate(12);
        $places = $customer->savedLocations()->withShootPreview()->orderByPivot('created_at', 'desc')->get();

        return view('saved', [
            'packages' => $packages,
            'places' => $places,
            'styles' => Category::with(['packages' => fn ($q) => $q->whereActive(true)
                ->with('photos')->orderBy('id')->limit(1)])->orderBy('id')->get(),
        ]);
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
