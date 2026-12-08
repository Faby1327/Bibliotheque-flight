<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        body { margin: 0; color: #202a35; font: 16px/1.5 sans-serif; }
        main { max-width: 1180px; margin: 40px auto; padding: 0 20px; }
        h1 { margin: 0 0 24px; }
        nav { display: flex; flex-wrap: wrap; gap: 12px 20px; align-items: center; margin-bottom: 24px; padding-bottom: 16px; border-bottom: 1px solid #d8dee5; }
        nav form { margin-left: auto; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th, td { padding: 12px; border-bottom: 1px solid #d8dee5; vertical-align: top; }
        th { background: #f1f5f7; }
        .status { display: inline-block; padding: 4px 9px; background: #f1f5f7; }
        .actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .actions form { margin: 0; }
        .button { display: inline-block; padding: 7px 11px; border: 0; color: #fff; background: #176b5b; text-decoration: none; font: inherit; cursor: pointer; }
        .button-secondary { background: #506170; }
        .button-danger { background: #a33b32; }
        .message { padding: 10px 14px; border-left: 4px solid #176b5b; background: #edf7f4; }
        .error { padding: 10px 14px; border-left: 4px solid #b42318; background: #fff1f0; }
        @media (max-width: 650px) {
            main { margin: 28px auto; padding: 0 16px; }
            th, td { padding: 9px 7px; }
            nav form { margin-left: 0; }
        }
    </style>
</head>
<body>
    <main>
        <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
        <nav aria-label="Navigation administration">
            <a href="/">Accueil</a>
            <a href="/admin/commandes" aria-current="page">Commandes</a>
            <a href="/livres">Catalogue</a>
            <form method="post" action="/deconnexion">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <button class="button button-secondary" type="submit">Se déconnecter</button>
            </form>
        </nav>

        <?php if ($message !== null): ?>
            <p class="message" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if ($error !== null): ?>
            <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php if ($commandes === []): ?>
            <p>Aucune commande n’a encore été envoyée.</p>
        <?php else: ?>
            <?php $statusLabels = ['draft' => 'En attente', 'validated' => 'Validée', 'delivered' => 'Livrée', 'cancelled' => 'Annulée']; ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Commande</th>
                            <th scope="col">Utilisateur</th>
                            <th scope="col">Articles</th>
                            <th scope="col">Date</th>
                            <th scope="col">Total</th>
                            <th scope="col">Statut</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($commandes as $commande): ?>
                            <tr>
                                <td><a href="/commandes/<?= (int) $commande['id'] ?>">#<?= (int) $commande['id'] ?></a></td>
                                <td>
                                    <?= htmlspecialchars($commande['membre_nom'], ENT_QUOTES, 'UTF-8') ?><br>
                                </td>
                                <td><?= htmlspecialchars($commande['articles'] ?: 'Aucun article', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($commande['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= number_format((int) $commande['total_ar'], 0, ',', ' ') ?> Ar</td>
                                <td><span class="status"><?= htmlspecialchars($statusLabels[$commande['statut']] ?? $commande['statut'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td>
                                    <div class="actions">
                                        <a class="button button-secondary" href="/commandes/<?= (int) $commande['id'] ?>">Détail</a>
                                        <?php if ($commande['statut'] === 'draft'): ?>
                                            <form method="post" action="/admin/commandes/<?= (int) $commande['id'] ?>/valider">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="return_to" value="/admin/commandes">
                                                <button class="button" type="submit">Valider</button>
                                            </form>
                                            <form method="post" action="/admin/commandes/<?= (int) $commande['id'] ?>/annuler">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="return_to" value="/admin/commandes">
                                                <button class="button button-danger" type="submit">Annuler</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
