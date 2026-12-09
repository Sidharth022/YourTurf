<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Turf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FavouriteController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $turfs = $user->favouriteTurfs()
            ->where('turfs.status', 'approved')
            ->withCount(['grounds', 'publishedReviews'])
            ->withAvg('publishedReviews', 'rating')
            ->latest('turf_favourites.id')
            ->paginate(9);

        return view('customer.favourites.index', compact('user', 'turfs'));
    }

    public function toggle(Turf $turf): RedirectResponse
    {
        abort_unless($turf->status === 'approved', 404);
        $user = Auth::user();

        if ($user->favouriteTurfs()->where('turfs.id', $turf->id)->exists()) {
            $user->favouriteTurfs()->detach($turf->id);
            $message = "Removed {$turf->name} from saved turfs.";
        } else {
            $user->favouriteTurfs()->attach($turf->id);
            $message = "Saved {$turf->name} to your favourites.";
        }

        return back()->with('success', $message);
    }
}
