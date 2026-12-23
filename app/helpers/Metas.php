<?php

/**
 * Metas do Termo de Fomento. Cada projeto tem as suas; o sistema calcula o
 * alcançado das que consegue medir e deixa as "livres" para preenchimento.
 */
class Metas
{
    /** chave => [rótulo, unidade, aplica-se a cada núcleo?] */
    public const INDICADORES = [
        'nucleos'              => ['Núcleos em funcionamento',            'núcleos',      false],
        'beneficiarios_nucleo' => ['Beneficiários por núcleo',            'pessoas',      true],
        'beneficiarios_total'  => ['Beneficiários no projeto todo',       'pessoas',      false],
        'frequencia_minima'    => ['Frequência média mínima',             '%',            true],
        'aulas_mes'            => ['Aulas por mês em cada núcleo',        'aulas/mês',    true],
        'horas_semana'         => ['Horas de aula por semana em cada núcleo', 'h/semana', true],
        'livre'                => ['Outra meta (resultado informado no relatório)', '', false],
    ];

    /** Termo em vigor do projeto: o ativo mais recente. */
    public static function termoVigente(int $projetoId): ?array
    {
        $stmt = Database::getInstance()->prepare("
            SELECT * FROM termos_fomento WHERE projeto_id = ? AND status = 'ativo'
            ORDER BY data_inicio DESC, id DESC LIMIT 1
        ");
        $stmt->execute([$projetoId]);
        $termo = $stmt->fetch();
        return $termo ? self::comAditivos($termo) : null;
    }

    /** Aplica prorrogação e valor dos aditivos: fim_vigente e valor_vigente. */
    public static function comAditivos(array $termo): array
    {
        $stmt = Database::getInstance()->prepare("SELECT * FROM termo_aditivos WHERE termo_fomento_id = ? ORDER BY COALESCE(data_assinatura, criado_em), id");
        $stmt->execute([$termo['id']]);
        $termo['aditivos']      = $stmt->fetchAll();
        $termo['fim_vigente']   = $termo['data_fim'];
        $termo['valor_vigente'] = $termo['valor'];
        foreach ($termo['aditivos'] as $a) {
            if ($a['nova_data_fim'])         $termo['fim_vigente']   = $a['nova_data_fim'];
            if ($a['novo_valor'] !== null)   $termo['valor_vigente'] = $a['novo_valor'];
        }
        return $termo;
    }

    public static function doTermo(?int $termoId): array
    {
        if (!$termoId) return [];
        $stmt = Database::getInstance()->prepare("SELECT * FROM termo_metas WHERE termo_fomento_id = ? ORDER BY ordem, id");
        $stmt->execute([$termoId]);
        return $stmt->fetchAll();
    }

    /**
     * Compara metas com os dados de RelatorioDados::calcular().
     * Devolve por meta: previsto, alcancado (texto), atingida (true/false/null = sem dado).
     */
    public static function comparar(array $metas, array $dados, bool $consolidado): array
    {
        $linhas = [];
        foreach ($metas as $m) {
            [$rotulo, $unidade, $porNucleo] = self::INDICADORES[$m['indicador']] ?? ['', '', false];
            if (!$consolidado && !$porNucleo) continue; // meta do projeto não se mede em um núcleo só

            $alvo  = (float) $m['valor'];
            $linha = [
                'id' => (int) $m['id'], 'descricao' => $m['descricao'], 'indicador' => $m['indicador'],
                'previsto' => self::comUnidade($alvo, $m['indicador'] === 'livre' ? (string) $m['unidade'] : $unidade),
                'alcancado' => 'Sem registro', 'atingida' => null, 'valor' => null, 'alvo' => $alvo,
            ];

            if ($m['indicador'] === 'livre') {
                $linha['alcancado'] = '';
            } elseif ($m['indicador'] === 'nucleos') {
                $n = count(array_filter($dados['nucleos'], fn($x) => $x['realizadas'] > 0));
                $linha = ['alcancado' => "$n com aula realizada", 'atingida' => $n >= $alvo, 'valor' => $n] + $linha;
            } elseif ($m['indicador'] === 'beneficiarios_total') {
                $n = $dados['total']['inscritos'];
                $linha = ['alcancado' => "$n pessoas", 'atingida' => $n >= $alvo, 'valor' => $n] + $linha;
            } else {
                $valores = [];
                foreach ($dados['nucleos'] as $n) $valores[] = self::valorNucleo($m['indicador'], $n, $dados);
                if (!$consolidado) {
                    $v = $valores[0] ?? null;
                    if ($v !== null) $linha = ['alcancado' => self::comUnidade($v, $unidade), 'atingida' => $v >= $alvo, 'valor' => $v] + $linha;
                } elseif ($valores) {
                    $ok   = count(array_filter($valores, fn($v) => $v !== null && $v >= $alvo));
                    $sem  = count(array_filter($valores, fn($v) => $v === null));
                    $linha = [
                        'alcancado' => "$ok de " . count($valores) . ' núcleos atingiram' . ($sem ? " ($sem sem registro)" : ''),
                        'atingida'  => $ok === count($valores), 'valor' => $ok,
                    ] + $linha;
                }
            }
            $linhas[] = $linha;
        }
        return $linhas;
    }

    private static function valorNucleo(string $indicador, array $n, array $dados): ?float
    {
        return match ($indicador) {
            'beneficiarios_nucleo' => (float) $n['inscritos'],
            'frequencia_minima'    => $n['frequencia'] === null ? null : (float) $n['frequencia'],
            'aulas_mes'            => $n['aulas_registradas'] ? round($n['realizadas'] / $dados['meses'], 1) : null,
            'horas_semana'         => $n['aulas_registradas'] ? round($n['horas'] / $dados['semanas'], 1) : null,
            default                => null,
        };
    }

    public static function comUnidade(float $v, string $unidade): string
    {
        return self::fmt($v) . ($unidade === '%' ? '%' : rtrim(' ' . $unidade));
    }

    public static function fmt(float $v): string
    {
        return rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',');
    }

    /** Aceita "1.234,56", "1234,56" e "1234.56". null = inválido. */
    public static function decimal(string $s): ?float
    {
        $s = preg_replace('/[^\d,.-]/', '', $s);
        if (str_contains($s, ',')) $s = str_replace(['.', ','], ['', '.'], $s);
        elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) $s = str_replace('.', '', $s);
        return is_numeric($s) && $s >= 0 ? (float) $s : null;
    }

    /** Data válida no formato do input date, ou null. */
    public static function data(?string $s): ?string
    {
        $d = DateTime::createFromFormat('!Y-m-d', (string) $s);
        return $d && $d->format('Y-m-d') === $s ? $s : null;
    }
}
