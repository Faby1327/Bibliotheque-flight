<?php

class CommandeController
{
    private const MAX_LINES = 20;

    public function __construct(
        private Commande $commande,
        private Livre $livre
    ) {
    }

    public function createForm(): void
    {
        if (!AccessControl::requireMember()) {
            return;
        }

        $books = $this->livre->getOrderableBooks();
        $requestedBookId = filter_var(
            Flight::request()->query->livre_id,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $selectedBookId = $requestedBookId === false
            || !in_array($requestedBookId, array_column($books, 'id'), true)
                ? null
                : $requestedBookId;

        Flight::render('commande/form', [
            'title' => 'Passer une commande',
            'books' => $books,
            'lines' => [['livre_id' => $selectedBookId, 'quantite' => 1]],
            'lineErrors' => [],
            'error' => null,
            'idempotencyKey' => bin2hex(random_bytes(32)),
            'formAction' => '/commandes',
            'allowEmptyLines' => false,
        ]);
    }

    public function index(): void
    {
        if (!AccessControl::requireMember()) {
            return;
        }

        Flight::render('commande/index', [
            'title' => 'Mes commandes',
            'commandes' => $this->commande->getAllForMember((int) $_SESSION['auth_user']['id']),
            'message' => $this->takeFlash('message'),
            'detailBase' => '/commandes',
            'emptyMessage' => 'Vous n’avez pas encore passé de commande.',
            'adminMode' => false,
        ]);
    }

    public function adminIndex(): void
    {
        if (!AccessControl::requireAdmin()) {
            return;
        }

        $lateOnly = (Flight::request()->query->en_retard ?? '') === '1';
        Flight::render('commande/index', [
            'title' => 'Gestion des commandes',
            'commandes' => $this->commande->getAllForAdmin($lateOnly),
            'message' => $this->takeFlash('message'),
            'detailBase' => '/admin/commandes',
            'emptyMessage' => 'Aucune commande à afficher.',
            'adminMode' => true,
            'lateOnly' => $lateOnly,
        ]);
    }

    public function detail(string $id): void
    {
        if (!AccessControl::requireMember()) {
            return;
        }

        $commande = $this->commande->getForMemberById(
            (int) $_SESSION['auth_user']['id'],
            (int) $id
        );

        if ($commande === null) {
            Flight::response()->status(404);
            Flight::render('commande/detail', [
                'title' => 'Commande introuvable',
                'commande' => null,
                'message' => $this->takeFlash('message'),
                'isAdmin' => false,
                'backUrl' => '/commandes',
            ]);
            return;
        }

        Flight::render('commande/detail', [
            'title' => 'Détail de la commande #' . (int) $commande['id'],
            'commande' => $commande,
            'message' => $this->takeFlash('message'),
            'isAdmin' => false,
            'backUrl' => '/commandes',
        ]);
    }

    public function adminDetail(string $id): void
    {
        if (!AccessControl::requireAdmin()) {
            return;
        }

        $commande = $this->commande->getForAdminById((int) $id);
        if ($commande === null) {
            Flight::response()->status(404);
            Flight::render('commande/detail', [
                'title' => 'Commande introuvable',
                'commande' => null,
                'message' => $this->takeFlash('message'),
                'isAdmin' => true,
                'backUrl' => '/admin/commandes',
            ]);
            return;
        }

        Flight::render('commande/detail', [
            'title' => 'Détail de la commande #' . (int) $commande['id'],
            'commande' => $commande,
            'message' => $this->takeFlash('message'),
            'isAdmin' => true,
            'backUrl' => '/admin/commandes',
        ]);
    }

    public function cancelDraft(string $id): void
    {
        if (!AccessControl::requireMember()) {
            return;
        }

        $orderId = (int) $id;
        if (!$this->validCsrfToken()) {
            $_SESSION['message'] = 'Le formulaire a expiré. Rechargez la page puis réessayez.';
            Flight::redirect('/commandes/' . $orderId);
            return;
        }

        $cancelled = $this->commande->cancelDraft(
            (int) $_SESSION['auth_user']['id'],
            $orderId,
            (int) $_SESSION['auth_user']['id']
        );
        $_SESSION['message'] = $cancelled
            ? 'Votre demande a été retirée avant validation.'
            : 'Cette commande est introuvable ou ne peut plus être annulée.';

        Flight::redirect($cancelled ? '/commandes/' . $orderId : '/commandes');
    }

    public function validateDraft(string $id): void
    {
        $this->decideDraft((int) $id, 'validated');
    }

    public function rejectDraft(string $id): void
    {
        $this->decideDraft((int) $id, 'rejected');
    }

    public function deliverValidated(string $id): void
    {
        if (!AccessControl::requireAdmin()) {
            return;
        }

        $orderId = (int) $id;
        if (!$this->validCsrfToken()) {
            $_SESSION['message'] = 'Le formulaire a expiré. Rechargez la page puis réessayez.';
            Flight::redirect('/admin/commandes/' . $orderId);
            return;
        }

        $delivered = $this->commande->deliverValidated(
            $orderId,
            (int) $_SESSION['auth_user']['id']
        );
        $_SESSION['message'] = $delivered
            ? 'La commande a été marquée comme livrée.'
            : 'Cette commande est introuvable ou n’est pas validée.';

        Flight::redirect('/admin/commandes/' . $orderId);
    }

    private function decideDraft(int $orderId, string $status): void
    {
        if (!AccessControl::requireAdmin()) {
            return;
        }

        if (!$this->validCsrfToken()) {
            $_SESSION['message'] = 'Le formulaire a expiré. Rechargez la page puis réessayez.';
            Flight::redirect('/admin/commandes/' . $orderId);
            return;
        }

        $changed = $this->commande->decideDraft(
            $orderId,
            $status,
            (int) $_SESSION['auth_user']['id']
        );
        $_SESSION['message'] = $changed
            ? ($status === 'validated'
                ? 'La commande a été validée.'
                : 'La commande a été refusée.')
            : ($status === 'validated'
                ? 'Cette commande est introuvable, a déjà reçu une décision ou le stock est insuffisant.'
                : 'Cette commande est introuvable ou a déjà reçu une décision.');

        Flight::redirect('/admin/commandes/' . $orderId);
    }

    public function editForm(string $id): void
    {
        if (!AccessControl::requireMember()) {
            return;
        }

        $commande = $this->commande->getForMemberById(
            (int) $_SESSION['auth_user']['id'],
            (int) $id
        );

        if ($commande === null) {
            Flight::response()->status(404);
            Flight::render('commande/detail', [
                'title' => 'Commande introuvable',
                'commande' => null,
                'message' => null,
                'isAdmin' => false,
                'backUrl' => '/commandes',
            ]);
            return;
        }

        if ($commande['statut'] !== 'draft') {
            $_SESSION['message'] = 'Seules les commandes en brouillon peuvent être modifiées.';
            Flight::redirect('/commandes/' . (int) $commande['id']);
            return;
        }

        $lines = array_map(
            static fn (array $line): array => [
                'livre_id' => $line['livre_id'],
                'quantite' => $line['quantite'],
            ],
            $commande['lignes']
        );

        $this->renderForm(
            $lines === [] ? [['livre_id' => null, 'quantite' => 1]] : $lines,
            [],
            null,
            null,
            200,
            (int) $commande['id']
        );
    }

    public function store(): void
    {
        $this->saveDraft(null);
    }

    public function updateDraft(string $id): void
    {
        $this->saveDraft((int) $id);
    }

    private function saveDraft(?int $orderId): void
    {
        if (!AccessControl::requireMember()) {
            return;
        }

        $memberId = (int) $_SESSION['auth_user']['id'];
        if (!isset($_SESSION['commande_submissions']) || !is_array($_SESSION['commande_submissions'])) {
            $_SESSION['commande_submissions'] = [];
        }

        if ($orderId !== null) {
            $commande = $this->commande->getForMemberById($memberId, $orderId);
            if ($commande === null) {
                Flight::response()->status(404);
                Flight::render('commande/detail', [
                    'title' => 'Commande introuvable',
                    'commande' => null,
                    'message' => null,
                    'isAdmin' => false,
                    'backUrl' => '/commandes',
                ]);
                return;
            }
            if ($commande['statut'] !== 'draft') {
                $_SESSION['message'] = 'Seules les commandes en brouillon peuvent être modifiées.';
                Flight::redirect('/commandes/' . $orderId);
                return;
            }
        }

        $submittedLines = Flight::request()->data->lignes;
        $idempotencyKey = null;
        $lines = [];
        $lineErrors = [];
        $error = null;

        if ($orderId === null) {
            $idempotencyKey = Flight::request()->data->cle_idempotence;
            if (!is_string($idempotencyKey) || preg_match('/\A[a-f0-9]{64}\z/D', $idempotencyKey) !== 1) {
                $idempotencyKey = bin2hex(random_bytes(32));
                $error = 'Le formulaire a expiré. Vérifiez les informations puis réessayez.';
            } else {
                $existingOrderId = $this->commande->getIdempotentOrderId($memberId, $idempotencyKey);
                if ($existingOrderId !== null) {
                    $_SESSION['message'] = 'Cette commande a déjà été reçue. Aucun doublon n’a été créé.';
                    Flight::redirect('/commandes');
                    return;
                }

                $previousSubmission = $_SESSION['commande_submissions'][$idempotencyKey] ?? null;
                if (
                    is_array($previousSubmission)
                    && (int) ($previousSubmission['member_id'] ?? 0) === $memberId
                    && (int) ($previousSubmission['order_id'] ?? 0) > 0
                ) {
                    $_SESSION['message'] = 'Votre commande #' . (int) $previousSubmission['order_id'] . ' a déjà été envoyée.';
                    Flight::redirect('/commandes');
                    return;
                }
            }
        }

        if ($orderId !== null && ($submittedLines === null || $submittedLines === [])) {
            $submittedLines = [];
        } elseif (!is_array($submittedLines)) {
            $submittedLines = [];
            $lines[] = ['livre_id' => null, 'quantite' => 1];
            $lineErrors[0]['livre_id'] = 'Choisissez au moins un livre pour la commande.';
        } elseif ($submittedLines === []) {
            $lines[] = ['livre_id' => null, 'quantite' => 1];
            $lineErrors[0]['livre_id'] = 'Choisissez au moins un livre pour la commande.';
        } elseif (count($submittedLines) > self::MAX_LINES && $error === null) {
            $error = 'Une commande ne peut pas contenir plus de ' . self::MAX_LINES . ' lignes.';
            $submittedLines = array_slice($submittedLines, 0, self::MAX_LINES);
        }

        if ($error === null) {
            $availableBooks = [];
            foreach ($this->livre->getOrderableBooks() as $book) {
                $availableBooks[(int) $book['id']] = (int) $book['stock'];
            }
            $requestedQuantities = [];

            foreach (array_values($submittedLines) as $index => $line) {
                if (!is_array($line)) {
                    $lines[] = ['livre_id' => null, 'quantite' => 1];
                    $lineErrors[$index] = [
                        'livre_id' => 'Choisissez un livre valide.',
                        'quantite' => 'Saisissez une quantité valide.',
                    ];
                    continue;
                }

                $bookId = filter_var(
                    $line['livre_id'] ?? null,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                );
                $quantity = filter_var(
                    $line['quantite'] ?? null,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1, 'max_range' => 999]]
                );

                $validBookId = $bookId !== false
                    && array_key_exists($bookId, $availableBooks);
                $lines[] = [
                    'livre_id' => $validBookId ? $bookId : null,
                    'quantite' => $quantity === false ? null : $quantity,
                ];

                if (!$validBookId) {
                    $lineErrors[$index]['livre_id'] = 'Choisissez un livre disponible.';
                }
                if ($quantity === false) {
                    $lineErrors[$index]['quantite'] = 'Saisissez une quantité entière entre 1 et 999.';
                } elseif ($validBookId) {
                    $requestedQuantities[$bookId] = ($requestedQuantities[$bookId] ?? 0) + $quantity;
                    if ($requestedQuantities[$bookId] > $availableBooks[$bookId]) {
                        $lineErrors[$index]['quantite'] = 'La quantité demandée dépasse le stock disponible ('
                            . $availableBooks[$bookId] . ' exemplaire(s)).';
                    }
                }
            }
        } else {
            if (is_array($submittedLines)) {
                foreach (array_slice(array_values($submittedLines), 0, self::MAX_LINES) as $line) {
                    $lines[] = is_array($line)
                        ? [
                            'livre_id' => $line['livre_id'] ?? null,
                            'quantite' => $line['quantite'] ?? 1,
                        ]
                        : ['livre_id' => null, 'quantite' => 1];
                }
            }
        }

