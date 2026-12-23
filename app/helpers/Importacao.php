<?php

require_once __DIR__ . '/ImportacaoModelo.php';
require_once __DIR__ . '/Aluno.php';
require_once __DIR__ . '/Cronograma.php';
require_once ROOT_PATH . '/app/controllers/AdminProfessoresController.php';

/** Problema em uma linha da planilha, já em palavras de quem usa. */
class LinhaComProblema extends RuntimeException {}

/**
 * Grava no sistema as linhas de uma planilha. A conferência usa este mesmo
 * código dentro de uma transação que é desfeita no fim: o que a pessoa vê antes
 * de confirmar é o que vai acontecer. Nada que já existe é alterado ou apagado.
 */
class Importacao
{
    /** @var array<int, array> id => linha, só do que a pessoa pode usar */
    private array $institutos = [], $projetos = [], $nucleos = [];
    private array $pessoas = [], $alunos = [], $vagas = [];
    private array $criados = [], $senhas = [], $avisos = [];
    /** Institutos, projetos e núcleos que aparecem nesta planilha, novos ou não. */
    private array $citados = [];
    private bool $super;

    /** $padrao: projeto ou núcleo escolhido na tela, para linhas sem essa coluna. */
    public function __construct(private PDO $db, private int $uid, private array $padrao, private bool $gravar)
    {
        $this->super = Escopo::isSuperAdmin($uid);
        $this->institutos = $this->carregar('institutos', Escopo::institutosInteiros($uid));
        $this->projetos   = $this->carregar('projetos', Escopo::projetosInteiros($uid));
        $this->nucleos    = $this->carregar('nucleos', Operacional::pode() ? array_map('intval', array_column(Operacional::nucleos(), 'id')) : Escopo::nucleosPermitidos($uid));
    }

    private function carregar(string $tabela, array $ids): array
    {
        $r = [];
        foreach (array_chunk($ids, 500) as $parte) {
            [$w, $p] = Escopo::whereIn($parte, 'id');
            $stmt = $this->db->prepare("SELECT * FROM $tabela WHERE $w");
            $stmt->execute($p);
            foreach ($stmt->fetchAll() as $l) $r[(int) $l['id']] = $l;
        }
        return $r;
    }

    /** Nomes que a pessoa pode usar em cada coluna, para as listas do modelo. */
    public function nomes(): array
    {
        $ativos = fn(array $l) => array_values(array_unique(array_column(array_filter($l, fn($x) => $x['status'] === 'ativo'), 'nome')));
        [$w, $p] = Escopo::whereIn(array_keys($this->nucleos), 'np.nucleo_id');
        $stmt = $this->db->prepare("SELECT DISTINCT u.nome FROM usuarios u JOIN nucleo_professores np ON np.usuario_id = u.id WHERE u.perfil = 'professor' AND $w ORDER BY u.nome");
        $stmt->execute($p);
        return ['instituto' => $ativos($this->institutos), 'projeto' => $ativos($this->projetos), 'nucleo' => $ativos($this->nucleos), 'professor' => $stmt->fetchAll(PDO::FETCH_COLUMN)];
    }

    public function projetos(): array { return array_filter($this->projetos, fn($p) => $p['status'] === 'ativo'); }
    public function nucleos(): array  { return $this->nucleos; }

    /**
     * @param array<string, array<int, array<string, string>>> $abas
     * @return array{abas: array, avisos: string[], criados: array, senhas: array}
     */
    public function executar(array $abas): array
    {
        $r = [];
        foreach ($abas as $aba => $linhas) {
            $r[$aba] = ['novos' => 0, 'existe' => 0, 'erros' => 0, 'linhas' => []];
            $pode = ImportacaoModelo::pode($aba);
            foreach ($linhas as $n => $l) {
                $this->avisos = [];
                try {
                    if (!$pode) throw new LinhaComProblema('Seu acesso não permite cadastrar ' . mb_strtolower(ImportacaoModelo::TIPOS[$aba][0]) . '.');
                    [$situacao, $texto] = $this->{"linha_$aba"}($l);
                } catch (LinhaComProblema $e) {
                    [$situacao, $texto] = ['erro', $l['nome'] ?? $l['titulo'] ?? $l['data'] ?? $l['nucleo'] ?? ''];
                    $this->avisos = [$e->getMessage()];
                }
                $r[$aba][['novo' => 'novos', 'existe' => 'existe', 'erro' => 'erros'][$situacao]]++;
                $r[$aba]['linhas'][] = [$n, $situacao, $texto, $this->avisos];
            }
        }
        return ['abas' => $r, 'criados' => $this->criados, 'senhas' => $this->senhas];
    }

    // ── Uma função por aba. Devolvem [novo|existe, texto da linha] ─────────────

    private function linha_institutos(array $l): array
    {
        $nome = $this->texto($l, 'nome', 150, true);
        if ($ja = $this->achar($this->institutos, $nome)) return $this->jaExiste('institutos', $ja, $nome);
        $id = $this->inserir('institutos', [
            'nome' => $nome, 'nome_fantasia' => $this->texto($l, 'fantasia', 150), 'descricao' => $this->texto($l, 'descricao', 5000),
            'identificacao' => $this->texto($l, 'cnpj', 20), 'responsavel_nome' => $this->texto($l, 'responsavel', 150),
            'contato_email' => $this->email($l, 'email', false), 'contato_telefone' => $this->fone($l, 'telefone'), 'status' => 'ativo',
        ]);
        $this->institutos[$id] = ['id' => $id, 'nome' => $nome, 'status' => 'ativo'];
        return ['novo', $nome];
    }

