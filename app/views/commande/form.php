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
        $breadcrumbs = [[
            'label' => str_starts_with($returnUrl, '/livres') ? 'Catalogue' : 'Mes commandes',
            'url' => $returnUrl,
        ], ['label' => $title]];
        require __DIR__ . '/../partials/breadcrumbs.php';
        ?>
        <header class="form-head order-form-head">
            <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
            <a class="button button-secondary back-btn" href="<?= htmlspecialchars($returnUrl, ENT_QUOTES, 'UTF-8') ?>">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
                <?= str_starts_with($returnUrl, '/livres') ? 'Retour au catalogue' : 'Retour à mes commandes' ?>
            </a>
        </header>

        <?php if ($error !== null): ?>
            <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php if ($books === [] && !$allowEmptyLines): ?>
            <p>Aucun livre n’est disponible pour une commande.</p>
        <?php else: ?>
            <?php if ($allowEmptyLines): ?>
                <p>Vous pouvez ajouter, modifier ou retirer des lignes. Les lignes retirées seront supprimées définitivement à l’enregistrement.</p>
            <?php endif; ?>
            <form method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8') ?>" id="order-form">
                <input type="hidden" name="retour" value="<?= htmlspecialchars($returnUrl, ENT_QUOTES, 'UTF-8') ?>">
                <?php if ($idempotencyKey !== null): ?>
                    <input type="hidden" name="cle_idempotence"
                           value="<?= htmlspecialchars($idempotencyKey, ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>
                <div id="order-lines">
                    <?php foreach ($lines as $index => $line): ?>
                        <?php $lineError = $lineErrors[$index] ?? []; ?>
                        <div class="line">
                            <label>
                                Livre
                                <select name="lignes[<?= (int) $index ?>][livre_id]"
                                        aria-invalid="<?= isset($lineError['livre_id']) ? 'true' : 'false' ?>"
                                        <?= isset($lineError['livre_id']) ? 'aria-describedby="book-error-' . (int) $index . '"' : '' ?> required>
                                    <option value="">Choisir un livre</option>
                                    <?php foreach ($books as $book): ?>
                                        <option value="<?= (int) $book['id'] ?>"
                                            <?= (int) ($line['livre_id'] ?? 0) === (int) $book['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($book['titre'], ENT_QUOTES, 'UTF-8') ?>
                                            — <?= number_format((int) $book['prix'], 0, ',', ' ') ?> Ar
                                            (<?= (int) $book['stock'] ?> en stock)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($lineError['livre_id'])): ?>
                                    <span class="field-error" id="book-error-<?= (int) $index ?>" role="alert">
                                        <?= htmlspecialchars($lineError['livre_id'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php endif; ?>
                            </label>
                            <label>
                                Quantité
                                <input type="number" name="lignes[<?= (int) $index ?>][quantite]"
                                       min="1" max="999" step="1"
                                       value="<?= htmlspecialchars((string) ($line['quantite'] ?? 1), ENT_QUOTES, 'UTF-8') ?>"
                                       aria-invalid="<?= isset($lineError['quantite']) ? 'true' : 'false' ?>"
                                       <?= isset($lineError['quantite']) ? 'aria-describedby="quantity-error-' . (int) $index . '"' : '' ?> required>
                                <?php if (isset($lineError['quantite'])): ?>
                                    <span class="field-error" id="quantity-error-<?= (int) $index ?>" role="alert">
                                        <?= htmlspecialchars($lineError['quantite'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php endif; ?>
                            </label>
                            <button class="button button-danger remove-line" type="button">Retirer</button>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="actions">
                    <button class="button button-secondary" id="add-line" type="button">+ Ajouter un livre</button>
                    <button class="button button-primary" id="submit-order" type="submit">Envoyer la commande</button>
                    <a class="button button-secondary" href="<?= htmlspecialchars($returnUrl, ENT_QUOTES, 'UTF-8') ?>">Annuler</a>
                </div>
            </form>

            <template id="order-line-template">
                <div class="line">
                    <label>
                        Livre
                        <select required>
                            <option value="">Choisir un livre</option>
                            <?php foreach ($books as $book): ?>
                                <option value="<?= (int) $book['id'] ?>">
                                    <?= htmlspecialchars($book['titre'], ENT_QUOTES, 'UTF-8') ?>
                                    — <?= number_format((int) $book['prix'], 0, ',', ' ') ?> Ar
                                    (<?= (int) $book['stock'] ?> en stock)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>
                        Quantité
                        <input type="number" min="1" max="999" step="1" value="1" required>
                    </label>
                    <button class="button button-danger remove-line" type="button">Retirer</button>
                </div>
            </template>
            <script>
                const linesContainer = document.getElementById('order-lines');
                const addLineButton = document.getElementById('add-line');
                const lineTemplate = document.getElementById('order-line-template');
                const orderForm = document.getElementById('order-form');
                const submitOrderButton = document.getElementById('submit-order');
                const maxLines = 20;
                const allowEmptyLines = <?= $allowEmptyLines ? 'true' : 'false' ?>;
                const canAddLines = <?= $books !== [] ? 'true' : 'false' ?>;

                function updateLines() {
                    const lines = linesContainer.querySelectorAll('.line');
                    lines.forEach((line, index) => {
                        line.querySelector('select').name = `lignes[${index}][livre_id]`;
                        line.querySelector('input').name = `lignes[${index}][quantite]`;
                        line.querySelector('.remove-line').disabled = lines.length === 1 && !allowEmptyLines;
                    });
                    addLineButton.disabled = lines.length >= maxLines || !canAddLines;
                }

                addLineButton.addEventListener('click', () => {
                    if (linesContainer.children.length >= maxLines) {
                        return;
                    }
                    linesContainer.append(lineTemplate.content.cloneNode(true));
                    updateLines();
                });

                linesContainer.addEventListener('click', (event) => {
                    if (event.target instanceof Element && event.target.closest('.remove-line')) {
                        if (!window.confirm('Retirer cette ligne de la commande ?')) {
                            return;
                        }
                        event.target.closest('.line').remove();
                        updateLines();
                    }
                });

                orderForm.addEventListener('submit', () => {
                    submitOrderButton.disabled = true;
                    submitOrderButton.textContent = 'Envoi en cours…';
                });

                updateLines();
            </script>
        <?php endif; ?>
    </main>
    </div>
</div>
</body>
</html>
