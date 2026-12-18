<?php

class Commande
{
    public const STATUTS = ['draft', 'validated', 'delivered', 'cancelled', 'rejected'];

    private PDO $connection;

    public function __construct()
    {
        $this->connection = Database::getInstance()->getConnection();
    }

    public function getAll(?string $status = null, ?int $limit = null, int $offset = 0): array
    {
        if ($limit !== null && ($limit < 1 || $offset < 0)) {
            throw new InvalidArgumentException('La limite et le décalage doivent être valides.');
        }

        if ($status === null && $limit === null) {
            $statement = $this->connection->query(
                'SELECT id, membre_id, statut, total_ar, created_at
                 FROM commandes
                 ORDER BY id'
            );
        } else {
            $sql = 'SELECT id, membre_id, statut, total_ar, created_at FROM commandes';
            $parameters = [];
            if ($status !== null) {
                $sql .= ' WHERE statut = :statut';
                $parameters['statut'] = $status;
            }
            $sql .= ' ORDER BY id';
            if ($limit !== null) {
                $sql .= ' LIMIT :limite OFFSET :decalage';
            }

            $statement = $this->connection->prepare($sql);
            foreach ($parameters as $name => $value) {
                $statement->bindValue(':' . $name, $value, PDO::PARAM_STR);
            }
            if ($limit !== null) {
                $statement->bindValue(':limite', $limit, PDO::PARAM_INT);
                $statement->bindValue(':decalage', $offset, PDO::PARAM_INT);
            }
            $statement->execute();
        }

        return $statement->fetchAll();
    }

    public function countAll(?string $status = null): int
    {
        if ($status === null) {
            return (int) $this->connection->query('SELECT COUNT(*) FROM commandes')->fetchColumn();
        }

        $statement = $this->connection->prepare(
            'SELECT COUNT(*) FROM commandes WHERE statut = :statut'
        );
        $statement->execute(['statut' => $status]);

        return (int) $statement->fetchColumn();
    }

