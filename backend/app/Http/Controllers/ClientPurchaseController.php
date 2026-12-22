<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Sale;

class ClientPurchaseController extends Controller
{
    public function index()
    {
        $client = $this->client();
        $purchases = $client->sales()->with(['items.product', 'payments'])
            ->latest('sold_at')
            ->paginate(12);

        return view('client.purchases.index', compact('purchases'));
    }

    public function show(Sale $sale)
    {
        $client = $this->client();
        abort_unless($sale->client_id === $client->id, 403, 'Achats d\'un autre client interdits.');

        $sale->load(['items.product', 'payments', 'cashier']);

        return view('client.purchases.show', compact('sale'));
    }

    public function invoice(Sale $sale)
    {
        $client = $this->client();
        abort_unless($sale->client_id === $client->id, 403, 'Facture d\'un autre client interdite.');

        $sale->load(['items.product', 'payments', 'cashier', 'client']);

        return view('client.invoice', compact('sale'));
    }

    private function client(): Client
    {
        $client = auth()->user()->client;
        abort_unless($client, 403, 'Profil client introuvable.');

        return $client;
    }
}
