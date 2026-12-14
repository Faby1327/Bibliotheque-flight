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
            'verificationEmail' => $this->takeFlash('verification_email'),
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
            (new AuditLog())->record(
                null,
                'login_failed',
                'compte',
                null,
                'Tentative de connexion refusée.'
            );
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
            (new AuditLog())->record(
                null,
                'login_failed',
                'compte',
                null,
                'Tentative de connexion refusée.'
            );
            $this->fail(
                '/connexion',
                'Adresse e-mail ou mot de passe incorrect.',
                ['password' => 'Adresse e-mail ou mot de passe incorrect.'],
                ['email' => $email]
            );
            return;
        }

        if ($utilisateur['email_verified_at'] === null) {
            $_SESSION['auth_message'] = 'Cette adresse e-mail n’est pas encore vérifiée. Le lien a été envoyé au fichier de courrier simulé; vous pouvez le renvoyer ci-dessous.';
            $_SESSION['verification_email'] = $email;
            Flight::redirect('/connexion');
            return;
        }

        session_regenerate_id(true);
        $_SESSION['auth_user'] = [
            'id' => (int) $utilisateur['id'],
            'nom' => $utilisateur['nom'],
            'email' => $utilisateur['email'],
            'role' => $utilisateur['role'],
            'preferences' => $this->utilisateur->getPreferences((int) $utilisateur['id']),
        ];
        Flight::redirect('/livres');
    }

    public function resendEmailVerification(): void
    {
        $genericMessage = 'Si cette adresse attend une vérification, un nouveau lien a été écrit dans le fichier de courrier simulé.';
        $email = Flight::request()->data->email;
        $email = is_string($email) ? strtolower(trim($email)) : '';

        if ($this->validCsrfToken() && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 254) {
            $allowed = $this->utilisateur->registerEmailVerificationRequest(hash('sha256', $email));
            if ($allowed) {
                $verification = $this->utilisateur->getEmailVerificationRequest($email);
                if ($verification !== null) {
                    $this->issueEmailVerificationLink(
                        (int) $verification['user_id'],
                        (string) $verification['target_email']
                    );
                }
            }
        }

        if ($this->isAuthenticated()) {
            $_SESSION['profile_message'] = $genericMessage;
            Flight::redirect('/profil');
        } else {
            $_SESSION['auth_message'] = $genericMessage;
            $_SESSION['verification_email'] = $email;
            Flight::redirect('/connexion');
        }
    }

    public function verifyEmailForm(): void
    {
        $token = Flight::request()->query->token;
        $token = is_string($token) ? $token : '';
        $validToken = preg_match('/\A[a-f0-9]{64}\z/D', $token) === 1
            && $this->utilisateur->hasValidEmailVerificationToken(hash('sha256', $token));

        Flight::render('auth/verification-email', [
            'title' => 'Vérifier l’adresse e-mail',
            'csrfToken' => $this->csrfToken(),
            'token' => $validToken ? $token : '',
            'validToken' => $validToken,
        ]);
    }

    public function verifyEmail(): void
    {
        $request = Flight::request()->data;
        $token = is_string($request->token ?? null) ? $request->token : '';
        $tokenHash = preg_match('/\A[a-f0-9]{64}\z/D', $token) === 1
            ? hash('sha256', $token)
            : '';

        if (!$this->validCsrfToken() || $tokenHash === '') {
            $this->renderEmailVerificationForm(false, 'Le lien est invalide ou le formulaire a expiré.', 422);
            return;
        }

        $result = $this->utilisateur->completeEmailVerification($tokenHash);
        if ($result === null) {
            $this->renderEmailVerificationForm(false, 'Ce lien est invalide, expiré ou déjà utilisé.', 422);
            return;
        }
        if ($result['status'] === 'email_taken') {
            $this->renderEmailVerificationForm(false, 'Cette adresse e-mail est déjà utilisée par un autre compte.', 422);
            return;
        }

        if ((int) ($_SESSION['auth_user']['id'] ?? 0) === $result['user_id']) {
            $_SESSION['auth_user']['email'] = $result['email'];
            $_SESSION['profile_message'] = 'La nouvelle adresse e-mail a été vérifiée et enregistrée.';
            Flight::redirect('/profil');
            return;
        }

        $_SESSION['auth_message'] = 'Adresse e-mail vérifiée. Vous pouvez maintenant vous connecter.';
        Flight::redirect('/connexion');
    }

    public function forgotPasswordForm(): void
    {
        if ($this->isAuthenticated()) {
            Flight::redirect('/livres');
            return;
        }

        Flight::render('auth/mot-de-passe-oublie', [
            'title' => 'Mot de passe oublié',
            'csrfToken' => $this->csrfToken(),
            'message' => $this->takeFlash('reset_request_message'),
            'email' => $this->takeFlash('reset_request_email'),
        ]);
    }

    public function requestPasswordReset(): void
    {
        if (!$this->validCsrfToken()) {
            $_SESSION['reset_request_message'] = 'Si un compte correspond à cette adresse, un lien de réinitialisation sera disponible.';
            Flight::redirect('/mot-de-passe-oublie');
            return;
        }

        $email = Flight::request()->data->email;
        $email = is_string($email) ? strtolower(trim($email)) : '';
        $genericMessage = 'Si un compte correspond à cette adresse, un lien de réinitialisation sera disponible.';
        $_SESSION['reset_request_email'] = $email;

        if (filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 254) {
            $emailHash = hash('sha256', $email);
            $allowed = $this->utilisateur->registerPasswordResetRequest($emailHash);

            if ($allowed) {
                $user = $this->utilisateur->getByEmail($email);
                if ($user !== null) {
                    $token = bin2hex(random_bytes(32));
                    $this->utilisateur->createPasswordResetToken(
                        (int) $user['id'],
                        hash('sha256', $token),
                        gmdate('Y-m-d H:i:s', time() + 3600)
                    );
                    $this->writeSimulatedPasswordResetEmail(
                        $email,
                        BASE_URL . '/mot-de-passe-reinitialiser?token=' . rawurlencode($token)
                    );
                }
            }
        }

        $_SESSION['reset_request_message'] = $genericMessage;
        Flight::redirect('/mot-de-passe-oublie');
    }

    public function resetPasswordForm(): void
    {
        $token = Flight::request()->query->token;
        $token = is_string($token) ? $token : '';
        $validToken = preg_match('/\A[a-f0-9]{64}\z/D', $token) === 1
            && $this->utilisateur->hasValidPasswordResetToken(hash('sha256', $token));

        Flight::render('auth/mot-de-passe-reinitialiser', [
            'title' => 'Nouveau mot de passe',
            'csrfToken' => $this->csrfToken(),
            'token' => $validToken ? $token : '',
            'validToken' => $validToken,
            'errors' => [],
            'error' => null,
        ]);
    }

    public function resetPassword(): void
    {
        $request = Flight::request()->data;
        $token = is_string($request->token ?? null) ? $request->token : '';
        $tokenHash = preg_match('/\A[a-f0-9]{64}\z/D', $token) === 1
            ? hash('sha256', $token)
            : '';

        if ($tokenHash === '' || !$this->utilisateur->hasValidPasswordResetToken($tokenHash)) {
            $this->renderResetPasswordForm($token, false, [], 'Ce lien est invalide, expiré ou déjà utilisé.', 422);
            return;
        }

        if (!$this->validCsrfToken()) {
            $this->renderResetPasswordForm(
                $token,
                true,
                [],
                'Le formulaire a expiré. Rechargez la page puis réessayez.',
                422
            );
            return;
        }

        $newPassword = is_string($request->new_password ?? null) ? $request->new_password : '';
        $confirmation = is_string($request->password_confirmation ?? null)
            ? $request->password_confirmation
            : '';
        $errors = [];

        if (strlen($newPassword) < 8) {
            $errors['new_password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($confirmation === '' || !hash_equals($newPassword, $confirmation)) {
            $errors['password_confirmation'] = 'Les mots de passe ne correspondent pas.';
        }

        if ($errors !== []) {
            $this->renderResetPasswordForm($token, true, $errors, null, 422);
            return;
        }

        $completed = $this->utilisateur->completePasswordReset(
            $tokenHash,
            password_hash($newPassword, PASSWORD_DEFAULT)
        );
        if (!$completed) {
            $this->renderResetPasswordForm(
                $token,
                false,
                [],
                'Ce lien est invalide, expiré ou déjà utilisé.',
                422
            );
            return;
        }

        $_SESSION['auth_message'] = 'Votre mot de passe a été réinitialisé. Vous pouvez vous connecter.';
        Flight::redirect('/connexion');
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
            $userId = $this->utilisateur->create($nom, $email, password_hash($password, PASSWORD_DEFAULT));
        } catch (PDOException $exception) {
            $this->fail('/inscription');
            return;
        }

        $this->issueEmailVerificationLink($userId, $email);
        $_SESSION['auth_message'] = 'Inscription enregistrée. Confirmez votre adresse avec le lien écrit dans storage/email-verification.log.';
        $_SESSION['verification_email'] = $email;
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

        $currentEmail = (string) $_SESSION['auth_user']['email'];
        $emailChanged = strcasecmp($email, $currentEmail) !== 0;
        if ($emailChanged && !$this->utilisateur->registerEmailVerificationRequest(hash('sha256', $email))) {
            $_SESSION['profile_error'] = 'Trop de demandes de vérification. Réessayez dans quelques minutes.';
            Flight::redirect('/profil');
            return;
        }

        $updated = $this->utilisateur->updateProfile($userId, $nom);

        if (!$updated) {
            $_SESSION['profile_error'] = 'Impossible de modifier le profil. Réessayez.';
            Flight::redirect('/profil');
            return;
        }

        $_SESSION['auth_user']['nom'] = $nom;
        if ($emailChanged) {
            $this->issueEmailVerificationLink($userId, $email);
            $_SESSION['profile_message'] = 'Votre nom a été mis à jour. Un lien de vérification a été écrit dans storage/email-verification.log; votre adresse actuelle reste active jusqu’à confirmation.';
        } else {
            $_SESSION['profile_message'] = 'Votre profil a été mis à jour.';
        }
        Flight::redirect('/profil');
    }

    public function updatePreferences(): void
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
        $language = $request->language;
        $isAdmin = ($_SESSION['auth_user']['role'] ?? null) === 'admin';
        $notificationsEnabled = $isAdmin
            ? $request->dashboard_notifications_enabled === '1'
            : $_SESSION['auth_user']['preferences']['dashboard_notifications_enabled'];

        if (!is_string($language) || !in_array($language, ['fr', 'en'], true)) {
            $_SESSION['profile_error'] = 'Choisissez une langue valide.';
            Flight::redirect('/profil');
            return;
        }

        $userId = (int) $_SESSION['auth_user']['id'];
        $this->utilisateur->updatePreferences($userId, $language, $notificationsEnabled);
        $_SESSION['auth_user']['preferences'] = $this->utilisateur->getPreferences($userId);
        $_SESSION['profile_message'] = 'Les préférences ont été enregistrées.';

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
            'pendingEmail' => $this->utilisateur->getPendingEmailVerification((int) $user['id']),
            'preferences' => $this->utilisateur->getPreferences((int) $user['id']),
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    private function renderResetPasswordForm(
        string $token,
        bool $validToken,
        array $errors,
        ?string $error,
        int $status
    ): void {
        Flight::response()->status($status);
        Flight::render('auth/mot-de-passe-reinitialiser', [
            'title' => 'Nouveau mot de passe',
            'csrfToken' => $this->csrfToken(),
            'token' => $validToken ? $token : '',
            'validToken' => $validToken,
            'errors' => $errors,
            'error' => $error,
        ]);
    }

    private function renderEmailVerificationForm(bool $validToken, ?string $error = null, ?int $status = null): void
    {
        if ($status !== null) {
            Flight::response()->status($status);
        }
        Flight::render('auth/verification-email', [
            'title' => 'Vérifier l’adresse e-mail',
            'csrfToken' => $this->csrfToken(),
            'token' => '',
            'validToken' => $validToken,
            'error' => $error,
        ]);
    }

    private function issueEmailVerificationLink(int $userId, string $email): void
    {
        $token = bin2hex(random_bytes(32));
        $this->utilisateur->createEmailVerificationToken(
            $userId,
            $email,
            hash('sha256', $token),
            gmdate('Y-m-d H:i:s', time() + 86400)
        );
        $this->writeSimulatedEmailVerification(
            $email,
            BASE_URL . '/verification-email?token=' . rawurlencode($token)
        );
    }

    private function writeSimulatedEmailVerification(string $email, string $url): void
    {
        $directory = dirname(__DIR__, 2) . '/storage';
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Impossible de créer le dossier de vérification simulée.');
        }

        $path = $directory . '/email-verification.log';
        $entry = json_encode([
            'created_at' => gmdate(DATE_ATOM),
            'to' => $email,
            'verification_url' => $url,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($entry === false || file_put_contents($path, $entry . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('Impossible d’écrire le lien de vérification simulé.');
        }
        if (!chmod($path, 0600)) {
            throw new RuntimeException('Impossible de protéger le fichier de vérification simulé.');
        }
    }

    private function writeSimulatedPasswordResetEmail(string $email, string $url): void
    {
        $directory = dirname(__DIR__, 2) . '/storage';
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Impossible de créer le dossier de courrier simulé.');
        }

        $path = $directory . '/password-reset.log';
        $entry = json_encode([
            'created_at' => gmdate(DATE_ATOM),
            'to' => $email,
            'reset_url' => $url,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($entry === false || file_put_contents($path, $entry . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('Impossible d’écrire le courrier de réinitialisation simulé.');
        }
        if (!chmod($path, 0600)) {
            throw new RuntimeException('Impossible de protéger le fichier de courrier simulé.');
        }
    }

    private function failProfile(array $errors, array $old): void
    {
        $_SESSION['profile_errors'] = $errors;
        $_SESSION['profile_old'] = $old;
        Flight::redirect('/profil');
    }

    private function isAuthenticated(): bool
    {
        $userId = filter_var(
            $_SESSION['auth_user']['id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $sessionEmail = $_SESSION['auth_user']['email'] ?? null;
        if ($userId === false || !is_string($sessionEmail)) {
            return false;
        }

        $user = $this->utilisateur->getById($userId);
        if (
            $user !== null
            && $user['email_verified_at'] !== null
            && strcasecmp($sessionEmail, $user['email']) === 0
        ) {
            return true;
        }

        unset($_SESSION['auth_user']);
        return false;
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
