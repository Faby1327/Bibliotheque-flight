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
            'alertsEnabled' => (bool) ($_SESSION['auth_user']['preferences']['dashboard_notifications_enabled'] ?? true),
            'summary' => $dashboard->getSummary($from, $to),
            'alerts' => $dashboard->getAlerts(),
            'sales' => $dashboard->getSalesByDay($from, $to),
            'topBooks' => $dashboard->getTopBooks(),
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