        if ($error !== null || $lineErrors !== []) {
            $this->renderForm(
                $lines === [] ? [['livre_id' => null, 'quantite' => 1]] : $lines,
                $lineErrors,
                $error,
                $idempotencyKey,
                422,
                $orderId
            );
            return;
        }

        try {
            if ($orderId === null) {
                $orderId = $this->commande->createDraft($memberId, $lines, $idempotencyKey);
            } elseif (!$this->commande->replaceDraftLines($memberId, $orderId, $lines)) {
                $_SESSION['message'] = 'Le brouillon n’existe plus ou n’est plus modifiable.';
                Flight::redirect('/commandes');
                return;
            }
        } catch (InvalidArgumentException $exception) {
            $lineErrors[0]['livre_id'] = $exception->getMessage();
            $this->renderForm($lines, $lineErrors, null, $idempotencyKey, 422, $orderId);
            return;
        }

        if ($idempotencyKey !== null) {
            $_SESSION['commande_submissions'][$idempotencyKey] = [
                'member_id' => $memberId,
                'order_id' => $orderId,
            ];
        }

        $_SESSION['message'] = $idempotencyKey === null
            ? 'Votre brouillon a été modifié.'
            : 'Votre commande #' . $orderId . ' a été envoyée.';
        Flight::redirect($idempotencyKey === null ? '/commandes/' . $orderId : '/commandes');
    }

    private function renderForm(
        array $lines,
        array $lineErrors,
        ?string $error,
        ?string $idempotencyKey,
        int $status,
        ?int $orderId = null
    ): void
    {
        Flight::response()->status($status);
        Flight::render('commande/form', [
            'title' => $orderId === null ? 'Passer une commande' : 'Modifier le brouillon',
            'books' => $this->livre->getOrderableBooks(),
            'lines' => $lines,
            'lineErrors' => $lineErrors,
            'error' => $error,
            'idempotencyKey' => $idempotencyKey,
            'formAction' => $orderId === null
                ? '/commandes'
                : '/commandes/' . $orderId . '/modifier',
            'allowEmptyLines' => $orderId !== null,
        ]);
    }

    private function takeFlash(string $key): ?string
    {
        $message = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);

        return is_string($message) ? $message : null;
    }

    private function validCsrfToken(): bool
    {
        $token = Flight::request()->data->csrf_token;

        return is_string($token)
            && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }
}
