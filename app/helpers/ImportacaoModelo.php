<?php

require_once __DIR__ . '/Planilha.php';
require_once __DIR__ . '/XlsxWriter.php';

/**
 * O que cada planilha de importação tem: abas, colunas, exemplos. Daqui saem o
 * arquivo modelo, as instruções da tela, o texto para a inteligência artificial
 * e a leitura do arquivo enviado. Mudou uma coluna aqui, mudou em tudo.
 */
class ImportacaoModelo
{
    public const MAX_LINHAS = 5000;

    public const UFS = ['AC' => 'Acre', 'AL' => 'Alagoas', 'AP' => 'Amapá', 'AM' => 'Amazonas', 'BA' => 'Bahia', 'CE' => 'Ceará', 'DF' => 'Distrito Federal', 'ES' => 'Espírito Santo', 'GO' => 'Goiás', 'MA' => 'Maranhão', 'MT' => 'Mato Grosso', 'MS' => 'Mato Grosso do Sul', 'MG' => 'Minas Gerais', 'PA' => 'Pará', 'PB' => 'Paraíba', 'PR' => 'Paraná', 'PE' => 'Pernambuco', 'PI' => 'Piauí', 'RJ' => 'Rio de Janeiro', 'RN' => 'Rio Grande do Norte', 'RS' => 'Rio Grande do Sul', 'RO' => 'Rondônia', 'RR' => 'Roraima', 'SC' => 'Santa Catarina', 'SP' => 'São Paulo', 'SE' => 'Sergipe', 'TO' => 'Tocantins'];

    /** tipo => título, ícone, uma linha de explicação e artigo da ajuda. */
    public const TIPOS = [
        'completo'   => ['Projeto completo',     'stack',            'Instituto, projeto, núcleos, equipe, alunos, horários, aulas e relatórios em um arquivo só', 'importar-projeto-completo'],
        'institutos' => ['Institutos',           'buildings',        'Nome, CNPJ, responsável e contato', 'importar-cadastros'],
        'projetos'   => ['Projetos',             'folder',           'Nome e instituto de cada projeto', 'importar-cadastros'],
        'nucleos'    => ['Núcleos',              'map-pin',          'Locais ou turmas, com cidade e vagas', 'importar-cadastros'],
        'equipe'     => ['Equipe',               'users',            'Professores, monitores e coordenadores', 'importar-equipe'],
        'alunos'     => ['Alunos',               'student',          'Lista da turma, com nascimento, contato e responsável', 'importar-alunos'],
        'horarios'   => ['Horários das aulas',   'calendar-dots',    'Dias e horas de cada núcleo', 'importar-horarios'],
        'aulas'      => ['Aulas antigas',        'clock-counter-clockwise', 'Aulas dadas antes do sistema, com a lista de presença', 'importar-aulas'],
        'relatorios' => ['Relatórios anteriores', 'archive',         'Relatórios de períodos passados, para consulta', 'importar-relatorios'],
    ];

    /** Permissão da gestão para cada parte. Instituto novo por planilha é só da administração geral. */
    public const PERMISSOES = [
        'projetos' => 'projetos.editar', 'nucleos' => 'nucleos.editar', 'equipe' => 'equipe.criar', 'alunos' => 'alunos.editar',
        'horarios' => 'cronograma.administrar', 'aulas' => 'historico.lancar', 'relatorios' => 'relatorios.preencher',
    ];

    private const NOMES_ABA = [
        'institutos' => ['instituto', 'organizacao', 'osc'], 'projetos' => ['projeto'], 'nucleos' => ['nucleo', 'turmas', 'turma', 'polos', 'polo'],
        'equipe' => ['professores', 'professor', 'pessoas', 'colaboradores'], 'alunos' => ['aluno', 'participantes', 'beneficiarios', 'inscritos'],
        'horarios' => ['horario', 'horariosdasaulas', 'grade', 'cronograma'], 'aulas' => ['aulasantigas', 'aula', 'chamadas', 'presenca', 'frequencia'],
        'relatorios' => ['relatorio', 'relatoriosanteriores', 'relatoriosantigos'],
    ];

