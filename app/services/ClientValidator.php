<?php
class ClientValidator
{
    public static function validate(array $input, ClientRepository $repo, ?int $ignoreId = null): array
    {
        $errors = [
            'nom' => '',
            'prenom' => '',
            'email' => '',
            'telephone' => '',
            'adresse' => '',
            'type_client_id' => '',
        ];

        $values = [
            'nom' => trim((string)($input['nom'] ?? '')),
            'prenom' => trim((string)($input['prenom'] ?? '')),
            'email' => trim((string)($input['email'] ?? '')),
            'telephone' => preg_replace('/\s+/', '', trim((string)($input['telephone'] ?? ''))),
            'adresse' => trim((string)($input['adresse'] ?? '')),
            'type_client_id' => (int)($input['type_client_id'] ?? 0),
        ];

        if (mb_strlen($values['nom']) < 2) {
            $errors['nom'] = "Le nom ou la raison sociale doit contenir au moins 2 caractères.";
        }

        if ($values['prenom'] !== '' && mb_strlen($values['prenom']) < 2) {
            $errors['prenom'] = "Le prénom doit contenir au moins 2 caractères.";
        }

        if ($values['email'] !== '') {
            if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = "L'adresse e-mail n'est pas valide.";
            } elseif ($repo->emailExists($values['email'], $ignoreId)) {
                $errors['email'] = "Cette adresse e-mail est déjà associée à un client.";
            }
        }

        if ($values['telephone'] !== '') {
            if (!preg_match('/^[0-9]{8,15}$/', $values['telephone'])) {
                $errors['telephone'] = "Le téléphone doit contenir entre 8 et 15 chiffres.";
            }
        }

        if ($values['type_client_id'] <= 0) {
            $errors['type_client_id'] = "Veuillez sélectionner un type de client.";
        }

        $ok = true;
        foreach ($errors as $msg) {
            if ($msg !== '') {
                $ok = false;
                break;
            }
        }

        return ['ok' => $ok, 'errors' => $errors, 'values' => $values];
    }
}