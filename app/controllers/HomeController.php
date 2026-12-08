<?php

class HomeController
{
    public function index(): void
    {
        if (!AccessControl::requireAuthenticated()) {
            return;
        }

        Flight::render('home/index', [
            'title' => 'Librairie',
        ]);
    }
}
