<?php

namespace App\Http\Controllers;

use App\Models\Species;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FavoriteController extends Controller
{
    /**
     * Display the species the current user has saved.
     */
    public function index(Request $request): View
    {
        $favorites = $request->user()
            ->favorites()
            ->with(['category', 'careGuide', 'equipment'])
            ->orderByPivot('created_at', 'desc')
            ->get();

        $startBudget = $favorites->sum(
            fn (Species $species) => $species->equipment
                ->where('pivot.is_mandatory', true)
                ->sum('approx_price_rub')
        );

        $equipmentCount = $favorites->sum(
            fn (Species $species) => $species->equipment
                ->where('pivot.is_mandatory', true)
                ->count()
        );

        return view('favorites.index', [
            'favorites' => $favorites,
            'startBudget' => $startBudget,
            'equipmentCount' => $equipmentCount,
        ]);
    }

    /**
     * Toggle the species in the current user's favorites.
     */
    public function toggle(Request $request, Species $species): JsonResponse|RedirectResponse
    {
        $toggled = $request->user()->favorites()->toggle($species->id);

        $attached = $toggled['attached'] !== [];

        if ($request->expectsJson()) {
            return response()->json([
                'attached' => $attached,
                'species_id' => $species->id,
                'favorites_count' => $request->user()->favorites()->count(),
            ]);
        }

        return back()->with(
            'status',
            $attached
                ? "«{$species->common_name}» добавлен в избранное."
                : "«{$species->common_name}» удалён из избранного."
        );
    }
}
