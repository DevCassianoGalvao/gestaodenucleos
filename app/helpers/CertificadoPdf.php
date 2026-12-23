<?php

require_once ROOT_PATH . '/app/helpers/RelatorioPdf.php';

/** Certificado e declaração de participação, uma página por aluno. */
class CertificadoPdf extends RelatorioPdf
{
    private const MESES = ['', 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

    /**
     * @param string $tipo   certificado | declaracao
     * @param array  $n      núcleo, como em Aluno::nucleos()
     * @param array  $alunos nome, data_nascimento, status, aulas, presencas, horas (nulo = não dá para somar)
     */
    public static function criar(string $tipo, array $n, array $alunos, string $inicio, string $fim, string $assina, string $cargo): string
    {
        $pdf = new self($tipo === 'certificado' ? 'L' : 'P', 'mm', 'A4');
        try {
            $pdf->SetTitle($tipo === 'certificado' ? 'Certificados' : 'Declarações', true);
            $pdf->SetAutoPageBreak(false);
            foreach ($alunos as $a) $tipo === 'certificado' ? $pdf->certificado($n, $a, $inicio, $fim, $assina, $cargo) : $pdf->declaracao($n, $a, $inicio, $fim, $assina, $cargo);
            return $pdf->Output('S');
        } finally {
            array_map('unlink', $pdf->temporarios);
        }
    }

    public function Footer(): void {}

    private array $logos = [];

    /** Marcas do instituto e do projeto, centralizadas no alto. */
    private function marcas(array $n, float $y, float $alt): void
    {
        $imgs = [];
        foreach ([$n['logotipo'], $n['logo']] as $c) {
            if (!$c) continue;
            $this->logos[$c] ??= $this->jpeg($c, 500) ?? [];
            if ($this->logos[$c]) $imgs[] = $this->logos[$c];
        }
        $larg = fn($i) => min(60, $alt * $i[1] / $i[2]);
        $x = ($this->GetPageWidth() - array_sum(array_map($larg, $imgs)) - 10 * max(0, count($imgs) - 1)) / 2;
        foreach ($imgs as $i) {
            $w = $larg($i); $h = $w * $i[2] / $i[1];
            $this->Image($i[0], $x, $y + ($alt - $h) / 2, $w, $h);
            $x += $w + 10;
        }
    }

    private function certificado(array $n, array $a, string $inicio, string $fim, string $assina, string $cargo): void
    {
        $this->AddPage();
        $this->SetDrawColor(...self::AZUL); $this->SetLineWidth(1.4); $this->Rect(9, 9, 279, 192);
        $this->SetDrawColor(217, 108, 22);  $this->SetLineWidth(.5);  $this->Rect(12, 12, 273, 186);
        $this->SetMargins(38, 20, 38);
        $temLogo = $n['logotipo'] || $n['logo'];
        if ($temLogo) $this->marcas($n, 20, 24);
        $this->SetY($temLogo ? 50 : 40);
        $this->SetTextColor(...self::AZUL);
        $this->SetFont('Helvetica', 'B', 34);
        $this->Cell(0, 14, 'CERTIFICADO', 0, 1, 'C');
        $this->Ln(6);
        $this->texto('Certificamos que', 16);
        $this->Ln(2);
        $this->SetTextColor(...self::AZUL);
        $tam = 32;
        do { $this->SetFont('Helvetica', 'B', $tam--); } while ($tam > 14 && $this->GetStringWidth($this->t($a['nome'])) > 218);
        $this->Cell(0, 15, $this->t($a['nome']), 0, 1, 'C');
        $this->SetDrawColor(217, 108, 22); $this->Line(98, $this->GetY(), 199, $this->GetY());
        $this->Ln(5);
        $this->texto("participou do " . self::com('projeto', $n['projeto']) . ', no ' . self::com('núcleo', $n['nome']) . ", em {$n['municipio']}/{$n['estado']}, de "
            . self::data($inicio) . ' a ' . self::data($fim) . ', com presença em ' . Texto::qtd((int) $a['presencas'], 'aula', 'aulas') . self::horas($a) . '.', 16);
        $this->SetY(150);
        $this->texto("{$n['municipio']}, " . self::extenso(date('Y-m-d')) . '.', 13);
        $this->assinatura(177, $assina, $cargo, $n);
    }

    private function declaracao(array $n, array $a, string $inicio, string $fim, string $assina, string $cargo): void
    {
        $this->SetMargins(25, 25, 25);
        $this->AddPage();
        if ($n['logotipo'] || $n['logo']) $this->marcas($n, 20, 24);
        $this->SetY(48);
        $this->SetFont('Helvetica', 'B', 11); $this->SetTextColor(...self::AZUL);
        $this->MultiCell(0, 6, $this->t($n['instituto']), 0, 'C');
        if ($n['identificacao']) { $this->SetFont('Helvetica', '', 9.5); $this->SetTextColor(...self::CINZA); $this->Cell(0, 5, $this->t('CNPJ ' . $n['identificacao']), 0, 1, 'C'); }
        $this->SetY(80);
        $this->SetFont('Helvetica', 'B', 18); $this->SetTextColor(...self::AZUL);
        $this->Cell(0, 10, $this->t('DECLARAÇÃO DE PARTICIPAÇÃO'), 0, 1, 'C');
        $this->Ln(12);
        $this->SetFont('Helvetica', '', 12); $this->SetTextColor(31, 41, 55);
        $freq = $a['aulas'] ? round($a['presencas'] / $a['aulas'] * 100) : 0;
        $nasc = $a['data_nascimento'] ? ', com data de nascimento em ' . date('d/m/Y', strtotime($a['data_nascimento'])) . ',' : '';
        $verbo = $a['status'] === 'ativo' ? 'participa' : 'participou';
        $this->MultiCell(0, 8, $this->t("Declaramos, para os devidos fins, que {$a['nome']}$nasc $verbo do " . self::com('projeto', $n['projeto']) . ', realizado no ' . self::com('núcleo', $n['nome']) . ", em {$n['municipio']}/{$n['estado']}."), 0, 'J');
        $this->Ln(5);
        $this->MultiCell(0, 8, $this->t('No período de ' . self::data($inicio) . ' a ' . self::data($fim) . ', esteve presente em ' . (int) $a['presencas'] . ' de ' . Texto::qtd((int) $a['aulas'], 'aula', 'aulas') . self::horas($a) . ", o que corresponde a $freq% de frequência."), 0, 'J');
        $this->Ln(14);
        $this->Cell(0, 8, $this->t("{$n['municipio']}, " . self::extenso(date('Y-m-d')) . '.'), 0, 1, 'R');
        $this->assinatura(215, $assina, $cargo, $n);
    }

    private function texto(string $s, float $tam): void
    {
        $this->SetFont('Helvetica', '', $tam);
        $this->SetTextColor(31, 41, 55);
        $this->MultiCell(0, $tam * .58, $this->t($s), 0, 'C');
    }

    private function assinatura(float $y, string $nome, string $cargo, array $n): void
    {
        $meio = $this->GetPageWidth() / 2;
        $this->SetDrawColor(107, 114, 128); $this->SetLineWidth(.3);
        $this->Line($meio - 42, $y, $meio + 42, $y);
        $this->SetY($y + 1.5);
        $this->SetFont('Helvetica', 'B', 11); $this->SetTextColor(31, 41, 55);
        $this->Cell(0, 5.5, $this->t($nome !== '' ? $nome : 'Assinatura'), 0, 1, 'C');
        $this->SetFont('Helvetica', '', 10); $this->SetTextColor(...self::CINZA);
        $this->Cell(0, 5, $this->t($cargo !== '' ? $cargo : $n['instituto']), 0, 1, 'C');
    }

    private static function horas(array $a): string
    {
        if ($a['horas'] === null || $a['horas'] <= 0) return '';
        $m = (int) round($a['horas'] * 60);
        return ' (' . intdiv($m, 60) . 'h' . ($m % 60 ? sprintf('%02d', $m % 60) : '') . ')';
    }

    /** "projeto X", sem repetir a palavra quando o nome já começa com ela. */
    private static function com(string $palavra, string $nome): string
    {
        return mb_stripos($nome, $palavra) === 0 ? $nome : "$palavra $nome";
    }

    private static function data(string $d): string { return date('d/m/Y', strtotime($d)); }

    private static function extenso(string $d): string
    {
        [$a, $m, $dia] = explode('-', $d);
        return (int) $dia . ((int) $dia === 1 ? 'º' : '') . ' de ' . self::MESES[(int) $m] . " de $a";
    }
}
