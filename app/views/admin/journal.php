<!doctype html>
<html lang="<?= htmlspecialchars(appLanguage(), ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
<div class="layout">
    <?php require __DIR__ . '/../partials/nav.php'; ?>
    <div class="content">
    <main class="audit-page orders-page">
        <header class="page-head">
            <div class="page-head-title">
                <span class="page-head-icon" aria-hidden="true">🛡️</span>
                <div>
                    <h1><?= htmlspecialchars(appText($title), ENT_QUOTES, 'UTF-8') ?></h1>
                    <p class="page-sub"><?= htmlspecialchars(appText('Consultez les connexions échouées, retraits, restaurations et suppressions définitives de livres, ainsi que les suppressions de lignes de commande.'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>
        </header>

        <form class="audit-filters" method="get" action="/admin/journal">
            <label>
                <span><?= htmlspecialchars(appText('Action'), ENT_QUOTES, 'UTF-8') ?></span>
                <select name="action">
                    <option value=""><?= htmlspecialchars(appText('Toutes les actions'), ENT_QUOTES, 'UTF-8') ?></option>
                    <?php foreach (AuditLog::ACTIONS as $key => $label): ?>
                        <option value="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>"
                            <?= $filters['action'] === $key ? 'selected' : '' ?>>
                            <?= htmlspecialchars(appText($label), ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span><?= htmlspecialchars(appText('Utilisateur'), ENT_QUOTES, 'UTF-8') ?></span>
                <select name="utilisateur_id">
                    <option value=""><?= htmlspecialchars(appText('Tous les utilisateurs'), ENT_QUOTES, 'UTF-8') ?></option>
                    <?php foreach ($actors as $actor): ?>
                        <option value="<?= (int) $actor['utilisateur_id'] ?>"
                            <?= (int) ($filters['utilisateur_id'] ?? 0) === (int) $actor['utilisateur_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($actor['acteur_nom'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Du</span>
                <input type="date" name="du" value="<?= htmlspecialchars($filters['du'], ENT_QUOTES, 'UTF-8') ?>">
            </label>
            <label>
                <span>Au</span>
                <input type="date" name="au" value="<?= htmlspecialchars($filters['au'], ENT_QUOTES, 'UTF-8') ?>">
            </label>
            <button class="button button-dark" type="submit"><?= htmlspecialchars(appText('Filtrer'), ENT_QUOTES, 'UTF-8') ?></button>
        </form>

        <?php if ($filterError !== null): ?>
            <p class="error" role="alert"><?= htmlspecialchars($filterError, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php if ($entries === []): ?>
            <p class="audit-empty"><?= htmlspecialchars(appText('Aucune action ne correspond aux filtres sélectionnés.'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="audit-table">
                    <thead>
                    <tr>
                        <th scope="col"><?= htmlspecialchars(appText('Date et heure'), ENT_QUOTES, 'UTF-8') ?></th>
                        <th scope="col"><?= htmlspecialchars(appText('Action'), ENT_QUOTES, 'UTF-8') ?></th>
                        <th scope="col"><?= htmlspecialchars(appText('Utilisateur'), ENT_QUOTES, 'UTF-8') ?></th>
                        <th scope="col"><?= htmlspecialchars(appText('Élément concerné'), ENT_QUOTES, 'UTF-8') ?></th>
                        <th scope="col"><?= htmlspecialchars(appText('Détail'), ENT_QUOTES, 'UTF-8') ?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($entries as $entry): ?>
                        <?php $createdAt = appDateTimeFromUtc($entry['created_at']); ?>
                        <tr>
                            <td>
                                <time datetime="<?= htmlspecialchars($createdAt->format(DateTimeInterface::ATOM), ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($createdAt->format('d/m/Y H:i:s'), ENT_QUOTES, 'UTF-8') ?>
                                </time>
                            </td>
                            <td><?= htmlspecialchars(appText(AuditLog::ACTIONS[$entry['action']]), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(appText($entry['acteur_nom'] ?? 'Visiteur non connecté'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?= htmlspecialchars($entry['cible_type'], ENT_QUOTES, 'UTF-8') ?>
                                <?= $entry['cible_id'] === null || in_array($entry['cible_type'], ['commande', 'ligne de commande'], true)
                                    ? ''
                                    : '#' . (int) $entry['cible_id'] ?>
                            </td>
                            <td><?= htmlspecialchars($entry['details'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($pageCount > 1): ?>
                <?php
                $pageLink = static function (int $targetPage) use ($filters): string {
                    $query = array_filter([
                        'action' => $filters['action'],
                        'utilisateur_id' => $filters['utilisateur_id'] ?? null,
                        'du' => $filters['du'],
                        'au' => $filters['au'],
                        'page' => $targetPage,
                    ], static fn ($value): bool => $value !== null && $value !== '');
                    return '/admin/journal?' . http_build_query($query);
                };
                ?>
                <nav class="pagination" aria-label="Pagination du journal">
                    <?php if ($page > 1): ?>
                        <a href="<?= htmlspecialchars($pageLink($page - 1), ENT_QUOTES, 'UTF-8') ?>" aria-label="Page précédente">&lsaquo;</a>
                    <?php endif; ?>
                    <?php for ($pageNumber = 1; $pageNumber <= $pageCount; $pageNumber++): ?>
                        <?php if ($pageNumber === $page): ?>
                            <span aria-current="page"><?= $pageNumber ?></span>
                        <?php else: ?>
                            <a href="<?= htmlspecialchars($pageLink($pageNumber), ENT_QUOTES, 'UTF-8') ?>"><?= $pageNumber ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($page < $pageCount): ?>
                        <a href="<?= htmlspecialchars($pageLink($page + 1), ENT_QUOTES, 'UTF-8') ?>" aria-label="Page suivante">&rsaquo;</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </main>
    </div>
</div>
</body>
</html>
