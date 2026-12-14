<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/models/AuditLog.php';
require_once __DIR__ . '/../app/models/Livre.php';

$retentionValue = getenv('TRASH_RETENTION_MINUTES');
$retentionMinutes = $retentionValue === false
    ? appSettingInt('trash_retention_minutes', 43200)
    : filter_var($retentionValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if (!is_int($retentionMinutes) || $retentionMinutes < 1) {
    fwrite(STDERR, "TRASH_RETENTION_MINUTES doit être un entier positif.\n");
    exit(1);
}

$deletedCount = (new Livre())->purgeExpiredDeletedBooks($retentionMinutes);
fwrite(STDOUT, sprintf(
    "[%s] %d livre(s) supprimé(s) automatiquement de la corbeille.\n",
    date('Y-m-d H:i:s'),
    $deletedCount
));
