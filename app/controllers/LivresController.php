<?php

class LivresController
{
    public function __construct(private Livre $livre)
    {
    }

    public function index(): void
    {
        Flight::render('livres', [
            'title' => 'Catalogue des livres',
            'livres' => $this->livre->lister(),
        ]);
    }

    public function detail(string $id): void
    {
        $livre = $this->livre->trouverParId((int) $id);

        if ($livre === null) {
            Flight::response()->status(404);
        }

        Flight::render('livre-detail', [
            'title' => $livre === null ? 'Livre introuvable' : $livre['titre'],
            'livre' => $livre,
        ]);
    }
}