<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        body { margin: 0; color: #202a35; font: 16px/1.5 sans-serif; }
        main { max-width: 900px; margin: 40px auto; padding: 0 20px; }
        h1 { margin-bottom: 20px; }
        .summary { display: flex; flex-wrap: wrap; gap: 10px 24px; align-items: center; margin-bottom: 24px; }
        .status { padding: 4px 10px; background: #f1f5f7; }
        .admin-actions { display: flex; flex-wrap: wrap; gap: 10px; margin: 20px 0; }
        .admin-actions form { margin: 0; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th, td { padding: 10px 12px; border-bottom: 1px solid #d8dee5; }
        th { background: #f1f5f7; }
        .total { margin-top: 20px; text-align: right; font-size: 1.15rem; font-weight: 700; }
        .button { display: inline-block; margin-top: 16px; padding: 8px 14px; color: #fff; background: #506170; text-decoration: none; }
        .admin-actions .button { margin-top: 0; border: 0; font: inherit; cursor: pointer; }
        .button-validate { background: #176b5b; }
        .button-cancel { background: #a33b32; }
        .notice { padding: 10px 14px; border-left: 4px solid #176b5b; background: #edf7f4; }
        @media (max-width: 600px) {
            main { margin: 28px auto; padding: 0 16px; }
            th, td { padding: 8px 6px; }
        }
    </style>
</head>
<body>
    <main>
        <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if (!empty($message)): ?>
            <p class="notice" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <p class="notice" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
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
            ];
            ?>
            <div class="summary">
                <span class="status"><?= htmlspecialchars($statusLabels[$commande['statut']] ?? $commande['statut'], ENT_QUOTES, 'UTF-8') ?></span>
                <time datetime="<?= htmlspecialchars($commande['created_at'], ENT_QUOTES, 'UTF-8') ?>">
                    Passée le <?= htmlspecialchars(date('d/m/Y H:i', strtotime($commande['created_at'])), ENT_QUOTES, 'UTF-8') ?>
                </time>
                <?php if ($isAdmin): ?>
                    <span>Client : <?= htmlspecialchars($commande['membre_nom'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($commande['membre_email'], ENT_QUOTES, 'UTF-8') ?>)</span>
                <?php endif; ?>
            </div>

            <?php if ($isAdmin && $commande['statut'] === 'draft'): ?>
                <div class="admin-actions">
                    <form method="post" action="/admin/commandes/<?= (int) $commande['id'] ?>/valider">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="return_to" value="/commandes/<?= (int) $commande['id'] ?>">
                        <button class="button button-validate" type="submit">Valider la commande</button>
                    </form>
                    <form method="post" action="/admin/commandes/<?= (int) $commande['id'] ?>/annuler">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="return_to" value="/commandes/<?= (int) $commande['id'] ?>">
                        <button class="button button-cancel" type="submit">Annuler la commande</button>
                    </form>
                </div>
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

            <p class="total">Total : <?= number_format((int) $commande['total_ar'], 0, ',', ' ') ?> Ar</p>
        <?php endif; ?>

        <a class="button" href="<?= $isAdmin ? '/admin/commandes' : '/commandes' ?>"><?= $isAdmin ? 'Retour aux commandes' : 'Retour à mes commandes' ?></a>
    </main>
</body>
</html>
