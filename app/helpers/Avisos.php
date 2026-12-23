<?php

/** Avisos da coordenação e feriados próximos, do jeito que aparecem na tela inicial. */
class Avisos
{
    /** Avisos no ar que a pessoa ainda não marcou como lidos. */
    public static function doUsuario(int $uid): array
    {
        if (Escopo::isSuperAdmin($uid)) return [];
        [$w, $p] = self::alcance($uid, 'x');
        $stmt = Database::getInstance()->prepare("
            SELECT x.*, u.nome AS autor FROM avisos x LEFT JOIN usuarios u ON u.id = x.criado_por
            WHERE x.ate >= CURDATE() AND $w AND (x.criado_por IS NULL OR x.criado_por <> ?)" . (Auth::perfil() === 'aluno' ? ' AND x.para_alunos = 1' : '') . "
              AND NOT EXISTS (SELECT 1 FROM aviso_leituras l WHERE l.aviso_id = x.id AND l.usuario_id = ?)
            ORDER BY x.id DESC LIMIT 10");
        $stmt->execute([...$p, $uid, $uid]);
        return $stmt->fetchAll();
    }

    /** Feriados dos próximos 7 dias nos núcleos da pessoa. */
    public static function feriados(int $uid): array
    {
        [$w, $p] = self::alcance($uid, 'x');
        $stmt = Database::getInstance()->prepare("
            SELECT x.data, x.nome, MAX(n.nome) AS nucleo FROM feriados x LEFT JOIN nucleos n ON n.id = x.nucleo_id
            WHERE x.data BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) AND $w GROUP BY x.data, x.nome ORDER BY x.data");
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    /** Filtro SQL: o registro vale para algum núcleo da pessoa. */
    private static function alcance(int $uid, string $t): array
    {
        if (Auth::perfil() === 'aluno') {
            $stmt = Database::getInstance()->prepare("SELECT nucleo_id FROM alunos WHERE usuario_id = ? AND status <> 'inativo'");
            $stmt->execute([$uid]);
            $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        } else {
            $ids = Operacional::pode() ? array_column(Operacional::nucleos(), 'id') : Escopo::nucleosPermitidos($uid);
        }
        if (!$ids) return ['1 = 0', []];
        [$n, $p] = Escopo::whereIn(array_map('intval', $ids), "$t.nucleo_id");
        [$n2]    = Escopo::whereIn($ids, 'id');
        return ["($n OR ($t.nucleo_id IS NULL AND ($t.projeto_id IS NULL OR $t.projeto_id IN (SELECT projeto_id FROM nucleos WHERE $n2))))", [...$p, ...$p]];
    }

    /** Feriados nacionais dos próximos 12 meses: [data => nome]. */
    public static function nacionais(): array
    {
        $lista = [];
        foreach ([(int) date('Y'), (int) date('Y') + 1] as $ano) {
            // Domingo de Páscoa (algoritmo de Meeus)
            $a = $ano % 19; $b = intdiv($ano, 100); $c = $ano % 100;
            $h = (19 * $a + $b - intdiv($b, 4) - intdiv($b - intdiv($b + 8, 25) + 1, 3) + 15) % 30;
            $l = (32 + 2 * ($b % 4) + 2 * intdiv($c, 4) - $h - $c % 4) % 7;
            $m = intdiv($a + 11 * $h + 22 * $l, 451);
            $x = $h + $l - 7 * $m + 114;
            $pascoa = new DateTimeImmutable(sprintf('%d-%02d-%02d', $ano, intdiv($x, 31), $x % 31 + 1));
            foreach ([
                "$ano-01-01" => 'Ano Novo', $pascoa->modify('-48 days')->format('Y-m-d') => 'Carnaval (segunda)', $pascoa->modify('-47 days')->format('Y-m-d') => 'Carnaval (terça)',
                $pascoa->modify('-2 days')->format('Y-m-d') => 'Sexta-feira Santa', "$ano-04-21" => 'Tiradentes', "$ano-05-01" => 'Dia do Trabalho',
                $pascoa->modify('+60 days')->format('Y-m-d') => 'Corpus Christi', "$ano-09-07" => 'Independência', "$ano-10-12" => 'Nossa Senhora Aparecida',
                "$ano-11-02" => 'Finados', "$ano-11-15" => 'Proclamação da República', "$ano-11-20" => 'Consciência Negra', "$ano-12-25" => 'Natal',
            ] as $data => $nome) {
                if ($data >= date('Y-m-d') && $data <= date('Y-m-d', strtotime('+1 year'))) $lista[$data] = isset($lista[$data]) ? $lista[$data] . ' e ' . $nome : $nome;
            }
        }
        ksort($lista);
        return $lista;
    }
}
