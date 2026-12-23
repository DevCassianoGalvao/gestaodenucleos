<?php

require_once ROOT_PATH . '/app/lib/fpdf/fpdf.php';

/** PDF dos relatórios: mesmo formato para todos, muda só a marca do projeto. */
class RelatorioPdf extends FPDF
{
    protected const AZUL  = [26, 58, 107];
    protected const CINZA = [107, 114, 128];

    private array $r;
    protected array $temporarios = [];

    public static function gerar(array $r): string
    {
        @ini_set('memory_limit', '512M');
        $pdf = new self('P', 'mm', 'A4');
        $pdf->r = $r;
        try {
            return $pdf->montar();
        } finally {
            array_map('unlink', $pdf->temporarios);
        }
    }

    public static function nomeArquivo(array $r): string
    {
        $nome = $r['modelo_nome'] . ' ' . ($r['nucleo_nome'] ?? $r['projeto_nome']) . ' ' . substr($r['periodo_inicio'], 0, 7);
        $nome = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nome);
        return trim(preg_replace('/[^A-Za-z0-9]+/', '-', $nome), '-') . '.pdf';
    }

    private function montar(): string
    {
        $r = $this->r;
        $this->SetTitle($r['modelo_nome'], true);
        $this->SetAutoPageBreak(true, 18);
        $this->SetMargins(18, 16, 18);
        $this->AliasNbPages();
        $this->AddPage();

        // Cabeçalho com a marca do projeto
        $y = $this->GetY();
        $x = 18;
        if ($r['projeto_logo'] && ($logo = $this->jpeg($r['projeto_logo'], 400))) {
            $this->Image($logo[0], 18, $y, 0, 22);
            $x = 18 + 22 * $logo[1] / $logo[2] + 6;
        }
        $this->SetXY($x, $y + 1);
        $this->SetTextColor(...self::AZUL);
        $this->SetFont('Helvetica', 'B', 16);
        $this->MultiCell(0, 7, $this->t($r['modelo_nome']), 0, 'L');
        $this->SetX($x);
        $this->SetFont('Helvetica', '', 10.5);
        $this->SetTextColor(...self::CINZA);
        $this->MultiCell(0, 5.2, $this->t($r['projeto_nome'] . ($r['nucleo_nome'] ? "\n" : '')), 0, 'L');
        if ($r['nucleo_nome']) { $this->SetX($x); $this->MultiCell(0, 5.2, $this->t($r['nucleo_nome']), 0, 'L'); }
        $this->SetX($x);
        $this->MultiCell(0, 5.2, $this->t('Período: ' . Relatorio::rotulo($r['periodo_inicio'], $r['periodo_fim'])), 0, 'L');
        $this->SetY(max($this->GetY(), $y + 24) + 2);

        if ($r['status'] !== 'aprovado') {
            $this->SetFillColor(254, 243, 199);
            $this->SetTextColor(146, 64, 14);
            $this->SetFont('Helvetica', 'B', 9);
            $this->Cell(0, 7, $this->t('Versão não aprovada: ' . Relatorio::STATUS[$r['status']][0]), 0, 1, 'C', true);
            $this->Ln(2);
        }

        foreach ($r['secoes'] as $i => $s) {
            $this->titulo(($i + 1) . '. ' . $s['titulo']);
            foreach (Relatorio::blocos($r, $s) as $b) $this->bloco($b);
            $this->Ln(3);
        }
        return $this->Output('S');
    }

    private function bloco(array $b): void
    {
        $this->SetTextColor(31, 41, 55);
        switch ($b[0]) {
            case 'campos':
                foreach ($b[1] as [$rotulo, $valor]) {
                    $this->espaco(6);
                    $this->SetFont('Helvetica', 'B', 9.5);
                    $this->Cell(62, 5.5, $this->t($rotulo));
                    $this->SetFont('Helvetica', '', 9.5);
                    $this->MultiCell(0, 5.5, $this->t($valor), 0, 'L');
                }
                $this->Ln(1.5);
                break;
            case 'texto':
                $this->SetFont('Helvetica', '', 10);
                $this->MultiCell(0, 5.2, $this->t($b[1]), 0, 'L');
                $this->Ln(2);
                break;
            case 'nota':
                $this->SetFont('Helvetica', 'I', 8.5);
                $this->SetTextColor(...self::CINZA);
                $this->MultiCell(0, 4.6, $this->t($b[1]), 0, 'L');
                $this->Ln(1.5);
                break;
            case 'subtitulo':
                $this->espaco(14);
                $this->SetFont('Helvetica', 'B', 10);
                $this->SetTextColor(...self::AZUL);
                $this->Cell(0, 6.5, $this->t($b[1]), 0, 1);
                break;
            case 'tabela':
                $this->tabela($b[1], $b[2], $b[3]);
                break;
            case 'fotos':
                $this->fotos($b[1]);
                break;
        }
    }

    private function titulo(string $texto): void
    {
        $this->espaco(24); // nunca deixa um título sozinho no fim da página
        $this->SetFont('Helvetica', 'B', 12);
        $this->SetTextColor(...self::AZUL);
        $this->MultiCell(0, 7, $this->t($texto), 0, 'L');
        $this->SetDrawColor(232, 119, 34);
        $this->SetLineWidth(.6);
        $this->Line(18, $this->GetY(), 192, $this->GetY());
        $this->SetLineWidth(.2);
        $this->Ln(2.5);
    }

    private function tabela(array $cab, array $linhas, array $larguras): void
    {
        $w = array_map(fn($p) => 174 * $p / 100, $larguras);
        $cabecalho = function () use ($cab, $w) {
            $this->SetFont('Helvetica', 'B', 8.5);
            $this->SetFillColor(...self::AZUL);
            $this->SetTextColor(255);
            foreach ($cab as $i => $c) $this->Cell($w[$i], 6.5, $this->t($c), 0, 0, 'L', true);
            $this->Ln();
            $this->SetFont('Helvetica', '', 8.5);
            $this->SetTextColor(31, 41, 55);
        };
        $this->espaco(16);
        $cabecalho();
        $this->SetDrawColor(229, 231, 235);
        foreach ($linhas as $l) {
            $n = 1;
            foreach ($l as $i => $v) $n = max($n, $this->linhas($w[$i], $this->t((string) $v)));
            $h = $n * 4.4 + 2;
            if ($this->GetY() + $h > $this->PageBreakTrigger) { $this->AddPage(); $cabecalho(); $this->SetDrawColor(229, 231, 235); }
            [$x, $y] = [$this->GetX(), $this->GetY()];
            foreach ($l as $i => $v) {
                $this->SetXY($x, $y + 1);
                $this->MultiCell($w[$i], 4.4, $this->t((string) $v), 0, 'L');
                $x += $w[$i];
            }
            $this->SetXY(18, $y + $h);
            $this->Line(18, $y + $h, 192, $y + $h);
        }
        $this->Ln(3);
    }

    private function fotos(array $fotos): void
    {
        $lw = 84; $lh = 63;
        foreach (array_chunk($fotos, 2) as $par) {
            $this->espaco($lh + 13);
            $y = $this->GetY();
            foreach ($par as $i => $f) {
                $x = 18 + $i * ($lw + 6);
                $this->SetFillColor(243, 244, 246);
                $this->Rect($x, $y, $lw, $lh, 'F');
                if ($img = $this->jpeg($f['arquivo_path'], 1100)) {
                    $esc = min($lw / $img[1], $lh / $img[2]);
                    $this->Image($img[0], $x + ($lw - $img[1] * $esc) / 2, $y + ($lh - $img[2] * $esc) / 2, $img[1] * $esc, $img[2] * $esc);
                } else {
                    $this->SetFont('Helvetica', 'I', 8.5);
                    $this->SetXY($x, $y + $lh / 2 - 3);
                    $this->Cell($lw, 5, $this->t('Arquivo da foto não encontrado'), 0, 0, 'C');
                }
                $this->SetXY($x, $y + $lh + 1);
                $this->SetFont('Helvetica', '', 8);
                $this->SetTextColor(...self::CINZA);
                $this->MultiCell($lw, 3.8, $this->t(mb_strimwidth($f['legenda'] ?? '', 0, 110, '...')), 0, 'L');
            }
            $this->SetXY(18, $y + $lh + 12);
        }
    }

    /** FPDF não lê WebP: converte a cópia de tela em JPEG. [arquivo, largura, altura] */
    protected function jpeg(string $path, int $max): ?array
    {
        $img = @imagecreatefromstring((string) @file_get_contents(UPLOAD_PATH . '/' . $path));
        if (!$img) return null;
        [$w, $h] = [imagesx($img), imagesy($img)];
        $e = min(1, $max / max($w, $h));
        [$nw, $nh] = [max(1, (int) ($w * $e)), max(1, (int) ($h * $e))];
        $c = imagecreatetruecolor($nw, $nh);
        imagefill($c, 0, 0, imagecolorallocate($c, 255, 255, 255));
        imagecopyresampled($c, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $this->temporarios[] = $tmp = tempnam(sys_get_temp_dir(), 'rel');
        rename($tmp, $tmp . '.jpg');
        $this->temporarios[array_key_last($this->temporarios)] = $tmp . '.jpg';
        imagejpeg($c, $tmp . '.jpg', 82);
        return [$tmp . '.jpg', $nw, $nh];
    }

    private function espaco(float $h): void
    {
        if ($this->GetY() + $h > $this->PageBreakTrigger) $this->AddPage();
    }

    /** Quantas linhas o texto ocupa na largura dada, com a mesma quebra do MultiCell. */
    private function linhas(float $w, string $s): int
    {
        $max = $w - 2 * $this->cMargin;
        $n = 0;
        foreach (explode("\n", $s) as $par) {
            $n++;
            $atual = '';
            foreach (explode(' ', $par) as $palavra) {
                $teste = $atual === '' ? $palavra : "$atual $palavra";
                if ($this->GetStringWidth($teste) <= $max) { $atual = $teste; continue; }
                if ($atual !== '') $n++;
                while ($this->GetStringWidth($palavra) > $max) { $palavra = substr($palavra, 1); if ($this->GetStringWidth($palavra) <= $max) $n++; }
                $atual = $palavra;
            }
        }
        return $n;
    }

    protected function t(string $s): string
    {
        return (string) @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', str_replace("\r", '', $s));
    }

    public function Footer(): void
    {
        $this->SetY(-13);
        $this->SetFont('Helvetica', '', 7.5);
        $this->SetTextColor(...self::CINZA);
        $cod = $this->r['codigo'] && !$this->r['editavel'] ? ' | Código ' . strtoupper(implode('-', str_split(substr($this->r['codigo'], 0, 16), 4))) : '';
        $this->Cell(120, 5, $this->t('Gestão de Núcleos | Gerado em ' . date('d/m/Y H:i') . $cod));
        $this->Cell(0, 5, $this->t('Página ' . $this->PageNo() . ' de {nb}'), 0, 0, 'R');
    }
}
