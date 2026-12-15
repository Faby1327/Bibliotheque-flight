<?php

class CommandeControllerV1
{
    public function __construct(
        private Commande $commande,
        private Utilisateur $utilisateur
    ) {
    }

    public function lister(): void
    {
        Reponse::ok(array_map(
            [CommandePresenterV1::class, 'presenter'],
            $this->commande->getAll()
        ));
    }

    public function lire(string $id): void
    {
        $user = $this->authenticatedUser();
        if ($user === null) {
            return;
        }

        $orderId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($orderId === false) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        if ($user['role'] === 'admin') {
            $commande = $this->commande->getForAdminById($orderId);
        } elseif ($user['role'] === 'membre') {
            $commande = $this->commande->getForMemberById((int) $user['id'], $orderId);
        } else {
            Reponse::erreur('Accès interdit', 403);
            return;
        }

        if ($commande === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        Reponse::ok(CommandePresenterV1::presenter($commande));
    }

    private function authenticatedUser(): ?array
    {
        $userId = filter_var(
            $_SESSION['auth_user']['id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $sessionEmail = $_SESSION['auth_user']['email'] ?? null;

        if ($userId === false || !is_string($sessionEmail)) {
            Reponse::erreur('Authentification requise', 401);
            return null;
        }

        $user = $this->utilisateur->getById($userId);
        if (
            $user === null
            || $user['email_verified_at'] === null
            || strcasecmp($sessionEmail, $user['email']) !== 0
        ) {
            unset($_SESSION['auth_user']);
            Reponse::erreur('Authentification requise', 401);
            return null;
        }

        return $user;
    }
}
