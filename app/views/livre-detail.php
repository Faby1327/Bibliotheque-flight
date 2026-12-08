<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        body { margin: 0; color: #202a35; font: 16px/1.5 sans-serif; }
        main { max-width: 700px; margin: 40px auto; padding: 0 20px; }
        h1 { margin-bottom: 24px; }
        dl { display: grid; grid-template-columns: max-content 1fr; gap: 8px 16px; }
        dt { font-weight: 600; }
        dd { margin: 0; }
        .message { padding: 10px 14px; margin-bottom: 20px; border-left: 4px solid #176b5b; background: #edf7f4; }
        .error { padding: 10px 14px; margin-bottom: 20px; border-left: 4px solid #b42318; background: #fff1f0; }
        .actions { display: flex; gap: 10px; align-items: center; margin: 24px 0; }
        .button { display: inline-block; padding: 9px 14px; border: 0; color: #fff; background: #176b5b; text-decoration: none; cursor: pointer; font: inherit; }
        .button:hover { background: #105244; }
        .button-secondary { background: #506170; }
        .button-secondary:hover { background: #3e4c58; }
        .button-danger { background: #b42318; }
        .button-danger:hover { background: #912018; }
        .actions form { margin: 0; }
    </style>
</head>
<body>
    <main>
        <?php if (!empty($message)): ?>
            <p class="message"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if ($livre === null): ?>
            <h1>Livre introuvable</h1>
            <p>Ce livre n'existe pas dans le catalogue.</p>
        <?php else: ?>
            <h1><?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?></h1>
            <dl>
                <dt>Auteur</dt>
                <dd><?= htmlspecialchars($livre['auteur'], ENT_QUOTES, 'UTF-8') ?></dd>
                <dt>Catégorie</dt>
                <dd><?= htmlspecialchars($livre['categorie'], ENT_QUOTES, 'UTF-8') ?></dd>
                <dt>Prix</dt>
                <dd><?= number_format((int) $livre['prix'], 0, ',', ' ') ?> Ar</dd>
                <?php if (!empty($livre['description'])): ?>
                    <dt>Description</dt>
                    <dd><?= htmlspecialchars($livre['description'], ENT_QUOTES, 'UTF-8') ?></dd>
                <?php endif; ?>
            </dl>
            <?php if (($_SESSION['auth_user']['role'] ?? null) === 'admin'): ?>
                <div class="actions">
                    <a class="button" href="/livres/<?= (int) $livre['id'] ?>/modifier">Modifier</a>
                    <form method="post" action="/livres/<?= (int) $livre['id'] ?>/supprimer"
                          onsubmit="return confirm('Confirmer la suppression de ce livre ?');">
                        <button class="button button-danger" type="submit">Supprimer</button>
                    </form>
                </div>
            <?php elseif (($_SESSION['auth_user']['role'] ?? null) === 'membre'): ?>
                <div class="actions">
                    <a class="button" href="/commandes/nouvelle?livre_id=<?= (int) $livre['id'] ?>">Commander ce livre</a>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        <a class="button button-secondary" href="/livres">Retour au catalogue</a>
    </main>
</body>
</html>