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
            'error' => null,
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
        ]);
    }

    public function detail(string $id): void
    {
        $isAdmin = ($_SESSION['auth_user']['role'] ?? null) === 'admin';
        if ($isAdmin) {
            if (!AccessControl::requireAdmin()) {
                return;
            }
            $commande = $this->commande->getForAdminById((int) $id);
        } else {
            if (!AccessControl::requireMember()) {
                return;
            }
            $commande = $this->commande->getForMemberById(
                (int) $_SESSION['auth_user']['id'],
                (int) $id
            );
        }

        if ($commande === null) {
            Flight::response()->status(404);
            Flight::render('commande/detail', [
                'title' => 'Commande introuvable',
                'commande' => null,
                'isAdmin' => $isAdmin,
                'csrfToken' => $this->csrfToken(),
                'message' => $this->takeFlash('message'),
                'error' => $this->takeFlash('error'),
            ]);
            return;
        }

        Flight::render('commande/detail', [
            'title' => 'Détail de la commande #' . (int) $commande['id'],
            'commande' => $commande,
            'isAdmin' => $isAdmin,
            'csrfToken' => $this->csrfToken(),
            'message' => $this->takeFlash('message'),
            'error' => $this->takeFlash('error'),
        ]);
    }

    public function store(): void
    {
        if (!AccessControl::requireMember()) {
            return;
        }

        $submittedLines = Flight::request()->data->lignes;
        $lines = [];
        $error = null;

        if (!is_array($submittedLines) || $submittedLines === []) {
            $error = 'Ajoutez au moins un livre à la commande.';
        } elseif (count($submittedLines) > self::MAX_LINES) {
            $error = 'Une commande ne peut pas contenir plus de ' . self::MAX_LINES . ' lignes.';
        } else {
            foreach (array_values($submittedLines) as $line) {
                if (!is_array($line)) {
                    $lines[] = ['livre_id' => null, 'quantite' => 1];
                    $error ??= 'Les lignes de commande envoyées sont invalides.';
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

                $lines[] = [
                    'livre_id' => $bookId === false ? null : $bookId,
                    'quantite' => $quantity === false ? null : $quantity,
                ];

                if ($bookId === false || $quantity === false) {
                    $error ??= 'Choisissez un livre et une quantité entière entre 1 et 999 pour chaque ligne.';
                }
            }
        }

        if ($error !== null) {
            $this->renderForm($lines === [] ? [['livre_id' => null, 'quantite' => 1]] : $lines, $error, 422);
            return;
        }

        try {
            $orderId = $this->commande->createDraft(
                (int) $_SESSION['auth_user']['id'],
                $lines
            );
        } catch (InvalidArgumentException $exception) {
            $this->renderForm($lines, $exception->getMessage(), 422);
            return;
        }

        $_SESSION['message'] = 'Votre commande #' . $orderId . ' a été envoyée.';
        Flight::redirect('/commandes');
    }

    private function renderForm(array $lines, string $error, int $status): void
    {
        Flight::response()->status($status);
        Flight::render('commande/form', [
            'title' => 'Passer une commande',
            'books' => $this->livre->getOrderableBooks(),
            'lines' => $lines,
            'error' => $error,
        ]);
    }

    private function takeFlash(string $key): ?string
    {
        $message = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);

        return is_string($message) ? $message : null;
    }

    public function adminIndex(): void
    {
        if (!AccessControl::requireAdmin()) {
            return;
        }

        Flight::render('commande/admin-index', [
            'title' => 'Gestion des commandes',
            'commandes' => $this->commande->getAllForAdmin(),
            'csrfToken' => $this->csrfToken(),
            'message' => $this->takeFlash('message'),
            'error' => $this->takeFlash('error'),
        ]);
    }

    public function validateForAdmin(string $id): void
    {
        $this->changeStatusForAdmin((int) $id, 'validated');
    }

    public function cancelForAdmin(string $id): void
    {
        $this->changeStatusForAdmin((int) $id, 'cancelled');
    }

    private function changeStatusForAdmin(int $orderId, string $status): void
    {
        if (!AccessControl::requireAdmin()) {
            return;
        }

        $request = Flight::request()->data;
        $token = $request->csrf_token;
        $returnTo = $request->return_to;
        $detailPath = '/commandes/' . $orderId;
        if (
            !is_string($token)
            || !isset($_SESSION['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $token)
            || !is_string($returnTo)
            || !in_array($returnTo, ['/admin/commandes', $detailPath], true)
        ) {
            $this->setFlash('error', 'Action impossible. Rechargez la page puis réessayez.');
            Flight::redirect('/admin/commandes');
            return;
        }

        if ($this->commande->updateStatus($orderId, $status)) {
            $this->setFlash('message', 'Le statut de la commande a été mis à jour.');
        } else {
            $this->setFlash('error', 'La commande n’a pas pu être mise à jour.');
        }

        Flight::redirect($returnTo);
    }

    private function csrfToken(): string
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    private function setFlash(string $key, string $message): void
    {
        $_SESSION[$key] = $message;
    }
}
