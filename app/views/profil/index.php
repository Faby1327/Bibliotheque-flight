<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> - Librairie</title>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
<div class="layout">
    <?php require __DIR__ . '/../partials/nav.php'; ?>
    <div class="content">
        <main class="wide">
            <header class="page-head">
                <div class="page-head-title">
                    <span class="page-head-icon" aria-hidden="true">👤</span>
                    <div>
                        <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
                        <p class="page-sub">Consultez et mettez à jour les informations de votre compte.</p>
                    </div>
                </div>
            </header>

            <?php if ($message !== null): ?>
                <p class="message" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <?php if ($error !== null): ?>
                <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <section class="panel">
                <p>Type de compte :
                    <strong><?= ($user['role'] ?? '') === 'admin' ? 'Administrateur' : 'Membre' ?></strong>
                </p>

                <form class="form-card" method="post" action="/profil">
                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                    <label for="nom">Nom
                        <input id="nom" name="nom" type="text" autocomplete="name" maxlength="120"
                               value="<?= htmlspecialchars($nom, ENT_QUOTES, 'UTF-8') ?>"
                               aria-invalid="<?= isset($errors['nom']) ? 'true' : 'false' ?>"
                               <?= isset($errors['nom']) ? 'aria-describedby="nom-error"' : '' ?> required>
                        <?php if (isset($errors['nom'])): ?>
                            <span class="field-error" id="nom-error" role="alert">
                                <?= htmlspecialchars($errors['nom'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        <?php endif; ?>
                    </label>

                    <label for="email">Adresse e-mail
                        <input id="email" name="email" type="email" autocomplete="email" maxlength="254"
                               value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                               aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>"
                               <?= isset($errors['email']) ? 'aria-describedby="email-error"' : '' ?> required>
                        <?php if (isset($errors['email'])): ?>
                            <span class="field-error" id="email-error" role="alert">
                                <?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        <?php endif; ?>
                    </label>

                    <div class="actions">
                        <button class="button button-primary" type="submit">Enregistrer les modifications</button>
                        <a class="button button-secondary" href="/livres">Retour au catalogue</a>
                    </div>
                </form>
            </section>
        </main>
    </div>
</div>
</body>
</html>
