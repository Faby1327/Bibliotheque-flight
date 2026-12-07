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
}