    private function linha_projetos(array $l): array
    {
        $nome = $this->texto($l, 'nome', 150, true);
        $inst = $this->instituto($l);
        if ($ja = $this->achar(array_filter($this->projetos, fn($p) => (int) $p['instituto_id'] === $inst), $nome)) return $this->jaExiste('projetos', $ja, $nome);
        $prazo = $this->inteiro($l, 'prazo', 0, 30) ?? 1;
        $status = $this->situacao($l);
        $id = $this->inserir('projetos', ['instituto_id' => $inst, 'nome' => $nome, 'descricao' => $this->texto($l, 'descricao', 5000), 'prazo_chamada_dias' => $prazo, 'status' => $status]);
        $this->projetos[$id] = ['id' => $id, 'nome' => $nome, 'instituto_id' => $inst, 'status' => $status];
        return ['novo', "$nome, em {$this->institutos[$inst]['nome']}"];
    }

    private function linha_nucleos(array $l): array
    {
        $nome = $this->texto($l, 'nome', 150, true);
        $proj = $this->projeto($l);
        if ($ja = $this->achar(array_filter($this->nucleos, fn($n) => (int) $n['projeto_id'] === $proj), $nome)) return $this->jaExiste('nucleos', $ja, $nome);
        $cidade = $this->texto($l, 'municipio', 100, true);
        $uf = strtoupper($this->texto($l, 'uf', 40, true));
        if (!isset(ImportacaoModelo::UFS[$uf])) {
            $uf = array_search(Planilha::chave($uf), array_map([Planilha::class, 'chave'], ImportacaoModelo::UFS), true);
            if (!$uf) throw new LinhaComProblema("Estado \"{$l['uf']}\" não existe. Use a sigla, como RJ.");
        }
        $vagas  = $this->inteiro($l, 'vagas', 1, 5000);
        $status = $this->situacao($l);
        $id = $this->inserir('nucleos', ['projeto_id' => $proj, 'nome' => $nome, 'municipio' => $cidade, 'estado' => $uf, 'vagas' => $vagas, 'status' => $status]);
        $this->nucleos[$id] = ['id' => $id, 'nome' => $nome, 'projeto_id' => $proj, 'status' => $status];
        return ['novo', "$nome, $cidade ($uf), em {$this->projetos[$proj]['nome']}"];
    }

    private function linha_equipe(array $l): array
    {
        $nome  = $this->texto($l, 'nome', 150, true);
        $email = $this->email($l, 'email', true);
        $cargos = ['professora' => 'professor', 'coordenadora' => 'coordenador', 'monitora' => 'monitor', 'colaboradora' => 'colaborador'];
        $k = strtr(Planilha::chave($l['cargo'] ?? 'Professor') ?: 'professor', $cargos);
        $k = ['prof' => 'professor', 'instrutor' => 'professor', 'estagiario' => 'monitor', 'coordenador' => 'coordenadordenucleo', 'coordenadornucleo' => 'coordenadordenucleo', 'coordenadorprojeto' => 'coordenadordeprojeto', 'coordenacaogeral' => 'coordenadorgeral'][$k] ?? $k;
        $cargo = null;
        foreach (AdminProfessoresController::CARGOS as $c => $rotulo) if (Planilha::chave($rotulo) === $k) $cargo = $c;
        if (!$cargo) throw new LinhaComProblema("Cargo \"{$l['cargo']}\" não existe. Use: " . implode(', ', AdminProfessoresController::CARGOS) . '.');
        if (!in_array($cargo, AdminProfessoresController::cargosPermitidos(), true)) throw new LinhaComProblema('Seu acesso não permite cadastrar o cargo ' . AdminProfessoresController::CARGOS[$cargo] . '.');

        // Onde a pessoa atua, conforme o cargo.
        if (in_array($cargo, ['presidente', 'coordenador_geral'], true)) {
            $escopo = [['tipo' => 'instituto', 'referencia_id' => $this->instituto($l)]];
        } elseif ($cargo === 'coordenador_projeto' || ($cargo === 'colaborador' && empty($l['nucleo']) && !empty($l['projeto']))) {
            $escopo = [['tipo' => 'projeto', 'referencia_id' => $this->projeto($l)]];
        } else {
            $escopo = array_map(fn($id) => ['tipo' => 'nucleo', 'referencia_id' => $id], $this->variosNucleos($l));
        }
        $onde = implode(', ', array_map(fn($e) => $this->{$e['tipo'] . 's'}[$e['referencia_id']]['nome'], $escopo));
        $nucleos = array_column(array_filter($escopo, fn($e) => $e['tipo'] === 'nucleo'), 'referencia_id');

        $stmt = $this->db->prepare('SELECT id, nome, perfil FROM usuarios WHERE email = ?');
        $stmt->execute([$email]);
        if ($ja = $stmt->fetch()) {
            // Quem já tem cadastro só ganha os núcleos que faltam, se for professor.
            if ($cargo !== 'professor' || $ja['perfil'] !== 'professor') return ['existe', "$nome ($email)"];
            if (!$this->super && !Escopo::podeVerPessoa($this->uid, (int) $ja['id'])) throw new LinhaComProblema("O e-mail $email já é usado por outra pessoa. Se for a mesma, peça à administração geral para incluir o núcleo.");
            $tem = $this->db->prepare('SELECT nucleo_id FROM nucleo_professores WHERE usuario_id = ?');
            $tem->execute([$ja['id']]);
            $faltam = array_diff($nucleos, array_map('intval', $tem->fetchAll(PDO::FETCH_COLUMN)));
            if (!$faltam) return ['existe', "$nome ($email)"];
            foreach ($faltam as $nid) $this->vincular($nid, (int) $ja['id']);
            $this->avisos[] = 'Já tem cadastro. Entra só no núcleo que faltava, com a senha que já usa.';
            return ['novo', "{$ja['nome']}, em " . implode(', ', array_map(fn($i) => $this->nucleos[$i]['nome'], $faltam))];
        }

        $status = $this->situacao($l);
        $senha  = self::senha();
        $id = $this->inserir('usuarios', [
            'nome' => $nome, 'email' => $email, 'telefone' => $this->fone($l, 'telefone'), 'cargo' => $cargo, 'perfil' => $cargo === 'professor' ? 'professor' : 'gestor', 'status' => $status,
            'senha_hash' => $this->gravar ? password_hash($senha, PASSWORD_BCRYPT, ['cost' => 10]) : 'conferencia', 'trocar_senha' => 1,
        ]);
        // Cargo de gestão entra podendo consultar; o que pode alterar é marcado em Equipe.
        if (!in_array($cargo, ['professor', 'monitor'], true)) {
            Permissao::salvar($this->db, $id, ['dashboard.visualizar', 'institutos.visualizar', 'projetos.visualizar', 'nucleos.visualizar', 'equipe.visualizar', 'cronograma.visualizar', 'aulas.visualizar', 'alunos.visualizar', 'chamadas.visualizar', 'atividades.visualizar', 'evidencias.visualizar', 'relatorios.visualizar'], $this->uid, $this->super);
            $this->avisos[] = 'Entra podendo consultar. Para poder cadastrar e alterar, marque as permissões em Equipe.';
        }
        Escopo::salvar($this->db, $id, $escopo, $this->uid, $this->super);
        if ($cargo === 'professor') foreach ($nucleos as $nid) $this->vincular($nid, $id);
        if ($status === 'ativo') $this->senhas[] = ['nome' => $nome, 'email' => $email, 'senha' => $senha, 'telefone' => $l['telefone'] ?? ''];
        return ['novo', "$nome, " . AdminProfessoresController::CARGOS[$cargo] . ", em $onde"];
    }

