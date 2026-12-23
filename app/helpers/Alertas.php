<?php

require_once __DIR__ . '/Texto.php';

require_once ROOT_PATH . '/app/helpers/Metas.php';
require_once ROOT_PATH . '/app/helpers/RelatorioDados.php';
require_once ROOT_PATH . '/app/helpers/Relatorio.php';

/** Prazos que exigem ação da coordenação, no que a pessoa pode ver. Usado nos painéis e no cron. */
class Alertas
{
    /** @return array<array{texto: string, url: string, dias: int}> dias negativos = vencido */
    public static function lista(int $uid): array
    {
        $db       = Database::getInstance();
        $hoje     = strtotime(date('Y-m-d'));
        $dias     = fn(string $d) => (int) round((strtotime($d) - $hoje) / 86400);
        $inteiros = Escopo::projetosInteiros($uid);
        $lista    = [];
        [$w, $p]  = Escopo::whereIn($inteiros, 't.projeto_id');

        if (Permissao::has($uid, 'termos_fomento.visualizar') || Permissao::has($uid, 'prestacao_contas.visualizar')) {
            $stmt = $db->prepare("
                SELECT z.titulo, z.data_limite, t.id, t.numero, pr.nome AS projeto FROM prazos z
                JOIN termos_fomento t ON t.id = z.termo_fomento_id JOIN projetos pr ON pr.id = t.projeto_id
                WHERE $w AND z.concluido_em IS NULL AND z.data_limite <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
            ");
            $stmt->execute($p);
            foreach ($stmt->fetchAll() as $z) {
                $lista[] = ['texto' => "{$z['titulo']} ({$z['projeto']})", 'url' => '/admin/termos/' . $z['id'], 'dias' => $dias($z['data_limite'])];
            }

            $stmt = $db->prepare("SELECT t.*, pr.nome AS projeto FROM termos_fomento t JOIN projetos pr ON pr.id = t.projeto_id WHERE $w AND t.status = 'ativo'");
            $stmt->execute($p);
            foreach ($stmt->fetchAll() as $t) {
                $t = Metas::comAditivos($t);
                if ($t['fim_vigente'] && $dias($t['fim_vigente']) <= 60) {
                    $lista[] = ['texto' => 'Fim da vigência do termo ' . ($t['numero'] ?: '#' . $t['id']) . " ({$t['projeto']})", 'url' => '/admin/termos/' . $t['id'], 'dias' => $dias($t['fim_vigente'])];
                }
            }
        }

        if (array_filter(['relatorios.preencher', 'relatorios.aprovar', 'relatorios.visualizar', 'prestacao_contas.visualizar'], fn($k) => Permissao::has($uid, $k))) {
            $nucleos = Escopo::nucleosPermitidos($uid);
            foreach (Relatorio::modelos(Escopo::projetosPermitidos($uid)) as $m) {
                if ($m['tipo'] !== 'nucleo' && !in_array((int) $m['projeto_id'], $inteiros, true)) continue;
                $stmt = $db->prepare("SELECT chave, status FROM relatorios WHERE modelo_id = ?");
                $stmt->execute([$m['id']]);
                $feitos = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
                foreach (Relatorio::periodos($m) as $per) {
                    if ($per['fim'] >= date('Y-m-d')) continue;
                    $alvos = $m['tipo'] === 'nucleo'
                        ? array_intersect(Relatorio::nucleosDoProjeto((int) $m['projeto_id'], $per['inicio'], $per['fim']), $nucleos) : [0];
                    $falta = 0;
                    foreach ($alvos as $n) {
                        if (!in_array($feitos["{$m['id']}-$n-{$per['inicio']}"] ?? '', ['enviado', 'aprovado'], true)) $falta++;
                    }
                    if ($falta) {
                        $lista[] = [
                            'texto' => "{$m['nome']}, {$per['rotulo']} ({$m['projeto_nome']})" . ($m['tipo'] === 'nucleo' ? ": " . ($falta === 1 ? 'falta 1' : "faltam $falta") . ' de ' . Texto::qtd(count($alvos), 'núcleo', 'núcleos') : ''),
                            'url' => "/relatorios?modelo={$m['id']}&periodo={$per['inicio']}", 'dias' => $dias($per['limite']),
                        ];
                    }
                }
            }
        }

        if (Permissao::has($uid, 'documentos.visualizar')) {
            [$fp, $pp] = Escopo::filtroPessoas($uid);
            // Só o documento mais recente de cada tipo conta: o antigo já foi renovado.
            $stmt = $db->prepare("
                SELECT u.nome, d.tipo, MAX(d.validade) AS validade FROM equipe_documentos d JOIN usuarios u ON u.id = d.usuario_id
                WHERE u.status = 'ativo' AND d.validade IS NOT NULL AND $fp
                GROUP BY u.id, u.nome, d.tipo HAVING validade <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
            ");
            $stmt->execute($pp);
            require_once ROOT_PATH . '/app/helpers/Prestacao.php';
            foreach ($stmt->fetchAll() as $d) {
                $lista[] = ['texto' => (Prestacao::DOCUMENTOS[$d['tipo']][0] ?? $d['tipo']) . " de {$d['nome']}", 'url' => '/admin/documentos', 'dias' => $dias($d['validade'])];
            }
        }
        usort($lista, fn($a, $b) => $a['dias'] <=> $b['dias']);
        return $lista;
    }

    public static function quando(int $dias): string
    {
        $n = abs($dias) . (abs($dias) === 1 ? ' dia' : ' dias');
        return $dias < 0 ? "vencido há $n" : ($dias === 0 ? 'vence hoje' : ($dias === 1 ? "falta $n" : "faltam $n"));
    }
}
