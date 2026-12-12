<?php

require_once __DIR__ . '/../config/database.php';

const APP_TIMEZONE = 'Indian/Antananarivo';

date_default_timezone_set(APP_TIMEZONE);

function appDateTimeFromUtc(string $value): DateTimeImmutable
{
    return (new DateTimeImmutable($value, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone(APP_TIMEZONE));
}
