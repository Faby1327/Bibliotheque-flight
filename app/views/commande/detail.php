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
            ?>
            <div class="summary">
                <span class="status status-<?= htmlspecialchars($commande['statut'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$commande['statut']] ?? $commande['statut'], ENT_QUOTES, 'UTF-8') ?></span>
                <time datetime="<?= htmlspecialchars($commande['created_at'], ENT_QUOTES, 'UTF-8') ?>">
                    Passée le <?= htmlspecialchars(date('d/m/Y H:i', strtotime($commande['created_at'])), ENT_QUOTES, 'UTF-8') ?>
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

            <?php if ($commande['statut'] === 'draft' && $isAdmin): ?>
                <div class="actions">
                    <form method="post" action="/admin/commandes/<?= (int) $commande['id'] ?>/valider">
                        <button class="button button-primary" type="submit">Valider la commande</button>
                    </form>
                    <form method="post" action="/admin/commandes/<?= (int) $commande['id'] ?>/refuser"
                          onsubmit="return confirm('Refuser cette commande ?')">
                        <button class="button button-danger button-outline-danger" type="submit">Refuser la commande</button>
                    </form>
                </div>
            <?php elseif ($commande['statut'] === 'draft'): ?>
                <div class="actions">
                    <a class="button" href="/commandes/<?= (int) $commande['id'] ?>/modifier">Modifier le brouillon</a>
                    <form method="post" action="/commandes/<?= (int) $commande['id'] ?>/annuler"
                          onsubmit="return confirm('Retirer cette demande avant sa validation ?')">
                        <button class="button button-primary" type="submit">Retirer ma demande</button>
                    </form>
                </div>
            <?php elseif ($commande['statut'] === 'validated' && $isAdmin): ?>
                <div class="actions">
                    <form method="post" action="/admin/commandes/<?= (int) $commande['id'] ?>/livrer"
                          onsubmit="return confirm('Marquer cette commande comme livrée ?')">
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
