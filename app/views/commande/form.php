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
        <header class="form-head order-form-head">
            <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
            <a class="button button-secondary back-btn" href="/livres">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
                Retour au catalogue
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
            <form method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8') ?>"
                  id="order-form" data-user-id="<?= (int) $_SESSION['auth_user']['id'] ?>">
                <?php if ($idempotencyKey !== null): ?>
                    <input type="hidden" name="cle_idempotence"
                           value="<?= htmlspecialchars($idempotencyKey, ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>
                <p id="network-status" class="network-message error" role="status" aria-live="polite" hidden></p>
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
                    <a class="button button-secondary" href="/livres">Annuler</a>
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
                const networkStatus = document.getElementById('network-status');
                const maxLines = 20;
                const allowEmptyLines = <?= $allowEmptyLines ? 'true' : 'false' ?>;
                const canAddLines = <?= $books !== [] ? 'true' : 'false' ?>;
                const recoveryStorageKey = 'bibliotheque:pending-order:v1';
                const recoveryAction = new URL(orderForm.action, window.location.href).pathname;
                const recoveryOwner = orderForm.dataset.userId;
                let pendingPayload = null;
                let requestInProgress = false;

                function showNetworkStatus(message, kind = 'error') {
                    networkStatus.className = `network-message ${kind}`;
                    networkStatus.textContent = message;
                    networkStatus.hidden = false;
                }

                function clearNetworkStatus() {
                    networkStatus.hidden = true;
                    networkStatus.textContent = '';
                }

                function readStoredPayload() {
                    try {
                        const stored = window.sessionStorage.getItem(recoveryStorageKey);
                        return stored === null ? null : JSON.parse(stored);
                    } catch (error) {
                        showNetworkStatus(
                            'Le navigateur ne permet pas de récupérer une commande en attente. Gardez cette page ouverte et réessayez.',
                            'error'
                        );
                        return null;
                    }
                }

                function savePendingPayload(payload) {
                    try {
                        window.sessionStorage.setItem(recoveryStorageKey, JSON.stringify(payload));
                        return true;
                    } catch (error) {
                        showNetworkStatus(
                            'Impossible de sauvegarder cette tentative dans le navigateur. Autorisez le stockage de session avant de l’envoyer.',
                            'error'
                        );
                        return false;
                    }
                }

                function clearPendingPayload() {
                    try {
                        window.sessionStorage.removeItem(recoveryStorageKey);
                    } catch (error) {
                        showNetworkStatus(
                            'La commande a reçu une réponse, mais son brouillon local n’a pas pu être effacé.',
                            'error'
                        );
                    }
                }

                function updateLines() {
                    const lines = linesContainer.querySelectorAll('.line');
                    lines.forEach((line, index) => {
                        line.querySelector('select').name = `lignes[${index}][livre_id]`;
                        line.querySelector('input').name = `lignes[${index}][quantite]`;
                        line.querySelector('.remove-line').disabled = lines.length === 1 && !allowEmptyLines;
                    });
                    addLineButton.disabled = lines.length >= maxLines || !canAddLines;
                }

                function restorePayload(payload) {
                    const savedLines = new Map();
                    for (const [name, value] of payload.entries) {
                        const match = name.match(/^lignes\[(\d+)\]\[(livre_id|quantite)\]$/);
                        if (!match) {
                            continue;
                        }
                        const index = Number(match[1]);
                        if (index >= maxLines) {
                            continue;
                        }
                        const fields = savedLines.get(index) ?? {};
                        fields[match[2]] = value;
                        savedLines.set(index, fields);
                    }

                    const lineCount = Math.max(
                        allowEmptyLines ? 0 : 1,
                        ...Array.from(savedLines.keys(), (index) => index + 1)
                    );
                    linesContainer.replaceChildren();
                    for (let index = 0; index < lineCount; index++) {
                        linesContainer.append(lineTemplate.content.cloneNode(true));
                    }
                    updateLines();

                    for (let index = 0; index < lineCount; index++) {
                        const fields = savedLines.get(index) ?? {};
                        const line = linesContainer.children[index];
                        const select = line.querySelector('select');
                        const bookId = fields.livre_id ?? '';
                        if (bookId !== '' && !Array.from(select.options).some((option) => option.value === bookId)) {
                            select.add(new Option(`Livre indisponible (${bookId})`, bookId));
                        }
                        select.value = bookId;
                        line.querySelector('input').value = fields.quantite ?? '1';
                    }

                    const savedKey = payload.entries.find(([name]) => name === 'cle_idempotence')?.[1];
                    const keyInput = orderForm.querySelector('input[name="cle_idempotence"]');
                    if (keyInput && typeof savedKey === 'string') {
                        keyInput.value = savedKey;
                    }
                }

                function capturePayload() {
                    return {
                        action: recoveryAction,
                        owner: recoveryOwner,
                        entries: Array.from(new FormData(orderForm).entries())
                            .filter((entry) => typeof entry[1] === 'string'),
                    };
                }

                function payloadFormData(payload) {
                    const data = new URLSearchParams();
                    for (const [name, value] of payload.entries) {
                        data.append(name, value);
                    }
                    return data;
                }

                function lockForRetry() {
                    linesContainer.querySelectorAll('select, input, button').forEach((control) => {
                        control.disabled = true;
                    });
                    addLineButton.disabled = true;
                    submitOrderButton.disabled = false;
                    submitOrderButton.textContent = 'Réessayer l’envoi';
                }

                function refreshNetworkStatus() {
                    if (!window.navigator.onLine) {
                        showNetworkStatus(
                            'Le navigateur signale une absence de réseau. La commande reste conservée ; vérifiez la connexion puis réessayez.'
                        );
                    } else if (pendingPayload) {
                        showNetworkStatus(pendingPayload.attempted
                            ? 'La réponse précédente est incertaine. Réessayez sans modifier la commande ; le serveur vérifiera qu’elle n’a pas déjà été enregistrée.'
                            : 'La commande a été conservée mais pas encore envoyée. Vous pouvez réessayer maintenant.');
                    } else {
                        clearNetworkStatus();
                    }
                }

                updateLines();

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

                const savedPayload = readStoredPayload();
                if (
                    savedPayload
                    && savedPayload.action === recoveryAction
                    && savedPayload.owner === recoveryOwner
                    && Array.isArray(savedPayload.entries)
                    && savedPayload.entries.length <= maxLines * 2 + 1
                    && savedPayload.entries.every((entry) =>
                        Array.isArray(entry)
                        && entry.length === 2
                        && entry.every((value) => typeof value === 'string')
                    )
                ) {
                    pendingPayload = savedPayload;
                    restorePayload(savedPayload);
                    lockForRetry();
                    showNetworkStatus(
                        'Une tentative précédente n’a pas reçu de réponse. Les champs sont conservés. Réessayez cette même commande pour vérifier son résultat.'
                    );
                }

                orderForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    if (requestInProgress) {
                        return;
                    }

                    const payload = pendingPayload ?? capturePayload();
                    if (!savePendingPayload(payload)) {
                        return;
                    }
                    pendingPayload = payload;
                    lockForRetry();

                    if (!window.navigator.onLine) {
                        refreshNetworkStatus();
                        return;
                    }

                    payload.attempted = true;
                    pendingPayload = payload;
                    savePendingPayload(payload);
                    requestInProgress = true;
                    submitOrderButton.disabled = true;
                    submitOrderButton.textContent = 'Envoi en cours…';
                    const controller = new AbortController();
                    const timeout = window.setTimeout(() => controller.abort(), 20000);

                    try {
                        const response = await fetch(orderForm.action, {
                            method: 'POST',
                            body: payloadFormData(payload),
                            credentials: 'same-origin',
                            redirect: 'follow',
                            signal: controller.signal,
                            headers: { 'Accept': 'text/html' },
                        });

                        if (response.status === 422) {
                            const html = await response.text();
                            clearPendingPayload();
                            document.open();
                            document.write(html);
                            document.close();
                            return;
                        }

                        if (response.redirected) {
                            const finalPath = new URL(response.url).pathname;
                            const expectedPath = recoveryAction === '/commandes'
                                ? '/commandes'
                                : recoveryAction.replace(/\/modifier$/, '');
                            if (finalPath === expectedPath) {
                                if (response.ok) {
                                    clearPendingPayload();
                                } else {
                                    lockForRetry();
                                    showNetworkStatus(
                                        `Le serveur a répondu avec une erreur (${response.status}). Le résultat peut être incertain ; réessayez cette même commande.`
                                    );
                                    return;
                                }
                            }
                            const html = await response.text();
                            window.history.replaceState(null, '', response.url);
                            document.open();
                            document.write(html);
                            document.close();
                            return;
                        }

                        if (response.status >= 400) {
                            lockForRetry();
                            showNetworkStatus(
                                `Le serveur a répondu avec une erreur (${response.status}). Le résultat peut être incertain ; réessayez cette même commande.`
                            );
                            return;
                        }

                        throw new Error('Le serveur n’a pas confirmé le résultat de la commande.');
                    } catch (error) {
                        pendingPayload = payload;
                        lockForRetry();
                        showNetworkStatus(
                            'La réponse du serveur n’a pas été reçue. Le résultat est incertain. Réessayez cette même commande ; son identifiant empêche de créer un doublon.'
                        );
                    } finally {
                        window.clearTimeout(timeout);
                        requestInProgress = false;
                    }
                });

                window.addEventListener('offline', refreshNetworkStatus);
                window.addEventListener('online', refreshNetworkStatus);
                refreshNetworkStatus();
            </script>
        <?php endif; ?>
    </main>
    </div>
</div>
</body>
</html>
