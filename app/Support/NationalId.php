<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/** Fødselsnummer og D-nummer: kontroll, fødselsdato og søkenøkkel. */
class NationalId
{
    public static function normalize(?string $value): string
    {
        return preg_replace('/[\s.-]+/', '', (string) $value);
    }

    public static function isValid(string $id): bool
    {
        if (! preg_match('/^\d{11}$/', $id) || ! self::birthDate($id)) {
            return false;
        }

        foreach ([[3, 7, 6, 1, 8, 9, 4, 5, 2, 1], [5, 4, 3, 2, 7, 6, 5, 4, 3, 2, 1]] as $weights) {
            $sum = 0;
            foreach ($weights as $i => $weight) {
                $sum += $weight * (int) $id[$i];
            }
            if ($sum % 11 !== 0) {
                return false;
            }
        }

        return true;
    }

    public static function birthDate(string $id): ?CarbonImmutable
    {
        [$day, $month, $year] = array_map('intval', str_split(substr($id, 0, 6), 2));
        $serial = (int) substr($id, 6, 3);

        if ($day > 40) {
            $day -= 40; // D-nummer
        }
        if ($month > 12 && ! app()->isProduction()) {
            $month -= $month > 80 ? 80 : 40; // Syntetiske testnumre
        }

        $century = match (true) {
            $serial < 500, $serial >= 900 && $year >= 40 => 1900,
            $year < 40 => 2000,
            default => 1800,
        };
        if (! checkdate($month, $day, $century + $year)) {
            return null;
        }
        $date = CarbonImmutable::create($century + $year, $month, $day);

        return $date->isFuture() ? null : $date;
    }

    /** Nøkkel for å finne en person uten å lagre nummeret lesbart. Avhenger av APP_KEY. */
    public static function hash(string $id): string
    {
        return hash_hmac('sha256', 'national-id:'.$id, config('app.key'));
    }
}