    private function linha_alunos(array $l): array
    {
        $nome = $this->texto($l, 'nome', 150, true);
        $nid  = $this->nucleo($l);
        $nasc = $this->data($l, 'nascimento', 'Data de nascimento');
        if ($nasc && ($nasc > date('Y-m-d') || $nasc < '1900-01-01')) { $this->avisos[] = 'A data de nascimento "' . $l['nascimento'] . '" não faz sentido e ficou em branco.'; $nasc = null; }
        $lista = $this->alunosDo($nid);
        foreach ($lista[Planilha::chave($nome)] ?? [] as $a) {
            if (!$nasc || !$a['nasc'] || $a['nasc'] === $nasc) return ['existe', "$nome, em {$this->nucleos[$nid]['nome']}"];
        }

        $status = ['' => 'ativo', 'ativo' => 'ativo', 'ativa' => 'ativo', 'matriculado' => 'ativo', 'matriculada' => 'ativo', 'inativo' => 'inativo', 'inativa' => 'inativo', 'saiu' => 'inativo', 'desistente' => 'inativo', 'evadido' => 'inativo', 'espera' => 'espera', 'listadeespera' => 'espera'][Planilha::chave($l['situacao'] ?? '')] ?? null;
        if (!$status) { $status = 'ativo'; $this->avisos[] = "Situação \"{$l['situacao']}\" não existe. Ficou Ativo."; }
        if ($status === 'ativo') {
            $this->vagas[$nid] ??= Aluno::vagas($this->db, $nid, true)['livres'] ?? PHP_INT_MAX;
            if ($this->vagas[$nid] <= 0) { $status = 'espera'; $this->avisos[] = 'O núcleo está com as vagas cheias. Entra na lista de espera.'; }
            else $this->vagas[$nid]--;
        }
        $desde = $this->data($l, 'matricula', 'Data de matrícula');
        if ($desde && $desde > date('Y-m-d')) $desde = null;
        $desde = $desde ? "$desde 12:00:00" : date('Y-m-d H:i:s');
        $cep = Planilha::algarismos($l['cep'] ?? '');
        $id = $this->inserir('alunos', [
            'nucleo_id' => $nid, 'nome' => $nome, 'email' => $this->email($l, 'email', false), 'telefone' => $this->fone($l, 'telefone'), 'whatsapp' => $this->fone($l, 'whatsapp'),
            'endereco_completo' => $this->texto($l, 'endereco', 255), 'cidade' => $this->texto($l, 'cidade', 100),
            'cep' => strlen($cep) >= 7 && strlen($cep) <= 8 ? substr_replace(str_pad($cep, 8, '0', STR_PAD_LEFT), '-', 5, 0) : null,
            'data_nascimento' => $nasc, 'status' => $status, 'espera_desde' => $status === 'espera' ? $desde : null, 'criado_em' => $desde,
        ]);
        $parentesco = $this->texto($l, 'parentesco', 40);
        foreach (Aluno::PARENTESCOS as $p) if ($parentesco && (Planilha::chave($p) === Planilha::chave($parentesco) || in_array(Planilha::chave($parentesco), array_map([Planilha::class, 'chave'], explode(' ou ', $p)), true))) $parentesco = $p;
        $imagem = Planilha::chave($l['imagem'] ?? '');
        $ficha = [
            'responsavel_nome' => $this->texto($l, 'responsavel', 150), 'responsavel_parentesco' => $parentesco, 'responsavel_telefone' => $this->fone($l, 'tel_responsavel'),
            'emergencia_nome' => $this->texto($l, 'emergencia', 150), 'emergencia_telefone' => $this->fone($l, 'tel_emergencia'), 'saude_obs' => $this->texto($l, 'saude', 2000),
            'autoriza_imagem' => ['sim' => 1, 's' => 1, '1' => 1, 'autoriza' => 1, 'nao' => 0, 'n' => 0, '0' => 0, 'naoautoriza' => 0][$imagem] ?? null,
        ];
        Aluno::salvarFicha($this->db, $id, $ficha, $this->uid);
        $this->alunos[$nid][Planilha::chave($nome)][] = ['id' => $id, 'nasc' => $nasc];
        if ($status !== 'inativo' && ($f = Aluno::falta($ficha + ['data_nascimento' => $nasc]))) $this->avisos[] = 'Ficha incompleta, falta: ' . implode(', ', $f) . '.';
        return ['novo', "$nome, em {$this->nucleos[$nid]['nome']}" . ($status === 'espera' ? ' (lista de espera)' : ($status === 'inativo' ? ' (inativo)' : ''))];
    }

