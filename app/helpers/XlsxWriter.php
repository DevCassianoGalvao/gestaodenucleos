<?php

/**
 * Minimal XLSX writer — no external libraries needed.
 * Uses PHP's ZipArchive to build a valid .xlsx file.
 * Falls back to CSV if ZipArchive is unavailable.
 */
class XlsxWriter
{
    private array $headers = [];
    private array $rows    = [];
    private string $sheetName = 'Dados';
    private array $extras = [];

    /**
     * Mais uma aba, na ordem em que é chamada (as do uso simples vêm antes).
     * $larguras em caracteres, por coluna. $listas: índice da coluna => opções
     * que aparecem na setinha da célula; a pessoa ainda pode digitar outra coisa.
     */
    public function addSheet(string $nome, array $headers, array $rows = [], array $larguras = [], array $listas = []): self
    {
        $this->extras[] = ['nome' => $nome, 'headers' => array_values($headers), 'rows' => array_map('array_values', $rows), 'larguras' => $larguras, 'listas' => array_filter($listas)];
        return $this;
    }

    /** Todas as abas do arquivo; as opções das listas vão para uma aba oculta no fim. */
    private function abas(): array
    {
        $abas = $this->headers || $this->rows || !$this->extras
            ? [['nome' => $this->sheetName, 'headers' => $this->headers, 'rows' => $this->rows, 'larguras' => [], 'listas' => []]] : [];
        $colunas = [];
        foreach ($this->extras as $aba) {
            foreach ($aba['listas'] as $col => $opcoes) {
                $aba['listas'][$col] = [count($colunas), count($opcoes)];
                $colunas[] = array_values($opcoes);
            }
            $abas[] = $aba;
        }
        if ($colunas) {
            $rows = [];
            for ($i = 0; $i < max(array_map('count', $colunas)); $i++) $rows[] = array_map(fn($c) => $c[$i] ?? '', $colunas);
            $abas[] = ['nome' => 'Listas', 'headers' => [], 'rows' => $rows, 'larguras' => [], 'listas' => [], 'oculta' => true];
        }
        return $abas;
    }

    public function setSheetName(string $name): self
    {
        $this->sheetName = $name;
        return $this;
    }

    public function setHeaders(array $headers): self
    {
        $this->headers = array_values($headers);
        return $this;
    }

    public function addRow(array $row): self
    {
        $this->rows[] = array_values($row);
        return $this;
    }

    public function addRows(array $rows): self
    {
        foreach ($rows as $row) {
            $this->addRow($row);
        }
        return $this;
    }

    /** O arquivo pronto, para gravar em disco ou anexar. */
    public function conteudo(): string
    {
        return $this->buildXlsx();
    }

    public function download(string $filename): never
    {
        if (!class_exists('ZipArchive')) {
            $this->downloadCsv(str_replace('.xlsx', '.csv', $filename));
        }

        $data = $this->buildXlsx();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . rawurlencode($filename) . '"');
        header('Content-Length: ' . strlen($data));
        header('Cache-Control: max-age=0');
        header('Pragma: public');

