<?php

/**
 * Lê planilhas enviadas pela pessoa: .xlsx (Excel, Google Planilhas, LibreOffice)
 * e .csv. Devolve só texto; quem importa decide o que é data, hora ou telefone.
 */
class Planilha
{
    private const MAX_XML = 80 * 1024 * 1024;

    /** @return array<int, array{nome: string, linhas: array<int, array<int, string>>}> linha do Excel => coluna => texto */
    public static function ler(string $arquivo, string $nome, int $maxLinhas): array
    {
        $inicio = (string) file_get_contents($arquivo, false, null, 0, 8);
        if (str_starts_with($inicio, "PK")) return self::xlsx($arquivo, $maxLinhas);
        if (str_starts_with($inicio, "\xD0\xCF\x11\xE0")) {
            throw new RuntimeException('Este arquivo é de um Excel antigo (.xls) ou tem senha. Abra no Excel, escolha "Salvar como", tipo "Pasta de Trabalho do Excel (.xlsx)", sem senha, e envie de novo.');
        }
        if (str_starts_with($inicio, '%PDF') || !in_array(strtolower(pathinfo($nome, PATHINFO_EXTENSION)), ['csv', 'txt'], true)) {
            throw new RuntimeException('Este arquivo não é uma planilha. Envie um arquivo .xlsx ou .csv. Se os dados estão em PDF, Word ou foto, veja como converter logo acima.');
        }
        return self::csv($arquivo, $maxLinhas);
    }

    private static function csv(string $arquivo, int $maxLinhas): array
    {
        $t = (string) file_get_contents($arquivo);
        if (str_starts_with($t, "\xFF\xFE")) $t = mb_convert_encoding(substr($t, 2), 'UTF-8', 'UTF-16LE');
        $t = preg_replace('/^\xEF\xBB\xBF/', '', $t);
        if (!mb_check_encoding($t, 'UTF-8')) $t = mb_convert_encoding($t, 'UTF-8', 'Windows-1252');

        $primeira = strtok($t, "\r\n") ?: '';
        $sep = ';';
        foreach ([',', "\t"] as $s) if (substr_count($primeira, $s) > substr_count($primeira, $sep)) $sep = $s;

        $f = fopen('php://temp', 'r+');
        fwrite($f, str_replace(["\r\n", "\r"], "\n", $t));
        rewind($f);
        $linhas = [];
        for ($n = 1; ($l = fgetcsv($f, null, $sep, '"', '')) !== false; $n++) {
            $l = array_filter(array_map([self::class, 'limpar'], $l), fn($v) => $v !== '');
            if (!$l) continue;
            $linhas[$n] = $l;
            self::limite($linhas, $maxLinhas);
        }
        return [['nome' => '', 'linhas' => $linhas]];
    }

