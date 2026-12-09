<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        body { margin: 0; color: #202a35; font: 16px/1.5 sans-serif; }
        main { max-width: 700px; margin: 40px auto; padding: 0 20px; }
        form { display: grid; gap: 16px; }
        label { display: grid; gap: 6px; font-weight: 600; }
        input, select, textarea { box-sizing: border-box; width: 100%; padding: 10px; border: 1px solid #aeb8c2; font: inherit; }
        textarea { min-height: 120px; resize: vertical; }
        .actions { display: flex; gap: 10px; }
        .button { padding: 9px 14px; border: 0; color: #fff; background: #176b5b; text-decoration: none; cursor: pointer; }
        .button-secondary { background: #506170; }
        .error { margin: 0; color: #b42318; font-size: 14px; }
    </style>
</head>
<body>
    <main>
        <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if (!empty($error)): ?>
            <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php
        $action = $livre === null
            ? '/livres'
            : '/livres/' . (int) $livre['id'] . '/modifier';
        $confirmation = $livre === null
            ? 'Confirmer l’ajout de ce livre ?'
            : 'Confirmer la modification de ce livre ?';
        ?>

        <form method="post" action="<?= $action ?>"
              onsubmit="return confirm('<?= htmlspecialchars($confirmation, ENT_QUOTES, 'UTF-8') ?>');">
            <label>
                Titre
                <input type="text" name="titre" value="<?= htmlspecialchars($old['titre'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                <?php if (!empty($errors['titre'])): ?>
                    <span class="error" role="alert"><?= htmlspecialchars($errors['titre'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </label>

            <label>
                Auteur
                <input type="text" name="auteur" value="<?= htmlspecialchars($old['auteur'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                <?php if (!empty($errors['auteur'])): ?>
                    <span class="error" role="alert"><?= htmlspecialchars($errors['auteur'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </label>

            <label>
                Prix (Ar)
                <input type="number" name="prix" min="0" step="1"
                       value="<?= htmlspecialchars((string) ($old['prix'] ?? '0'), ENT_QUOTES, 'UTF-8') ?>" required>
                <?php if (!empty($errors['prix'])): ?>
                    <span class="error" role="alert"><?= htmlspecialchars($errors['prix'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </label>

            <label>
                Catégorie
                <select name="categorie_id" required>
                    <option value="">Choisir une catégorie</option>
                    <?php foreach ($categories as $categorie): ?>
                        <option value="<?= (int) $categorie['id'] ?>"
                                <?= (int) ($old['categorie_id'] ?? 0) === (int) $categorie['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($categorie['nom'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['categorie_id'])): ?>
                    <span class="error" role="alert"><?= htmlspecialchars($errors['categorie_id'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </label>

            <label>
                Description
                <textarea name="description"><?= htmlspecialchars($old['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </label>

            <div class="actions">
                <button class="button" type="submit"><?= $livre === null ? 'Ajouter' : 'Modifier' ?></button>
                <a class="button button-secondary" href="/livres">Annuler</a>
            </div>
        </form>
    </main>
</body>
</html>
