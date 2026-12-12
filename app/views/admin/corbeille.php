<!doctype html>
<html lang="fr">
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
                <span class="page-head-icon" aria-hidden="true">🗑️</span>
                <div>
                    <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
                    <p class="page-sub">Les livres supprimés restent ici jusqu’à leur restauration ou leur suppression définitive.</p>
                </div>
            </div>
        </header>

        <?php if (!empty($message)): ?>
            <p class="message" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php if ($livres === []): ?>
            <p class="audit-empty">La corbeille est vide.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="audit-table">
                    <thead>
                    <tr>
                        <th scope="col">Livre</th>
                        <th scope="col">Auteur</th>
                        <th scope="col">Catégorie</th>
                        <th scope="col">Prix</th>
                        <th scope="col">Supprimé le</th>
                        <th scope="col">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($livres as $livre): ?>
                        <?php $deletedAt = appDateTimeFromUtc($livre['deleted_at']); ?>
                        <tr>
                            <td><?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($livre['auteur'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($livre['categorie'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= number_format((int) $livre['prix'], 0, ',', ' ') ?> Ar</td>
                            <td>
                                <time datetime="<?= htmlspecialchars($deletedAt->format(DateTimeInterface::ATOM), ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($deletedAt->format('d/m/Y H:i:s'), ENT_QUOTES, 'UTF-8') ?>
                                </time>
                            </td>
                            <td>
                                <div class="actions trash-actions">
                                    <form method="post" action="/admin/corbeille/<?= (int) $livre['id'] ?>/restaurer">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                        <button class="button button-secondary" type="submit">Restaurer</button>
                                    </form>
                                    <form method="post" action="/admin/corbeille/<?= (int) $livre['id'] ?>/supprimer-definitivement"
                                          onsubmit="return confirm('Supprimer définitivement ce livre ? Cette action est irréversible. Les lignes de commande garderont leurs informations historiques.');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                        <button class="button button-danger" type="submit">Supprimer définitivement</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($pageCount > 1): ?>
                <nav class="pagination" aria-label="Pagination de la corbeille">
                    <?php if ($page > 1): ?>
                        <a href="/admin/corbeille?page=<?= $page - 1 ?>" aria-label="Page précédente">&lsaquo;</a>
                    <?php endif; ?>
                    <?php for ($pageNumber = 1; $pageNumber <= $pageCount; $pageNumber++): ?>
                        <?php if ($pageNumber === $page): ?>
                            <span aria-current="page"><?= $pageNumber ?></span>
                        <?php else: ?>
                            <a href="/admin/corbeille?page=<?= $pageNumber ?>"><?= $pageNumber ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($page < $pageCount): ?>
                        <a href="/admin/corbeille?page=<?= $page + 1 ?>" aria-label="Page suivante">&rsaquo;</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </main>
    </div>
</div>
</body>
</html>
