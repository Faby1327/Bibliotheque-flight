<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        body { margin: 0; color: #202a35; font: 16px/1.5 sans-serif; }
        main { max-width: 900px; margin: 40px auto; padding: 0 20px; }
        h1 { margin-bottom: 24px; }
        .order { margin-bottom: 20px; padding: 18px; border: 1px solid #d8dee5; }
        .order-header { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px 20px; margin-bottom: 14px; }
        .order-header h2 { margin: 0; font-size: 1.15rem; }
        .status { padding: 3px 9px; background: #f1f5f7; }
        .order-summary { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px 20px; }
        .total { margin: 0; font-weight: 700; }
        .message { padding: 10px 14px; margin-bottom: 20px; border-left: 4px solid #176b5b; background: #edf7f4; }
        .button { display: inline-block; margin-top: 16px; padding: 8px 14px; color: #fff; background: #506170; text-decoration: none; }
        .order-link { color: #176b5b; font-weight: 600; }
        @media (max-width: 600px) {
            main { margin: 28px auto; padding: 0 16px; }
            .order { padding: 12px; }
        }
    </style>
</head>
<body>
    <main>
        <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>

        <?php if ($message !== null): ?>
            <p class="message" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php if ($commandes === []): ?>
            <p><?= htmlspecialchars($emptyMessage, ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <?php foreach ($commandes as $commande): ?>
                <?php
                $statusLabels = [
                    'draft' => 'Brouillon',
                    'validated' => 'Validée',
                    'delivered' => 'Livrée',
                    'cancelled' => 'Annulée',
                    'rejected' => 'Refusée par l’admin',
                ];
                ?>
                <section class="order" aria-labelledby="commande-<?= (int) $commande['id'] ?>">
                    <div class="order-header">
                        <h2 id="commande-<?= (int) $commande['id'] ?>">
                            <a class="order-link" href="<?= htmlspecialchars($detailBase, ENT_QUOTES, 'UTF-8') ?>/<?= (int) $commande['id'] ?>">
                                Commande #<?= (int) $commande['id'] ?>
                            </a>
                        </h2>
                        <span class="status"><?= htmlspecialchars($statusLabels[$commande['statut']] ?? $commande['statut'], ENT_QUOTES, 'UTF-8') ?></span>
                        <time datetime="<?= htmlspecialchars($commande['created_at'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars(date('d/m/Y H:i', strtotime($commande['created_at'])), ENT_QUOTES, 'UTF-8') ?>
                        </time>
                    </div>
                    <div class="order-summary">
                        <p class="total">Total : <?= number_format((int) $commande['total_ar'], 0, ',', ' ') ?> Ar</p>
                        <?php if ($adminMode): ?>
                            <p><?= htmlspecialchars($commande['membre_nom'], ENT_QUOTES, 'UTF-8') ?>
                                — <?= htmlspecialchars($commande['membre_email'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                    </div>
                    <a class="order-link" href="<?= htmlspecialchars($detailBase, ENT_QUOTES, 'UTF-8') ?>/<?= (int) $commande['id'] ?>">Voir le détail de la commande</a>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>

        <a class="button" href="/livres">Retour au catalogue</a>
    </main>
</body>
</html>
