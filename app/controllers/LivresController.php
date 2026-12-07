<?php

class LivresController
{
    public function __construct(private Livre $livre)
    {
    }

    public function index(): void
    {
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
        $sort = in_array($sortInput, ['titre', 'auteur', 'categorie'], true) ? $sortInput : 'titre';
        $direction = strtolower((string) ($query->direction ?? 'asc')) === 'desc' ? 'desc' : 'asc';
        $livresParPage = 3;
        $pageDemandee = filter_var(
            $query->page ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $page = $pageDemandee === false ? 1 : $pageDemandee;
        $nombreLivres = $this->livre->getCount($search, $categoryId);
        $nombrePages = max(1, (int) ceil($nombreLivres / $livresParPage));
        $page = min($page, $nombrePages);

        Flight::render('livres', [
            'title' => 'Catalogue des livres',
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
        ]);
    }

    public function detail(string $id): void
    {
        $livre = $this->livre->getById((int) $id);

        if ($livre === null) {
            Flight::response()->status(404);
        }

        Flight::render('livre-detail', [
            'title' => $livre === null ? 'Livre introuvable' : $livre['titre'],
            'livre' => $livre,
        ]);
    }
}