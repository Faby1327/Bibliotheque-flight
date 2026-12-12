<?php

require_once __DIR__ . '/../config/database.php';

const APP_TIMEZONE = 'Indian/Antananarivo';
const LOW_STOCK_THRESHOLD = 5;
const LATE_ORDER_MINUTES = 5;

date_default_timezone_set(APP_TIMEZONE);

function appDateTimeFromUtc(string $value): DateTimeImmutable
{
    return (new DateTimeImmutable($value, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone(APP_TIMEZONE));
}

function bookAvailability(int $stock): array
{
    if ($stock === 0) {
        return ['icon' => '🔴', 'label' => 'Rupture de stock', 'class' => 'book-stock-empty'];
    }

    if ($stock === 1) {
        return ['icon' => '🟠', 'label' => 'Dernier exemplaire', 'class' => 'book-stock-last'];
    }

    if ($stock === 2) {
        return ['icon' => '🟠', 'label' => 'Stock limité', 'class' => 'book-stock-limited'];
    }

    return ['icon' => '🟢', 'label' => 'Disponible', 'class' => 'book-stock-available'];
}