    public function getPublicById(int $orderId): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT id, membre_id, statut, total_ar, created_at
             FROM commandes
             WHERE id = :id'
        );
        $statement->execute(['id' => $orderId]);
        $commande = $statement->fetch();

        return $commande === false ? null : $commande;
    }

    public function valider(array $data): array
    {
        $errors = [];
        $allowedFields = ['membre_id', 'statut', 'total_ar'];
        $unknownFields = array_diff(array_keys($data), $allowedFields);

        if ($unknownFields !== []) {
            $errors['champs'] = 'Champs inconnus : ' . implode(', ', $unknownFields);
        }

        $memberId = filter_var(
            $data['membre_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($memberId === false) {
            $errors['membre_id'] = 'Un identifiant de membre valide est obligatoire.';
        } else {
            $statement = $this->connection->prepare(
                'SELECT 1 FROM utilisateurs WHERE id = :id'
            );
            $statement->execute(['id' => $memberId]);
            if ($statement->fetchColumn() === false) {
                $errors['membre_id'] = 'Le membre indiqué est introuvable.';
            }
        }

        if (
            array_key_exists('statut', $data)
            && (!is_string($data['statut'])
                || !in_array($data['statut'], self::STATUTS, true))
        ) {
            $errors['statut'] = 'Le statut est invalide.';
        }

        if (
            array_key_exists('total_ar', $data)
            && (filter_var($data['total_ar'], FILTER_VALIDATE_INT) === false
                || (int) $data['total_ar'] < 0)
        ) {
            $errors['total_ar'] = 'Le total doit être un entier positif ou nul.';
        }

        return $errors;
    }

    public function createFromApi(int $memberId, string $status, int $totalAr): int
    {
        $statement = $this->connection->prepare(
            'INSERT INTO commandes (membre_id, statut, total_ar)
             VALUES (:membre_id, :statut, :total_ar)'
        );
        $statement->execute([
            'membre_id' => $memberId,
            'statut' => $status,
            'total_ar' => $totalAr,
        ]);

        return (int) $this->connection->lastInsertId();
    }

    public function updateFromApi(int $orderId, array $data): bool
    {
        $fields = [];
        $parameters = ['id' => $orderId];
        foreach (['statut', 'total_ar'] as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = $field . ' = :' . $field;
                $parameters[$field] = $data[$field];
            }
        }

        if ($fields !== []) {
            $statement = $this->connection->prepare(
                'UPDATE commandes SET ' . implode(', ', $fields) . ' WHERE id = :id'
            );
            $statement->execute($parameters);
        }

        return $this->getPublicById($orderId) !== null;
    }

    public function deleteFromApi(int $orderId): bool
    {
        $statement = $this->connection->prepare('DELETE FROM commandes WHERE id = :id');
        $statement->execute(['id' => $orderId]);

        return $statement->rowCount() > 0;
    }

    public function getAllForMember(int $memberId, array $filters = []): array
    {
        [$filterConditions, $parameters] = $this->buildOrderFilters($filters, false);
        $statement = $this->connection->prepare(
            'SELECT commandes.id, commandes.statut, commandes.total_ar, commandes.created_at
             FROM commandes
             WHERE commandes.membre_id = :membre_id'
                . ($filterConditions === [] ? '' : ' AND ' . implode(' AND ', $filterConditions)) . '
             ORDER BY commandes.created_at DESC, commandes.id DESC'
        );
        $statement->execute(['membre_id' => $memberId] + $parameters);

        return $statement->fetchAll();
    }

    public function getAllForAdmin(bool $lateOnly = false, array $filters = []): array
    {
        [$conditions, $parameters] = $this->buildOrderFilters($filters, true);
        if ($lateOnly) {
            $conditions[] = "commandes.statut = 'draft'
                AND commandes.created_at <= datetime('now', :late_order_age)";
            $parameters['late_order_age'] = '-' . lateOrderMinutes() . ' minutes';
        }
        $where = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);
        $sql =
            'SELECT commandes.id, commandes.statut, commandes.total_ar, commandes.created_at,
                    utilisateurs.nom AS membre_nom, utilisateurs.email AS membre_email
             FROM commandes
             JOIN utilisateurs ON utilisateurs.id = commandes.membre_id'
            . ($where === '' ? '' : ' ' . $where)
            . ' ORDER BY commandes.created_at DESC, commandes.id DESC';
        $statement = $this->connection->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    private function buildOrderFilters(array $filters, bool $admin): array
    {
        $conditions = [];
        $parameters = [];

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $search = strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']);
            $titleCondition = "EXISTS (
                SELECT 1 FROM commande_lignes AS lignes_recherche
                WHERE lignes_recherche.commande_id = commandes.id
                  AND lignes_recherche.titre_livre LIKE :search ESCAPE '!'
            )";
            $conditions[] = $admin
                ? '(' . $titleCondition . " OR utilisateurs.nom LIKE :member_name_search ESCAPE '!'
                    OR utilisateurs.email LIKE :member_email_search ESCAPE '!')"
                : $titleCondition;
            $parameters['search'] = '%' . $search . '%';
            if ($admin) {
                $parameters['member_name_search'] = '%' . $search . '%';
                $parameters['member_email_search'] = '%' . $search . '%';
            }
        }

        $status = (string) ($filters['statut'] ?? '');
        if (in_array($status, ['draft', 'validated', 'delivered', 'cancelled', 'rejected'], true)) {
            $conditions[] = 'commandes.statut = :status';
            $parameters['status'] = $status;
        }

        $timezone = new DateTimeZone(APP_TIMEZONE);
        $utc = new DateTimeZone('UTC');
        foreach (['du' => 'created_from', 'au' => 'created_before'] as $dateKey => $parameter) {
            $date = $filters[$dateKey] ?? '';
            if (!is_string($date) || $date === '') {
                continue;
            }
            $localDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $timezone);
            if ($localDate === false || $localDate->format('Y-m-d') !== $date) {
                continue;
            }
            if ($dateKey === 'au') {
                $localDate = $localDate->modify('+1 day');
                $conditions[] = 'commandes.created_at < :' . $parameter;
            } else {
                $conditions[] = 'commandes.created_at >= :' . $parameter;
            }
            $parameters[$parameter] = $localDate->setTimezone($utc)->format('Y-m-d H:i:s');
        }

        return [$conditions, $parameters];
    }

    public function getForMemberById(int $memberId, int $orderId): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT id, statut, total_ar, created_at
             FROM commandes
             WHERE id = :id AND membre_id = :membre_id'
        );
        $statement->execute([
            'id' => $orderId,
            'membre_id' => $memberId,
        ]);
        $commande = $statement->fetch();

        if ($commande === false) {
            return null;
        }

        return $this->loadLines($commande, $orderId);
    }

    public function getForAdminById(int $orderId): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT commandes.id, commandes.membre_id, commandes.statut,
                    commandes.total_ar, commandes.created_at,
                    utilisateurs.nom AS membre_nom, utilisateurs.email AS membre_email
             FROM commandes
             JOIN utilisateurs ON utilisateurs.id = commandes.membre_id
             WHERE commandes.id = :id'
        );
        $statement->execute(['id' => $orderId]);
        $commande = $statement->fetch();

        if ($commande === false) {
            return null;
        }

        return $this->loadLines($commande, $orderId);
    }

    public function cancelDraft(int $memberId, int $orderId, int $actorId): bool
    {
        return $this->transitionStatus(
            $orderId,
            $actorId,
            'draft',
            'cancelled',
            $memberId
        );
    }

    public function decideDraft(int $orderId, string $status, int $actorId): bool
    {
        if (!in_array($status, ['validated', 'rejected'], true)) {
            throw new InvalidArgumentException('Le statut de décision est invalide.');
        }

        return $this->transitionStatus($orderId, $actorId, 'draft', $status);
    }

    public function deliverValidated(int $orderId, int $actorId): bool
    {
        return $this->transitionStatus($orderId, $actorId, 'validated', 'delivered');
    }

    private function loadLines(array $commande, int $orderId): array
    {
        $linesStatement = $this->connection->prepare(
            'SELECT livre_id, titre_livre, quantite, prix_unitaire_ar
             FROM commande_lignes
             WHERE commande_id = :commande_id
             ORDER BY id ASC'
        );
        $linesStatement->execute(['commande_id' => $orderId]);
        $commande['lignes'] = $linesStatement->fetchAll();

        $historyStatement = $this->connection->prepare(
            'SELECT ancien_statut, nouveau_statut, utilisateur_id, utilisateur_nom, created_at
             FROM historique_statuts_commandes
             WHERE commande_id = :commande_id
             ORDER BY created_at ASC, id ASC'
        );
        $historyStatement->execute(['commande_id' => $orderId]);
        $commande['historique_statuts'] = $historyStatement->fetchAll();

        return $commande;
    }

    public function createDraft(int $memberId, array $lines): int
    {
        $this->connection->beginTransaction();

        try {
            $statement = $this->connection->prepare(
                "INSERT INTO commandes (membre_id, statut) VALUES (:membre_id, 'draft')"
            );
            $statement->execute(['membre_id' => $memberId]);
            $orderId = (int) $this->connection->lastInsertId();

            $this->recordStatusChange($orderId, null, 'draft', $memberId);
            $this->insertLines($orderId, $lines);

            $this->connection->commit();

            return $orderId;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function replaceDraftLines(int $memberId, int $orderId, array $lines): bool
    {
        $this->connection->beginTransaction();

        try {
            $statement = $this->connection->prepare(
                "SELECT id FROM commandes
                 WHERE id = :id AND membre_id = :membre_id AND statut = 'draft'"
            );
            $statement->execute([
                'id' => $orderId,
                'membre_id' => $memberId,
            ]);

            if ($statement->fetch() === false) {
                $this->connection->rollBack();
                return false;
            }

            $linesStatement = $this->connection->prepare(
                'SELECT id, livre_id, titre_livre
                 FROM commande_lignes
                 WHERE commande_id = :commande_id
                 ORDER BY id ASC'
            );
            $linesStatement->execute(['commande_id' => $orderId]);
            $existingLines = $linesStatement->fetchAll();
            $remainingBookCounts = array_count_values(
                array_map(static fn (array $line): int => (int) $line['livre_id'], $lines)
            );

            foreach ($existingLines as $existingLine) {
                $bookId = (int) $existingLine['livre_id'];
                if (($remainingBookCounts[$bookId] ?? 0) > 0) {
                    $remainingBookCounts[$bookId]--;
                    continue;
                }

                (new AuditLog())->record(
                    $memberId,
                    'order_line_deleted',
                    'ligne de commande',
                    (int) $existingLine['id'],
                    'Ligne retirée : ' . $existingLine['titre_livre']
                );
            }

            $deleteStatement = $this->connection->prepare(
                'DELETE FROM commande_lignes WHERE commande_id = :commande_id'
            );
            $deleteStatement->execute(['commande_id' => $orderId]);

            $this->insertLines($orderId, $lines);
            $this->connection->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    private function insertLines(int $orderId, array $lines): void
    {
        $bookStatement = $this->connection->prepare(
            'SELECT id, titre, prix, stock FROM livres WHERE id = :id AND deleted_at IS NULL AND stock > 0'
        );
        $lineStatement = $this->connection->prepare(
            'INSERT INTO commande_lignes
                (commande_id, livre_id, titre_livre, quantite, prix_unitaire_ar)
             VALUES
                (:commande_id, :livre_id, :titre_livre, :quantite, :prix_unitaire_ar)'
        );

        $remainingStock = [];
        foreach ($lines as $line) {
            $bookStatement->execute(['id' => $line['livre_id']]);
            $book = $bookStatement->fetch();
            if ($book === false) {
                throw new InvalidArgumentException('Un des livres choisis est épuisé ou n’est plus disponible.');
            }

            $bookId = (int) $book['id'];
            $remainingStock[$bookId] ??= (int) $book['stock'];
            if ($line['quantite'] > $remainingStock[$bookId]) {
                throw new InvalidArgumentException(
                    'La quantité demandée dépasse le stock disponible pour « ' . $book['titre'] . ' ».'
                );
            }
            $remainingStock[$bookId] -= (int) $line['quantite'];

            $lineStatement->execute([
                'commande_id' => $orderId,
                'livre_id' => $bookId,
                'titre_livre' => $book['titre'],
                'quantite' => $line['quantite'],
                'prix_unitaire_ar' => (int) $book['prix'],
            ]);
        }
    }

    private function transitionStatus(
        int $orderId,
        int $actorId,
        string $oldStatus,
        string $newStatus,
        ?int $memberId = null
    ): bool {
        $allowedTransitions = [
            'draft' => ['validated', 'rejected', 'cancelled'],
            'validated' => ['delivered'],
            'delivered' => [],
            'cancelled' => [],
            'rejected' => [],
        ];
        if (!in_array($newStatus, $allowedTransitions[$oldStatus] ?? [], true)) {
            throw new InvalidArgumentException('Cette transition de statut n’est pas autorisée.');
        }

        $this->connection->beginTransaction();
        try {
            if ($newStatus === 'validated' && !$this->decrementStockForOrder($orderId)) {
                $this->connection->rollBack();
                return false;
            }

            $sql = 'UPDATE commandes
                    SET statut = :nouveau_statut
                    WHERE id = :id AND statut = :ancien_statut';
            $parameters = [
                'id' => $orderId,
                'ancien_statut' => $oldStatus,
                'nouveau_statut' => $newStatus,
            ];
            if ($memberId !== null) {
                $sql .= ' AND membre_id = :membre_id';
                $parameters['membre_id'] = $memberId;
            }

            $statement = $this->connection->prepare($sql);
            $statement->execute($parameters);
            if ($statement->rowCount() !== 1) {
                $this->connection->rollBack();
                return false;
            }

            $this->recordStatusChange($orderId, $oldStatus, $newStatus, $actorId);
            $this->connection->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }
            throw $exception;
        }
    }

    private function decrementStockForOrder(int $orderId): bool
    {
        $linesStatement = $this->connection->prepare(
            'SELECT livre_id, SUM(quantite) AS quantite
             FROM commande_lignes
             WHERE commande_id = :commande_id
             GROUP BY livre_id'
        );
        $linesStatement->execute(['commande_id' => $orderId]);
        $lines = $linesStatement->fetchAll();
        if ($lines === []) {
            return false;
        }

        $stockStatement = $this->connection->prepare(
            'UPDATE livres
             SET stock = stock - :quantite
             WHERE id = :livre_id AND deleted_at IS NULL AND stock >= :quantite'
        );
        foreach ($lines as $line) {
            if ($line['livre_id'] === null) {
                return false;
            }
            $stockStatement->execute([
                'quantite' => (int) $line['quantite'],
                'livre_id' => (int) $line['livre_id'],
            ]);
            if ($stockStatement->rowCount() !== 1) {
                return false;
            }
        }

        return true;
    }

    private function recordStatusChange(
        int $orderId,
        ?string $oldStatus,
        string $newStatus,
        int $actorId
    ): void {
        $actorStatement = $this->connection->prepare(
            'SELECT nom FROM utilisateurs WHERE id = :id'
        );
        $actorStatement->execute(['id' => $actorId]);
        $actorName = $actorStatement->fetchColumn();
        if (!is_string($actorName)) {
            throw new RuntimeException('Impossible d’enregistrer le changement : utilisateur introuvable.');
        }

        $statement = $this->connection->prepare(
            'INSERT INTO historique_statuts_commandes
                (commande_id, ancien_statut, nouveau_statut, utilisateur_id, utilisateur_nom)
             VALUES (:commande_id, :ancien_statut, :nouveau_statut, :utilisateur_id, :utilisateur_nom)'
        );
        $statement->execute([
            'commande_id' => $orderId,
            'ancien_statut' => $oldStatus,
            'nouveau_statut' => $newStatus,
            'utilisateur_id' => $actorId,
            'utilisateur_nom' => $actorName,
        ]);
    }
}
