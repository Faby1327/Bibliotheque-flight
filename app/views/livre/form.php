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

        <form class="panel form-card" method="post" action="<?= $action ?>"
              onsubmit="return confirm('<?= htmlspecialchars($confirmation, ENT_QUOTES, 'UTF-8') ?>');">
            <label>
                Titre
                <input type="text" name="titre" value="<?= htmlspecialchars($old['titre'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                <?php if (!empty($errors['titre'])): ?>
                    <span class="field-error" role="alert"><?= htmlspecialchars($errors['titre'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </label>

            <label>
                Auteur
                <input type="text" name="auteur" value="<?= htmlspecialchars($old['auteur'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                <?php if (!empty($errors['auteur'])): ?>
                    <span class="field-error" role="alert"><?= htmlspecialchars($errors['auteur'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </label>

            <label>
                Prix (Ar)
                <input type="number" name="prix" min="0" step="1"
                       value="<?= htmlspecialchars((string) ($old['prix'] ?? '0'), ENT_QUOTES, 'UTF-8') ?>" required>
                <?php if (!empty($errors['prix'])): ?>
                    <span class="field-error" role="alert"><?= htmlspecialchars($errors['prix'], ENT_QUOTES, 'UTF-8') ?></span>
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
                    <span class="field-error" role="alert"><?= htmlspecialchars($errors['categorie_id'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </label>

            <label>
                Description
                <textarea name="description"><?= htmlspecialchars($old['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </label>

            <div class="actions">
                <button class="button button-primary" type="submit"><?= $livre === null ? 'Ajouter' : 'Modifier' ?></button>
                <a class="button button-secondary" href="/livres">Annuler</a>
            </div>
        </form>
    </main>
    </div>
</div>
</body>
</html>
