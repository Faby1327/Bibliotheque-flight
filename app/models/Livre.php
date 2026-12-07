<?php

class Livre
{
    private PDO $connection;

    public function __construct()
    {
        $this->connection = Database::getInstance()->getConnection();
    }

    public function getAll(
        ?string $search,
        ?int $categoryId,
        string $sort,
        string $direction,
        int $limit = 3,
        int $offset = 0
    ): array
    {
        [$where, $parameters] = $this->buildFilters($search, $categoryId);
        $columns = [
            'titre' => 'livres.titre',
            'auteur' => 'livres.auteur',
            'categorie' => 'categories.nom',
        ];
        $sortColumn = $columns[$sort] ?? $columns['titre'];
        $sortDirection = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';

        $statement = $this->connection->prepare(
            'SELECT livres.id, livres.titre, livres.auteur, livres.description,
                    categories.nom AS categorie
             FROM livres
             INNER JOIN categories ON categories.id = livres.categorie_id
             ' . $where .
            ' ORDER BY ' . $sortColumn . ' ' . $sortDirection .
            ' LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $name => $value) {
            $statement->bindValue(':' . $name, $value);
        }
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT livres.id, livres.titre, livres.auteur, livres.description,
                    categories.nom AS categorie
             FROM livres
             INNER JOIN categories ON categories.id = livres.categorie_id
             WHERE livres.id = :id'
        );
        $statement->execute(['id' => $id]);
        $livre = $statement->fetch();

        return $livre === false ? null : $livre;
    }

    public function getCategories(): array
    {
        return $this->connection
            ->query('SELECT id, nom FROM categories ORDER BY nom ASC')
            ->fetchAll();
    }

    public function getCount(?string $search, ?int $categoryId): int
    {
        [$where, $parameters] = $this->buildFilters($search, $categoryId);
        $statement = $this->connection->prepare(
            'SELECT COUNT(*) FROM livres
             INNER JOIN categories ON categories.id = livres.categorie_id' . $where
        );
        $statement->execute($parameters);

        return (int) $statement->fetchColumn();
    }

    private function buildFilters(?string $search, ?int $categoryId): array
    {
        $conditions = [];
        $parameters = [];

        if ($search !== null && $search !== '') {
            $conditions[] = '(livres.titre LIKE :search OR livres.auteur LIKE :search OR livres.description LIKE :search)';
            $parameters['search'] = '%' . $search . '%';
        }

        if ($categoryId !== null) {
            $conditions[] = 'livres.categorie_id = :category_id';
            $parameters['category_id'] = $categoryId;
        }

        return [$conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions), $parameters];
    }
}