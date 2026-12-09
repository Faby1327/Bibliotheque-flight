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
        $livresParPage = 4;
        $pageDemandee = filter_var(
            $query->page ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $page = $pageDemandee === false ? 1 : $pageDemandee;
        $nombreLivres = $this->livre->getCount($search, $categoryId);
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
                ($page - 1) * $livresParPage
            ),
            'categories' => $this->livre->getCategories(),
            'search' => $search,
            'categoryId' => $categoryId,
            'sort' => $sort,
            'direction' => $direction,
            'page' => $page,
            'nombrePages' => $nombrePages,
            'message' => $this->takeFlash('message'),
            'error' => $this->takeFlash('error'),
        ]);
    }

    public function detail(string $id): void
    {
        if (!AccessControl::requireAuthenticated()) {
            return;
        }

        $livre = $this->livre->getById((int) $id);

        if ($livre === null) {
            Flight::response()->status(404);
        }

        Flight::render('livre/detail', [
            'title' => $livre === null ? 'Livre introuvable' : $livre['titre'],
            'livre' => $livre,
            'message' => $this->takeFlash('message'),
            'error' => $this->takeFlash('error'),
        ]);
    }

    public function createForm(): void
    {
        if (!AccessControl::requireAdmin()) {
            return;
        }

        Flight::render('livre/form', [
            'title' => 'Ajouter un livre',
            'livre' => null,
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

        $livre = $this->livre->getById((int) $id);

        if ($livre === null) {
            Flight::response()->status(404);
            Flight::render('livre/detail', [
                'title' => 'Livre introuvable',
                'livre' => null,
                'message' => null,
                'error' => null,
            ]);
            return;
        }

        Flight::render('livre/form', [
            'title' => 'Modifier ' . $livre['titre'],
            'livre' => $livre,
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

        $data = $this->readForm();
        $errors = $this->validate($data);

        if ($errors !== []) {
            $this->setFlash('errors', $errors);
            $this->setFlash('old', $data);
            Flight::redirect('/livres/nouveau');
            return;
        }

        $id = $this->livre->create($data);
        $this->setFlash('message', 'Le livre a ete ajoute avec succes.');
        Flight::redirect('/livres/' . $id);
    }

    public function update(string $id): void
    {
        if (!AccessControl::requireAdmin()) {
            return;
        }

        $livreId = (int) $id;
        $data = $this->readForm();
        $errors = $this->validate($data);

        if ($errors !== []) {
            $this->setFlash('errors', $errors);
            $this->setFlash('old', $data);
            Flight::redirect('/livres/' . $livreId . '/modifier');
            return;
        }

        if (!$this->livre->update($livreId, $data)) {
            $this->setFlash('error', 'Impossible de modifier ce livre.');
        } else {
            $this->setFlash('message', 'Le livre a ete modifie avec succes.');
        }

        Flight::redirect('/livres/' . $livreId);
    }

    public function delete(string $id): void
    {
        if (!AccessControl::requireAdmin()) {
            return;
        }

        if ($this->livre->delete((int) $id)) {
            $this->setFlash('message', 'Le livre a ete supprime avec succes.');
        } else {
            $this->setFlash('error', 'Ce livre est introuvable ou ne peut pas etre supprime.');
        }

        Flight::redirect('/livres');
    }

    private function readForm(): array
    {
        $request = Flight::request();

        return [
            'titre' => $this->formString($request->data->titre),
            'auteur' => $this->formString($request->data->auteur),
            'description' => $this->formString($request->data->description),
            'prix' => $this->formString($request->data->prix),
            'categorie_id' => filter_var(
                $request->data->categorie_id ?? null,
                FILTER_VALIDATE_INT
            ),
        ];
    }

    private function formString(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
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
}