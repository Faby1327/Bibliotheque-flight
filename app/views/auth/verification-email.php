<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
<div class="auth-page">
    <aside class="auth-brand" aria-label="Librairie">
        <p class="name">Librairie</p>
        <span class="underline"></span>
        <p class="tagline">Découvrez notre collection de livres</p>
    </aside>
    <main class="auth-main">
        <section class="auth-card">
            <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
            <?php if (!empty($error)): ?>
                <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php elseif ($validToken): ?>
                <p class="subtitle">Confirmez cette adresse pour activer le compte ou terminer son changement.</p>
                <form method="post" action="/verification-email">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                    <button class="button button-primary submit" type="submit">Confirmer mon adresse</button>
                </form>
            <?php else: ?>
                <p class="error" role="alert">Ce lien est invalide, expiré ou déjà utilisé.</p>
            <?php endif; ?>
            <nav class="auth-links">
                <a href="/connexion">Retour à la connexion</a>
            </nav>
        </section>
    </main>
</div>
<script src="/js/app.js" defer></script>
</body>
</html>