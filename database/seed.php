<?php
/**
 * Seed de dados de teste — Gestão de Núcleos (só para ambiente local)
 *
 *   php database/seed.php           banco vazio
 *   php database/seed.php --force   APAGA tudo e recria os dados de teste
 *
 * As senhas são sorteadas e mostradas no final. Para escolher uma só para
 * todos: SEED_SENHA='...' php database/seed.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__));
require_once ROOT_PATH . '/config/config.php';
require_once ROOT_PATH . '/app/models/Database.php';

if (defined('APP_ENV') && APP_ENV === 'production') {
    exit("RECUSADO: o seed apaga todos os dados e APP_ENV é production.\n");
}

$db = Database::getInstance();

if ((int) $db->query("SELECT COUNT(*) FROM usuarios")->fetchColumn() > 0 && !in_array('--force', $argv ?? [], true)) {
    exit("RECUSADO: o banco já tem usuários. Para APAGAR tudo e recriar os dados de teste, use --force.\n");
}

$senhaFixa  = getenv('SEED_SENHA') ?: null;
$senhaAdmin = $senhaFixa ?? bin2hex(random_bytes(6));
$senhaProf  = $senhaFixa ?? bin2hex(random_bytes(6));
$senhaAluno = $senhaFixa ?? bin2hex(random_bytes(6));

echo "=== Seed — Gestão de Núcleos ===\n\n";

// ─── Helpers ─────────────────────────────────────────────────────────────────

function insert(PDO $db, string $table, array $data): int
{
    $cols    = implode(', ', array_map(fn($c) => "`$c`", array_keys($data)));
    $holders = implode(', ', array_fill(0, count($data), '?'));
    $stmt    = $db->prepare("INSERT INTO `$table` ($cols) VALUES ($holders)");
    $stmt->execute(array_values($data));
    return (int) $db->lastInsertId();
}

function h(string $plain): string
{
    return password_hash($plain, PASSWORD_BCRYPT, ['cost' => 12]);
}

function ok(string $msg): void { echo "  ✓ $msg\n"; }

// ─── Limpeza (ordem inversa das FKs) ─────────────────────────────────────────

$db->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach ([
    'pesquisa_respostas','pesquisas','entregas','despesas','equipe_documentos','prazos',
    'relatorio_eventos','relatorio_fotos','relatorios','relatorio_modelos','termo_metas','termo_aditivos',
    'audit_log','login_attempts','notificacoes_log',
    'forum_posts','forum_topicos','comunicados','materiais',
    'depoimentos','atividade_evidencias','atividades','projeto_requisitos',
    'chamada_presenca_historico','justificativas_ausencia','aulas_previstas',
    'grade_horarios','chamada_presencas','chamadas','checkins',
    'termo_fomento_anexos','termos_fomento',
    'usuario_permissoes','escopos_usuario',
    'convites','alunos','nucleo_professores','nucleos','projetos','institutos','usuarios',
] as $t) {
    $db->exec("TRUNCATE TABLE `$t`");
}
$db->exec('SET FOREIGN_KEY_CHECKS = 1');
ok("Tabelas limpas");

// ─── Super Admin ──────────────────────────────────────────────────────────────

$adminId = insert($db, 'usuarios', [
    'nome'       => 'Cassiano Galvão',
    'email'      => 'cassianogalvao2020@gmail.com',
    'senha_hash' => h($senhaAdmin),
    'perfil'     => 'super_admin',
    'status'     => 'ativo',
]);
ok("Super Admin criado  →  cassianogalvao2020@gmail.com / $senhaAdmin  (id=$adminId)");

// ─── Institutos ───────────────────────────────────────────────────────────────

$inst1 = insert($db, 'institutos', [
    'nome'             => 'Instituto Exemplo',
    'descricao'        => 'Instituto responsável pelos projetos sociais e esportivos.',
    'responsavel_nome' => 'Cassiano Galvão',
    'status'           => 'ativo',
]);
ok("Instituto: Instituto Exemplo (id=$inst1)");

// ─── Projetos ─────────────────────────────────────────────────────────────────

$proj1 = insert($db, 'projetos', [
    'instituto_id' => $inst1,
    'nome'      => 'Friburgo em Movimento',
    'descricao' => 'Projeto esportivo multidisciplinar voltado à população de Nova Friburgo e região.',
    'status'    => 'ativo',
]);
ok("Projeto: Friburgo em Movimento (id=$proj1)");

$proj2 = insert($db, 'projetos', [
    'instituto_id' => $inst1,
    'nome'      => 'Judô Infantil',
    'descricao' => 'Formação de atletas de judô na faixa etária de 6 a 14 anos no estado do RJ.',
    'status'    => 'ativo',
]);
ok("Projeto: Judô Infantil (id=$proj2)");

// ─── Núcleos ──────────────────────────────────────────────────────────────────

$nuc1 = insert($db, 'nucleos', [
    'projeto_id' => $proj1,
    'nome'       => 'Friburgo em Movimento — Nova Friburgo',
    'municipio'  => 'Nova Friburgo',
    'estado'     => 'RJ',
    'status'     => 'ativo',
]);
ok("Núcleo: Nova Friburgo (id=$nuc1)");

$nuc2 = insert($db, 'nucleos', [
    'projeto_id' => $proj2,
    'nome'       => 'Judô Infantil — Cardoso Moreira',
    'municipio'  => 'Cardoso Moreira',
    'estado'     => 'RJ',
    'status'     => 'ativo',
]);
ok("Núcleo: Cardoso Moreira (id=$nuc2)");

// ─── Professores ──────────────────────────────────────────────────────────────

$prof1 = insert($db, 'usuarios', [
    'nome'       => 'Ana Paula Ferreira',
    'email'      => 'ana.ferreira@teste.com',
    'senha_hash' => h($senhaProf),
    'telefone'   => '(22) 99001-0001',
    'perfil'     => 'professor',
    'status'     => 'ativo',
]);
insert($db, 'nucleo_professores', ['nucleo_id' => $nuc1, 'usuario_id' => $prof1]);
ok("Professor: Ana Paula Ferreira → Núcleo $nuc1  (id=$prof1, senha: $senhaProf)");

$prof2 = insert($db, 'usuarios', [
    'nome'       => 'Ricardo Santos',
    'email'      => 'ricardo.santos@teste.com',
    'senha_hash' => h($senhaProf),
    'telefone'   => '(22) 99001-0002',
    'perfil'     => 'professor',
    'status'     => 'ativo',
]);
insert($db, 'nucleo_professores', ['nucleo_id' => $nuc2, 'usuario_id' => $prof2]);
ok("Professor: Ricardo Santos → Núcleo $nuc2  (id=$prof2, senha: $senhaProf)");

// ─── Alunos ───────────────────────────────────────────────────────────────────

$alunosNuc1 = [
    ['nome' => 'Lucas Oliveira',    'email' => 'lucas.oliveira@teste.com',    'data_nascimento' => '2010-03-15', 'telefone' => '(22) 99101-0001'],
    ['nome' => 'Mariana Costa',     'email' => 'mariana.costa@teste.com',     'data_nascimento' => '2009-07-22', 'telefone' => '(22) 99101-0002'],
    ['nome' => 'Pedro Henrique',    'email' => 'pedro.henrique@teste.com',    'data_nascimento' => '2011-11-05', 'telefone' => '(22) 99101-0003'],
];

$alunosNuc2 = [
    ['nome' => 'Carla Mendes',      'email' => 'carla.mendes@teste.com',      'data_nascimento' => '2013-01-30', 'telefone' => '(22) 99201-0001'],
    ['nome' => 'Felipe Rodrigues',  'email' => 'felipe.rodrigues@teste.com',  'data_nascimento' => '2012-06-18', 'telefone' => '(22) 99201-0002'],
];

foreach ($alunosNuc1 as $a) {
    $uid = insert($db, 'usuarios', [
        'nome'       => $a['nome'],
        'email'      => $a['email'],
        'senha_hash' => h($senhaAluno),
        'telefone'   => $a['telefone'],
        'perfil'     => 'aluno',
        'status'     => 'ativo',
    ]);
    insert($db, 'alunos', [
        'nucleo_id'        => $nuc1,
        'usuario_id'       => $uid,
        'nome'             => $a['nome'],
        'email'            => $a['email'],
        'telefone'         => $a['telefone'],
        'data_nascimento'  => $a['data_nascimento'],
        'cidade'           => 'Nova Friburgo',
        'status'           => 'ativo',
    ]);
    ok("Aluno: {$a['nome']} → Núcleo $nuc1  (senha: $senhaAluno)");
}

foreach ($alunosNuc2 as $a) {
    $uid = insert($db, 'usuarios', [
        'nome'       => $a['nome'],
        'email'      => $a['email'],
        'senha_hash' => h($senhaAluno),
        'telefone'   => $a['telefone'],
        'perfil'     => 'aluno',
        'status'     => 'ativo',
    ]);
    insert($db, 'alunos', [
        'nucleo_id'        => $nuc2,
        'usuario_id'       => $uid,
        'nome'             => $a['nome'],
        'email'            => $a['email'],
        'telefone'         => $a['telefone'],
        'data_nascimento'  => $a['data_nascimento'],
        'cidade'           => 'Cardoso Moreira',
        'status'           => 'ativo',
    ]);
    ok("Aluno: {$a['nome']} → Núcleo $nuc2  (senha: $senhaAluno)");
}

// ─── Grade de horários de exemplo ────────────────────────────────────────────

$horarios = [
    ['dia_semana' => 1, 'horario_inicio' => '08:00', 'horario_fim' => '09:30'], // Seg
    ['dia_semana' => 3, 'horario_inicio' => '08:00', 'horario_fim' => '09:30'], // Qua
    ['dia_semana' => 5, 'horario_inicio' => '08:00', 'horario_fim' => '09:30'], // Sex
];
foreach ($horarios as $h) {
    insert($db, 'grade_horarios', array_merge(['nucleo_id' => $nuc1, 'professor_id' => $prof1], $h));
    insert($db, 'grade_horarios', array_merge(['nucleo_id' => $nuc2, 'professor_id' => $prof2], $h));
}
ok("Grade de horários: Seg/Qua/Sex 08h–09h30 criada para ambos os núcleos");

// ─── Chamadas de exemplo ──────────────────────────────────────────────────────

$chamada1 = insert($db, 'chamadas', [
    'nucleo_id'    => $nuc1,
    'professor_id' => $prof1,
    'data_aula'    => date('Y-m-d', strtotime('-7 days')),
]);

// Busca alunos do nucleo 1 para adicionar nas presenças
$stmt = $db->prepare("SELECT id FROM alunos WHERE nucleo_id = ?");
$stmt->execute([$nuc1]);
$alunosNuc1Ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

foreach ($alunosNuc1Ids as $i => $aId) {
    insert($db, 'chamada_presencas', [
        'chamada_id' => $chamada1,
        'aluno_id'   => $aId,
        'presente'   => $i < 2 ? 1 : 0, // 2 presentes, 1 ausente
    ]);
}
ok("Chamada de exemplo: Núcleo $nuc1 — " . date('d/m/Y', strtotime('-7 days')));

echo "\n=== Seed concluído com sucesso! ===\n";
echo "\nAcessos de teste:\n";
echo "  Super Admin : cassianogalvao2020@gmail.com  /  $senhaAdmin\n";
echo "  Professor 1 : ana.ferreira@teste.com         /  $senhaProf\n";
echo "  Professor 2 : ricardo.santos@teste.com       /  $senhaProf\n";
echo "  Alunos      : lucas.oliveira@teste.com etc.  /  $senhaAluno\n";
echo "\nSomente para teste local.\n";
