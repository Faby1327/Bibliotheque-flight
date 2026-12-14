<!doctype html>
<html lang="<?= htmlspecialchars(appLanguage(), ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars(appText($title), ENT_QUOTES, 'UTF-8') ?> - <?= htmlspecialchars(appText('Librairie'), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
<div class="layout">
    <?php require __DIR__ . '/../partials/nav.php'; ?>
    <div class="content">
        <main class="wide">
            <?php
            $breadcrumbs = [
                ['label' => 'Catalogue', 'url' => '/livres'],
                ['label' => appText('Mon profil')],
            ];
            require __DIR__ . '/../partials/breadcrumbs.php';
            ?>
            <header class="page-head">
                <div class="page-head-title">
                    <span class="page-head-icon" aria-hidden="true">👤</span>
                    <div>
                        <h1><?= htmlspecialchars(appText($title), ENT_QUOTES, 'UTF-8') ?></h1>
                        <p class="page-sub"><?= htmlspecialchars(appText('Consultez et mettez à jour les informations de votre compte.'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>
            </header>

            <?php if ($message !== null): ?>
                <p class="message" role="status"><?= htmlspecialchars(appText($message), ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <?php if ($error !== null): ?>
                <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <section class="panel">
                <p><?= htmlspecialchars(appText('Type de compte :'), ENT_QUOTES, 'UTF-8') ?>
                    <strong><?= htmlspecialchars(appText(($user['role'] ?? '') === 'admin' ? 'Administrateur' : 'Membre'), ENT_QUOTES, 'UTF-8') ?></strong>
                </p>

                <form class="form-card" method="post" action="/profil">
                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                    <label for="nom"><?= htmlspecialchars(appText('Nom'), ENT_QUOTES, 'UTF-8') ?>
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

                    <label for="email"><?= htmlspecialchars(appText('Adresse e-mail'), ENT_QUOTES, 'UTF-8') ?>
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
                    <?php if ($pendingEmail !== null): ?>
                        <div class="email-verification-pending">
                            <p>Adresse en attente de vérification : <strong><?= htmlspecialchars($pendingEmail, ENT_QUOTES, 'UTF-8') ?></strong>. L’adresse actuelle reste active jusqu’à confirmation.</p>
                            <form method="post" action="/verification-email/renvoyer">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="email" value="<?= htmlspecialchars($pendingEmail, ENT_QUOTES, 'UTF-8') ?>">
                                <button class="button button-secondary" type="submit">Renvoyer le lien de vérification</button>
                            </form>
                        </div>
                    <?php endif; ?>

                    <div class="actions">
                        <button class="button button-primary" type="submit"><?= htmlspecialchars(appText('Enregistrer les modifications'), ENT_QUOTES, 'UTF-8') ?></button>
                    </div>
                </form>
            </section>

            <section class="panel">
                <h2><?= htmlspecialchars(appText('Changer le mot de passe'), ENT_QUOTES, 'UTF-8') ?></h2>
                <?php if ($passwordMessage !== null): ?>
                    <p class="message" role="status"><?= htmlspecialchars($passwordMessage, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <?php if ($passwordError !== null): ?>
                    <p class="error" role="alert"><?= htmlspecialchars($passwordError, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <form class="form-card" method="post" action="/profil/mot-de-passe">
                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                    <label for="current_password"><?= htmlspecialchars(appText('Ancien mot de passe'), ENT_QUOTES, 'UTF-8') ?>
                        <input id="current_password" name="current_password" type="password"
                               autocomplete="current-password"
                               aria-invalid="<?= isset($passwordErrors['current_password']) ? 'true' : 'false' ?>"
                               <?= isset($passwordErrors['current_password']) ? 'aria-describedby="current-password-error"' : '' ?> required>
                        <?php if (isset($passwordErrors['current_password'])): ?>
                            <span class="field-error" id="current-password-error" role="alert">
                                <?= htmlspecialchars($passwordErrors['current_password'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        <?php endif; ?>
                    </label>

                    <label for="new_password"><?= htmlspecialchars(appText('Nouveau mot de passe'), ENT_QUOTES, 'UTF-8') ?>
                        <input id="new_password" name="new_password" type="password"
                               autocomplete="new-password" minlength="8" required
                               aria-invalid="<?= isset($passwordErrors['new_password']) ? 'true' : 'false' ?>"
                               <?= isset($passwordErrors['new_password']) ? 'aria-describedby="new-password-error"' : '' ?>>
                        <?php if (isset($passwordErrors['new_password'])): ?>
                            <span class="field-error" id="new-password-error" role="alert">
                                <?= htmlspecialchars($passwordErrors['new_password'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        <?php endif; ?>
                    </label>

                    <label for="password_confirmation"><?= htmlspecialchars(appText('Confirmer le nouveau mot de passe'), ENT_QUOTES, 'UTF-8') ?>
                        <input id="password_confirmation" name="password_confirmation" type="password"
                               autocomplete="new-password" minlength="8" required
                               aria-invalid="<?= isset($passwordErrors['password_confirmation']) ? 'true' : 'false' ?>"
                               <?= isset($passwordErrors['password_confirmation']) ? 'aria-describedby="password-confirmation-error"' : '' ?>>
                        <?php if (isset($passwordErrors['password_confirmation'])): ?>
                            <span class="field-error" id="password-confirmation-error" role="alert">
                                <?= htmlspecialchars($passwordErrors['password_confirmation'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        <?php endif; ?>
                    </label>

                    <div class="actions">
                        <button class="button button-primary" type="submit"><?= htmlspecialchars(appText('Modifier le mot de passe'), ENT_QUOTES, 'UTF-8') ?></button>
                    </div>
                </form>
            </section>

            <section class="panel">
                <h2><?= htmlspecialchars(appText('Préférences de l’utilisateur'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p><?= htmlspecialchars(appText('Vos préférences sont enregistrées avec votre compte et seront disponibles après reconnexion, y compris depuis un autre navigateur.'), ENT_QUOTES, 'UTF-8') ?></p>
                <form class="form-card preferences-form" method="post" action="/profil/preferences">
                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                    <label for="language"><?= htmlspecialchars(appText('Langue de l’interface'), ENT_QUOTES, 'UTF-8') ?>
                        <select id="language" name="language" required>
                            <option value="fr"<?= $preferences['language'] === 'fr' ? ' selected' : '' ?>>
                                <?= htmlspecialchars(appText('Français'), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                            <option value="en"<?= $preferences['language'] === 'en' ? ' selected' : '' ?>>
                                <?= htmlspecialchars(appText('Anglais'), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        </select>
                    </label>

                    <?php if (($user['role'] ?? null) === 'admin'): ?>
                        <label class="preference-toggle" for="dashboard_notifications_enabled">
                            <input type="checkbox" id="dashboard_notifications_enabled"
                                   name="dashboard_notifications_enabled" value="1"
                                <?= $preferences['dashboard_notifications_enabled'] ? 'checked' : '' ?>>
                            <span>
                                <strong><?= htmlspecialchars(appText('Notifications du tableau de bord'), ENT_QUOTES, 'UTF-8') ?></strong>
                                <small><?= htmlspecialchars(appText('Afficher les alertes de stock bas et de commandes en retard.'), ENT_QUOTES, 'UTF-8') ?></small>
                            </span>
                        </label>
                    <?php endif; ?>

                    <div class="actions">
                        <button class="button button-primary" type="submit">
                            <?= htmlspecialchars(appText('Enregistrer les préférences'), ENT_QUOTES, 'UTF-8') ?>
                        </button>
                    </div>
                </form>
            </section>
        </main>
    </div>
</div>
</body>
</html>
