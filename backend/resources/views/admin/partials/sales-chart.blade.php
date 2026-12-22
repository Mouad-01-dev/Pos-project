{{-- Partiel du graphique : attend $series (label/amount/sales par jour) et $days (7, 14 ou 30). Utilisé par le dashboard et renvoyé par le fragment AJAX admin.chart.fragment. --}}
@php
    $series = collect($series ?? []);
    $days = (int) ($days ?? 7);

    // Agrégats affichés dans les badges au-dessus du graphique.
    $totalSales = (int) $series->sum('sales');
    $totalAmount = (float) $series->sum('amount');
    $averageBasket = $totalSales > 0 ? $totalAmount / $totalSales : 0;
    $bestDay = $series->sortByDesc('amount')->first();

    // Arrondit le maximum à une valeur lisible (1, 2, 5 ou 10 × une puissance de 10) pour les graduations.
    $niceCeil = static function (float $value): float {
        if ($value <= 0) {
            return 1.0;
        }

        $magnitude = 10 ** floor(log10($value));
        $normalized = $value / $magnitude;

        if ($normalized <= 1) {
            $step = 1;
        } elseif ($normalized <= 2) {
            $step = 2;
        } elseif ($normalized <= 5) {
            $step = 5;
        } else {
            $step = 10;
        }

        return (float) ($step * $magnitude);
    };

    // Format court des libellés d'axe : 1,5k / 2,3M.
    $formatCompact = static function (float $value): string {
        if (abs($value) >= 1000000) {
            return number_format($value / 1000000, 1, ',', ' ').'M';
        }

        if (abs($value) >= 1000) {
            return number_format($value / 1000, 1, ',', ' ').'k';
        }

        return number_format($value, 0, ',', ' ');
    };

    // Deux échelles : barres = chiffre d'affaires, courbe verte = nombre de ventes.
    $amountPeak = $niceCeil(max(1.0, (float) $series->max('amount')));
    $salesPeak = max(1, (int) $series->max('sales'));

    // Géométrie du viewBox : marges internes, puis dimensions de la zone de tracé.
    $width = 720;
    $height = 260;
    $left = 46;
    $right = 16;
    $top = 18;
    $bottom = 36;
    $plotWidth = $width - $left - $right;
    $plotHeight = $height - $top - $bottom;
    $count = max(1, $series->count());
    $step = $plotWidth / $count;
    $barWidth = min(38, max(8, $step * 0.5));
    // On espace les dates quand la période s'allonge pour éviter le chevauchement des libellés.
    $labelEvery = $days > 14 ? 5 : ($days > 7 ? 2 : 1);
@endphp