    public static function pode(string $tipo): bool
    {
        $uid = (int) Auth::id();
        if ($tipo === 'alunos' && Operacional::pode()) return true;
        if (!in_array(Auth::perfil(), ['super_admin', 'gestor'], true)) return false;
        return match ($tipo) {
            'institutos' => Escopo::isSuperAdmin($uid),
            // Quem cuida só de um núcleo ou projeto não cria outros ao lado dele.
            'completo'   => Permissao::has($uid, 'projetos.editar') && Permissao::has($uid, 'nucleos.editar') && (Escopo::isSuperAdmin($uid) || Escopo::institutosInteiros($uid)),
            'projetos'   => Permissao::has($uid, 'projetos.editar') && (Escopo::isSuperAdmin($uid) || Escopo::institutosInteiros($uid)),
            'nucleos'    => Permissao::has($uid, 'nucleos.editar') && (Escopo::isSuperAdmin($uid) || Escopo::projetosInteiros($uid)),
            default      => isset(self::PERMISSOES[$tipo]) && Permissao::has($uid, self::PERMISSOES[$tipo]),
        };
    }

    /** Partes que a pessoa pode usar: tipo => [título, ícone, explicação, artigo]. */
    public static function permitidos(): array
    {
        return array_filter(self::TIPOS, fn($t) => self::pode($t), ARRAY_FILTER_USE_KEY);
    }

    /** Abas do arquivo. No projeto completo, o instituto só aparece para quem pode criar. */
    public static function abas(string $tipo): array
    {
        if ($tipo !== 'completo') return [$tipo];
        return array_values(array_filter(array_keys(self::TIPOS), fn($t) => $t !== 'completo' && self::pode($t)));
    }