    private function linha_horarios(array $l): array
    {
        $nid = $this->nucleo($l);
        if ($this->nucleos[$nid]['status'] !== 'ativo') throw new LinhaComProblema('Este núcleo está encerrado e não recebe horário novo.');
        $dias = [];
        foreach (preg_split('/\s*(?:;|,|\/|\be\b|\n)\s*/u', $this->texto($l, 'dia', 120, true)) as $d) {
            if ($d === '') continue;
            $faixa = array_map([self::class, 'diaSemana'], preg_split('/\s+(?:a|à|até|ate)\s+/iu', $d, 2)); // "segunda a sexta"
            if (in_array(null, $faixa, true)) throw new LinhaComProblema("Dia da semana \"$d\" não existe. Escreva como Segunda ou Quarta.");
            for ($i = $faixa[0]; ; $i = ($i + 1) % 7) { $dias[$i] = $i; if ($i === end($faixa)) break; }
        }
        [$ini, $fim] = $this->horas($l);
        $prof = $this->professor($l, $nid, true);
        $novos = 0;
        foreach ($dias as $dia) {
            $q = $this->db->prepare("SELECT 1 FROM grade_horarios WHERE nucleo_id = ? AND professor_id = ? AND dia_semana = ? AND horario_inicio = ? AND status = 'ativo' LIMIT 1");
            $q->execute([$nid, $prof['id'], $dia, "$ini:00"]);
            if ($q->fetch()) continue;
            $id = $this->inserir('grade_horarios', ['nucleo_id' => $nid, 'professor_id' => $prof['id'], 'dia_semana' => $dia, 'horario_inicio' => "$ini:00", 'horario_fim' => "$fim:00", 'status' => 'ativo']);
            if ($this->gravar) Cronograma::gerarOcorrenciasIntervalo($this->db, date('Y-m-d'), date('Y-m-d', strtotime('+' . self::JANELA_DIAS . ' days')), $id);
            $novos++;
        }
        $texto = implode(' e ', array_map(fn($d) => Cronograma::DIAS[$d], $dias)) . ", $ini às $fim, {$prof['nome']}, em {$this->nucleos[$nid]['nome']}";
        return [$novos ? 'novo' : 'existe', $texto];
    }
    private const JANELA_DIAS = 30;

    /** 0 = domingo. Entende Segunda, seg, segunda-feira e 2ª. */
    private static function diaSemana(string $d): ?int
    {
        $k = preg_replace('/^(\d)a?(feira)?$/', '$1', Planilha::chave($d));
        return ['dom' => 0, 'seg' => 1, 'ter' => 2, 'qua' => 3, 'qui' => 4, 'sex' => 5, 'sab' => 6, '2' => 1, '3' => 2, '4' => 3, '5' => 4, '6' => 5][ctype_digit($k) ? $k : substr($k, 0, 3)] ?? null;
    }

    private function linha_aulas(array $l): array
    {
        $nid  = $this->nucleo($l);
        $data = $this->data($l, 'data', 'Data', true);
        if ($data >= date('Y-m-d')) throw new LinhaComProblema('A data precisa ser anterior a hoje. As aulas de hoje em diante são registradas na chamada.');
        [$ini, $fim] = $this->horas($l);
        $prof  = $this->professor($l, $nid, false);
        $desc  = $this->texto($l, 'descricao', 5000, true);
        $fonte = $this->texto($l, 'fonte', 255, true);
        $dia   = date('d/m/Y', strtotime($data));
        $texto = "$dia, $ini, {$prof['nome']}, em {$this->nucleos[$nid]['nome']}";

        $q = $this->db->prepare("SELECT 1 FROM relatorios WHERE nucleo_id = ? AND status IN ('enviado','aprovado') AND ? BETWEEN periodo_inicio AND periodo_fim LIMIT 1");
        $q->execute([$nid, $data]);
        if ($q->fetch()) throw new LinhaComProblema("O relatório desse período ($dia) já foi enviado ou aprovado. Para incluir a aula, ele precisa ser devolvido.");
        $q = $this->db->prepare('SELECT * FROM aulas_previstas WHERE nucleo_id = ? AND data = ? AND horario_inicio < ? AND horario_fim > ? ORDER BY horario_inicio = ? DESC LIMIT 1');
        $q->execute([$nid, $data, "$fim:00", "$ini:00", "$ini:00"]);
        $existe = $q->fetch() ?: null;
        if ($existe && ($existe['status'] === 'realizada' || $existe['chamada_id'])) return ['existe', $texto];

        // Lista de presença. Nome fora do cadastro entra como inativo, igual em Aulas antigas.
        $presencas = []; $novos = 0; $obs = null;
        foreach (['presentes' => 1, 'faltas' => 0] as $campo => $veio) {
            $v = trim($l[$campo] ?? '');
            if ($v === '') continue;
            if (preg_match('/^\d+$/', $v)) {
                if ($veio) $obs = "Presentes informados na planilha: $v";
                $this->avisos[] = 'A lista tem só o número, sem os nomes. O número fica nas observações, mas não entra na frequência.';
                continue;
            }
            foreach (preg_split('/\s*[;\n]\s*/u', str_contains($v, ';') || str_contains($v, "\n") ? $v : str_replace(',', ';', $v)) as $nome) {
                $nome = mb_substr(trim($nome), 0, 150);
                if (mb_strlen($nome) < 3) continue;
                $a = $this->alunosDo($nid)[Planilha::chave($nome)][0]['id'] ?? null;
                if (!$a) {
                    $a = $this->inserir('alunos', ['nucleo_id' => $nid, 'nome' => $nome, 'status' => 'inativo']);
                    $this->alunos[$nid][Planilha::chave($nome)][] = ['id' => $a, 'nasc' => null];
                    $novos++;
                }
                $presencas[$a] ??= $veio;
            }
        }
        if ($novos) $this->avisos[] = Texto::qtd($novos, 'nome não está no cadastro e entra como aluno inativo.', 'nomes não estão no cadastro e entram como alunos inativos.');

        $chamada = null;
        if ($presencas) {
            $chamada = $this->inserir('chamadas', ['nucleo_id' => $nid, 'professor_id' => $prof['id'], 'registrado_por' => $this->uid, 'data_aula' => $data, 'registrado_retroativamente' => 1]);
            $ins = $this->db->prepare('INSERT INTO chamada_presencas (chamada_id, aluno_id, presente) VALUES (?, ?, ?)');
            foreach ($presencas as $a => $v) $ins->execute([$chamada, $a, $v]);
        }
        if ($existe) {
            $this->db->prepare("UPDATE aulas_previstas SET status = 'realizada', professor_id = ?, horario_inicio = ?, horario_fim = ?, chamada_id = ?, lancamento_historico = 1 WHERE id = ?")
               ->execute([$prof['id'], "$ini:00", "$fim:00", $chamada, $existe['id']]);
            $aula = (int) $existe['id'];
            $this->criados['reabrir'][] = $aula;
            $this->criados['antes'][] = [(int) $existe['professor_id'], $existe['horario_inicio'], $existe['horario_fim'], $aula];
        } else {
            $aula = $this->inserir('aulas_previstas', ['professor_id' => $prof['id'], 'nucleo_id' => $nid, 'data' => $data, 'horario_inicio' => "$ini:00", 'horario_fim' => "$fim:00", 'status' => 'realizada', 'lancamento_historico' => 1, 'chamada_id' => $chamada]);
        }
        $this->inserir('atividades', [
            'nucleo_id' => $nid, 'professor_id' => $prof['id'], 'registrado_por' => $this->uid, 'aula_prevista_id' => $aula, 'chamada_id' => $chamada, 'data' => $data, 'horario' => "$ini:00",
            'descricao' => $desc, 'observacoes' => $obs, 'fonte_historico' => $fonte, 'status' => 'concluida', 'registrado_retroativamente' => 1,
        ]);
        return ['novo', $texto . ($presencas ? ', ' . array_sum($presencas) . ' de ' . count($presencas) . ' presentes' : ', sem lista de presença')];
    }