    private static function xlsx(string $arquivo, int $maxLinhas): array
    {
        if (!class_exists('ZipArchive')) throw new RuntimeException('Este servidor não abre .xlsx. No Excel, escolha "Salvar como", tipo "CSV", e envie o arquivo .csv.');
        $zip = new ZipArchive();
        if ($zip->open($arquivo) !== true || $zip->locateName('xl/workbook.xml') === false) {
            throw new RuntimeException('Não consegui abrir este arquivo. Abra no Excel ou no Google Planilhas, salve como .xlsx e envie de novo.');
        }
        try {
            $rels = [];
            foreach (self::xml($zip, 'xl/_rels/workbook.xml.rels')->Relationship ?? [] as $r) $rels[(string) $r['Id']] = (string) $r['Target'];
            $livro = self::xml($zip, 'xl/workbook.xml');
            $de1904 = in_array((string) ($livro->workbookPr['date1904'] ?? ''), ['1', 'true'], true);
            $textos = self::textos($zip);

            $abas = [];
            foreach ($livro->sheets->sheet ?? [] as $s) {
                if (in_array((string) $s['state'], ['hidden', 'veryHidden'], true)) continue;
                $alvo = $rels[(string) $s->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id']] ?? '';
                if (!$alvo || !str_contains($alvo, 'worksheets')) continue;
                $alvo = str_starts_with($alvo, '/') ? ltrim($alvo, '/') : 'xl/' . $alvo;
                $abas[] = ['nome' => (string) $s['name'], 'linhas' => self::aba($zip, $alvo, $textos, $maxLinhas, $de1904)];
            }
            return $abas;
        } finally {
            $zip->close();
        }
    }

    private static function conteudo(ZipArchive $zip, string $nome): ?string
    {
        $st = $zip->statName($nome);
        if (!$st) return null;
        if ($st['size'] > self::MAX_XML) throw new RuntimeException('A planilha é grande demais. Divida em duas e envie uma de cada vez.');
        return $zip->getFromName($nome) ?: null;
    }

    private static function xml(ZipArchive $zip, string $nome): SimpleXMLElement
    {
        $x = @simplexml_load_string((string) self::conteudo($zip, $nome), SimpleXMLElement::class, LIBXML_NONET);
        if ($x === false) throw new RuntimeException('Não consegui ler este arquivo. Abra no Excel, salve de novo como .xlsx e envie outra vez.');
        return $x;
    }

    /** Textos repetidos ficam em um arquivo só; as células guardam o número deles. */
    private static function textos(ZipArchive $zip): array
    {
        $xml = self::conteudo($zip, 'xl/sharedStrings.xml');
        if (!$xml) return [];
        $r = new XMLReader();
        $r->XML($xml, null, LIBXML_NONET);
        $lista = [];
        while ($r->read()) {
            if ($r->nodeType === XMLReader::ELEMENT && $r->localName === 'si') $lista[] = self::texto($r);
        }
        return $lista;
    }

    /** Junta os pedaços de texto do elemento atual, sem a parte de pronúncia que alguns programas gravam. */
    private static function texto(XMLReader $r): string
    {
        if ($r->isEmptyElement) return '';
        $fim = $r->depth; $t = ''; $fonetico = false;
        while ($r->read() && !($r->nodeType === XMLReader::END_ELEMENT && $r->depth === $fim)) {
            if ($r->localName === 'rPh') $fonetico = $r->nodeType === XMLReader::ELEMENT;
            if (!$fonetico && in_array($r->nodeType, [XMLReader::TEXT, XMLReader::CDATA, XMLReader::SIGNIFICANT_WHITESPACE, XMLReader::WHITESPACE], true)) $t .= $r->value;
        }
        return $t;
    }

    private static function aba(ZipArchive $zip, string $nome, array $textos, int $maxLinhas, bool $de1904): array
    {
        $r = new XMLReader();
        $r->XML((string) self::conteudo($zip, $nome) ?: '<x/>', null, LIBXML_NONET);
        $linhas = []; $linha = 0; $col = -1; $tipo = '';
        while ($r->read()) {
            if ($r->nodeType !== XMLReader::ELEMENT) continue;
            if ($r->localName === 'row') {
                $linha = (int) $r->getAttribute('r') ?: $linha + 1;
                $col = -1;
                self::limite($linhas, $maxLinhas);
            } elseif ($r->localName === 'c') {
                $ref  = (string) $r->getAttribute('r');
                $col  = $ref !== '' ? self::coluna($ref) : $col + 1;
                $tipo = (string) $r->getAttribute('t');
            } elseif ($r->localName === 'v' || $r->localName === 'is') {
                $v = self::texto($r);
                if ($tipo === 's') $v = $textos[(int) $v] ?? '';
                elseif ($tipo === 'e') $v = '';
                elseif ($tipo === 'b') $v = $v === '1' ? 'Sim' : 'Não';
                elseif ($de1904 && in_array($tipo, ['', 'n'], true) && is_numeric($v) && $v >= 1000 && $v < 80000) $v = (string) ($v + 1462);
                $v = self::limpar($v);
                if ($v !== '' && $col < 200) $linhas[$linha][$col] = $v;
            }
        }
        return $linhas;
    }

    private static function limite(array $linhas, int $max): void
    {
        if (count($linhas) > $max + 20) throw new RuntimeException("A planilha tem mais de $max linhas. Divida em partes e envie uma de cada vez.");
    }

    private static function coluna(string $ref): int
    {
        $n = 0;
        foreach (str_split(preg_replace('/[^A-Z]/', '', strtoupper($ref))) as $c) $n = $n * 26 + ord($c) - 64;
        return $n - 1;
    }

    private static function limpar(?string $v): string
    {
        return trim(preg_replace('/[ \t\x{00A0}\x{200B}\x{FEFF}]+/u', ' ', (string) $v) ?? '');
    }

    // ── Entender o que foi escrito ────────────────────────────────────────────

    /** Só letras e números, sem acento, para comparar nomes e títulos escritos de jeitos diferentes. */
    public static function chave(string $s): string
    {
        $s = strtr(mb_strtolower($s, 'UTF-8'), ['á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'é' => 'e', 'ê' => 'e', 'è' => 'e', 'ë' => 'e', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ò' => 'o', 'ö' => 'o', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'ñ' => 'n', 'ª' => 'a', 'º' => 'o']);
        return preg_replace('/[^a-z0-9]/', '', $s);
    }

    private const MESES = ['jan' => 1, 'fev' => 2, 'mar' => 3, 'abr' => 4, 'mai' => 5, 'jun' => 6, 'jul' => 7, 'ago' => 8, 'set' => 9, 'out' => 10, 'nov' => 11, 'dez' => 12];

    /** Data em AAAA-MM-DD, ou null. Só o mês (03/2024, março de 2024) vira o primeiro ou, com $fim, o último dia. */
    public static function data(string $v, bool $fim = false): ?string
    {
        if (preg_match('/^\d{4,5}(\.\d+)?$/', $v) && $v > 3000 && $v < 80000) {
            return (new DateTime('1899-12-30'))->modify('+' . (int) $v . ' days')->format('Y-m-d');
        }
        $v = trim(preg_replace('/[ T]\d{1,2}:\d{2}.*$/', '', $v));
        $d = $m = $a = null;
        if (preg_match('/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})$/', $v, $x)) [, $a, $m, $d] = $x;
        elseif (preg_match('/^(\d{1,2})[-\/. ](\d{1,2})[-\/. ](\d{4}|\d{2})$/', $v, $x)) [, $d, $m, $a] = $x;
        elseif (preg_match('/^(\d{1,2})[-\/](\d{4})$/', $v, $x)) [, $m, $a] = $x;
        elseif (preg_match('/^(\d{4})-(\d{1,2})$/', $v, $x)) [, $a, $m] = $x;
        elseif (preg_match('/^(?:(\d{1,2})º?(?: de |[-\/ ]))?([a-zç]{3,9})\.?(?: de |[-\/ ])(\d{4}|\d{2})$/iu', $v, $x) && isset(self::MESES[substr(self::chave($x[2]), 0, 3)])) {
            [$d, $m, $a] = [$x[1] ?: null, self::MESES[substr(self::chave($x[2]), 0, 3)], $x[3]];
        }
        if (!$a) return null;
        if ($a < 100) $a += $a > (int) date('y') + 1 ? 1900 : 2000;
        if ($d === null) {
            if (!checkdate((int) $m, 1, (int) $a)) return null;
            return date($fim ? 'Y-m-t' : 'Y-m-d', mktime(0, 0, 0, (int) $m, 1, (int) $a));
        }
        return checkdate((int) $m, (int) $d, (int) $a) ? sprintf('%04d-%02d-%02d', $a, $m, $d) : null;
    }

    /** Hora em HH:MM, ou null. Entende 14:30, 14h30, 14h, 9 e a hora em fração que o Excel grava. */
    public static function hora(string $v): ?string
    {
        if (preg_match('/^\d*\.\d+(E-\d+)?$/i', $v)) {
            $min = (int) round(fmod((float) $v, 1) * 1440) % 1440;
            return sprintf('%02d:%02d', intdiv($min, 60), $min % 60);
        }
        if (!preg_match('/^(\d{1,2})(?:\s*(?::|h|hs|hrs|horas?)\s*(\d{2})?(?::\d{2})?)?\s*(?:min|m)?$/i', trim($v), $x)) return null;
        [$h, $m] = [(int) $x[1], (int) ($x[2] ?? 0)];
        return $h < 24 && $m < 60 ? sprintf('%02d:%02d', $h, $m) : null;
    }

    /** Número comprido que o Excel grava como 1,19876E+10 volta a ter todos os algarismos. */
    public static function algarismos(string $v): string
    {
        if (preg_match('/^\d(\.\d+)?E\+?\d+$/i', $v)) $v = number_format((float) $v, 0, '', '');
        return preg_replace('/\D/', '', preg_replace('/\.0$/', '', $v));
    }

    /** Telefone no formato (11) 98765-4321. Com mais de um na célula, fica o primeiro. */
    public static function telefone(string $v): ?string
    {
        foreach (preg_split('/\s*(?:\/|;|,|\bou\b|\be\b|\n)\s*/u', $v) as $parte) {
            $n = ltrim(self::algarismos($parte), '0');
            if (strlen($n) > 11 && str_starts_with($n, '55')) $n = substr($n, 2);
            if (preg_match('/^(\d{2})?(\d{4,5})(\d{4})$/', $n, $x) && strlen($n) !== 0) return ($x[1] !== '' ? "($x[1]) " : '') . "$x[2]-$x[3]";
        }
        return null;
    }
}
