<?php

if (! function_exists('money')) {
    /**
     * Formate un montant en dirham marocain (MAD).
     * Example : money(12.4) => "12,40 MAD"
     */
    function money(float|int|string|null $amount): string
    {
        return number_format((float) ($amount ?? 0), 2, ',', ' ').' MAD';
    }
}
