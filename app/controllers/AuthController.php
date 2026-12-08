<?php

class AuthController
{
    private Utilisateur $utilisateur;

    public function __construct(Utilisateur $utilisateur)
    {
        $this->utilisateur = $utilisateur;
    }

    public function loginForm(): void
    {
        if ($this->isAuthenticated()) {
            Flight::redirect('/livres');
            return;
        }

        Flight::render('auth/connexion', [
            'title' => 'Connexion',
            'csrfToken' => $this->csrfToken(),
            'error' => $this->takeFlash('auth_error'),
            'message' => $this->takeFlash('auth_message'),
        ]);
    }

    public function login(): void
    {
        if (!$this->validCsrfToken()) {
            $this->fail('/connexion');
            return;
        }

        $request = Flight::request()->data;
        $email = strtolower(trim((string) ($request->email ?? '')));
        $password = $request->password;
        $utilisateur = filter_var($email, FILTER_VALIDATE_EMAIL)
            ? $this->utilisateur->getByEmail($email)
            : null;

        if (
            $utilisateur === null
            || !is_string($password)
            || !is_string($utilisateur['password_hash'])
            || !password_verify($password, $utilisateur['password_hash'])
        ) {
            $this->fail('/connexion');
            return;
        }

        session_regenerate_id(true);
        $_SESSION['auth_user'] = [
            'id' => (int) $utilisateur['id'],
            'nom' => $utilisateur['nom'],
            'email' => $utilisateur['email'],
            'role' => $utilisateur['role'],
        ];
        Flight::redirect('/livres');
    }

    public function registerForm(): void
    {
        if ($this->isAuthenticated()) {
            Flight::redirect('/livres');
            return;
        }

        Flight::render('auth/inscription', [
            'title' => 'Inscription',
            'csrfToken' => $this->csrfToken(),
            'error' => $this->takeFlash('auth_error'),
        ]);
    }

    public function register(): void
    {
        if (!$this->validCsrfToken()) {
            $this->fail('/inscription');
            return;
        }

        $request = Flight::request()->data;
        $nom = trim((string) ($request->nom ?? ''));
        $email = strtolower(trim((string) ($request->email ?? '')));
        $password = $request->password;
        $confirmation = $request->password_confirmation;

        if (
            $nom === ''
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || !is_string($password)
            || strlen($password) < 8
            || !is_string($confirmation)
            || !hash_equals($password, $confirmation)
        ) {
            $this->fail('/inscription');
            return;
        }

        try {
            $this->utilisateur->create($nom, $email, password_hash($password, PASSWORD_DEFAULT));
        } catch (PDOException $exception) {
            $this->fail('/inscription');
            return;
        }

        $_SESSION['auth_message'] = 'Inscription terminée. Vous pouvez vous connecter.';
        Flight::redirect('/connexion');
    }

    public function logout(): void
    {
        if (!$this->validCsrfToken()) {
            $this->fail('/connexion');
            return;
        }

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $cookie = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $cookie['path'],
                $cookie['domain'],
                $cookie['secure'],
                $cookie['httponly']
            );
        }
        session_destroy();
        Flight::redirect('/');
    }

    private function isAuthenticated(): bool
    {
        return isset($_SESSION['auth_user']['id']);
    }

    private function csrfToken(): string
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    private function validCsrfToken(): bool
    {
        $token = Flight::request()->data->csrf_token;

        return is_string($token)
            && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    private function fail(string $redirect): void
    {
        $_SESSION['auth_error'] = 'Impossible de traiter la demande. Vérifiez les informations puis réessayez.';
        Flight::redirect($redirect);
    }

    private function takeFlash(string $key): ?string
    {
        $message = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);

        return is_string($message) ? $message : null;
    }
}