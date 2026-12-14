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

        $returnUrl = $this->safeReturnUrl(Flight::request()->query->retour ?? null, '/livres');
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
            'returnUrl' => $returnUrl,
        ]);
    }

    public function index(): void
    {
        if (!AccessControl::requireMember()) {
            return;
        }

        $filters = $this->parseOrderFilters($_GET);
        $listUrl = $this->orderListUrl('/commandes', $filters);

        Flight::render('commande/index', [
            'title' => 'Mes commandes',
            'commandes' => $this->commande->getAllForMember((int) $_SESSION['auth_user']['id'], $filters),
            'message' => $this->takeFlash('message'),
            'detailBase' => '/commandes',
            'listUrl' => $listUrl,
            'filters' => $filters,
            'emptyMessage' => 'Vous n’avez pas encore passé de commande.',
            'adminMode' => false,
        ]);
    }

    public function adminIndex(): void
    {
        if (!AccessControl::requireAdmin()) {
            return;
        }

        $query = $_GET;
        $lateOnly = ($query['en_retard'] ?? '') === '1';
        $filters = $this->parseOrderFilters($query);
        $listUrl = $this->orderListUrl('/admin/commandes', $filters, $lateOnly);
        Flight::render('commande/index', [
            'title' => 'Gestion des commandes',
            'commandes' => $this->commande->getAllForAdmin($lateOnly, $filters),
            'message' => $this->takeFlash('message'),
            'detailBase' => '/admin/commandes',
            'listUrl' => $listUrl,
            'filters' => $filters,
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

        $returnUrl = $this->safeReturnUrl(Flight::request()->query->retour ?? null, '/commandes');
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
                'backUrl' => $returnUrl,
            ]);
            return;
        }

        Flight::render('commande/detail', [
            'title' => 'Détail de la commande',
            'commande' => $commande,
            'message' => $this->takeFlash('message'),
            'isAdmin' => false,
            'backUrl' => $returnUrl,
        ]);
    }

    public function adminDetail(string $id): void
    {
        if (!AccessControl::requireAdmin()) {
            return;
        }

        $returnUrl = $this->safeReturnUrl(Flight::request()->query->retour ?? null, '/admin/commandes');
        $commande = $this->commande->getForAdminById((int) $id);
        if ($commande === null) {
            Flight::response()->status(404);
            Flight::render('commande/detail', [
                'title' => 'Commande introuvable',
                'commande' => null,
                'message' => $this->takeFlash('message'),
                'isAdmin' => true,
                'backUrl' => $returnUrl,
            ]);
            return;
        }

        Flight::render('commande/detail', [
            'title' => 'Détail de la commande',
            'commande' => $commande,
            'message' => $this->takeFlash('message'),
            'isAdmin' => true,
            'backUrl' => $returnUrl,
        ]);
    }

    public function cancelDraft(string $id): void
    {
        if (!AccessControl::requireMember()) {
            return;
        }

        $orderId = (int) $id;
        $returnUrl = $this->safeReturnUrl(Flight::request()->data->retour ?? null, '/commandes');
        if (!$this->validCsrfToken()) {
            $_SESSION['message'] = 'Le formulaire a expiré. Rechargez la page puis réessayez.';
            Flight::redirect('/commandes/' . $orderId . '?' . http_build_query(['retour' => $returnUrl]));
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

        Flight::redirect($cancelled
            ? '/commandes/' . $orderId . '?' . http_build_query(['retour' => $returnUrl])
            : $returnUrl);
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
        $returnUrl = $this->safeReturnUrl(Flight::request()->data->retour ?? null, '/admin/commandes');
        if (!$this->validCsrfToken()) {
            $_SESSION['message'] = 'Le formulaire a expiré. Rechargez la page puis réessayez.';
            Flight::redirect('/admin/commandes/' . $orderId . '?' . http_build_query(['retour' => $returnUrl]));
            return;
        }

        $delivered = $this->commande->deliverValidated(
            $orderId,
            (int) $_SESSION['auth_user']['id']
        );
        $_SESSION['message'] = $delivered
            ? 'La commande a été marquée comme livrée.'
            : 'Cette commande est introuvable ou n’est pas validée.';

        Flight::redirect('/admin/commandes/' . $orderId . '?' . http_build_query(['retour' => $returnUrl]));
    }

    private function decideDraft(int $orderId, string $status): void
    {
        if (!AccessControl::requireAdmin()) {
            return;
        }

        $returnUrl = $this->safeReturnUrl(Flight::request()->data->retour ?? null, '/admin/commandes');
        if (!$this->validCsrfToken()) {
            $_SESSION['message'] = 'Le formulaire a expiré. Rechargez la page puis réessayez.';
            Flight::redirect('/admin/commandes/' . $orderId . '?' . http_build_query(['retour' => $returnUrl]));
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

        Flight::redirect('/admin/commandes/' . $orderId . '?' . http_build_query(['retour' => $returnUrl]));
    }

    public function editForm(string $id): void
    {
        if (!AccessControl::requireMember()) {
            return;
        }

        $returnUrl = $this->safeReturnUrl(Flight::request()->query->retour ?? null, '/commandes');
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
                'backUrl' => $returnUrl,
            ]);
            return;
        }

        if ($commande['statut'] !== 'draft') {
            $_SESSION['message'] = 'Seules les commandes en brouillon peuvent être modifiées.';
            Flight::redirect(
                '/commandes/' . (int) $commande['id']
                . '?' . http_build_query(['retour' => $returnUrl])
            );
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
            (int) $commande['id'],
            $returnUrl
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
        $returnUrl = $this->safeReturnUrl(
            Flight::request()->data->retour ?? null,
            $orderId === null ? '/livres' : '/commandes'
        );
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
                    'backUrl' => $returnUrl,
                ]);
                return;
            }
            if ($commande['statut'] !== 'draft') {
                $_SESSION['message'] = 'Seules les commandes en brouillon peuvent être modifiées.';
                Flight::redirect(
                    '/commandes/' . $orderId . '?' . http_build_query(['retour' => $returnUrl])
                );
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
                $previousSubmission = $_SESSION['commande_submissions'][$idempotencyKey] ?? null;
                if (
                    is_array($previousSubmission)
                    && (int) ($previousSubmission['member_id'] ?? 0) === $memberId
                    && (int) ($previousSubmission['order_id'] ?? 0) > 0
                ) {
                    $_SESSION['message'] = 'Cette commande a déjà été envoyée.';
                    Flight::redirect(
                        '/commandes/' . (int) $previousSubmission['order_id']
                        . '?' . http_build_query(['retour' => $returnUrl])
                    );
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
                $orderId,
                $returnUrl
            );
            return;
        }

        try {
            if ($orderId === null) {
                $orderId = $this->commande->createDraft($memberId, $lines);
            } elseif (!$this->commande->replaceDraftLines($memberId, $orderId, $lines)) {
                $_SESSION['message'] = 'Le brouillon n’existe plus ou n’est plus modifiable.';
                Flight::redirect('/commandes');
                return;
            }
        } catch (InvalidArgumentException $exception) {
            $lineErrors[0]['livre_id'] = $exception->getMessage();
            $this->renderForm($lines, $lineErrors, null, $idempotencyKey, 422, $orderId, $returnUrl);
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
            : 'Votre commande a été envoyée.';
        Flight::redirect(
            '/commandes/' . $orderId . '?' . http_build_query(['retour' => $returnUrl])
        );
    }

    private function renderForm(
        array $lines,
        array $lineErrors,
        ?string $error,
        ?string $idempotencyKey,
        int $status,
        ?int $orderId = null,
        string $returnUrl = '/commandes'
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
            'returnUrl' => $returnUrl,
        ]);
    }

    private function takeFlash(string $key): ?string
    {
        $message = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);

        return is_string($message) ? $message : null;
    }

    private function parseOrderFilters(array $query): array
    {
        $search = $query['q'] ?? '';
        $status = $query['statut'] ?? '';
        $from = $this->validOrderDate($query['du'] ?? null);
        $to = $this->validOrderDate($query['au'] ?? null);
        if ($from !== null && $to !== null && $from > $to) {
            $from = null;
            $to = null;
        }

        return [
            'q' => is_string($search) ? trim(substr($search, 0, 100)) : '',
            'statut' => is_string($status)
                && in_array($status, ['draft', 'validated', 'delivered', 'cancelled', 'rejected'], true)
                    ? $status
                    : '',
            'du' => $from ?? '',
            'au' => $to ?? '',
        ];
    }

    private function validOrderDate(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone(APP_TIMEZONE));
        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }

    private function orderListUrl(string $path, array $filters, bool $lateOnly = false): string
    {
        $parameters = array_filter($filters, static fn (string $value): bool => $value !== '');
        if ($lateOnly) {
            $parameters['en_retard'] = '1';
        }

        return $path . ($parameters === [] ? '' : '?' . http_build_query($parameters));
    }

    private function safeReturnUrl(mixed $value, string $fallback): string
    {
        if (!is_string($value) || str_contains($value, '\\')) {
            return $fallback;
        }

        $parts = parse_url($value);
        if (
            $parts === false
            || isset($parts['scheme'])
            || isset($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['fragment'])
        ) {
            return $fallback;
        }

        $path = $parts['path'] ?? '';
        parse_str($parts['query'] ?? '', $query);
        $isAdmin = ($_SESSION['auth_user']['role'] ?? null) === 'admin';
        if ($isAdmin && $path === '/admin/commandes') {
            return $this->orderListUrl(
                '/admin/commandes',
                $this->parseOrderFilters($query),
                ($query['en_retard'] ?? null) === '1'
            );
        }
        if (!$isAdmin && $path === '/commandes') {
            return $this->orderListUrl('/commandes', $this->parseOrderFilters($query));
        }
        if (!$isAdmin && $path === '/livres') {
            $safeQuery = [];
            if (isset($query['q']) && is_string($query['q'])) {
                $safeQuery['q'] = substr($query['q'], 0, 200);
            }
            foreach (['category', 'page'] as $key) {
                $number = filter_var($query[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($number !== false) {
                    $safeQuery[$key] = $number;
                }
            }
            if (in_array($query['sort'] ?? null, ['titre', 'auteur', 'categorie', 'prix'], true)) {
                $safeQuery['sort'] = $query['sort'];
            }
            if (in_array($query['direction'] ?? null, ['asc', 'desc'], true)) {
                $safeQuery['direction'] = $query['direction'];
            }
            if (($query['stock_bas'] ?? null) === '1') {
                $safeQuery['stock_bas'] = '1';
            }

            return '/livres' . ($safeQuery === [] ? '' : '?' . http_build_query($safeQuery));
        }

        return $fallback;
    }

    private function validCsrfToken(): bool
    {
        $token = Flight::request()->data->csrf_token;

        return is_string($token)
            && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }
}