        echo $data;
        exit;
    }

    // ── XLSX builder ─────────────────────────────────────────────────────────

    private function buildXlsx(): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'gn_xlsx_');
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::OVERWRITE);

        $abas = $this->abas();
        $zip->addFromString('[Content_Types].xml', $this->contentTypes(count($abas)));
        $zip->addFromString('_rels/.rels',          $this->rootRels());
        $zip->addFromString('xl/workbook.xml',       $this->workbook($abas));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRels(count($abas)));
        $zip->addFromString('xl/styles.xml',         $this->styles());
        foreach ($abas as $i => $aba) $zip->addFromString('xl/worksheets/sheet' . ($i + 1) . '.xml', $this->sheet($aba));

        $zip->close();

        $content = file_get_contents($tmp);
        unlink($tmp);

        return $content;
    }

    private function contentTypes(int $n): string
    {
        $abas = '';
        for ($i = 1; $i <= $n; $i++) $abas .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml"  ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml"              ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  ' . $abas . '
  <Override PartName="/xl/styles.xml"                ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>';
    }

    private function rootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>';
    }

    private function workbook(array $abas): string
    {
        $xml = '';
        foreach ($abas as $i => $aba) {
            $xml .= '<sheet name="' . htmlspecialchars($aba['nome'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '" sheetId="' . ($i + 1) . '"' . (!empty($aba['oculta']) ? ' state="hidden"' : '') . ' r:id="rId' . ($i + 1) . '"/>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"
          xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>' . $xml . '</sheets>
</workbook>';
    }

    private function workbookRels(int $n): string
    {
        $xml = '';
        for ($i = 1; $i <= $n; $i++) $xml .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $xml . '
  <Relationship Id="rId' . ($n + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>';
    }

    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="2">
    <font><sz val="11"/><name val="Calibri"/><family val="2"/></font>
    <font><sz val="11"/><b/><name val="Calibri"/><family val="2"/><color rgb="FFFFFFFF"/></font>
  </fonts>
  <fills count="3">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF1A3A6B"/><bgColor indexed="64"/></patternFill></fill>
  </fills>
  <borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>
  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
  <cellXfs count="3">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>
  </cellXfs>
</styleSheet>';
    }

    private function sheet(array $aba): string
    {
        ['headers' => $headers, 'rows' => $rows, 'larguras' => $larguras, 'listas' => $listas] = $aba;
        $xml   = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $xml  .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        // Colunas do tipo texto: o Excel não troca telefone, CEP e data por conta própria.
        if ($larguras) {
            $xml .= '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>';
            foreach ($larguras as $i => $l) $xml .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $l . '" style="2" customWidth="1"/>';
            $xml .= '</cols>';
        }
        $estilo = $larguras ? ' s="2"' : '';
        $xml  .= '<sheetData>';

        $rowNum = 1;

        if (!empty($headers)) {
            $xml .= '<row r="' . $rowNum . '" ht="18" customHeight="1">';
            foreach ($headers as $col => $val) {
                $xml .= '<c r="' . $this->col($col) . $rowNum . '" t="inlineStr" s="1">';
                $xml .= '<is><t>' . $this->x($val) . '</t></is></c>';
            }
            $xml .= '</row>';
            $rowNum++;
        }

        foreach ($rows as $row) {
            $xml .= '<row r="' . $rowNum . '">';
            foreach ($row as $col => $val) {
                $xml .= '<c r="' . $this->col($col) . $rowNum . '" t="inlineStr"' . $estilo . '>';
                $xml .= '<is><t>' . $this->x((string) ($val ?? '')) . '</t></is></c>';
            }
            $xml .= '</row>';
            $rowNum++;
        }

        $xml .= '</sheetData>';
        if ($listas) {
            $xml .= '<dataValidations count="' . count($listas) . '">';
            foreach ($listas as $col => [$c, $n]) {
                $l = $this->col($c);
                $xml .= '<dataValidation type="list" allowBlank="1" showErrorMessage="0" sqref="' . $this->col($col) . '2:' . $this->col($col) . '5000"><formula1>Listas!$' . $l . '$1:$' . $l . '$' . $n . '</formula1></dataValidation>';
            }
            $xml .= '</dataValidations>';
        }
        $xml .= '</worksheet>';
        return $xml;
    }

    private function col(int $n): string
    {
        $n++;
        $s = '';
        while ($n > 0) {
            $n--;
            $s  = chr(65 + ($n % 26)) . $s;
            $n  = intdiv($n, 26);
        }
        return $s;
    }

    private function x(string $val): string
    {
        return htmlspecialchars($val, ENT_XML1, 'UTF-8');
    }

    // ── CSV fallback ─────────────────────────────────────────────────────────

    private function downloadCsv(string $filename): never
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . rawurlencode($filename) . '"');
        header('Cache-Control: max-age=0');

        $out = fopen('php://output', 'w');
        fputs($out, "\xEF\xBB\xBF"); // BOM for Excel UTF-8
        ['headers' => $headers, 'rows' => $rows] = $this->abas()[0];
        if ($headers) {
            fputcsv($out, $headers, ';');
        }
        foreach ($rows as $row) {
            fputcsv($out, $row, ';');
        }
        fclose($out);
        exit;
    }
}
