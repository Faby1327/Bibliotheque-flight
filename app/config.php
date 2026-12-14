<?php

require_once __DIR__ . '/../config/database.php';

const APP_TIMEZONE = 'Indian/Antananarivo';
const LOW_STOCK_THRESHOLD = 5;

function appSettingInt(string $key, int $default): int
{
    try {
        $statement = Database::getInstance()->getConnection()->prepare(
            'SELECT valeur FROM parametres WHERE cle = :cle'
        );
        $statement->execute(['cle' => $key]);
        $value = $statement->fetchColumn();
        if (is_string($value) || is_int($value)) {
            $integerValue = filter_var($value, FILTER_VALIDATE_INT);
            if (is_int($integerValue) && $integerValue > 0) {
                return $integerValue;
            }
        }
    } catch (Throwable) {
        // Conserve une valeur sûre si la base n’est pas encore initialisée.
    }

    return $default;
}

function lateOrderMinutes(): int
{
    return appSettingInt('late_order_minutes', 5);
}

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
