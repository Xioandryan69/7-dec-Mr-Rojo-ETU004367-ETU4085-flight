<?php
class ImageProduitService
{
    private const UPLOAD_DIR = __DIR__ . '/../../public/uploads/produits';
    private const DEFAULT_DIR = __DIR__ . '/../../public/uploads/produits/defaults';
    private const ALLOWED_EXT = ['jpg', 'jpeg', 'png', 'webp', 'svg'];

    public static function ensureDirectories(): void
    {
        if (!is_dir(self::UPLOAD_DIR)) {
            mkdir(self::UPLOAD_DIR, 0775, true);
        }
        if (!is_dir(self::DEFAULT_DIR)) {
            mkdir(self::DEFAULT_DIR, 0775, true);
        }
    }

    /**
     * Génère une image SVG locale par défaut si le fichier n'existe pas encore.
     */
    public static function ensureDefaultImage(string $libelle, string $reference = 'PAP', string $filename = 'default-produit.svg', string $accent = '#e63946'): string
    {
        self::ensureDirectories();
        $safeName = basename($filename);
        $fullPath = self::DEFAULT_DIR . '/' . $safeName;
        $webPath = '/uploads/produits/defaults/' . $safeName;

        if (!file_exists($fullPath)) {
            $title = htmlspecialchars(mb_strimwidth($libelle, 0, 28, '...'), ENT_XML1, 'UTF-8');
            $ref = htmlspecialchars($reference, ENT_XML1, 'UTF-8');
            $acc = htmlspecialchars($accent, ENT_XML1, 'UTF-8');

            $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="300" viewBox="0 0 400 300">
  <rect width="400" height="300" rx="16" fill="#f8fafc"/>
  <rect x="20" y="20" width="360" height="260" rx="12" fill="#ffffff" stroke="#e2e8f0" stroke-width="2"/>
  <rect x="20" y="20" width="360" height="44" rx="12" fill="{$acc}"/>
  <text x="36" y="48" font-family="Arial, sans-serif" font-size="16" font-weight="bold" fill="#ffffff">{$ref}</text>
  <circle cx="200" cy="140" r="42" fill="#fff0f1"/>
  <text x="200" y="152" font-family="Arial, sans-serif" font-size="34" text-anchor="middle">🗒️</text>
  <text x="200" y="218" font-family="Arial, sans-serif" font-size="16" font-weight="bold" fill="#1d3557" text-anchor="middle">{$title}</text>
  <text x="200" y="244" font-family="Arial, sans-serif" font-size="12" fill="#6c757d" text-anchor="middle">Image par défaut — Papeterie</text>
</svg>
SVG;
            file_put_contents($fullPath, $svg);
        }

        return $webPath;
    }

    /**
     * Sauvegarde un fichier uploadé depuis $_FILES['image'] ou $_FILES['images'].
     */
    public static function saveUploadedFile(array $file): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return null;
        }

        self::ensureDirectories();

        $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_EXT, true)) {
            throw new RuntimeException("Format d'image non autorisé ($ext). Utilisez JPG, PNG, WEBP ou SVG.");
        }

        $filename = 'prod_' . uniqid('', true) . '.' . $ext;
        $destPath = self::UPLOAD_DIR . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            throw new RuntimeException("Impossible d'enregistrer le fichier image sur le serveur.");
        }

        return '/uploads/produits/' . $filename;
    }

    /**
     * Normalise un tableau $_FILES multi-fichiers en liste d'entrées individuelles.
     */
    public static function normalizeMultiFiles(?array $files): array
    {
        if (!$files || !isset($files['name']) || !is_array($files['name'])) {
            return [];
        }
        $normalized = [];
        $count = count($files['name']);
        for ($i = 0; $i < $count; $i++) {
            $normalized[] = [
                'name' => $files['name'][$i] ?? '',
                'type' => $files['type'][$i] ?? '',
                'tmp_name' => $files['tmp_name'][$i] ?? '',
                'error' => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size' => $files['size'][$i] ?? 0,
            ];
        }
        return $normalized;
    }
}