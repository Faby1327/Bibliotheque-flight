<?php

class Dashboard
{
    private PDO $connection;

    public function __construct()
    {
        $this->connection = Database::getInstance()->getConnection();
    }

    public function getSummary(string $from, string $to): array
    {
        $statement = $this->connection->prepare(
            "SELECT
                (SELECT COUNT(*) FROM commandes WHERE date(created_at) = date('now', 'localtime')) AS orders_today,
                (SELECT COALESCE(SUM(total_ar), 0) FROM commandes
                 WHERE statut IN ('validated', 'delivered')
                   AND date(created_at) BETWEEN :revenue_from AND :revenue_to) AS revenue,
                (SELECT COUNT(DISTINCT membre_id) FROM commandes
                 WHERE date(created_at) BETWEEN :clients_from AND :clients_to) AS clients,
                (SELECT COUNT(*) FROM commandes WHERE statut = 'draft') AS pending_orders,
                (SELECT COUNT(*) FROM livres
                 WHERE deleted_at IS NULL AND stock > 0) AS available_books"
        );
        $statement->execute([
            'revenue_from' => $from,
            'revenue_to' => $to,
            'clients_from' => $from,
            'clients_to' => $to,
        ]);
        $row = $statement->fetch() ?: [];

        return [
            'orders_today' => (int) ($row['orders_today'] ?? 0),
            'revenue' => (int) ($row['revenue'] ?? 0),
            'clients' => (int) ($row['clients'] ?? 0),
            'pending_orders' => (int) ($row['pending_orders'] ?? 0),
            'available_books' => (int) ($row['available_books'] ?? 0),
        ];
    }

    public function getAlerts(): array
    {
        $statement = $this->connection->prepare(
            "SELECT
                (SELECT COUNT(*) FROM livres
                 WHERE deleted_at IS NULL AND stock <= :stock_threshold) AS low_stock_books,
                (SELECT COUNT(*) FROM commandes
                 WHERE statut = 'draft'
                   AND created_at <= datetime('now', :late_order_age)) AS late_orders"
        );
        $statement->execute([
            'stock_threshold' => LOW_STOCK_THRESHOLD,
            'late_order_age' => '-' . LATE_ORDER_MINUTES . ' minutes',
        ]);
        $row = $statement->fetch() ?: [];

        return [
            'low_stock_books' => (int) ($row['low_stock_books'] ?? 0),
            'late_orders' => (int) ($row['late_orders'] ?? 0),
        ];
    }

    public function getSalesByDay(string $from, string $to): array
    {
        $statement = $this->connection->prepare(
            "SELECT date(created_at) AS day, COALESCE(SUM(total_ar), 0) AS revenue
             FROM commandes
             WHERE statut IN ('validated', 'delivered')
               AND date(created_at) BETWEEN :from_date AND :to_date
             GROUP BY date(created_at)
             ORDER BY day ASC"
        );
        $statement->execute(['from_date' => $from, 'to_date' => $to]);
        $rows = $statement->fetchAll();
        $byDay = [];
        foreach ($rows as $row) {
            $byDay[$row['day']] = (int) $row['revenue'];
        }

        $sales = [];
        $start = new DateTimeImmutable($from);
        $end = new DateTimeImmutable($to);
        for ($day = $start; $day <= $end; $day = $day->modify('+1 day')) {
            $key = $day->format('Y-m-d');
            $sales[] = ['day' => $key, 'revenue' => $byDay[$key] ?? 0];
        }

        return $sales;
    }

    public function getTopBooks(int $limit = 3): array
    {
        $statement = $this->connection->prepare(
            "SELECT commande_lignes.titre_livre AS titre,
                    COALESCE(livres.auteur, 'Auteur inconnu') AS auteur,
                    livres.couverture,
                    SUM(commande_lignes.quantite) AS ventes
             FROM commande_lignes
             INNER JOIN commandes ON commandes.id = commande_lignes.commande_id
             LEFT JOIN livres ON livres.id = commande_lignes.livre_id
             WHERE commandes.statut IN ('validated', 'delivered')
             GROUP BY commande_lignes.titre_livre, livres.auteur, livres.couverture
             ORDER BY ventes DESC, titre ASC
             LIMIT :limit"
        );
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }
}
