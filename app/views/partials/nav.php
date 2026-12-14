<?php
// Barre latérale commune. À inclure avec : require __DIR__ . '/../partials/nav.php';
$authUser = $_SESSION['auth_user'] ?? null;
$role = $authUser['role'] ?? null;
$navPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$navCurrent = static function (string $prefix) use ($navPath): string {
    return strncmp($navPath, $prefix, strlen($prefix)) === 0 ? ' aria-current="page"' : '';
};
?>
<aside class="sidebar">
    <a class="brand" href="/livres">
        <span class="brand-icon" aria-hidden="true">📖</span>
        <span>Librairie</span>
    </a>
    <?php if (in_array($role, ['membre', 'admin'], true)): ?>
        <details class="account-mobile-nav">
            <summary aria-label="<?= htmlspecialchars(appText('Menu'), ENT_QUOTES, 'UTF-8') ?>">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                <span class="sr-only"><?= htmlspecialchars(appText('Menu'), ENT_QUOTES, 'UTF-8') ?></span>
            </summary>
    <?php endif; ?>
    <nav class="side-nav" aria-label="Navigation principale">
        <?php if ($role === 'admin'): ?>
        <a href="/admin/dashboard"<?= $navCurrent('/admin/dashboard') ?>>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3v18h18"/><path d="M8 15v3M13 10v8M18 5v13"/></svg>
            <?= htmlspecialchars(appText('Tableau de bord'), ENT_QUOTES, 'UTF-8') ?>
        </a>
        <a href="/admin/journal"<?= $navCurrent('/admin/journal') ?>>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 20 6v5c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6z"/><path d="m9 12 2 2 4-4"/></svg>
            <?= htmlspecialchars(appText('Journal des actions'), ENT_QUOTES, 'UTF-8') ?>
        </a>
        <a href="/admin/corbeille"<?= $navCurrent('/admin/corbeille') ?>>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2m3 0-1 15H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
            <?= htmlspecialchars(appText('Corbeille'), ENT_QUOTES, 'UTF-8') ?>
        </a>
        <?php endif; ?>
        <a href="/livres"<?= $navCurrent('/livres') ?>>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h5c1.7 0 3 .8 3 2.2V20c0-1.4-1.3-2.2-3-2.2H4z"/><path d="M20 5h-5c-1.7 0-3 .8-3 2.2V20c0-1.4 1.3-2.2 3-2.2h5z"/><path d="M4 3h5c1.7 0 3 .8 3 2.2M20 3h-5c-1.7 0-3 .8-3 2.2"/></svg>
            <?= htmlspecialchars(appText('Catalogue'), ENT_QUOTES, 'UTF-8') ?>
        </a>
        <?php if ($role === 'membre'): ?>
            <a href="/commandes"<?= $navCurrent('/commandes') ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.6 12.4a1 1 0 0 0 1 .8H18a1 1 0 0 0 1-.8L20.5 8H6"/></svg>
                <?= htmlspecialchars(appText('Mes commandes'), ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php elseif ($role === 'admin'): ?>
            <a href="/admin/commandes"<?= $navCurrent('/admin/commandes') ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.6 12.4a1 1 0 0 0 1 .8H18a1 1 0 0 0 1-.8L20.5 8H6"/></svg>
                <?= htmlspecialchars(appText('Gestion des commandes'), ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endif; ?>

        <?php if ($authUser): ?>
            <a href="/profil"<?= $navCurrent('/profil') ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg>
                <?= htmlspecialchars(appText('Mon profil'), ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endif; ?>

        <div class="side-sep" role="separator"></div>

        <?php if ($authUser): ?>
            <form method="post" action="/deconnexion">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 3H6a3 3 0 0 0-3 3v12a3 3 0 0 0 3 3h3"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                    <?= htmlspecialchars(appText('Déconnexion'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </form>
        <?php else: ?>
            <a href="/connexion"<?= $navCurrent('/connexion') ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3h3a3 3 0 0 1 3 3v12a3 3 0 0 1-3 3h-3"/><path d="m10 17 5-5-5-5"/><path d="M15 12H3"/></svg>
                <?= htmlspecialchars(appText('Se connecter'), ENT_QUOTES, 'UTF-8') ?>
            </a>
            <a href="/inscription"<?= $navCurrent('/inscription') ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="8" r="4"/><path d="M2 21c0-4 3.6-7 8-7"/><path d="M19 14v6M16 17h6"/></svg>
                <?= htmlspecialchars(appText('Créer un compte'), ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endif; ?>
    </nav>
    <?php if (in_array($role, ['membre', 'admin'], true)): ?>
        </details>
    <?php endif; ?>

    <?php if ($authUser): ?>
        <div class="side-user">
            <strong><?= htmlspecialchars((string) ($authUser['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
            <span><?= htmlspecialchars(appText($role === 'admin' ? 'Administrateur' : 'Membre'), ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    <?php endif; ?>
</aside>
<script src="/js/app.js" defer></script>
