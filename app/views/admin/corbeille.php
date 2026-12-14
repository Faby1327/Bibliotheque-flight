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
                <span class="page-head-icon" aria-hidden="true">🗑️</span>
                <div>
                    <h1><?= htmlspecialchars(appText($title), ENT_QUOTES, 'UTF-8') ?></h1>
                    <p class="page-sub"><?= htmlspecialchars(appText('Les livres supprimés restent ici jusqu’à leur restauration ou leur suppression définitive.'), ENT_QUOTES, 'UTF-8') ?></p>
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
            <p class="audit-empty"><?= htmlspecialchars(appText('La corbeille est vide.'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="audit-table">
                    <thead>
                    <tr>
                        <th scope="col"><?= htmlspecialchars(appText('Livre'), ENT_QUOTES, 'UTF-8') ?></th>
                        <th scope="col"><?= htmlspecialchars(appText('Auteur'), ENT_QUOTES, 'UTF-8') ?></th>
                        <th scope="col"><?= htmlspecialchars(appText('Catégorie'), ENT_QUOTES, 'UTF-8') ?></th>
                        <th scope="col"><?= htmlspecialchars(appText('Prix'), ENT_QUOTES, 'UTF-8') ?></th>
                        <th scope="col"><?= htmlspecialchars(appText('Supprimé le'), ENT_QUOTES, 'UTF-8') ?></th>
                        <th scope="col"><?= htmlspecialchars(appText('Actions'), ENT_QUOTES, 'UTF-8') ?></th>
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
                                        <button class="button button-secondary" type="submit"><?= htmlspecialchars(appText('Restaurer'), ENT_QUOTES, 'UTF-8') ?></button>
                                    </form>
                                    <form method="post" action="/admin/corbeille/<?= (int) $livre['id'] ?>/supprimer-definitivement"
                                          onsubmit="return confirm('Supprimer définitivement ce livre ? Cette action est irréversible. Les lignes de commande garderont leurs informations historiques.');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                        <button class="button button-danger" type="submit"><?= htmlspecialchars(appText('Supprimer définitivement'), ENT_QUOTES, 'UTF-8') ?></button>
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
