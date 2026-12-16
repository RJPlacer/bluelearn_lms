<?php

function bl_age_from_birth_date(?string $birthDate, ?string $today = null): ?int
{
    $today ??= date('Y-m-d');
    if ($birthDate === null || !preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $birthDate, $parts)) {
        return null;
    }
    [, $year, $month, $day] = $parts;
    if (!checkdate((int) $month, (int) $day, (int) $year) || $birthDate < '1900-01-01' || $birthDate > $today) {
        return null;
    }

    $age = (int) substr($today, 0, 4) - (int) $year;
    if (substr($today, 5) < substr($birthDate, 5)) {
        $age--;
    }
    return $age;
}
