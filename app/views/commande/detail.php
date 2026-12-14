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
    <main class="orders-page">
        <?php
        $breadcrumbs = [[
            'label' => $isAdmin ? 'Gestion des commandes' : 'Mes commandes',
            'url' => $backUrl,
        ], ['label' => $title]];
        require __DIR__ . '/../partials/breadcrumbs.php';
        ?>
        <header class="page-head">
            <div class="page-head-title">
                <span class="page-head-icon" aria-hidden="true">🛍️</span>
                <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
            </div>
            <a class="button back-btn" href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
                <?= $isAdmin ? 'Retour à la gestion des commandes' : 'Retour à mes commandes' ?>
            </a>
        </header>

        <?php if ($message !== null): ?>
            <p class="message" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php if ($commande === null): ?>
            <p>Cette commande n’existe pas ou ne vous appartient pas.</p>
        <?php else: ?>
            <?php
            $statusLabels = [
                'draft' => 'Brouillon',
                'validated' => 'Validée',
                'delivered' => 'Livrée',
                'cancelled' => 'Annulée',
                'rejected' => 'Refusée par l’admin',
            ];
            $createdAt = appDateTimeFromUtc($commande['created_at']);
            ?>
            <div class="summary">
                <span class="status status-<?= htmlspecialchars($commande['statut'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$commande['statut']] ?? $commande['statut'], ENT_QUOTES, 'UTF-8') ?></span>
                <time datetime="<?= htmlspecialchars($createdAt->format(DateTimeInterface::ATOM), ENT_QUOTES, 'UTF-8') ?>">
                    Passée le <?= htmlspecialchars($createdAt->format('d/m/Y H:i'), ENT_QUOTES, 'UTF-8') ?>
                </time>
            </div>

            <?php if ($isAdmin): ?>
                <p>Membre : <?= htmlspecialchars($commande['membre_nom'], ENT_QUOTES, 'UTF-8') ?>
                    — <?= htmlspecialchars($commande['membre_email'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <?php if ($commande['lignes'] === []): ?>
                <p>Cette commande ne contient aucune ligne.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Livre</th>
                                <th scope="col">Quantité</th>
                                <th scope="col">Prix unitaire</th>
                                <th scope="col">Sous-total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($commande['lignes'] as $ligne): ?>
                                <tr>
                                    <td><?= htmlspecialchars($ligne['titre_livre'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= (int) $ligne['quantite'] ?></td>
                                    <td><?= number_format((int) $ligne['prix_unitaire_ar'], 0, ',', ' ') ?> Ar</td>
                                    <td><?= number_format((int) $ligne['quantite'] * (int) $ligne['prix_unitaire_ar'], 0, ',', ' ') ?> Ar</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <p class="total order-detail-total">Total : <?= number_format((int) $commande['total_ar'], 0, ',', ' ') ?> Ar</p>

            <section class="panel">
                <h2>Historique des statuts</h2>
                <?php if ($commande['historique_statuts'] === []): ?>
                    <p>Aucun historique disponible pour cette commande.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">Date</th>
                                    <th scope="col">Ancien statut</th>
                                    <th scope="col">Nouveau statut</th>
                                    <th scope="col">Utilisateur</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($commande['historique_statuts'] as $changement): ?>
                                    <?php $changedAt = appDateTimeFromUtc($changement['created_at']); ?>
                                    <tr>
                                        <td>
                                            <time datetime="<?= htmlspecialchars($changedAt->format(DateTimeInterface::ATOM), ENT_QUOTES, 'UTF-8') ?>">
                                                <?= htmlspecialchars($changedAt->format('d/m/Y H:i'), ENT_QUOTES, 'UTF-8') ?>
                                            </time>
                                        </td>
                                        <td>
                                            <?= $changement['ancien_statut'] === null
                                                ? '—'
                                                : htmlspecialchars($statusLabels[$changement['ancien_statut']] ?? $changement['ancien_statut'], ENT_QUOTES, 'UTF-8') ?>
                                        </td>
                                        <td><?= htmlspecialchars($statusLabels[$changement['nouveau_statut']] ?? $changement['nouveau_statut'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($changement['utilisateur_nom'], ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <?php if ($commande['statut'] === 'draft' && $isAdmin): ?>
                <div class="actions">
                    <form method="post" action="/admin/commandes/<?= (int) $commande['id'] ?>/valider">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="retour" value="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>">
                        <button class="button button-primary" type="submit">Valider la commande</button>
                    </form>
                    <form method="post" action="/admin/commandes/<?= (int) $commande['id'] ?>/refuser"
                          onsubmit="return confirm('Refuser cette commande ?')">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="retour" value="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>">
                        <button class="button button-danger button-outline-danger" type="submit">Refuser la commande</button>
                    </form>
                </div>
            <?php elseif ($commande['statut'] === 'draft'): ?>
                <div class="actions">
                    <a class="button" href="/commandes/<?= (int) $commande['id'] ?>/modifier?<?= htmlspecialchars(http_build_query(['retour' => $backUrl]), ENT_QUOTES, 'UTF-8') ?>">Modifier le brouillon</a>
                    <form method="post" action="/commandes/<?= (int) $commande['id'] ?>/annuler"
                          onsubmit="return confirm('Retirer cette demande avant sa validation ?')">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="retour" value="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>">
                        <button class="button button-primary" type="submit">Retirer ma demande</button>
                    </form>
                </div>
            <?php elseif ($commande['statut'] === 'validated' && $isAdmin): ?>
                <div class="actions">
                    <form method="post" action="/admin/commandes/<?= (int) $commande['id'] ?>/livrer"
                          onsubmit="return confirm('Marquer cette commande comme livrée ?')">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="retour" value="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>">
                        <button class="button button-primary" type="submit">Livrer la commande</button>
                    </form>
                </div>
            <?php endif; ?>
        <?php endif; ?>

    </main>
    </div>
</div>
</body>
</html>