    /**
     * Colunas da aba: chave => [título, obrigatória, como preencher, exemplo, largura, outros títulos aceitos].
     * 'ref' em obrigatória: pode ficar em branco quando só existe uma opção ou ela foi escolhida na tela.
     */
    public static function colunas(string $aba): array
    {
        $projeto = ['Projeto', 'ref', 'Nome do projeto, igual ao cadastro', 'Bola na Rede', 26, ['nomedoprojeto']];
        $nucleo  = ['Núcleo', 'ref', 'Nome do núcleo, igual ao cadastro', 'Vila Nova', 24, ['nomedonucleo', 'turma', 'polo', 'local', 'unidade']];
        $inicio  = ['Início', true, 'Hora em que começa', '14:00', 10, ['horainicio', 'horario', 'horarioinicio', 'horainicial', 'horariodeinicio', 'horariodasaulas', 'hora']];
        $fim     = ['Fim', false, 'Hora em que termina. Em branco, o sistema conta 1 hora', '15:30', 10, ['horafim', 'horariofim', 'termino', 'horafinal', 'horariodetermino']];
        return match ($aba) {
            'institutos' => [
                'nome'      => ['Nome', true, 'Nome do instituto', 'Instituto Exemplo', 34, ['instituto', 'nomedoinstituto', 'razaosocial', 'organizacao']],
                'fantasia'  => ['Nome fantasia', false, 'Se for diferente do nome', 'Exemplo Esportes', 26, ['fantasia']],
                'cnpj'      => ['CNPJ', false, 'Com ou sem pontos', '12.345.678/0001-90', 22, ['identificacao']],
                'responsavel' => ['Responsável', false, 'Quem responde pelo instituto', 'Maria Souza', 26, ['presidente', 'nomedoresponsavel', 'representantelegal']],
                'email'     => ['E-mail', false, 'Contato do instituto', 'contato@exemplo.org.br', 28, ['email', 'contato']],
                'telefone'  => ['Telefone', false, 'Com DDD', '(11) 3333-4444', 18, ['fone', 'celular', 'telefonedecontato']],
                'descricao' => ['Descrição', false, 'O que o instituto faz', 'Esporte para crianças e jovens', 40, ['sobre', 'observacoes', 'obs']],
            ],
            'projetos' => [
                'nome'      => ['Nome', true, 'Nome do projeto', 'Bola na Rede', 34, ['projeto', 'nomedoprojeto']],
                'instituto' => ['Instituto', 'ref', 'Nome do instituto, igual ao cadastro', 'Instituto Exemplo', 30, ['nomedoinstituto', 'organizacao', 'proponente']],
                'descricao' => ['Descrição', false, 'Resumo do projeto', 'Futsal no contraturno escolar', 44, ['objeto', 'objetivo', 'resumo', 'observacoes']],
                'prazo'     => ['Prazo da chamada', false, 'Dias que o professor tem para lançar a chamada, de 0 a 30. Em branco, 1 dia', '1', 18, ['prazodachamadadias', 'prazochamada']],
                'situacao'  => ['Situação', false, 'Ativo ou Encerrado. Em branco, Ativo', 'Ativo', 14, ['status']],
            ],
            'nucleos' => [
                'nome'      => ['Nome', true, 'Nome do núcleo ou da turma', 'Vila Nova', 30, ['nucleo', 'nomedonucleo', 'turma', 'polo', 'unidade', 'local']],
                'projeto'   => $projeto,
                'municipio' => ['Cidade', true, 'Cidade onde fica', 'São Gonçalo', 24, ['municipio']],
                'uf'        => ['Estado', true, 'Sigla do estado', 'RJ', 10, ['uf']],
                'vagas'     => ['Vagas', false, 'Quantos alunos cabem. Em branco, sem limite', '40', 10, ['limite', 'capacidade', 'numerodevagas', 'metadealunos']],
                'situacao'  => ['Situação', false, 'Ativo ou Encerrado. Em branco, Ativo', 'Ativo', 14, ['status']],
            ],
            'equipe' => [
                'nome'      => ['Nome', true, 'Nome completo', 'Ana Ferreira', 32, ['nomecompleto', 'professor', 'professora', 'profissional', 'nomedoprofessor', 'colaborador']],
                'email'     => ['E-mail', true, 'É com ele que a pessoa entra no sistema. Um diferente para cada um', 'ana@exemplo.com', 32, ['email', 'login']],
                'telefone'  => ['Telefone', false, 'Com DDD', '(21) 98888-7777', 18, ['celular', 'whatsapp', 'fone', 'contato']],
                'cargo'     => ['Cargo', false, 'Professor, Monitor, Coordenador de Núcleo, Coordenador de Projeto, Coordenador Geral, Presidente ou Colaborador. Em branco, Professor', 'Professor', 24, ['funcao', 'tipo', 'perfil']],
                'nucleo'    => ['Núcleos', 'ref', 'Onde a pessoa atua. Mais de um, separe com ponto e vírgula', 'Vila Nova; Centro', 32, ['nucleo', 'nucleosondeatua', 'turma', 'turmas', 'polo', 'polos', 'local']],
                'projeto'   => ['Projeto', false, 'Preencha para coordenador de projeto, ou quando há núcleos com nomes iguais', 'Bola na Rede', 26, ['nomedoprojeto', 'projetos']],
                'instituto' => ['Instituto', false, 'Preencha para presidente e coordenador geral', 'Instituto Exemplo', 26, ['nomedoinstituto']],
                'situacao'  => ['Situação', false, 'Ativo ou Inativo. Use Inativo para quem já saiu, mas deu aulas antigas', 'Ativo', 14, ['status']],
            ],
            'alunos' => [
                'nome'       => ['Nome', true, 'Nome completo', 'João Pereira da Silva', 34, ['nomecompleto', 'nomedoaluno', 'aluno', 'alunos', 'nomealuno', 'participante', 'beneficiario', 'nomedobeneficiario', 'nomedoparticipante', 'atleta', 'nomedacrianca']],
                'nascimento' => ['Data de nascimento', false, 'Dia, mês e ano', '15/03/2014', 20, ['nascimento', 'datanascimento', 'datanasc', 'dtnasc', 'dtnascimento', 'nasc', 'dn', 'datadenasc']],
                'telefone'   => ['Telefone', false, 'Com DDD', '(21) 98888-7777', 18, ['fone', 'celular', 'contato', 'telefonedoaluno', 'telefonecontato', 'tel']],
                'whatsapp'   => ['WhatsApp', false, 'Se for diferente do telefone', '(21) 98888-7777', 18, ['whats', 'zap']],
                'email'      => ['E-mail', false, 'Se tiver', 'joao@exemplo.com', 28, ['email']],
                'endereco'   => ['Endereço', false, 'Rua, número e bairro', 'Rua das Flores, 25, Centro', 36, ['enderecocompleto', 'rua', 'logradouro', 'residencia']],
                'cidade'     => ['Cidade', false, 'Cidade onde mora', 'São Gonçalo', 20, ['cidadeondemora']],
                'cep'        => ['CEP', false, 'Com ou sem traço', '24400-000', 12, []],
                'responsavel' => ['Responsável', false, 'Mãe, pai ou quem responde pelo menor de 18 anos', 'Carla Pereira', 28, ['nomedoresponsavel', 'responsavellegal', 'mae', 'nomedamae', 'filiacao', 'paioumae', 'nomeresponsavel']],
                'parentesco' => ['Parentesco', false, 'Mãe, Pai, Avó ou avô, Tia ou tio, Irmã ou irmão, Responsável legal ou Outro', 'Mãe', 18, ['grauparentesco', 'graudeparentesco', 'vinculo']],
                'tel_responsavel' => ['Telefone do responsável', false, 'Com DDD', '(21) 97777-6666', 24, ['contatodoresponsavel', 'celulardoresponsavel', 'telefoneresponsavel', 'whatsappdoresponsavel', 'telresponsavel']],
                'emergencia' => ['Contato de emergência', false, 'Quem chamar se acontecer algo', 'Tia Rosa', 24, ['emergencia', 'nomeemergencia', 'emergencianome']],
                'tel_emergencia' => ['Telefone de emergência', false, 'Com DDD', '(21) 96666-5555', 24, ['telefoneemergencia', 'telemergencia', 'emergenciatelefone']],
                'saude'      => ['Cuidados de saúde', false, 'Alergia, remédio, restrição. Só a equipe do núcleo vê', 'Alergia a corante', 28, ['saude', 'observacoesdesaude', 'alergia', 'alergias', 'restricaomedica', 'problemadesaude']],
                'imagem'     => ['Autoriza imagem', false, 'Sim ou Não, como está no termo assinado. Em branco, fica sem resposta', 'Sim', 17, ['autorizacaodeimagem', 'usodeimagem', 'autorizaousodeimagem', 'autorizaimagem', 'autorizacaoimagem']],
                'situacao'   => ['Situação', false, 'Ativo, Inativo ou Lista de espera. Em branco, Ativo', 'Ativo', 16, ['status']],
                'matricula'  => ['Data de matrícula', false, 'Quando entrou. Em branco, fica a data de hoje', '10/02/2025', 18, ['matricula', 'datadeinscricao', 'datainscricao', 'inscricao', 'cadastradoem', 'datadeentrada', 'datamatricula', 'entrada', 'inicio']],
                'nucleo'     => $nucleo,
                'projeto'    => ['Projeto', false, 'Só quando há núcleos com nomes iguais', 'Bola na Rede', 24, ['nomedoprojeto']],
            ],
            'horarios' => [
                'nucleo'    => $nucleo,
                'dia'       => ['Dia da semana', true, 'Mais de um dia no mesmo horário, separe com ponto e vírgula', 'Segunda; Quarta', 24, ['dia', 'dias', 'diasdasemana', 'diadasemanaaula']],
                'inicio'    => $inicio,
                'fim'       => $fim,
                'professor' => ['Professor', 'ref', 'Nome ou e-mail de quem dá a aula', 'Ana Ferreira', 28, ['professora', 'nomedoprofessor', 'responsavel', 'instrutor']],
                'projeto'   => ['Projeto', false, 'Só quando há núcleos com nomes iguais', 'Bola na Rede', 24, ['nomedoprojeto']],
            ],
            'aulas' => [
                'nucleo'    => $nucleo,
                'data'      => ['Data', true, 'Dia da aula', '12/03/2025', 14, ['datadaaula', 'dia', 'diadaaula']],
                'inicio'    => $inicio,
                'fim'       => $fim,
                'professor' => ['Professor', 'ref', 'Nome ou e-mail de quem deu a aula', 'Ana Ferreira', 28, ['professora', 'nomedoprofessor', 'responsavel', 'instrutor']],
                'descricao' => ['O que foi feito', true, 'Resumo da aula', 'Passe e finalização', 38, ['atividade', 'atividades', 'descricao', 'conteudo', 'atividaderealizada', 'descricaodaatividade']],
                'fonte'     => ['Comprovação', true, 'De onde vem a prova de que a aula aconteceu', 'Lista assinada, pasta 2025', 32, ['deondevemacomprovacao', 'fonte', 'origem', 'prova', 'documento']],
                'presentes' => ['Presentes', false, 'Nomes de quem veio, separados por ponto e vírgula', 'João Pereira; Lia Costa', 44, ['alunospresentes', 'presenca', 'quemveio', 'listadepresenca']],
                'faltas'    => ['Faltaram', false, 'Nomes de quem faltou, separados por ponto e vírgula', 'Caio Lima', 34, ['faltas', 'ausentes', 'alunosausentes', 'quemfaltou', 'faltosos']],
                'projeto'   => ['Projeto', false, 'Só quando há núcleos com nomes iguais', 'Bola na Rede', 24, ['nomedoprojeto']],
            ],
            'relatorios' => [
                'titulo'    => ['Título', true, 'Nome do relatório', 'Relatório mensal de março', 34, ['nome', 'relatorio', 'nomedorelatorio', 'assunto']],
                'projeto'   => $projeto,
                'nucleo'    => ['Núcleo', false, 'Em branco, vale para o projeto todo', 'Vila Nova', 24, ['nomedonucleo', 'turma', 'polo']],
                'inicio'    => ['Início do período', true, 'Data, ou só o mês', '01/03/2025', 18, ['inicio', 'datainicio', 'periodo', 'mes', 'competencia', 'de', 'datainicial']],
                'fim'       => ['Fim do período', false, 'Em branco, vale o fim do mês', '31/03/2025', 18, ['fim', 'datafim', 'ate', 'termino', 'datafinal']],
                'alunos'    => ['Alunos atendidos', false, 'Só o número', '38', 18, ['alunos', 'atendidos', 'numerodealunos', 'inscritos', 'beneficiarios', 'totaldealunos']],
                'aulas'     => ['Aulas realizadas', false, 'Só o número', '12', 18, ['aulas', 'numerodeaulas', 'aulasdadas', 'totaldeaulas']],
                'resumo'    => ['Resumo', false, 'O texto principal do relatório', 'Turma completa, com festival no fim do mês', 60, ['texto', 'descricao', 'conteudo', 'observacoes', 'atividades', 'avaliacao']],
            ],
        };
    }

