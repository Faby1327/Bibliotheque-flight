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
            ]);
            return;
        }

        Flight::render('commande/detail', [
            'title' => 'Détail de la commande #' . (int) $commande['id'],
            'commande' => $commande,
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
}
