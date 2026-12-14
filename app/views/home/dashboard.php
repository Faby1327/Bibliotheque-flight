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
        <main class="dashboard-page">
            <header class="dashboard-header">
                <div class="dashboard-title">
                    <span class="dashboard-heading-icon" aria-hidden="true">📊</span>
                    <div>
                        <h1><?= htmlspecialchars(appText('Tableau de bord'), ENT_QUOTES, 'UTF-8') ?></h1>
                        <p><?= htmlspecialchars(appText('Vue d’ensemble de votre activité librairie'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>
                <form class="dashboard-dates" method="get" action="/admin/dashboard">
                    <label><?= htmlspecialchars(appText('Du'), ENT_QUOTES, 'UTF-8') ?> <input type="date" name="du" value="<?= htmlspecialchars($from, ENT_QUOTES, 'UTF-8') ?>"></label>
                    <label><?= htmlspecialchars(appText('Au'), ENT_QUOTES, 'UTF-8') ?> <input type="date" name="au" value="<?= htmlspecialchars($to, ENT_QUOTES, 'UTF-8') ?>"></label>
                    <button class="button button-dashboard" type="submit"><span aria-hidden="true">✓</span> <?= htmlspecialchars(appText('Appliquer'), ENT_QUOTES, 'UTF-8') ?></button>
                </form>
            </header>

            <?php if ($alertsEnabled): ?>
            <section class="dashboard-alerts" aria-label="<?= htmlspecialchars(appText('Alertes'), ENT_QUOTES, 'UTF-8') ?>">
                <?php if ($alerts['low_stock_books'] > 0): ?>
                    <a class="dashboard-alert dashboard-alert-stock" href="/livres?stock_bas=1">
                        <span class="dashboard-alert-icon" aria-hidden="true">📦</span>
                        <span><strong><?= htmlspecialchars(appText('Alerte de stock bas'), ENT_QUOTES, 'UTF-8') ?></strong> —
                            <?php if (appLanguage() === 'en'): ?>
                                <?= (int) $alerts['low_stock_books'] ?> <?= $alerts['low_stock_books'] > 1 ? 'books' : 'book' ?> at <?= LOW_STOCK_THRESHOLD ?> copies or fewer.
                            <?php else: ?>
                                <?= (int) $alerts['low_stock_books'] ?> livre<?= $alerts['low_stock_books'] > 1 ? 's' : '' ?> à <?= LOW_STOCK_THRESHOLD ?> exemplaires ou moins.
                            <?php endif; ?>
                            <?= htmlspecialchars(appText('Voir les stocks concernés.'), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </a>
                <?php endif; ?>
                <?php if ($alerts['late_orders'] > 0): ?>
                    <a class="dashboard-alert dashboard-alert-orders" href="/admin/commandes?en_retard=1">
                        <span class="dashboard-alert-icon" aria-hidden="true">⏰</span>
                        <span><strong><?= htmlspecialchars(appText('Commandes en attente de validation'), ENT_QUOTES, 'UTF-8') ?></strong> —
                            <?php if (appLanguage() === 'en'): ?>
                                <?= (int) $alerts['late_orders'] ?> <?= $alerts['late_orders'] > 1 ? 'orders have' : 'order has' ?> been waiting for at least <?= lateOrderMinutes() ?> minutes.
                            <?php else: ?>
                                <?= (int) $alerts['late_orders'] ?> commande<?= $alerts['late_orders'] > 1 ? 's' : '' ?> attend<?= $alerts['late_orders'] > 1 ? 'ent' : '' ?> depuis au moins <?= lateOrderMinutes() ?> minutes.
                            <?php endif; ?>
                            <?= htmlspecialchars(appText('Voir les commandes en retard.'), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </a>
                <?php endif; ?>
                <?php if ($alerts['low_stock_books'] === 0 && $alerts['late_orders'] === 0): ?>
                    <p class="dashboard-alert dashboard-alert-clear"><span aria-hidden="true">✅</span>
                        <?php if (appLanguage() === 'en'): ?>
                            No alerts: stock is sufficient and no order has been waiting for more than <?= lateOrderMinutes() ?> minutes.
                        <?php else: ?>
                            Aucune alerte : le stock est suffisant et aucune commande n’attend depuis plus de <?= lateOrderMinutes() ?> minutes.
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <section class="dashboard-stats" aria-label="Indicateurs principaux">
                <article class="dashboard-stat">
                    <span class="dashboard-stat-icon" aria-hidden="true">🛒</span>
                    <div><h2><?= htmlspecialchars(appText('Commandes du jour'), ENT_QUOTES, 'UTF-8') ?></h2><strong><?= number_format($summary['orders_today'], 0, ',', ' ') ?></strong></div>
                </article>
                <article class="dashboard-stat">
                    <span class="dashboard-stat-icon" aria-hidden="true">💰</span>
                    <div><h2><?= htmlspecialchars(appText('Chiffre d’affaires'), ENT_QUOTES, 'UTF-8') ?></h2><strong><?= number_format($summary['revenue'], 0, ',', ' ') ?> Ar</strong></div>
                </article>
                <article class="dashboard-stat">
                    <span class="dashboard-stat-icon" aria-hidden="true">⏳</span>
                    <div><h2><?= htmlspecialchars(appText('Commandes en attente'), ENT_QUOTES, 'UTF-8') ?></h2><strong><?= number_format($summary['pending_orders'], 0, ',', ' ') ?></strong></div>
                </article>
                <article class="dashboard-stat">
                    <span class="dashboard-stat-icon" aria-hidden="true">📚</span>
                    <div><h2><?= htmlspecialchars(appText('Livres disponibles'), ENT_QUOTES, 'UTF-8') ?></h2><strong><?= number_format($summary['available_books'], 0, ',', ' ') ?></strong></div>
                </article>
                <article class="dashboard-stat">
                    <span class="dashboard-stat-icon" aria-hidden="true">👥</span>
                    <div><h2><?= htmlspecialchars(appText('Clients ayant commandé'), ENT_QUOTES, 'UTF-8') ?></h2><strong><?= number_format($summary['clients'], 0, ',', ' ') ?></strong></div>
                </article>
            </section>

            <section class="dashboard-panels">
                <article class="dashboard-panel sales-panel">
                    <h2><span aria-hidden="true">📈</span> <?= htmlspecialchars(appText('Évolution des ventes'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <?php
                    $chartWidth = 900;
                    $chartHeight = 320;
                    $maxRevenue = max(1, ...array_column($sales, 'revenue'));
                    $axisMax = (int) (ceil($maxRevenue / 4 / 1000) * 1000 * 4);
                    $axisMax = max(1000, $axisMax);
                    $count = count($sales);
                    $points = [];
                    foreach ($sales as $index => $day):
                        $x = $count > 1 ? 105 + ($index * 750 / ($count - 1)) : 480;
                        $y = 270 - ((int) $day['revenue'] / $axisMax) * 220;
                        $points[] = ['x' => $x, 'y' => $y, 'day' => $day['day'], 'revenue' => (int) $day['revenue']];
                    endforeach;
                    $polyline = implode(' ', array_map(static fn (array $point): string => round($point['x'], 1) . ',' . round($point['y'], 1), $points));
                    $area = $points === [] ? '' : round($points[0]['x'], 1) . ',270 ' . $polyline . ' ' . round($points[count($points) - 1]['x'], 1) . ',270';
                    ?>
                    <div class="sales-chart-wrap">
                        <svg class="sales-chart" viewBox="0 0 <?= $chartWidth ?> <?= $chartHeight ?>" role="img" aria-label="Chiffre d’affaires journalier du <?= htmlspecialchars(date('d/m/Y', strtotime($from)), ENT_QUOTES, 'UTF-8') ?> au <?= htmlspecialchars(date('d/m/Y', strtotime($to)), ENT_QUOTES, 'UTF-8') ?>">
                            <?php for ($tick = 0; $tick <= 4; $tick++): $gridY = 270 - ($tick * 55); $tickRevenue = (int) round($axisMax * $tick / 4); ?>
                                <line x1="100" y1="<?= $gridY ?>" x2="875" y2="<?= $gridY ?>" class="chart-gridline" />
                                <text x="90" y="<?= $gridY + 5 ?>" class="chart-value-label" text-anchor="end"><?= number_format($tickRevenue, 0, ',', ' ') ?> Ar</text>
                            <?php endfor; ?>
                            <?php if ($points !== []): ?>
                                <polygon points="<?= htmlspecialchars($area, ENT_QUOTES, 'UTF-8') ?>" class="chart-area" />
                                <polyline points="<?= htmlspecialchars($polyline, ENT_QUOTES, 'UTF-8') ?>" class="chart-line" />
                                <?php foreach ($points as $point): ?>
                                    <circle cx="<?= round($point['x'], 1) ?>" cy="<?= round($point['y'], 1) ?>" r="5" class="chart-point">
                                        <title><?= htmlspecialchars(date('d/m/Y', strtotime($point['day'])), ENT_QUOTES, 'UTF-8') ?> : <?= number_format($point['revenue'], 0, ',', ' ') ?> Ar</title>
                                    </circle>
                                <?php endforeach; ?>
                                <?php
                                $valueLabelStep = max(1, (int) ceil($count / 8));
                                foreach ($points as $index => $point):
                                    if ($index % $valueLabelStep !== 0 && $index !== $count - 1) continue;
                                    $valueLabel = $point['revenue'] >= 1000000
                                        ? rtrim(rtrim(number_format($point['revenue'] / 1000000, 1, ',', ' '), '0'), ',') . ' M'
                                        : ($point['revenue'] >= 1000 ? number_format($point['revenue'] / 1000, 0, ',', ' ') . ' k' : number_format($point['revenue'], 0, ',', ' '));
                                ?>
                                    <text x="<?= round($point['x'], 1) ?>" y="<?= max(28, round($point['y'] - 13, 1)) ?>" class="chart-point-label" text-anchor="middle"><?= htmlspecialchars($valueLabel, ENT_QUOTES, 'UTF-8') ?></text>
                                <?php endforeach; ?>
                                <?php foreach (array_values(array_unique([0, (int) floor(($count - 1) / 2), $count - 1])) as $labelIndex): ?>
                                    <text x="<?= round($points[$labelIndex]['x'], 1) ?>" y="302" class="chart-label" text-anchor="middle"><?= htmlspecialchars(date('d/m', strtotime($points[$labelIndex]['day'])), ENT_QUOTES, 'UTF-8') ?></text>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <text x="455" y="160" class="chart-empty" text-anchor="middle">Aucune vente sur cette période</text>
                            <?php endif; ?>
                        </svg>
                    </div>
                </article>

                <article class="dashboard-panel top-books-panel">
                    <h2><span aria-hidden="true">🔥</span> Livres les plus vendus</h2>
                    <?php if ($topBooks === []): ?>
                        <p class="dashboard-empty">Aucune vente confirmée pour le moment.</p>
                    <?php else: ?>
                        <ol class="top-books-list">
                            <?php foreach ($topBooks as $index => $book): ?>
                                <li>
                                    <span class="top-book-rank"><?= $index + 1 ?></span>
                                    <?php if (!empty($book['couverture'])): ?>
                                        <img src="/images/livres/<?= rawurlencode($book['couverture']) ?>" alt="" class="top-book-cover">
                                    <?php else: ?>
                                        <span class="top-book-cover top-book-placeholder" aria-hidden="true">📖</span>
                                    <?php endif; ?>
                                    <div class="top-book-info">
                                        <strong><?= htmlspecialchars($book['titre'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <span><?= htmlspecialchars($book['auteur'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <b><?= number_format((int) $book['ventes'], 0, ',', ' ') ?> vente<?= (int) $book['ventes'] > 1 ? 's' : '' ?></b>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php endif; ?>
                </article>
            </section>
        </main>
    </div>
</div>
</body>
</html>
