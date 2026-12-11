<?php

class AuditLogController
{
    private AuditLog $auditLog;

    public function __construct(AuditLog $auditLog)
    {
        $this->auditLog = $auditLog;
    }

    public function index(): void
    {
        if (!AccessControl::requireAdmin()) {
            return;
        }

        $query = Flight::request()->query;
        $actionInput = $query->action ?? '';
        $actionIsValid = is_string($actionInput)
            && ($actionInput === '' || isset(AuditLog::ACTIONS[$actionInput]));
        $action = $actionIsValid && isset(AuditLog::ACTIONS[$actionInput])
            ? $actionInput
            : '';

        $userInput = $query->utilisateur_id ?? '';
        $userId = filter_var(
            $userInput,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $dateFromInput = $query->du ?? '';
        $dateToInput = $query->au ?? '';
        $dateFrom = $this->validDate($dateFromInput);
        $dateTo = $this->validDate($dateToInput);
        $filterError = null;
        if (
            !$actionIsValid
            || ($userInput !== '' && $userId === false)
            || ($dateFromInput !== '' && $dateFrom === '')
            || ($dateToInput !== '' && $dateTo === '')
        ) {
            $filterError = 'Un ou plusieurs filtres sont invalides. Vérifiez les valeurs saisies.';
        }

        $filters = [
            'action' => $action,
            'du' => $dateFrom,
            'au' => $dateTo,
        ];
        if ($userInput !== '' && $userId !== false) {
            $filters['utilisateur_id'] = $userId;
        }

        if (
            $filters['du'] !== ''
            && $filters['au'] !== ''
            && $filters['du'] > $filters['au']
        ) {
            $filters['du'] = '';
            $filters['au'] = '';
            $filterError = 'La date de début doit précéder ou être égale à la date de fin.';
        }

        $pageSize = 20;
        $requestedPage = filter_var(
            $query->page ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $page = $requestedPage === false ? 1 : $requestedPage;
        $entryCount = $this->auditLog->getCount($filters);
        $pageCount = max(1, (int) ceil($entryCount / $pageSize));
        $page = min($page, $pageCount);

        Flight::render('admin/journal', [
            'title' => 'Journal des actions sensibles',
            'entries' => $this->auditLog->getEntries(
                $filters,
                $pageSize,
                ($page - 1) * $pageSize
            ),
            'actors' => $this->auditLog->getActors(),
            'filters' => $filters,
            'filterError' => $filterError,
            'page' => $page,
            'pageCount' => $pageCount,
        ]);
    }

    private function validDate(mixed $value): string
    {
        if (!is_string($value) || preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $value) !== 1) {
            return '';
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value ? $value : '';
    }
}
