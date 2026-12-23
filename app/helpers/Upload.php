<?php

class Upload
{
    private const ALLOWED_MIME = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];

    private const ALLOWED_PDF = ['application/pdf'];

    /**
     * Process and save an uploaded image as WebP (recorte quadrado: perfil e logo).
     *
     * @param  array  $file     $_FILES entry
     * @param  string $subdir   Subdirectory inside /uploads (e.g., 'fotos', 'logos')
     * @param  int    $maxW     Target max width in px
     * @param  int    $maxH     Target max height in px
     * @param  int    $quality  WebP quality 0–100
     * @return string Relative path from /uploads root (e.g., 'fotos/abc123.webp')
     */
    public static function image(
        array  $file,
        string $subdir  = 'fotos',
        int    $maxW    = 400,
        int    $maxH    = 400,
        int    $quality = 80
    ): string {
        self::assertNoError($file);
        self::assertSize($file);
        self::assertImageMime($file);

        $targetDir = UPLOAD_PATH . '/' . $subdir;
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $filename = bin2hex(random_bytes(16)) . '.webp';
        $destPath = $targetDir . '/' . $filename;

        self::convertToWebP($file['tmp_name'], $destPath, $maxW, $maxH, $quality);

        return $subdir . '/' . $filename;
    }

    /** Limite por foto de evidência (câmera de celular passa fácil dos 5 MB do limite geral). */
    public static function maxEvidencia(): int
    {
        return defined('UPLOAD_MAX_EVIDENCIA') ? UPLOAD_MAX_EVIDENCIA : 20 * 1024 * 1024;
    }

    /** Limites reais do servidor, para o navegador avisar antes de enviar. */
    public static function limites(): array
    {
        $bytes = fn(string $v) => (int) $v * match (strtoupper(substr($v, -1))) { 'G' => 1 << 30, 'M' => 1 << 20, 'K' => 1 << 10, default => 1 };
        return [
            'arquivo' => min(self::maxEvidencia(), $bytes(ini_get('upload_max_filesize')) ?: PHP_INT_MAX),
            'total'   => $bytes(ini_get('post_max_size')) ?: PHP_INT_MAX,
            'qtd'     => (int) ini_get('max_file_uploads'),
        ];
    }

    /**
     * Salva uma foto que serve de prova: guarda o arquivo original intacto
     * (com carimbo e metadados) e gera uma cópia WebP para a tela, sem corte,
     * sem ampliar e com a orientação correta.
     *
     * @return array{path: string, original: string} caminhos relativos a /uploads
     */
    public static function evidencia(array $file, string $subdir = 'evidencias', int $maxLado = 1600): array
    {
        self::assertNoError($file);
        self::assertSize($file, self::maxEvidencia());
        $mime = self::assertImageMime($file);

        $nome     = bin2hex(random_bytes(16));
        $original = 'originais/' . $subdir . '/' . $nome . '.' . self::ALLOWED_MIME[$mime];
        $path     = $subdir . '/' . $nome . '.webp';
        self::garantirPasta(dirname($original));
        self::garantirPasta($subdir);

        if (!move_uploaded_file($file['tmp_name'], UPLOAD_PATH . '/' . $original)) {
            throw new RuntimeException('Falha ao salvar a foto.');
        }

        try {
            $img = self::carregar(UPLOAD_PATH . '/' . $original);
            [$w, $h] = [imagesx($img), imagesy($img)];
            $escala  = min(1, $maxLado / max($w, $h));
            [$nw, $nh] = [max(1, (int) round($w * $escala)), max(1, (int) round($h * $escala))];

            $canvas = imagecreatetruecolor($nw, $nh);
            imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
            imagecopyresampled($canvas, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            if (!imagewebp($canvas, UPLOAD_PATH . '/' . $path, 85)) {
                throw new RuntimeException('Falha ao converter a foto.');
            }
        } catch (Throwable $e) {
            self::delete($original);
            self::delete($path);
            throw $e instanceof RuntimeException ? $e : new RuntimeException('Falha ao processar a foto.');
        }

        return ['path' => $path, 'original' => $original];
    }

    /**
     * Processa um campo de várias fotos (name="campo[]"). Se uma falhar, nenhuma
     * fica gravada e o erro diz qual foi — nunca descarta foto em silêncio.
     */
    public static function evidencias(?array $campo, string $subdir = 'evidencias'): array
    {
        $salvas = [];
        foreach ($campo['name'] ?? [] as $i => $nome) {
            if ($campo['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
            try {
                $salvas[] = self::evidencia([
                    'name'     => $nome,
                    'tmp_name' => $campo['tmp_name'][$i],
                    'error'    => $campo['error'][$i],
                    'size'     => $campo['size'][$i],
                ], $subdir);
            } catch (RuntimeException $e) {
                self::apagarEvidencias($salvas);
                throw new RuntimeException("Foto \"$nome\": " . $e->getMessage() . ' Nada foi gravado; tente de novo.');
            }
        }
        return $salvas;
    }

    public static function apagarEvidencias(array $salvas): void
    {
        foreach ($salvas as $s) {
            self::delete($s['path']);
            self::delete($s['original']);
        }
    }

    /**
     * Process and save an uploaded PDF.
     *
     * @return string Relative path from /uploads root
     */
    public static function pdf(array $file, string $subdir = 'materiais'): string
    {
        self::assertNoError($file);
        self::assertSize($file);

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, self::ALLOWED_PDF, true)) {
            throw new RuntimeException('Tipo de arquivo não permitido. Apenas PDF é aceito.');
        }

        $targetDir = UPLOAD_PATH . '/' . $subdir;
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $filename = bin2hex(random_bytes(16)) . '.pdf';
        $destPath = $targetDir . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            throw new RuntimeException('Falha ao salvar o arquivo.');
        }

        return $subdir . '/' . $filename;
    }

    /** Documento comprobatório: PDF ou foto, guardado exatamente como enviado. */
    public static function documento(array $file, string $subdir): string
    {
        self::assertNoError($file);
        self::assertSize($file, self::maxEvidencia());
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $ext  = ['application/pdf' => 'pdf'] + self::ALLOWED_MIME;
        if (!isset($ext[$mime])) throw new RuntimeException('Envie o documento em PDF ou foto (JPEG ou PNG).');

        self::garantirPasta($subdir);
        $path = $subdir . '/' . bin2hex(random_bytes(16)) . '.' . $ext[$mime];
        if (!move_uploaded_file($file['tmp_name'], UPLOAD_PATH . '/' . $path)) throw new RuntimeException('Falha ao salvar o arquivo.');
        return $path;
    }

    // ── Private ──────────────────────────────────────────────────────────────

    private static function assertNoError(array $file): void
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $msgs = [
                UPLOAD_ERR_INI_SIZE   => 'O arquivo excede o limite do servidor.',
                UPLOAD_ERR_FORM_SIZE  => 'O arquivo excede o limite do formulário.',
                UPLOAD_ERR_PARTIAL    => 'O arquivo foi enviado parcialmente.',
                UPLOAD_ERR_NO_FILE    => 'Nenhum arquivo enviado.',
                UPLOAD_ERR_NO_TMP_DIR => 'Pasta temporária não encontrada.',
                UPLOAD_ERR_CANT_WRITE => 'Falha ao gravar o arquivo.',
            ];
            throw new RuntimeException($msgs[$file['error']] ?? 'Erro desconhecido no upload.');
        }
    }

    private static function garantirPasta(string $subdir): void
    {
        $dir = UPLOAD_PATH . '/' . $subdir;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('Não foi possível criar a pasta de arquivos no servidor.');
        }
    }

    private static function assertSize(array $file, int $max = UPLOAD_MAX_SIZE): void
    {
        if ($file['size'] > $max) {
            $mb = $max / 1024 / 1024;
            throw new RuntimeException("O arquivo excede o tamanho máximo de {$mb}MB.");
        }
    }

    private static function assertImageMime(array $file): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!array_key_exists($mime, self::ALLOWED_MIME)) {
            throw new RuntimeException('Tipo de imagem não permitido. Use JPEG, PNG, GIF ou WebP.');
        }
        return $mime;
    }

    /** Abre a imagem já com a orientação da câmera (EXIF) aplicada. */
    private static function carregar(string $src): GdImage
    {
        $info = @getimagesize($src);
        if (!$info) {
            throw new RuntimeException('O arquivo não é uma imagem válida.');
        }
        // Foto de 48 MP ocupa ~200 MB aberta, e a rotação duplica isso.
        if ($info[0] * $info[1] > 60_000_000) {
            throw new RuntimeException('Imagem grande demais (máx. 60 megapixels).');
        }
        if ($info[0] * $info[1] > 8_000_000) {
            @ini_set('memory_limit', '768M');
        }

        $img = match ($info['mime']) {
            'image/jpeg' => @imagecreatefromjpeg($src),
            'image/png'  => @imagecreatefrompng($src),
            'image/gif'  => @imagecreatefromgif($src),
            'image/webp' => @imagecreatefromwebp($src),
            default      => throw new RuntimeException('Formato de imagem não suportado.'),
        };
        if ($img === false) {
            throw new RuntimeException('Falha ao processar a imagem.');
        }
        imagepalettetotruecolor($img);

        if ($info['mime'] === 'image/jpeg' && function_exists('exif_read_data')) {
            $orientacao = (int) ((@exif_read_data($src) ?: [])['Orientation'] ?? 1);
            if (in_array($orientacao, [2, 4, 5, 7], true)) {
                imageflip($img, $orientacao === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
            }
            $graus = match ($orientacao) { 3 => 180, 5, 8 => 90, 6, 7 => 270, default => 0 };
            if ($graus) {
                $img = imagerotate($img, $graus, 0);
            }
        }
        return $img;
    }

    /** Recorte quadrado central — só para foto de perfil e logo. Provas usam evidencia(). */
    private static function convertToWebP(
        string $src,
        string $dest,
        int    $maxW,
        int    $maxH,
        int    $quality
    ): void {
        $img = self::carregar($src);

        [$origW, $origH] = [imagesx($img), imagesy($img)];

        // Crop to square then resize (for profile photos)
        $minDim = min($origW, $origH);
        $srcX   = (int) (($origW - $minDim) / 2);
        $srcY   = (int) (($origH - $minDim) / 2);

        $canvas = imagecreatetruecolor($maxW, $maxH);
        imagecopyresampled($canvas, $img, 0, 0, $srcX, $srcY, $maxW, $maxH, $minDim, $minDim);

        imagedestroy($img);

        if (!imagewebp($canvas, $dest, $quality)) {
            imagedestroy($canvas);
            throw new RuntimeException('Falha ao converter a imagem para WebP.');
        }

        imagedestroy($canvas);
    }

    /**
     * Delete a stored file (relative path from /uploads).
     */
    public static function delete(?string $relativePath): void
    {
        if (empty($relativePath)) return;
        $full = UPLOAD_PATH . '/' . ltrim($relativePath, '/');
        if (is_file($full)) {
            unlink($full);
        }
    }
}