    // ── Arquivo modelo ────────────────────────────────────────────────────────

    /** Opções da setinha de cada coluna. $nomes: nomes já cadastrados que a pessoa pode usar. */
    public static function modelo(string $tipo, array $nomes): XlsxWriter
    {
        $x = new XlsxWriter();
        $fixas = [
            'uf' => array_keys(self::UFS), 'parentesco' => Aluno::PARENTESCOS, 'imagem' => ['Sim', 'Não'],
            'cargo' => ['Professor', 'Monitor', 'Coordenador de Núcleo', 'Coordenador de Projeto', 'Coordenador Geral', 'Presidente', 'Colaborador'],
            'dia' => ['Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 'Domingo'],
        ];
        $ajuda = [];
        foreach (self::abas($tipo) as $aba) {
            $listas = $titulos = $larguras = []; $i = 0;
            foreach (self::colunas($aba) as $chave => [$titulo, $obrig, $como, $exemplo, $largura]) {
                $titulos[]  = $titulo . ($obrig === true ? ' *' : '');
                $larguras[] = $largura;
                $opcoes = $chave === 'situacao'
                    ? ['alunos' => ['Ativo', 'Inativo', 'Lista de espera'], 'equipe' => ['Ativo', 'Inativo']][$aba] ?? ['Ativo', 'Encerrado']
                    : $fixas[$chave] ?? ($tipo === 'completo' ? [] : ($nomes[$chave] ?? []));
                if ($opcoes) $listas[$i] = array_slice($opcoes, 0, 1000);
                $ajuda[] = [self::TIPOS[$aba][0], $titulo, $obrig === true ? 'Sim' : ($obrig === 'ref' ? 'Só se houver mais de uma opção' : 'Não'), $como, $exemplo];
                $i++;
            }
            $x->addSheet(self::TIPOS[$aba][0], $titulos, [], $larguras, $listas);
        }
        return $x->addSheet('Como preencher', ['Aba', 'Coluna', 'Obrigatória', 'Como preencher', 'Exemplo'], $ajuda, [22, 26, 20, 60, 36]);
    }

    /** Texto pronto para colar no ChatGPT, Claude ou Gemini junto com o documento da pessoa. */
    public static function textoIa(string $tipo): string
    {
        $abas = self::abas($tipo);
        $t  = "Preciso transformar os dados que envio junto em uma planilha do Excel (.xlsx), para importar em um sistema que só aceita este formato.\n\n";
        $t .= count($abas) > 1
            ? "Crie um arquivo .xlsx para eu baixar, com as abas abaixo, com estes nomes. Se não houver dados para uma aba, deixe só os títulos.\n"
            : "Crie um arquivo .xlsx para eu baixar, com uma aba chamada \"" . self::TIPOS[$abas[0]][0] . "\".\n";
        foreach ($abas as $aba) {
            $t .= "\nABA \"" . self::TIPOS[$aba][0] . "\"\nA linha 1 tem exatamente estes títulos, nesta ordem:\n" . implode(' | ', array_column(self::colunas($aba), 0)) . "\nComo preencher:\n";
            foreach (self::colunas($aba) as [$titulo, $obrig, $como, $exemplo]) $t .= "- $titulo" . ($obrig === true ? ' (obrigatório)' : '') . ": $como. Exemplo: $exemplo\n";
        }
        return $t . "\nREGRAS\n"
            . "1. Use só o que está nos meus dados. Não invente, não complete e não adivinhe nada. O que não existir fica em branco.\n"
            . "2. Um registro por linha, a partir da linha 2. Sem linha de título, sem total, sem células mescladas, sem cor.\n"
            . "3. Datas como dia/mês/ano, com 4 números no ano. Horas como 14:00. Telefone com DDD.\n"
            . "4. Telefone, CEP e datas gravados como texto.\n"
            . "5. Escreva o nome do mesmo projeto, núcleo ou pessoa sempre igual em todas as linhas e abas.\n"
            . "6. Leve todos os registros, sem resumir e sem pular nenhum. Se forem muitos, faça em partes.\n"
            . "7. No fim, diga quantos registros havia nos meus dados, quantos estão na planilha e quais ficaram com dúvida, para eu conferir.\n";
    }

    // ── Leitura do que a pessoa enviou ────────────────────────────────────────

    /** @return array{abas: array<string, array>, avisos: string[]} aba => linha do Excel => chave => texto */
    public static function ler(string $arquivo, string $nome, string $tipo): array
    {
        $folhas = array_values(array_filter(
            Planilha::ler($arquivo, $nome, self::MAX_LINHAS),
            fn($f) => $f['linhas'] && !in_array(Planilha::chave($f['nome']), ['comopreencher', 'listas', 'leiaprimeiro', 'instrucoes', 'exemplo'], true)
        ));
        if (!$folhas) throw new RuntimeException('A planilha está vazia. Preencha a partir da segunda linha e envie de novo.');

        $abas = []; $avisos = [];
        if ($tipo !== 'completo') {
            // Uma parte só: vale a aba que mais se parece com o modelo.
            $melhor = null;
            foreach ($folhas as $f) {
                $c = self::cabecalho($f['linhas'], $tipo);
                if ($c && (!$melhor || $c['acertos'] > $melhor[1]['acertos'])) $melhor = [$f, $c];
            }
            if (!$melhor) self::semTitulos($tipo);
            foreach ($folhas as $f) if ($f !== $melhor[0] && count($folhas) > 1) $avisos[] = "A aba \"{$f['nome']}\" não foi usada.";
            $abas[$tipo] = self::extrair($melhor[0]['linhas'], $melhor[1], $tipo, $avisos, '');
        } else {
            foreach ($folhas as $f) {
                $aba = self::abaPeloNome($f['nome'], self::abas('completo'));
                if (!$aba || isset($abas[$aba])) { $avisos[] = 'A aba "' . ($f['nome'] ?: 'sem nome') . '" não foi usada: o nome não é de nenhuma aba do modelo, ou ela está repetida.'; continue; }
                $c = self::cabecalho($f['linhas'], $aba);
                if (!$c) self::semTitulos($aba);
                $abas[$aba] = self::extrair($f['linhas'], $c, $aba, $avisos, "Aba {$f['nome']}: ");
            }
            // A ordem importa: o núcleo precisa do projeto, o aluno precisa do núcleo.
            $abas = array_filter(array_replace(array_fill_keys(self::abas('completo'), []), $abas));
        }
        $total = array_sum(array_map('count', $abas));
        if (!$total) throw new RuntimeException('Encontrei os títulos, mas nenhuma linha preenchida abaixo deles.');
        if ($total > self::MAX_LINHAS) throw new RuntimeException('A planilha tem mais de ' . self::MAX_LINHAS . ' linhas. Divida em partes e envie uma de cada vez.');
        return ['abas' => $abas, 'avisos' => $avisos];
    }

    private static function abaPeloNome(string $nome, array $abas): ?string
    {
        $k = Planilha::chave($nome);
        foreach ($abas as $aba) {
            if (in_array($k, [$aba, Planilha::chave(self::TIPOS[$aba][0]), ...self::NOMES_ABA[$aba]], true)) return $aba;
        }
        return null;
    }

    /** Procura nas 15 primeiras linhas a que tem os títulos. Aceita ordem trocada e títulos parecidos. */
    private static function cabecalho(array $linhas, string $aba): ?array
    {
        $defs = self::colunas($aba);
        $de = [];
        foreach ($defs as $chave => $d) foreach ($d[5] as $s) $de[$s] ??= $chave;
        foreach ($defs as $chave => $d) $de[Planilha::chave($d[0])] = $chave; // o título do modelo sempre ganha
        $melhor = null; $vistas = 0;
        foreach ($linhas as $n => $cols) {
            if (++$vistas > 15) break;
            $mapa = []; $sobra = [];
            foreach ($cols as $i => $t) {
                $k = $de[Planilha::chave(preg_replace('/\(.*?\)|\*/u', '', $t))] ?? null;
                if ($k && !in_array($k, $mapa, true)) $mapa[$i] = $k; else $sobra[] = $t;
            }
            if (count($mapa) > ($melhor['acertos'] ?? 0)) $melhor = ['linha' => $n, 'mapa' => $mapa, 'sobra' => $sobra, 'acertos' => count($mapa)];
        }
        if (!$melhor) return null;
        $primeira = array_key_first(array_filter($defs, fn($d) => $d[1] === true));
        return in_array($primeira, $melhor['mapa'], true) ? $melhor : null;
    }

    private static function extrair(array $linhas, array $c, string $aba, array &$avisos, string $onde): array
    {
        $faltam = [];
        foreach (self::colunas($aba) as $chave => [$titulo, $obrig]) if ($obrig === true && !in_array($chave, $c['mapa'], true)) $faltam[] = "\"$titulo\"";
        if ($faltam) throw new RuntimeException(($onde ?: 'Na planilha, ') . (count($faltam) > 1 ? 'faltam as colunas ' : 'falta a coluna ') . implode(', ', $faltam) . '. Baixe o modelo e use os mesmos títulos na primeira linha.');
        if ($c['sobra']) $avisos[] = $onde . (count($c['sobra']) > 1 ? 'colunas que não foram usadas: ' : 'coluna que não foi usada: ') . implode(', ', array_slice($c['sobra'], 0, 12)) . '.';
        $dados = [];
        foreach ($linhas as $n => $cols) {
            if ($n <= $c['linha']) continue;
            $l = [];
            foreach ($c['mapa'] as $i => $chave) if (($cols[$i] ?? '') !== '') $l[$chave] = Security::sanitize($cols[$i]);
            if (array_filter($l, fn($v) => $v !== '')) $dados[$n] = $l;
        }
        return $dados;
    }

    private static function semTitulos(string $aba): never
    {
        $obrig = array_filter(self::colunas($aba), fn($d) => $d[1] === true);
        throw new RuntimeException('Não encontrei os títulos das colunas de ' . self::TIPOS[$aba][0] . '. A primeira linha precisa ter ao menos: ' . implode(', ', array_column($obrig, 0)) . '. Baixe o modelo e copie seus dados para ele.');
    }
}
