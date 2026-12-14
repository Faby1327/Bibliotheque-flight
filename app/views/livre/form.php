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
    <main class="form-page">
        <?php
        $detailUrl = $livre === null
            ? $returnUrl
            : '/livres/' . (int) $livre['id'] . '?' . http_build_query(['retour' => $returnUrl]);
        $breadcrumbs = [['label' => 'Catalogue', 'url' => $returnUrl]];
        if ($livre !== null) {
            $breadcrumbs[] = ['label' => $livre['titre'], 'url' => $detailUrl];
        }
        $breadcrumbs[] = ['label' => $title];
        require __DIR__ . '/../partials/breadcrumbs.php';
        ?>
        <header class="form-head">
            <div class="form-head-title">
                <span class="form-head-icon" aria-hidden="true">📚</span>
                <div>
                    <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
                    <p class="page-sub"><?= $livre === null
                        ? 'Renseignez les informations du livre à ajouter à votre collection.'
                        : 'Modifiez les informations de ce livre.' ?></p>
                </div>
            </div>
            <a class="button button-secondary back-btn" href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
                Retour au catalogue
            </a>
        </header>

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
        $coverName = $livre['couverture'] ?? null;
        $coverUrl = is_string($coverName) && preg_match('/\A[a-zA-Z0-9._-]+\.(?:jpe?g|png|webp)\z/i', $coverName)
            ? '/images/livres/' . rawurlencode($coverName)
            : null;
        ?>

        <form class="panel book-form" method="post" enctype="multipart/form-data" action="<?= $action ?>"
              onsubmit="return confirm('<?= htmlspecialchars($confirmation, ENT_QUOTES, 'UTF-8') ?>');">
            <input type="hidden" name="retour" value="<?= htmlspecialchars($returnUrl, ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-row">
                <span class="form-icon" aria-hidden="true">📖</span>
                <label>
                    Titre
                    <input type="text" name="titre" placeholder="Entrez le titre du livre..."
                           value="<?= htmlspecialchars($old['titre'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                    <?php if (!empty($errors['titre'])): ?>
                        <span class="field-error" role="alert"><?= htmlspecialchars($errors['titre'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </label>
            </div>

            <div class="form-row">
                <span class="form-icon" aria-hidden="true">👤</span>
                <label>
                    Auteur
                    <input type="text" name="auteur" placeholder="Entrez le nom de l'auteur..."
                           value="<?= htmlspecialchars($old['auteur'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                    <?php if (!empty($errors['auteur'])): ?>
                        <span class="field-error" role="alert"><?= htmlspecialchars($errors['auteur'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </label>
            </div>

            <div class="form-row">
                <span class="form-icon" aria-hidden="true">🏷️</span>
                <label>
                    Prix (Ar)
                    <input type="number" name="prix" min="0" step="1"
                           value="<?= htmlspecialchars((string) ($old['prix'] ?? '0'), ENT_QUOTES, 'UTF-8') ?>" required>
                    <?php if (!empty($errors['prix'])): ?>
                        <span class="field-error" role="alert"><?= htmlspecialchars($errors['prix'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </label>
            </div>

            <div class="form-row">
                <span class="form-icon" aria-hidden="true">📦</span>
                <label>
                    Nombre d’exemplaires en stock
                    <input type="number" name="stock" min="0" step="1"
                           value="<?= htmlspecialchars((string) ($old['stock'] ?? 0), ENT_QUOTES, 'UTF-8') ?>" required>
                    <?php if (!empty($errors['stock'])): ?>
                        <span class="field-error" role="alert"><?= htmlspecialchars($errors['stock'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </label>
            </div>

            <div class="form-row">
                <span class="form-icon" aria-hidden="true">📁</span>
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
            </div>

            <div class="form-row">
                <span class="form-icon" aria-hidden="true">📄</span>
                <label>
                    Description
                    <textarea name="description" placeholder="Décrivez brièvement le livre..."><?= htmlspecialchars($old['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                </label>
            </div>

            <div class="form-row">
                <span class="form-icon" aria-hidden="true">📷</span>
                <label>
                    Photo de couverture (facultatif)
                    <input id="cover-file" type="file" name="couverture" accept="image/jpeg,image/png,image/webp">
                    <span class="field-hint">JPG, PNG ou WebP, 5 Mo maximum.</span>
                    <?php if (!empty($errors['couverture'])): ?>
                        <span class="field-error" role="alert"><?= htmlspecialchars($errors['couverture'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                    <img
                        id="cover-preview"
                        class="cover-preview"
                        src="<?= $coverUrl === null ? '' : htmlspecialchars($coverUrl, ENT_QUOTES, 'UTF-8') ?>"
                        alt="Aperçu de la couverture<?= $coverName ? ' de ' . htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') : '' ?>"
                        <?= $coverUrl === null ? 'hidden' : '' ?>
                    >
                </label>
            </div>

            <div class="actions">
                <button class="button button-primary" type="submit">
                    <?php if ($livre === null): ?>
                        <svg class=" form-submit-add" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14"/></svg>
                    <?php else: ?>
                        <svg class=" form-submit-edit" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m14 5 5 5M4 20l4.5-1 11-11a2.1 2.1 0 0 0-3-3l-11 11L4 20Z"/></svg>
                    <?php endif; ?>
                    <?= $livre === null ? 'Ajouter' : 'Modifier' ?>
                </button>
                <a class="button button-secondary" href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>">
                    Annuler
                </a>
            </div>
        </form>
    </main>
    </div>
</div>
<script>
    const coverInput = document.getElementById('cover-file');
    const coverPreview = document.getElementById('cover-preview');
    if (coverInput && coverPreview) {
        coverInput.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (file && file.type.startsWith('image/')) {
                coverPreview.src = URL.createObjectURL(file);
                coverPreview.hidden = false;
                coverPreview.alt = 'Aperçu de la photo sélectionnée';
            }
        });
    }
</script>
</body>
</html>
