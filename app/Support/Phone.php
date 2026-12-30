<?php

namespace App\Support;

class Phone
{
    /** Samme nummer skal lagres likt uansett hvordan det skrives: +4791234567. */
    public static function normalize(?string $value): ?string
    {
        $phone = preg_replace('/[^\d+]+/', '', (string) $value);
        $phone = preg_replace('/^00/', '+', $phone);
        if (preg_match('/^\d{8}$/', $phone)) {
            $phone = '+47'.$phone;
        } elseif (preg_match('/^47\d{8}$/', $phone)) {
            $phone = '+'.$phone;
        }

        return $phone === '' ? null : $phone;
    }
}
