<?php

class LivresController
{
    public function __construct(private Livre $livre)
    {
    }

    public function index(): void
    {
        if (!AccessControl::requireAuthenticated()) {
            return;
        }

        $query = Flight::request()->query;
        $searchValue = $query->q ?? '';
        $search = is_string($searchValue) ? trim($searchValue) : '';
        $categoryInput = filter_var(
            $query->category ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $categoryId = $categoryInput === false ? null : $categoryInput;
        $sortInput = $query->sort ?? 'titre';
        $sort = in_array($sortInput, ['titre', 'auteur', 'categorie', 'prix'], true) ? $sortInput : 'titre';
        $direction = strtolower((string) ($query->direction ?? 'asc')) === 'desc' ? 'desc' : 'asc';
        $lowStockOnly = ($_SESSION['auth_user']['role'] ?? null) === 'admin'
            && ($query->stock_bas ?? '') === '1';
        $livresParPage = 5;
        $pageDemandee = filter_var(
            $query->page ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $page = $pageDemandee === false ? 1 : $pageDemandee;
        $nombreLivres = $this->livre->getCount($search, $categoryId, $lowStockOnly);
        $nombrePages = max(1, (int) ceil($nombreLivres / $livresParPage));
        $page = min($page, $nombrePages);

        Flight::render('livre/index', [
            'title' => 'Catalogue de la librairie',
            'livres' => $this->livre->getAll(
                $search,
                $categoryId,
                $sort,
                $direction,
                $livresParPage,
                ($page - 1) * $livresParPage,
                $lowStockOnly
            ),
            'categories' => $this->livre->getCategories(),
            'search' => $search,
            'categoryId' => $categoryId,
            'sort' => $sort,
            'direction' => $direction,
            'lowStockOnly' => $lowStockOnly,
            'page' => $page,
            'nombrePages' => $nombrePages,
            'bookColumns' => min($livresParPage, 7),
            'message' => $this->takeFlash('message'),
            'error' => $this->takeFlash('error'),
        ]);
    }

    public function detail(string $id): void
    {
        if (!AccessControl::requireAuthenticated()) {
            return;
        }

        $returnUrl = $this->safeReturnUrl(Flight::request()->query->retour ?? null, '/livres');
        $livre = $this->livre->getById((int) $id);

        if ($livre === null) {
            Flight::response()->status(404);
        }

        Flight::render('livre/detail', [
            'title' => $livre === null ? 'Livre introuvable' : $livre['titre'],
            'livre' => $livre,
            'returnUrl' => $returnUrl,
            'message' => $this->takeFlash('message'),
            'error' => $this->takeFlash('error'),
        ]);
    }

    public function createForm(): void
    {
        if (!AccessControl::requireAdmin()) {
            return;
        }

        $returnUrl = $this->safeReturnUrl(Flight::request()->query->retour ?? null, '/livres');
        Flight::render('livre/form', [
            'title' => 'Ajouter un livre',
            'livre' => null,
            'returnUrl' => $returnUrl,
            'categories' => $this->livre->getCategories(),
            'errors' => $this->takeFlash('errors') ?? [],
            'old' => $this->takeFlash('old') ?? [],
            'error' => $this->takeFlash('error'),
        ]);
    }

    public function editForm(string $id): void
    {
        if (!AccessControl::requireAdmin()) {
            return;
        }

        $returnUrl = $this->safeReturnUrl(Flight::request()->query->retour ?? null, '/livres');
        $livre = $this->livre->getById((int) $id);

        if ($livre === null) {
            Flight::response()->status(404);
            Flight::render('livre/detail', [
                'title' => 'Livre introuvable',
                'livre' => null,
                'returnUrl' => $returnUrl,
                'message' => null,
                'error' => null,
            ]);
            return;
        }

        Flight::render('livre/form', [
            'title' => 'Modifier ' . $livre['titre'],
            'livre' => $livre,
            'returnUrl' => $returnUrl,
            'categories' => $this->livre->getCategories(),
            'errors' => $this->takeFlash('errors') ?? [],
            'old' => $this->takeFlash('old') ?? $livre,
            'error' => $this->takeFlash('error'),
        ]);
    }

    public function store(): void
    {
        if (!AccessControl::requireAdmin()) {
            return;
        }

        $returnUrl = $this->safeReturnUrl(Flight::request()->data->retour ?? null, '/livres');
        $data = $this->readForm();
        $errors = $this->validate($data);
        $upload = $this->inspectCoverUpload();
        if ($upload['error'] !== null) {
            $errors['couverture'] = $upload['error'];
        }

        if ($errors !== []) {
            $this->setFlash('errors', $errors);
            $this->setFlash('old', $data);
            Flight::redirect('/livres/nouveau?' . http_build_query(['retour' => $returnUrl]));
            return;
        }

        $data['couverture'] = $upload['tmp_name'] === null ? null : $this->saveCoverUpload($upload);
        if ($upload['tmp_name'] !== null && $data['couverture'] === null) {
            $this->setFlash('errors', ['couverture' => 'La photo n’a pas pu être enregistrée.']);
            $this->setFlash('old', $data);
            Flight::redirect('/livres/nouveau?' . http_build_query(['retour' => $returnUrl]));
            return;
        }

        $id = $this->livre->create($data);
        $this->setFlash('message', 'Le livre a ete ajoute avec succes.');
        Flight::redirect('/livres/' . $id . '?' . http_build_query(['retour' => $returnUrl]));
    }

    public function update(string $id): void
    {
        if (!AccessControl::requireAdmin()) {
            return;
        }

        $livreId = (int) $id;
        $returnUrl = $this->safeReturnUrl(Flight::request()->data->retour ?? null, '/livres');
        $livre = $this->livre->getById($livreId);
        if ($livre === null) {
            Flight::response()->status(404);
            return;
        }

        $data = $this->readForm();
        $data['couverture'] = $livre['couverture'] ?? null;
        $errors = $this->validate($data);
        $upload = $this->inspectCoverUpload();
        if ($upload['error'] !== null) {
            $errors['couverture'] = $upload['error'];
        }

        if ($errors !== []) {
            $this->setFlash('errors', $errors);
            $this->setFlash('old', $data);
            Flight::redirect('/livres/' . $livreId . '/modifier?' . http_build_query(['retour' => $returnUrl]));
            return;
        }

        if ($upload['tmp_name'] !== null) {
            $newCover = $this->saveCoverUpload($upload);
            if ($newCover === null) {
                $this->setFlash('errors', ['couverture' => 'La photo n’a pas pu être enregistrée.']);
                $this->setFlash('old', $data);
                Flight::redirect('/livres/' . $livreId . '/modifier?' . http_build_query(['retour' => $returnUrl]));
                return;
            }
            $data['couverture'] = $newCover;
        }

        if (!$this->livre->update($livreId, $data)) {
            $this->setFlash('error', 'Impossible de modifier ce livre.');
        } else {
            $this->setFlash('message', 'Le livre a ete modifie avec succes.');
        }

        Flight::redirect('/livres/' . $livreId . '?' . http_build_query(['retour' => $returnUrl]));
    }

    public function delete(string $id): void
    {
        if (!AccessControl::requireAdmin()) {
            return;
        }

        $returnUrl = $this->safeReturnUrl(Flight::request()->data->retour ?? null, '/livres');
        if (!$this->validCsrfToken()) {
            $this->setFlash('error', 'La demande a expiré. Réessayez.');
            Flight::redirect($returnUrl);
            return;
        }

        if ($this->livre->delete((int) $id, (int) $_SESSION['auth_user']['id'])) {
            $this->setFlash('message', 'Le livre a ete retire du catalogue.');
        } else {
            $this->setFlash('error', 'Ce livre est introuvable ou a deja ete retire du catalogue.');
        }

        Flight::redirect($returnUrl);
    }

    public function trash(): void
    {
        if (!AccessControl::requireAdmin()) {
            return;
        }

        $pageSize = 20;
        $requestedPage = filter_var(
            Flight::request()->query->page ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $page = $requestedPage === false ? 1 : $requestedPage;
        $deletedCount = $this->livre->getDeletedCount();
        $pageCount = max(1, (int) ceil($deletedCount / $pageSize));
        $page = min($page, $pageCount);

        Flight::render('admin/corbeille', [
            'title' => 'Corbeille',
            'livres' => $this->livre->getDeletedBooks($pageSize, ($page - 1) * $pageSize),
            'page' => $page,
            'pageCount' => $pageCount,
            'message' => $this->takeFlash('message'),
            'error' => $this->takeFlash('error'),
        ]);
    }

    public function restore(string $id): void
    {
        if (!AccessControl::requireAdmin()) {
            return;
        }

        if (!$this->validCsrfToken()) {
            $this->setFlash('error', 'La demande a expiré. Réessayez.');
            Flight::redirect('/admin/corbeille');
            return;
        }

        if ($this->livre->restore((int) $id, (int) $_SESSION['auth_user']['id'])) {
            $this->setFlash('message', 'Le livre a été restauré dans le catalogue.');
        } else {
            $this->setFlash('error', 'Ce livre est introuvable ou ne se trouve plus dans la corbeille.');
        }

        Flight::redirect('/admin/corbeille');
    }

    public function permanentlyDelete(string $id): void
    {
        if (!AccessControl::requireAdmin()) {
            return;
        }

        if (!$this->validCsrfToken()) {
            $this->setFlash('error', 'La demande a expiré. Réessayez.');
            Flight::redirect('/admin/corbeille');
            return;
        }

        if ($this->livre->permanentlyDelete((int) $id, (int) $_SESSION['auth_user']['id'])) {
            $this->setFlash('message', 'Le livre a été supprimé définitivement.');
        } else {
            $this->setFlash('error', 'Ce livre est introuvable ou ne se trouve plus dans la corbeille.');
        }

        Flight::redirect('/admin/corbeille');
    }

    private function readForm(): array
    {
        $request = Flight::request();

        return [
            'titre' => $this->formString($request->data->titre),
            'auteur' => $this->formString($request->data->auteur),
            'description' => $this->formString($request->data->description),
            'prix' => $this->formString($request->data->prix),
            'stock' => filter_var(
                $request->data->stock ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 0]]
            ),
            'categorie_id' => filter_var(
                $request->data->categorie_id ?? null,
                FILTER_VALIDATE_INT
            ),
        ];
    }

    private function inspectCoverUpload(): array
    {
        $file = $_FILES['couverture'] ?? null;
        if (!is_array($file)) {
            return ['tmp_name' => null, 'extension' => null, 'error' => null];
        }

        $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorCode === UPLOAD_ERR_NO_FILE) {
            return ['tmp_name' => null, 'extension' => null, 'error' => null];
        }
        if ($errorCode !== UPLOAD_ERR_OK) {
            return ['tmp_name' => null, 'extension' => null, 'error' => 'Le transfert de la photo a échoué. Réessayez avec une image plus petite.'];
        }

        $tmpName = $file['tmp_name'] ?? '';
        $size = (int) ($file['size'] ?? 0);
        if (!is_string($tmpName) || !is_uploaded_file($tmpName)) {
            return ['tmp_name' => null, 'extension' => null, 'error' => 'Le fichier envoyé n’est pas valide.'];
        }
        if ($size < 1 || $size > 5 * 1024 * 1024) {
            return ['tmp_name' => null, 'extension' => null, 'error' => 'La photo doit peser au maximum 5 Mo.'];
        }

        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($tmpName);
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!is_string($mimeType) || !isset($extensions[$mimeType])) {
            return ['tmp_name' => null, 'extension' => null, 'error' => 'Formats acceptés : JPG, PNG ou WebP.'];
        }

