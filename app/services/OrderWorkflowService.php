<?php

class OrderWorkflowService
{
    private const ALLOWED_TRANSITIONS = [
        'EN_COURS' => [
            'VALIDEE' => ['Administrateur', 'Gestionnaire'],
            'ANNULEE' => ['Administrateur', 'Gestionnaire', 'Utilisateur'],
        ],
        'VALIDEE' => [
            'LIVREE'  => ['Administrateur', 'Gestionnaire'],
            'ANNULEE' => ['Administrateur', 'Gestionnaire'],
        ],
        'LIVREE'  => [],
        'ANNULEE' => [],
    ];

    public function assertTransitionAllowed(string $currentStatus, string $nextStatus, string $userRole): void
    {
        if ($currentStatus === $nextStatus) {
            throw new DomainException('La commande possède déjà ce statut.');
        }

        $nextMap = self::ALLOWED_TRANSITIONS[$currentStatus] ?? null;
        if ($nextMap === null || !array_key_exists($nextStatus, $nextMap)) {
            throw new DomainException(
                sprintf("Transition interdite de '%s' vers '%s'.", $currentStatus, $nextStatus)
            );
        }

        $allowedRoles = $nextMap[$nextStatus];
        if (!in_array($userRole, $allowedRoles, true)) {
            throw new RuntimeException(
                sprintf("Le rôle '%s' n'est pas autorisé à passer la commande en '%s'.", $userRole, $nextStatus),
                403
            );
        }
    }

    public function getAllowedNextStatuses(string $currentStatus, string $userRole): array
    {
        $nextMap = self::ALLOWED_TRANSITIONS[$currentStatus] ?? [];
        $result = [];

        foreach ($nextMap as $targetStatus => $roles) {
            if (in_array($userRole, $roles, true)) {
                $result[] = $targetStatus;
            }
        }

        return $result;
    }
}