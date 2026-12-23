<?php

/** Listas fixas dos documentos e pagamentos. */
class Prestacao
{
    /** tipo => [rótulo, meses de validade (0 = não vence)] */
    public const DOCUMENTOS = [
        'contrato'     => ['Contrato', 0],
        'identidade'   => ['RG e CPF', 0],
        'registro'     => ['Registro profissional', 0],
        'diploma'      => ['Diploma ou certificado', 0],
        'curriculo'    => ['Currículo', 0],
        'residencia'   => ['Comprovante de residência', 0],
        'antecedentes' => ['Certidão de antecedentes criminais', 6],
        'cnd'          => ['Certidão negativa', 6],
        'outro'        => ['Outro', 0],
    ];

    public const CATEGORIAS = [
        'equipe' => 'Pagamento de equipe', 'material' => 'Material esportivo', 'uniforme' => 'Uniformes', 'divulgacao' => 'Divulgação',
        'transporte' => 'Transporte', 'alimentacao' => 'Alimentação', 'evento' => 'Evento', 'servico' => 'Outros serviços', 'imposto' => 'Impostos e encargos', 'outro' => 'Outros',
    ];

    public const COMPROVANTES = ['rpa' => 'RPA', 'nf' => 'Nota fiscal', 'recibo' => 'Recibo', 'guia' => 'Guia de recolhimento', 'outro' => 'Outro'];

    /** CSV para Excel em português: BOM, ponto e vírgula e proteção contra fórmula. */
    public static function csv(array $linhas): string
    {
        $f = fopen('php://temp', 'r+');
        fwrite($f, "\xEF\xBB\xBF");
        foreach ($linhas as $l) {
            fputcsv($f, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, $l), ';', '"', '');
        }
        rewind($f);
        return (string) stream_get_contents($f);
    }
}