    private function linha_relatorios(array $l): array
    {
        $titulo = $this->texto($l, 'titulo', 200, true);
        $nid = empty($l['nucleo']) ? null : $this->nucleo($l);
        $pid = $nid ? (int) $this->nucleos[$nid]['projeto_id'] : $this->projeto($l);
        $partes = preg_split('/\s+(?:a|até|ate)\s+/iu', $l['inicio'] ?? '', 2);
        $l['inicio'] = $partes[0]; $l['fim'] = ($l['fim'] ?? '') ?: ($partes[1] ?? '');
        $ini = $this->data($l, 'inicio', 'Início do período', true);
        $fim = $l['fim'] !== '' ? Planilha::data($l['fim'], true) : date('Y-m-t', strtotime($ini));
        if (!$fim || $fim < $ini) throw new LinhaComProblema('O fim do período não foi entendido ou vem antes do início.');
        $texto = "$titulo, " . date('d/m/Y', strtotime($ini)) . ' a ' . date('d/m/Y', strtotime($fim)) . ', ' . ($nid ? $this->nucleos[$nid]['nome'] : ($this->projetos[$pid]['nome'] ?? ''));
        $q = $this->db->prepare('SELECT 1 FROM relatorios_anteriores WHERE projeto_id = ? AND nucleo_id <=> ? AND titulo = ? AND periodo_inicio = ? LIMIT 1');
        $q->execute([$pid, $nid, $titulo, $ini]);
        if ($q->fetch()) return ['existe', $texto];
        $this->inserir('relatorios_anteriores', [
            'projeto_id' => $pid, 'nucleo_id' => $nid, 'titulo' => $titulo, 'periodo_inicio' => $ini, 'periodo_fim' => $fim,
            'alunos' => $this->inteiro($l, 'alunos', 0, 1000000), 'aulas' => $this->inteiro($l, 'aulas', 0, 100000), 'resumo' => $this->texto($l, 'resumo', 20000), 'criado_por' => $this->uid,
        ]);
        return ['novo', $texto];
    }

    // ── Achar instituto, projeto, núcleo e professor pelo nome ─────────────────

    /** Linhas com esse nome, sem ligar para acento, maiúscula e a palavra "Núcleo" na frente. */
    private function achar(array $lista, string $nome): array
    {
        $k = self::chaveNome($nome);
        return array_filter($lista, fn($x) => self::chaveNome($x['nome']) === $k);
    }

    private static function chaveNome(string $nome): string
    {
        $k = Planilha::chave($nome);
        return preg_replace('/^(nucleo|projeto|instituto)(?=.{2})/', '', $k) ?: $k;
    }

    private function escolher(array $lista, ?string $nome, int $padrao, string $o, string $coluna): int
    {
        if ($nome === null || $nome === '') {
            if ($padrao && isset($lista[$padrao])) return $padrao;
            // Na planilha completa com um projeto só, é dele que se fala.
            $tabela = ['instituto' => 'institutos', 'projeto' => 'projetos', 'núcleo' => 'nucleos'][$o];
            $citados = array_keys(array_intersect_key($this->citados[$tabela] ?? [], $lista));
            if (count($citados) === 1) return $citados[0];
            $ativos = array_filter($lista, fn($x) => $x['status'] === 'ativo');
            if (count($ativos) === 1) return array_key_first($ativos);
            throw new LinhaComProblema($lista ? "Diga o $o na coluna \"$coluna\"" . ($o !== 'instituto' ? ' ou escolha um só para a planilha toda antes de enviar.' : '.') : "Nenhum $o cadastrado no seu acesso. Cadastre o $o antes.");
        }
        $achados = $this->achar($lista, $nome);
        if (count($achados) === 1) return array_key_first($achados);
        if ($achados) throw new LinhaComProblema("Há mais de um $o chamado \"$nome\". Preencha também a coluna " . ($o === 'núcleo' ? '"Projeto"' : '"Instituto"') . ' para saber qual.');
        $perto = ''; $melhor = 70;
        foreach ($lista as $x) { similar_text(self::chaveNome($x['nome']), self::chaveNome($nome), $p); if ($p > $melhor) [$perto, $melhor] = [$x['nome'], $p]; }
        throw new LinhaComProblema("Não achei o $o \"$nome\"." . ($perto ? " Seria \"$perto\"? Corrija na planilha." : " Confira o nome ou cadastre o $o antes."));
    }

