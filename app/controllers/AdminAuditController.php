<?php

class AdminAuditController
{
    private AuditLogModel $auditModel;

    public function __construct(AuditLogModel $auditModel)
    {
        $this->auditModel = $auditModel;
    }

    public function index(): void
    {
        $query = Flight::request()->query;

        $filters = [
            'action'    => trim((string) ($query->action ?? '')),
            'user_id'   => trim((string) ($query->user_id ?? '')),
            'date_from' => trim((string) ($query->date_from ?? '')),
            'date_to'   => trim((string) ($query->date_to ?? '')),
        ];

        $perPage = 15;
        $currentPage = max(1, (int) ($query->page ?? 1));
        $offset = ($currentPage - 1) * $perPage;

        $totalItems = $this->auditModel->countFiltered($filters);
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        if ($currentPage > $totalPages) {
            $currentPage = $totalPages;
            $offset = ($currentPage - 1) * $perPage;
        }

        $logs = $this->auditModel->getPaginated($filters, $perPage, $offset);

        Flight::render('admin/journal', [
            'pageTitle'  => 'Journal d\'audit — Administration',
            'logs'       => $logs,
            'actions'    => $this->auditModel->getDistinctActions(),
            'actors'     => $this->auditModel->getActors(),
            'filters'    => $filters,
            'pagination' => [
                'current_page' => $currentPage,
                'per_page'     => $perPage,
                'total_items'  => $totalItems,
                'total_pages'  => $totalPages,
            ],
        ]);
    }
}