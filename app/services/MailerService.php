<?php

class MailerService
{
    private string $logFilePath;

    public function __construct(?string $logFilePath = null)
    {
        $this->logFilePath = $logFilePath ?? __DIR__ . '/../../storage/logs/mails.log';
        $dir = dirname($this->logFilePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
    }

    public function sendPasswordResetLink(string $toEmail, string $resetUrl, string $expiresAt): bool
    {
        $body = sprintf(
            "Objet : Réinitialisation de votre mot de passe\n"
            . "Lien (valable jusqu'au %s) : %s\n"
            . "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message.",
            $expiresAt,
            $resetUrl
        );

        return $this->writeLog($toEmail, $body);
    }

    public function sendEmailVerificationLink(string $toEmail, string $verifyUrl, bool $isEmailChange = false): bool
    {
        $subject = $isEmailChange
            ? 'Confirmation de votre nouvelle adresse e-mail'
            : 'Vérification de votre adresse e-mail';

        $body = sprintf(
            "Objet : %s\n"
            . "Cliquez sur ce lien pour confirmer votre adresse : %s",
            $subject,
            $verifyUrl
        );

        return $this->writeLog($toEmail, $body);
    }

    private function writeLog(string $toEmail, string $content): bool
    {
        $entry = sprintf(
            "[%s] TO: %s\n%s\n%s\n",
            date('Y-m-d H:i:s'),
            $toEmail,
            $content,
            str_repeat('-', 50)
        );

        return file_put_contents($this->logFilePath, $entry, FILE_APPEND | LOCK_EX) !== false;
    }
}