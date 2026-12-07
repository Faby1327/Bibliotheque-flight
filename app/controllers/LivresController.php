<?php

class LivresController
{
    public function __construct(private Livre $livre)
    {
    }

    public function index(): void
    {
        $livresParPage = 3;
        $pageDemandee = filter_var(
            Flight::request()->query->page,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $page = $pageDemandee === false ? 1 : $pageDemandee;
        $nombreLivres = $this->livre->getCount();
        $nombrePages = max(1, (int) ceil($nombreLivres / $livresParPage));
        $page = min($page, $nombrePages);

        Flight::render('livres', [
            'title' => 'Catalogue des livres',
            'livres' => $this->livre->getAll($livresParPage, ($page - 1) * $livresParPage),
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