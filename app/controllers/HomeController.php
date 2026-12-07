<?php

class HomeController
{
    public function index(): void
    {
        Flight::render('home', [
            'title' => 'Nouveau projet Flight',
        ]);
    }
}
