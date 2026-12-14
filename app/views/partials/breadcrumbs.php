<?php if (!empty($breadcrumbs)): ?>
    <nav class="breadcrumbs" aria-label="Fil d’Ariane">
        <ol>
            <?php foreach ($breadcrumbs as $index => $breadcrumb): ?>
                <?php $isCurrent = $index === array_key_last($breadcrumbs); ?>
                <li>
                    <?php if (!$isCurrent && isset($breadcrumb['url'])): ?>
                        <a href="<?= htmlspecialchars($breadcrumb['url'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($breadcrumb['label'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    <?php else: ?>
                        <span<?= $isCurrent ? ' aria-current="page"' : '' ?>>
                            <?= htmlspecialchars($breadcrumb['label'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </nav>
<?php endif; ?>