    private function instituto(array $l): int
    {
        return $this->escolher($this->institutos, $l['instituto'] ?? null, 0, 'instituto', 'Instituto');
    }

    private function projeto(array $l): int
    {
        $lista = $this->projetos;
        if (!empty($l['instituto']) && ($i = $this->achar($this->institutos, $l['instituto']))) $lista = array_filter($lista, fn($p) => isset($i[$p['instituto_id']]));
        return $this->escolher($lista, $l['projeto'] ?? null, (int) ($this->padrao['projeto'] ?? 0), 'projeto', 'Projeto');
    }

    private function nucleo(array $l, ?string $nome = null): int
    {
        $lista = $this->nucleos;
        if (!empty($l['projeto'])) {
            $p = $this->achar($this->projetos + $this->projetosDosNucleos(), $l['projeto']);
            if (!$p) throw new LinhaComProblema("Não achei o projeto \"{$l['projeto']}\". Confira o nome.");
            $lista = array_filter($lista, fn($n) => isset($p[$n['projeto_id']]));
        }
        return $this->escolher($lista, $nome ?? $l['nucleo'] ?? null, (int) ($this->padrao['nucleo'] ?? 0), 'núcleo', 'Núcleo');
    }

    /** Quem cuida só de um núcleo não tem o projeto inteiro, mas pode citar o nome dele. */
    private ?array $projNucleos = null;
    private function projetosDosNucleos(): array
    {
        return $this->projNucleos ??= $this->carregar('projetos', array_values(array_unique(array_map('intval', array_column($this->nucleos, 'projeto_id')))));
    }

    private function variosNucleos(array $l): array
    {
        $v = $l['nucleo'] ?? '';
        if (in_array(Planilha::chave($v), ['todos', 'todososnucleos'], true)) {
            $pid = $this->projeto($l);
            $ids = array_keys(array_filter($this->nucleos, fn($n) => (int) $n['projeto_id'] === $pid));
            return $ids ?: throw new LinhaComProblema('Esse projeto ainda não tem núcleo.');
        }
        if ($v === '' || $this->achar($this->nucleos, $v)) return [$this->nucleo($l)];
        return array_values(array_unique(array_map(fn($n) => $this->nucleo($l, $n), array_filter(preg_split('/\s*[;,\n]\s*/u', $v), fn($n) => $n !== ''))));
    }

    private function professor(array $l, int $nid, bool $soAtivos): array
    {
        $lista = $this->pessoas[$nid] ??= (function () use ($nid) {
            $stmt = $this->db->prepare("SELECT u.id, u.nome, u.email, u.status FROM usuarios u WHERE u.perfil = 'professor' AND (u.id IN (SELECT usuario_id FROM nucleo_professores WHERE nucleo_id = ?) OR u.id IN (SELECT professor_id FROM aulas_previstas WHERE nucleo_id = ?)) ORDER BY u.nome");
            $stmt->execute([$nid, $nid]);
            return $stmt->fetchAll();
        })();
        if ($soAtivos) $lista = array_values(array_filter($lista, fn($p) => $p['status'] === 'ativo'));
        $onde = $this->nucleos[$nid]['nome'];
        $v = $l['professor'] ?? '';
        if (!$lista) throw new LinhaComProblema("O núcleo $onde ainda não tem professor. Cadastre a equipe antes.");
        if ($v === '') return count($lista) === 1 ? $lista[0] : throw new LinhaComProblema("O núcleo $onde tem mais de um professor. Diga qual na coluna \"Professor\".");
        $k = Planilha::chave(preg_replace('/^prof(?:essora?|a)?[ªº]?\.?\s+/iu', '', $v));
        $achados = array_values(array_filter($lista, fn($p) => strcasecmp($p['email'], $v) === 0 || Planilha::chave($p['nome']) === $k));
        if (!$achados && strlen($k) >= 3) $achados = array_values(array_filter($lista, fn($p) => str_starts_with(Planilha::chave($p['nome']), $k)));
        if (count($achados) === 1) return $achados[0];
        throw new LinhaComProblema($achados ? "Há mais de um professor com o nome \"$v\" em $onde. Use o e-mail." : "\"$v\" não é professor do núcleo $onde. Os professores de lá são: " . implode(', ', array_column($lista, 'nome')) . '.');
    }

    /** Alunos do núcleo pelo nome sem acento. */
    private function alunosDo(int $nid): array
    {
        if (!isset($this->alunos[$nid])) {
            $this->alunos[$nid] = [];
            $stmt = $this->db->prepare('SELECT id, nome, data_nascimento FROM alunos WHERE nucleo_id = ?');
            $stmt->execute([$nid]);
            foreach ($stmt->fetchAll() as $a) $this->alunos[$nid][Planilha::chave($a['nome'])][] = ['id' => (int) $a['id'], 'nasc' => $a['data_nascimento']];
        }
        return $this->alunos[$nid];
    }

    // ── Ler e conferir cada célula ─────────────────────────────────────────────

    private function rotulo(string $campo): string
    {
        return ['nome' => 'Nome', 'municipio' => 'Cidade', 'uf' => 'Estado', 'dia' => 'Dia da semana', 'descricao' => 'O que foi feito', 'fonte' => 'Comprovação', 'titulo' => 'Título', 'inicio' => 'Início', 'vagas' => 'Vagas', 'prazo' => 'Prazo da chamada', 'alunos' => 'Alunos atendidos', 'aulas' => 'Aulas realizadas'][$campo] ?? $campo;
    }

