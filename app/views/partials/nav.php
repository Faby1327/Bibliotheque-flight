<?php
// Barre latérale commune. À inclure avec : require __DIR__ . '/../partials/nav.php';
$authUser = $_SESSION['auth_user'] ?? null;
$role = $authUser['role'] ?? null;
$navPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$navCurrent = static function (string $prefix) use ($navPath): string {
    $active = $prefix === '/'
        ? $navPath === '/'
        : strncmp($navPath, $prefix, strlen($prefix)) === 0;
    return $active ? ' aria-current="page"' : '';
};
?>
<aside class="sidebar">
    <a class="brand" href="/">Librairie</a>
    <nav class="side-nav" aria-label="Navigation principale">
        <a href="/"<?= $navCurrent('/') ?>>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11 12 3l9 8"/><path d="M5 10v10h14V10"/></svg>
            Accueil
        </a>
        <a href="/livres"<?= $navCurrent('/livres') ?>>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 6c-2-1.5-5-2-8-1.5v13c3-.5 6 0 8 1.5 2-1.5 5-2 8-1.5v-13C17 4 14 4.5 12 6z"/><path d="M12 6v13"/></svg>
            Catalogue
        </a>
        <?php if ($role === 'membre'): ?>
            <a href="/commandes"<?= $navCurrent('/commandes') ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.6 12.4a1 1 0 0 0 1 .8H18a1 1 0 0 0 1-.8L20.5 8H6"/></svg>
                Mes commandes
            </a>
        <?php elseif ($role === 'admin'): ?>
            <a href="/admin/commandes"<?= $navCurrent('/admin/commandes') ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.6 12.4a1 1 0 0 0 1 .8H18a1 1 0 0 0 1-.8L20.5 8H6"/></svg>
                Gestion des commandes
            </a>
        <?php endif; ?>

        <div class="side-sep" role="separator"></div>

        <?php if ($authUser): ?>
            <form method="post" action="/deconnexion">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 3H6a3 3 0 0 0-3 3v12a3 3 0 0 0 3 3h3"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                    Déconnexion
                </button>
            </form>
        <?php else: ?>
            <a href="/connexion"<?= $navCurrent('/connexion') ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3h3a3 3 0 0 1 3 3v12a3 3 0 0 1-3 3h-3"/><path d="m10 17 5-5-5-5"/><path d="M15 12H3"/></svg>
                Se connecter
            </a>
            <a href="/inscription"<?= $navCurrent('/inscription') ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="8" r="4"/><path d="M2 21c0-4 3.6-7 8-7"/><path d="M19 14v6M16 17h6"/></svg>
                Créer un compte
            </a>
        <?php endif; ?>
    </nav>

    <?php if ($authUser): ?>
        <div class="side-user">
            <strong><?= htmlspecialchars((string) ($authUser['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
            <span><?= $role === 'admin' ? 'Administrateur' : 'Membre' ?></span>
        </div>
    <?php endif; ?>
</aside>
