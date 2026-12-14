<?php

class AuditService
{
    private AuditLogModel $auditModel;

    private const SENSITIVE_KEYS = [
        'password',
        'password_hash',
        'new_password',
        'token',
        'raw_token',
        'token_hash',
        'reset_token',
        'secret',
    ];

    public function __construct(AuditLogModel $auditModel)
    {
        $this->auditModel = $auditModel;
    }

    public function log(
        string $action,
        ?int $actorUserId = null,
        ?string $targetType = null,
        ?string $targetId = null,
        array $details = [],
        ?string $ipAddress = null
    ): bool {
        $safeDetails = $this->sanitizeDetails($details);
        $encodedDetails = !empty($safeDetails)
            ? json_encode($safeDetails, JSON_UNESCAPED_UNICODE)
            : null;

        $ip = $ipAddress ?? ($_SERVER['REMOTE_ADDR'] ?? null);

        return $this->auditModel->insert(
            $actorUserId,
            strtoupper(trim($action)),
            $targetType,
            $targetId !== null ? (string) $targetId : null,
            $encodedDetails,
            $ip
        );
    }

    private function sanitizeDetails(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $value) {
            $normalizedKey = strtolower((string) $key);
            $isSensitive = false;

            foreach (self::SENSITIVE_KEYS as $sensitive) {
                if (str_contains($normalizedKey, $sensitive)) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive) {
                continue;
            }

            if (is_array($value)) {
                $clean[$key] = $this->sanitizeDetails($value);
            } else {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }
}