    private function texto(array $l, string $campo, int $max, bool $exigir = false): ?string
    {
        $v = trim($l[$campo] ?? '');
        if ($v === '' && $exigir) throw new LinhaComProblema('Falta preencher "' . $this->rotulo($campo) . '".');
        if (mb_strlen($v) > $max) {
            if ($exigir) throw new LinhaComProblema('"' . $this->rotulo($campo) . "\" está comprido demais (máximo de $max letras).");
            $this->avisos[] = "Um texto passou de $max letras e foi cortado.";
        }
        return $v === '' ? null : mb_substr($v, 0, $max);
    }

    private function fone(array $l, string $campo): ?string
    {
        $v = trim($l[$campo] ?? '');
        if (!preg_match('/\d/', $v)) return null;
        $t = Planilha::telefone($v);
        if (!$t) $this->avisos[] = "O telefone \"$v\" está incompleto e ficou em branco.";
        return $t;
    }

    private function email(array $l, string $campo, bool $exigir): ?string
    {
        $v = mb_strtolower(preg_replace('/\s+/', '', $l[$campo] ?? ''));
        if ($v === '' && $exigir) throw new LinhaComProblema('Falta o e-mail. É com ele que a pessoa entra no sistema.');
        if ($v === '' || in_array($v, ['-', 'naotem', 'nãotem'], true)) return null;
        if (filter_var($v, FILTER_VALIDATE_EMAIL) && strlen($v) <= 180) return $v;
        if ($exigir) throw new LinhaComProblema("O e-mail \"$v\" não está certo.");
        $this->avisos[] = "O e-mail \"$v\" não está certo e ficou em branco.";
        return null;
    }

    private function data(array $l, string $campo, string $rotulo, bool $exigir = false): ?string
    {
        $v = trim($l[$campo] ?? '');
        if ($v === '' || $v === '-') return $exigir ? throw new LinhaComProblema("Falta preencher \"$rotulo\".") : null;
        $d = Planilha::data($v);
        if ($d) return $d;
        if ($exigir) throw new LinhaComProblema("\"$rotulo\" não foi entendida: \"$v\". Escreva como 25/03/2025.");
        $this->avisos[] = "$rotulo \"$v\" não foi entendida e ficou em branco.";
        return null;
    }

    private function inteiro(array $l, string $campo, int $min, int $max): ?int
    {
        $v = trim($l[$campo] ?? '');
        if ($v === '') return null;
        $n = preg_match('/\d+/', str_replace('.0', '', $v), $m) ? (int) $m[0] : -1;
        if ($n >= $min && $n <= $max) return $n;
        $this->avisos[] = $this->rotulo($campo) . " \"$v\" não vale e ficou em branco.";
        return null;
    }

    /** Início e fim. Aceita os dois na mesma célula: "14h às 15h30". */
    private function horas(array $l): array
    {
        $i = trim($l['inicio'] ?? ''); $f = trim($l['fim'] ?? '');
        if ($i === '') throw new LinhaComProblema('Falta a hora de início.');
        $p = preg_split('/\s*(?:às|as|até|ate|-|–|\ba\b)\s*/iu', $i, 2);
        if (count($p) === 2) { $i = $p[0]; $f = $f ?: $p[1]; }
        $ini = Planilha::hora($i);
        if (!$ini) throw new LinhaComProblema("A hora \"$i\" não foi entendida. Escreva como 14:00.");
        $fim = $f === '' ? null : Planilha::hora($f);
        if ($f !== '' && !$fim) throw new LinhaComProblema("A hora \"$f\" não foi entendida. Escreva como 15:30.");
        if (!$fim) { $fim = min('23:59', date('H:i', strtotime("$ini +1 hour"))); if ($fim <= $ini) $fim = '23:59'; $this->avisos[] = "Sem hora de fim. Ficou $fim."; }
        if ($fim <= $ini) throw new LinhaComProblema("O fim ($fim) precisa ser depois do início ($ini).");
        return [$ini, $fim];
    }

    private function situacao(array $l): string
    {
        return in_array(Planilha::chave($l['situacao'] ?? ''), ['encerrado', 'encerrada', 'inativo', 'inativa', 'concluido', 'concluida', 'finalizado', 'finalizada', 'desligado', 'desligada', 'saiu'], true) ? 'inativo' : 'ativo';
    }

    // ── Gravar ────────────────────────────────────────────────────────────────

    private function inserir(string $tabela, array $dados): int
    {
        $this->db->prepare("INSERT INTO $tabela (" . implode(', ', array_keys($dados)) . ') VALUES (' . implode(', ', array_fill(0, count($dados), '?')) . ')')->execute(array_values($dados));
        $id = (int) $this->db->lastInsertId();
        $this->citados[$tabela][$id] = true;
        return $this->criados[$tabela][] = $id;
    }

    private function jaExiste(string $tabela, array $achados, string $nome): array
    {
        $this->citados[$tabela][array_key_first($achados)] = true;
        return ['existe', $nome];
    }

    private function vincular(int $nucleoId, int $usuarioId): void
    {
        $this->db->prepare('INSERT IGNORE INTO nucleo_professores (nucleo_id, usuario_id) VALUES (?, ?)')->execute([$nucleoId, $usuarioId]);
        $this->criados['vinculos'][] = [$nucleoId, $usuarioId];
        unset($this->pessoas[$nucleoId]);
    }

    /** Senha fácil de ditar pelo telefone. Vale até o primeiro acesso, quando a pessoa cria a dela. */
    private static function senha(): string
    {
        $c = 'bcdfgjmnprstvz'; $v = 'aeiou'; $s = '';
        for ($i = 0; $i < 3; $i++) $s .= $c[random_int(0, 13)] . $v[random_int(0, 4)];
        return ucfirst($s) . '-' . random_int(1000, 9999);
    }

    // ── Desfazer ──────────────────────────────────────────────────────────────

