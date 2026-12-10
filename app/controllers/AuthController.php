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
            'errors' => $this->takeFlashArray('auth_field_errors'),
            'old' => $this->takeFlashArray('auth_old'),
        ]);
    }

    public function login(): void
    {
        if (!$this->validCsrfToken()) {
            $this->fail('/connexion');
            return;
        }

        $request = Flight::request()->data;
        $email = is_string($request->email ?? null)
            ? strtolower(trim($request->email))
            : '';
        $password = $request->password;
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->fail(
                '/connexion',
                'Saisissez une adresse e-mail valide.',
                ['email' => 'Saisissez une adresse e-mail valide.'],
                ['email' => $email]
            );
            return;
        }

        $utilisateur = filter_var($email, FILTER_VALIDATE_EMAIL)
            ? $this->utilisateur->getByEmail($email)
            : null;

        if (
            $utilisateur === null
            || !is_string($password)
            || !is_string($utilisateur['password_hash'])
            || !password_verify($password, $utilisateur['password_hash'])
        ) {
            $this->fail(
                '/connexion',
                'Adresse e-mail ou mot de passe incorrect.',
                ['password' => 'Adresse e-mail ou mot de passe incorrect.'],
                ['email' => $email]
            );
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
            'errors' => $this->takeFlashArray('auth_field_errors'),
            'old' => $this->takeFlashArray('auth_old'),
        ]);
    }

    public function register(): void
    {
        if (!$this->validCsrfToken()) {
            $this->fail('/inscription');
            return;
        }

        $request = Flight::request()->data;
        $nom = is_string($request->nom ?? null) ? trim($request->nom) : '';
        $email = is_string($request->email ?? null)
            ? strtolower(trim($request->email))
            : '';
        $password = $request->password;
        $confirmation = $request->password_confirmation;

        $errors = [];
        if ($nom === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        }
        if (!is_string($password) || strlen($password) < 8) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if (
            !is_string($password)
            || !is_string($confirmation)
            || !hash_equals($password, $confirmation)
        ) {
            $errors['password_confirmation'] = 'Les mots de passe ne correspondent pas.';
        }

        if ($errors !== []) {
            $this->fail(
                '/inscription',
                null,
                $errors,
                ['nom' => $nom, 'email' => $email]
            );
            return;
        }

        if ($this->utilisateur->getByEmail($email) !== null) {
            $this->fail(
                '/inscription',
                null,
                ['email' => 'Cette adresse e-mail est déjà utilisée.'],
                ['nom' => $nom, 'email' => $email]
            );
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

    public function profile(): void
    {
        if (!AccessControl::requireAuthenticated()) {
            return;
        }

        $this->renderProfile(
            $_SESSION['auth_user'],
            $this->takeFlashArray('profile_errors'),
            $this->takeFlashArray('profile_old'),
            $this->takeFlash('profile_error'),
            $this->takeFlash('profile_message'),
            $this->takeFlashArray('password_errors'),
            $this->takeFlash('password_error'),
            $this->takeFlash('password_message')
        );
    }

    public function updateProfile(): void
    {
        if (!AccessControl::requireAuthenticated()) {
            return;
        }

        if (!$this->validCsrfToken()) {
            $_SESSION['profile_error'] = 'Le formulaire a expiré. Rechargez la page puis réessayez.';
            Flight::redirect('/profil');
            return;
        }

        $request = Flight::request()->data;
        $nom = is_string($request->nom ?? null) ? trim($request->nom) : '';
        $email = is_string($request->email ?? null)
            ? strtolower(trim($request->email))
            : '';
        $userId = (int) $_SESSION['auth_user']['id'];
        $errors = [];

        if ($nom === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        } elseif (preg_match('/\A.{1,120}\z/u', $nom) !== 1) {
            $errors['nom'] = 'Le nom ne doit pas dépasser 120 caractères.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            $errors['email'] = 'Saisissez une adresse e-mail valide de 254 caractères maximum.';
        } elseif ($this->utilisateur->emailExistsForAnotherUser($email, $userId)) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        if ($errors !== []) {
            $this->failProfile($errors, ['nom' => $nom, 'email' => $email]);
            return;
        }

        try {
            $updated = $this->utilisateur->updateProfile($userId, $nom, $email);
        } catch (PDOException $exception) {
            if (!$this->utilisateur->emailExistsForAnotherUser($email, $userId)) {
                throw $exception;
            }

            $this->failProfile(
                ['email' => 'Cette adresse e-mail est déjà utilisée.'],
                ['nom' => $nom, 'email' => $email]
            );
            return;
        }

        if (!$updated) {
            $_SESSION['profile_error'] = 'Impossible de modifier le profil. Réessayez.';
            Flight::redirect('/profil');
            return;
        }

        $_SESSION['auth_user']['nom'] = $nom;
        $_SESSION['auth_user']['email'] = $email;
        $_SESSION['profile_message'] = 'Votre profil a été mis à jour.';
        Flight::redirect('/profil');
    }

    public function updatePassword(): void
    {
        if (!AccessControl::requireAuthenticated()) {
            return;
        }

        if (!$this->validCsrfToken()) {
            $_SESSION['password_error'] = 'Le formulaire a expiré. Rechargez la page puis réessayez.';
            Flight::redirect('/profil');
            return;
        }

        $request = Flight::request()->data;
        $currentPassword = is_string($request->current_password ?? null)
            ? $request->current_password
            : '';
        $newPassword = is_string($request->new_password ?? null)
            ? $request->new_password
            : '';
        $confirmation = is_string($request->password_confirmation ?? null)
            ? $request->password_confirmation
            : '';
        $userId = (int) $_SESSION['auth_user']['id'];
        $errors = [];

        $passwordHash = $this->utilisateur->getPasswordHash($userId);
        if (
            $currentPassword === ''
            || $passwordHash === null
            || !password_verify($currentPassword, $passwordHash)
        ) {
            $errors['current_password'] = 'L’ancien mot de passe est incorrect.';
        }
        if (strlen($newPassword) < 8) {
            $errors['new_password'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        }
        if (
            $confirmation === ''
            || !hash_equals($newPassword, $confirmation)
        ) {
            $errors['password_confirmation'] = 'Les nouveaux mots de passe ne correspondent pas.';
        }

        if ($errors !== []) {
            $_SESSION['password_errors'] = $errors;
            Flight::redirect('/profil');
            return;
        }

        $updated = $this->utilisateur->updatePasswordHash(
            $userId,
            password_hash($newPassword, PASSWORD_DEFAULT)
        );
        if (!$updated) {
            $_SESSION['password_error'] = 'Impossible de modifier le mot de passe. Réessayez.';
            Flight::redirect('/profil');
            return;
        }

        session_regenerate_id(true);
        $_SESSION['password_message'] = 'Votre mot de passe a été modifié.';
        Flight::redirect('/profil');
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
        Flight::redirect('/livres');
    }

    private function renderProfile(
        array $user,
        array $errors,
        array $old,
        ?string $error,
        ?string $message,
        array $passwordErrors,
        ?string $passwordError,
        ?string $passwordMessage
    ): void {
        Flight::render('profil/index', [
            'title' => 'Mon profil',
            'user' => $user,
            'nom' => is_string($old['nom'] ?? null) ? $old['nom'] : $user['nom'],
            'email' => is_string($old['email'] ?? null) ? $old['email'] : $user['email'],
            'errors' => $errors,
            'error' => $error,
            'message' => $message,
            'passwordErrors' => $passwordErrors,
            'passwordError' => $passwordError,
            'passwordMessage' => $passwordMessage,
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    private function failProfile(array $errors, array $old): void
    {
        $_SESSION['profile_errors'] = $errors;
        $_SESSION['profile_old'] = $old;
        Flight::redirect('/profil');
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

    private function fail(
        string $redirect,
        ?string $message = 'Impossible de traiter la demande. Vérifiez les informations puis réessayez.',
        array $fieldErrors = [],
        array $old = []
    ): void
    {
        if ($message !== null) {
            $_SESSION['auth_error'] = $message;
        } else {
            unset($_SESSION['auth_error']);
        }
        $_SESSION['auth_field_errors'] = $fieldErrors;
        $_SESSION['auth_old'] = $old;
        Flight::redirect($redirect);
    }

    private function takeFlash(string $key): ?string
    {
        $message = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);

        return is_string($message) ? $message : null;
    }

    private function takeFlashArray(string $key): array
    {
        $value = $_SESSION[$key] ?? [];
        unset($_SESSION[$key]);

        return is_array($value) ? $value : [];
    }
}