        return ['tmp_name' => $tmpName, 'extension' => $extensions[$mimeType], 'error' => null];
    }

    private function saveCoverUpload(array $upload): ?string
    {
        $directory = dirname(__DIR__, 2) . '/public/images/livres';
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            return null;
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $upload['extension'];
        return move_uploaded_file($upload['tmp_name'], $directory . '/' . $filename)
            ? $filename
            : null;
    }

    private function formString(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    private function safeReturnUrl(mixed $value, string $fallback): string
    {
        if (!is_string($value) || str_contains($value, '\\')) {
            return $fallback;
        }

        $parts = parse_url($value);
        if (
            $parts === false
            || ($parts['path'] ?? '') !== '/livres'
            || isset($parts['scheme'])
            || isset($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['fragment'])
        ) {
            return $fallback;
        }

        parse_str($parts['query'] ?? '', $query);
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

    private function validate(array $data): array
    {
        $errors = [];

        if ($data['titre'] === '') {
            $errors['titre'] = 'Le titre est obligatoire.';
        }
        if ($data['auteur'] === '') {
            $errors['auteur'] = 'L\'auteur est obligatoire.';
        }
        if (!preg_match('/^\d+$/D', $data['prix'])) {
            $errors['prix'] = 'Saisissez un prix entier en ariary, positif ou nul.';
        }
        if ($data['stock'] === false || $data['stock'] === null) {
            $errors['stock'] = 'Saisissez un nombre entier d’exemplaires positif ou nul.';
        }
        if ($data['categorie_id'] === false || $data['categorie_id'] === null) {
            $errors['categorie_id'] = 'Choisissez une categorie.';
        } elseif (!in_array($data['categorie_id'], array_column($this->livre->getCategories(), 'id'), true)) {
            $errors['categorie_id'] = 'La categorie choisie est invalide.';
        }

        return $errors;
    }

    private function setFlash(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    private function takeFlash(string $key): mixed
    {
        $value = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);

        return $value;
    }

    private function validCsrfToken(): bool
    {
        $token = Flight::request()->data->csrf_token;

        return is_string($token)
            && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }
}
