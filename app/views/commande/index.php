<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
<?php
$statusLabels = [
    'draft' => 'Brouillon',
    'validated' => 'Validée',
    'delivered' => 'Livrée',
    'cancelled' => 'Annulée',
    'rejected' => 'Refusée par l’admin',
];
// Icônes de statut (SVG inline, héritent de la couleur du badge)
$statusIcons = [
    'draft' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
    'validated' => '<circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.7 2.7L16 9.5"/>',
    'delivered' => '<path d="M3 7h11v9H3z"/><path d="M14 10h4l3 3v3h-7"/><circle cx="7" cy="17.5" r="1.6"/><circle cx="17" cy="17.5" r="1.6"/>',
    'cancelled' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v6"/><path d="m9 12 3 3 3-3"/>',
    'rejected' => '<circle cx="12" cy="12" r="9"/><path d="m9 9 6 6M15 9l-6 6"/>',
];

$filters = $filters ?? [];
$fq = $filters['q'] ?? '';
$fstatut = $filters['statut'] ?? '';
$fdu = $filters['du'] ?? '';
$fau = $filters['au'] ?? '';
$lateOnly = $lateOnly ?? false;
?>
<div class="layout">
    <?php require __DIR__ . '/../partials/nav.php'; ?>
    <div class="content">
    <main class="orders-page">
        <header class="page-head">
            <div class="page-head-title">
                <span class="page-head-icon" aria-hidden="true">🛍️</span>
                <div>
                    <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
                    <p class="page-sub">Suivez vos commandes et consultez leur statut</p>
                </div>
            </div>
        </header>

        <form class="orders-filters" method="get" role="search">
            <?php if ($lateOnly): ?>
                <input type="hidden" name="en_retard" value="1">
            <?php endif; ?>
            <label class="search">
                <span class="sr-only">Rechercher une commande</span>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.6-3.6"/></svg>
                <input type="search" name="q" value="<?= htmlspecialchars($fq, ENT_QUOTES, 'UTF-8') ?>" placeholder="Rechercher une commande...">
            </label>
            <label class="select">
                <span class="sr-only">Statut</span>
                <select name="statut">
                    <option value="">Tous les statuts</option>
                    <?php foreach ($statusLabels as $key => $label): ?>
                        <option value="<?= $key ?>"<?= $fstatut === $key ? ' selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="date-range">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M8 3v4M16 3v4M3.5 10h17"/></svg>
                <label><span class="sr-only">Du</span><input type="date" name="du" value="<?= htmlspecialchars($fdu, ENT_QUOTES, 'UTF-8') ?>"></label>
                <span aria-hidden="true">—</span>
                <label><span class="sr-only">Au</span><input type="date" name="au" value="<?= htmlspecialchars($fau, ENT_QUOTES, 'UTF-8') ?>"></label>
            </div>
            <button class="button button-dark" type="submit">Appliquer</button>
        </form>

        <?php if ($lateOnly): ?>
            <p class="message" role="status">Affichage des commandes en brouillon attendant une validation depuis au moins <?= LATE_ORDER_MINUTES ?> minutes.</p>
            <p><a class="button button-secondary" href="/admin/commandes">Afficher toutes les commandes</a></p>
        <?php endif; ?>

        <?php if ($message !== null): ?>
            <p class="message" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php if ($commandes === []): ?>
            <p class="orders-empty"><?= htmlspecialchars($emptyMessage, ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <?php foreach ($commandes as $commande): ?>
                <?php
                $id = (int) $commande['id'];
                $statut = (string) $commande['statut'];
                $detailUrl = $detailBase . '/' . $id . '?' . http_build_query(['retour' => $listUrl]);
                $nb = isset($commande['nb_articles']) ? (int) $commande['nb_articles'] : null;
                $createdAt = appDateTimeFromUtc($commande['created_at']);
                ?>
                <section class="order" aria-labelledby="commande-<?= $id ?>">
                    <span class="order-thumb" aria-hidden="true">🛒</span>

                    <div class="order-main">
                        <h2 id="commande-<?= $id ?>">
                            <a class="order-link" href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>">Commande du <?= htmlspecialchars($createdAt->format('d/m/Y'), ENT_QUOTES, 'UTF-8') ?></a>
                        </h2>
                        <p class="order-meta">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M8 3v4M16 3v4M3.5 10h17"/></svg>
                            <time datetime="<?= htmlspecialchars($createdAt->format(DateTimeInterface::ATOM), ENT_QUOTES, 'UTF-8') ?>">à <?= htmlspecialchars($createdAt->format('H:i'), ENT_QUOTES, 'UTF-8') ?></time>
                        </p>
                        <?php if ($nb !== null): ?>
                            <p class="order-meta">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h4v16H4zM10 4h4v16h-4z"/><path d="m16 6 3.8-1 2.2 14.5-3.8 1z"/></svg>
                                <?= $nb ?> article<?= $nb > 1 ? 's' : '' ?>
                            </p>
                        <?php endif; ?>
                        <?php if ($adminMode): ?>
                            <p class="order-meta order-member"><?= htmlspecialchars($commande['membre_nom'], ENT_QUOTES, 'UTF-8') ?>
                                — <?= htmlspecialchars($commande['membre_email'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                    </div>

                    <span class="status status-<?= htmlspecialchars($statut, ENT_QUOTES, 'UTF-8') ?>">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><?= $statusIcons[$statut] ?? $statusIcons['validated'] ?></svg>
                        <?= htmlspecialchars($statusLabels[$statut] ?? $statut, ENT_QUOTES, 'UTF-8') ?>
                    </span>

                    <p class="total">Total : <?= number_format((int) $commande['total_ar'], 0, ',', ' ') ?> Ar</p>

                    <a class="button detail-btn" href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>" aria-label="Voir le détail de la commande">
                        Voir le détail
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                    </a>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>

    </main>
    </div>
</div>
</body>
</html>
