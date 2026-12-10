<?php

class HomeController
{
    public function adminDashboard(): void
    {
        if (!AccessControl::requireAdmin()) {
            return;
        }

        $today = new DateTimeImmutable('today');
        $defaultFrom = $today->modify('-6 days')->format('Y-m-d');
        $defaultTo = $today->format('Y-m-d');
        $from = $this->validDate($_GET['du'] ?? null) ?? $defaultFrom;
        $to = $this->validDate($_GET['au'] ?? null) ?? $defaultTo;
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $dashboard = new Dashboard();
        Flight::render('home/dashboard', [
            'title' => 'Tableau de bord',
            'from' => $from,
            'to' => $to,
            'summary' => $dashboard->getSummary($from, $to),
            'sales' => $dashboard->getSalesByDay($from, $to),
            'topBooks' => $dashboard->getTopBooks(),
        ]);
    }

    public function index(): void
    {
        if (!AccessControl::requireAuthenticated()) {
            return;
        }

        Flight::render('home/index', [
            'title' => 'Librairie',
        ]);
    }

    private function validDate(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }
}