    /**
     * Apaga só o que a importação criou. Se algo novo já depende disso (uma
     * chamada, uma foto, um acesso), não apaga nada e devolve o motivo.
     */
    public static function desfazer(PDO $db, array $criados): ?string
    {
        $ordem = ['relatorios_anteriores', 'atividades', 'aulas_previstas', 'chamadas', 'grade_horarios', 'alunos', 'usuarios', 'nucleos', 'projetos', 'institutos'];
        $ids = fn(string $t) => array_map('intval', $criados[$t] ?? []);

        if ($r = $ids('relatorios_anteriores')) {
            if (self::contar($db, 'relatorios_anteriores', 'id', $r, 'arquivo_path IS NOT NULL')) return 'Já há arquivo anexado a um dos relatórios.';
        }
        if (($r = $ids('usuarios')) && self::contar($db, 'usuarios', 'id', $r, 'trocar_senha = 0')) return 'Alguém da equipe importada já entrou no sistema. Corrija ou inative direto no cadastro.';
        // Aulas futuras geradas pelos horários e ainda sem registro saem junto.
        self::porPartes($ids('grade_horarios'), 'cronograma_id', fn($w, $p) => $db->prepare("DELETE FROM aulas_previstas WHERE $w AND chamada_id IS NULL AND status IN ('prevista', 'cancelada')
            AND id NOT IN (SELECT aula_prevista_id FROM atividades WHERE aula_prevista_id IS NOT NULL)")->execute($p));

        // Quem aponta para o que foi criado, sem ter vindo da mesma importação?
        $junto = ['nucleo_professores', 'escopos_usuario', 'usuario_permissoes', 'chamada_presencas'];
        $refs = $db->query("SELECT TABLE_NAME AS t, COLUMN_NAME AS c, REFERENCED_TABLE_NAME AS alvo FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IN ('" . implode("','", $ordem) . "') AND REFERENCED_COLUMN_NAME = 'id'")->fetchAll();
        $nomes = ['chamada_presencas' => 'chamada', 'chamadas' => 'chamada', 'atividades' => 'atividade', 'alunos' => 'aluno', 'nucleos' => 'núcleo', 'projetos' => 'projeto', 'aulas_previstas' => 'aula', 'atividade_evidencias' => 'foto', 'audit_log' => 'acesso ao sistema', 'relatorios' => 'relatório', 'termos_fomento' => 'termo', 'entregas' => 'uniforme', 'checkins' => 'check-in', 'grade_horarios' => 'horário', 'avisos' => 'aviso', 'convites' => 'convite'];
        foreach ($refs as ['t' => $t, 'c' => $c, 'alvo' => $alvo]) {
            if (!$ids($alvo) || (in_array($t, $junto, true) && $t !== 'chamada_presencas')) continue;
            $usos = 0;
            if ($t === 'chamada_presencas') {
                if ($c !== 'aluno_id') continue;
                $minhas = array_flip($ids('chamadas'));
                self::porPartes($ids('alunos'), 'aluno_id', function ($w, $p) use ($db, &$usos, $minhas) {
                    $s = $db->prepare("SELECT DISTINCT chamada_id FROM chamada_presencas WHERE $w"); $s->execute($p);
                    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $id) if (!isset($minhas[$id])) $usos++;
                });
            } else {
                $minhas = in_array($t, $ordem, true) ? array_flip(array_merge($ids($t), $t === 'aulas_previstas' ? $ids('reabrir') : [])) : [];
                $temId  = in_array($t, $ordem, true);
                self::porPartes($ids($alvo), $c, function ($w, $p) use ($db, $t, $temId, &$usos, $minhas) {
                    $s = $db->prepare("SELECT " . ($temId ? 'id' : '0') . " FROM $t WHERE $w"); $s->execute($p);
                    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $id) if (!$temId || !isset($minhas[$id])) $usos++;
                });
            }
            if ($usos) return 'Os dados já estão em uso (' . ($nomes[$t] ?? 'outro registro') . ' registrado depois da importação). Corrija ou inative direto no cadastro.';
        }

        self::porPartes($ids('atividades'), 'id', fn($w, $p) => $db->prepare("DELETE FROM atividades WHERE $w")->execute($p));
        self::porPartes($ids('reabrir'), 'id', fn($w, $p) => $db->prepare("UPDATE aulas_previstas SET lancamento_historico = 0, chamada_id = NULL,
            status = IF(EXISTS (SELECT 1 FROM justificativas_ausencia j WHERE j.aula_prevista_id = aulas_previstas.id), 'justificada', 'prevista') WHERE $w")->execute($p));
        foreach ($criados['antes'] ?? [] as $a) $db->prepare('UPDATE aulas_previstas SET professor_id = ?, horario_inicio = ?, horario_fim = ? WHERE id = ?')->execute($a);
        foreach ($criados['vinculos'] ?? [] as [$n, $u]) $db->prepare('DELETE FROM nucleo_professores WHERE nucleo_id = ? AND usuario_id = ?')->execute([$n, $u]);
        foreach (['instituto' => 'institutos', 'projeto' => 'projetos', 'nucleo' => 'nucleos'] as $tipo => $t) {
            self::porPartes($ids($t), 'referencia_id', fn($w, $p) => $db->prepare("DELETE FROM escopos_usuario WHERE tipo = '$tipo' AND $w")->execute($p));
        }
        foreach ($ordem as $t) {
            if ($t === 'atividades') continue;
            self::porPartes($ids($t), 'id', fn($w, $p) => $db->prepare("DELETE FROM $t WHERE $w")->execute($p));
        }
        return null;
    }

    private static function porPartes(array $ids, string $coluna, callable $f): void
    {
        foreach (array_chunk($ids, 500) as $parte) $f(...Escopo::whereIn($parte, $coluna));
    }

    private static function contar(PDO $db, string $t, string $c, array $ids, string $extra): int
    {
        $n = 0;
        self::porPartes($ids, $c, function ($w, $p) use ($db, $t, $extra, &$n) { $s = $db->prepare("SELECT COUNT(*) FROM $t WHERE $w AND $extra"); $s->execute($p); $n += (int) $s->fetchColumn(); });
        return $n;
    }
}