<div class="relative">
    {{-- Résumé de la période + sélecteur 7 / 14 / 30 jours, dont les boutons sont gérés en JavaScript. --}}
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <span class="badge bg-electric/10 text-electric">
                <i class="fa-solid fa-coins"></i> {{ money($totalAmount) }}
            </span>
            <span class="badge bg-navy/10 text-navy dark:bg-white/10 dark:text-white">
                <i class="fa-solid fa-receipt"></i> {{ $totalSales }} vente{{ $totalSales > 1 ? 's' : '' }}
            </span>
            <span class="badge bg-emerald-500/10 text-emerald-600">
                <i class="fa-solid fa-basket-shopping"></i> {{ money($averageBasket) }} / vente
            </span>
            @if ($bestDay)
                <span class="badge bg-amber-500/10 text-amber-600">
                    <i class="fa-solid fa-star"></i> Meilleur jour : {{ $bestDay['label'] }}
                </span>
            @endif
        </div>

        <div class="chart-range inline-flex rounded-xl bg-slate-100 p-1 dark:bg-white/10" role="group" aria-label="Période du graphique">
            @foreach ([7, 14, 30] as $option)
                <button type="button"
                        data-chart-days="{{ $option }}"
                        class="chart-range-btn {{ $days === $option ? 'is-active' : '' }}"
                        aria-pressed="{{ $days === $option ? 'true' : 'false' }}">
                    {{ $option }} j
                </button>
            @endforeach
        </div>
    </div>

    {{-- Graphique SVG combiné : hauteur des barres = CA, position des points = nombre de ventes. --}}
    <div class="chart-scroll overflow-x-auto">
        <svg viewBox="0 0 {{ $width }} {{ $height }}" class="h-64 w-full min-w-[560px]" role="img"
             aria-label="Graphique du chiffre d'affaires et du nombre de ventes">
            <defs>
                <linearGradient id="adminChartBar" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#5AA2FF" />
                    <stop offset="100%" stop-color="#0B5DEB" />
                </linearGradient>
            </defs>

            {{-- Cinq lignes de grille avec leurs libellés d'axe, de la valeur max à zéro. --}}
            @for ($i = 0; $i <= 4; $i++)
                @php
                    $gridY = $top + ($i * $plotHeight / 4);
                    $gridValue = $amountPeak * (1 - $i / 4);
                @endphp
                <line x1="{{ $left }}" y1="{{ $gridY }}" x2="{{ $width - $right }}" y2="{{ $gridY }}" class="chart-grid" />
                <text x="{{ $left - 8 }}" y="{{ $gridY + 4 }}" text-anchor="end" class="chart-axis-label">
                    {{ $formatCompact($gridValue) }}
                </text>
            @endfor

            {{-- Un élément de $series = un jour : on calcule barre, point et infobulle. --}}
            @php $linePoints = []; @endphp
            @foreach ($series as $index => $item)
                @php
                    $amount = (float) ($item['amount'] ?? 0);
                    $sales = (int) ($item['sales'] ?? 0);
                    $barHeight = $amount > 0 ? max(3, ($plotHeight * $amount) / $amountPeak) : 0;
                    $barX = $left + $index * $step + ($step - $barWidth) / 2;
                    $barY = $top + $plotHeight - $barHeight;
                    $pointX = $left + $index * $step + $step / 2;
                    $pointY = $top + $plotHeight - (($plotHeight * $sales) / $salesPeak);
                    $linePoints[] = "{$pointX},{$pointY}";
                    $tooltip = ($item['label'] ?? '').' — '.money($amount).' · '.$sales.' vente'.($sales > 1 ? 's' : '');
                @endphp

                @if ($barHeight > 0)
                    <rect class="chart-bar"
                          x="{{ $barX }}" y="{{ $barY }}" width="{{ $barWidth }}" height="{{ $barHeight }}" rx="7"
                          fill="url(#adminChartBar)"
                          style="--delay: {{ $index * 45 }}ms"
                          data-tooltip="{{ $tooltip }}"
                          tabindex="0">
                        <title>{{ $tooltip }}</title>
                    </rect>
                @endif

                @if ($index % $labelEvery === 0 || $index === $series->count() - 1)
                    <text x="{{ $pointX }}" y="{{ $height - 12 }}" text-anchor="middle" class="chart-axis-label">
                        {{ $item['label'] ?? '' }}
                    </text>
                @endif
            @endforeach

            {{-- La courbe relie tous les points de ventes calculés ci-dessus. --}}
            <polyline class="chart-line"
                      points="{{ implode(' ', $linePoints) }}"
                      fill="none" stroke="#10B981" stroke-width="2.5"
                      stroke-linecap="round" stroke-linejoin="round" />

            {{-- Points de la courbe, animés avec un délai progressif. --}}
            @foreach ($linePoints as $index => $point)
                @php [$pointX, $pointY] = explode(',', $point); @endphp
                <circle class="chart-dot" cx="{{ $pointX }}" cy="{{ $pointY }}" r="3.5" fill="#10B981"
                        style="--delay: {{ 300 + $index * 35 }}ms" />
            @endforeach
        </svg>
    </div>

    {{-- Légende sous le graphique ; message d'information si aucune vente sur la période. --}}
    <div class="mt-3 flex flex-wrap items-center gap-5 text-xs text-muted">
        <span class="inline-flex items-center gap-2">
            <span class="h-2.5 w-2.5 rounded-sm bg-electric"></span> Chiffre d'affaires
        </span>
        <span class="inline-flex items-center gap-2">
            <span class="h-0.5 w-4 bg-emerald-500"></span> Nombre de ventes
        </span>
        @if ($totalSales === 0)
            <span class="inline-flex items-center gap-2 text-amber-600">
                <i class="fa-solid fa-circle-info"></i> Aucune vente sur cette période
            </span>
        @endif
    </div>

    {{-- Infobulle unique, positionnée par JavaScript au survol des barres. --}}
    <div class="chart-tooltip" hidden></div>
</div>
