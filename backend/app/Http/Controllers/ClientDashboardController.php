<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

class ClientDashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $client = $user->client;
        abort_unless($client, 403, 'Profil client introuvable.');

        $purchasesCount = $client->sales()->count();
        $totalSpent = (float) $client->sales()->where('status', 'completed')->sum('total');
        $recentPurchases = $client->sales()->with(['items.product', 'payments'])
            ->latest('sold_at')
            ->take(5)
            ->get();

        return view('client.dashboard', compact(
            'user', 'client', 'purchasesCount', 'totalSpent', 'recentPurchases'
        ));
    }
}
