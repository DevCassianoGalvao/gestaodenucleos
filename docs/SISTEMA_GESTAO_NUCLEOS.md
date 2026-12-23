# Sistema de Gestão de Núcleos — Documentação

Última atualização: refatoração multi-instituto (institutos → projetos → termos de fomento → núcleos → equipe → cronograma → aulas → chamadas → atividades → evidências → relatórios → prestação de contas).

## 1. Arquitetura

PHP puro (sem framework), MVC manual:

- **Front controller**: `public/index.php` — roteamento por array associativo (`$routes['GET'|'POST'][padrão] = [Controller, método]`), sem classe Router dedicada.
- **Models**: não existem classes de entidade — acesso a dados é direto via `Database::getInstance()` (PDO singleton) dentro de cada controller.
- **Views**: `app/views/**/*.php`, padrão `ob_start()`/`$content`/`require layouts/app.php` (sem template engine).
- **Banco**: MySQL 8 / MariaDB, `database/schema.sql` (instalação nova) + `database/aplicar_migrations.php` (script idempotente que roda a cada deploy via `.cpanel.yml` — verifica o que já existe antes de alterar, nunca duplica, nunca falha em rodar de novo).
- **Deploy**: cPanel Git™ Version Control, repo clonado direto na doc root. `.cpanel.yml` roda `aplicar_migrations.php` automaticamente a cada "Deploy HEAD Commit" — não precisa de terminal nem phpMyAdmin pra atualizar o banco.

## 2. Hierarquia de dados

```
Instituto
 └─ Projeto (instituto_id obrigatório)
     ├─ Termo de Fomento (número, período, status, anexos)
     ├─ Checklist configurável (projeto_requisitos — infraestrutura pronta, exigências reais pendentes)
     └─ Núcleo (projeto_id — instituto vem por herança via join, sem coluna redundante)
         ├─ Alunos (inscritos)
         ├─ Grade de horários / Cronograma (grade_horarios — professor_id, dia, horário)
         ├─ Aulas previstas (aulas_previstas — snapshot gerado do cronograma, nunca reescrito retroativamente)
         ├─ Chamadas + presenças (chamadas, chamada_presencas, chamada_presenca_historico)
         ├─ Atividades diárias + evidências (atividades, atividade_evidencias)
         ├─ Check-ins de geolocalização (checkins)
         └─ Depoimentos (depoimentos)
```

Toda tabela operacional (chamadas, aulas_previstas, atividades, checkins, depoimentos, alunos, grade_horarios) tem `nucleo_id` — esse é o ponto de escopo usado em todo o sistema; institutos e projetos são resolvidos por join a partir dele.

## 3. Permissões (o que o usuário pode fazer)

Tabelas: `permissoes` (catálogo de ~35 chaves, ex. `nucleos.editar`, `chamadas.corrigir`) e `usuario_permissoes` (concessões por usuário). Motor em `app/helpers/Permissao.php`:

```php
Permissao::has($usuarioId, 'nucleos.editar'): bool   // super_admin sempre true
Permissao::requer('nucleos.editar');                  // 403 se não tiver
```

Cada controller administrativo chama `Auth::requireAdminArea()` (super_admin OU gestor autenticado) **e** `Permissao::requer('modulo.acao')` — nunca só um dos dois. A interface (sidebar, botões) também respeita a permissão, mas isso é só UX: a proteção real é sempre no servidor.

## 4. Escopos (onde o usuário pode atuar)

Tabela `escopos_usuario` (tipo: `instituto`|`projeto`|`nucleo`, referencia_id). Motor em `app/helpers/Escopo.php`, com herança de cima pra baixo:

```php
Escopo::nucleosPermitidos($usuarioId): array   // IDs de núcleo que o usuário enxerga
Escopo::whereIn($ids, 'n.id'): [sql, params]    // pra injetar em qualquer query existente
```

Escopo de instituto → libera todos os projetos e núcleos dele. Escopo de projeto → libera todos os núcleos dele. Escopo de núcleo → só aquele núcleo. Professores tradicionais (via `nucleo_professores`) continuam funcionando sem precisar de linha em `escopos_usuario` — o motor consulta essa tabela como fallback de compatibilidade.

Toda tela administrativa filtra queries com `Escopo::whereIn(...)`, e toda ação sobre um registro específico (editar, excluir, cancelar) verifica `Escopo::podeAcessarX(...)` antes de agir — nunca confia só no ID vir "certo" da URL.

## 5. Usuários e hierarquia

`usuarios.perfil`: `super_admin` | `gestor` | `professor` | `aluno`.
`usuarios.cargo` (só rótulo organizacional, quem manda é permissão+escopo): `presidente`, `coordenador_geral`, `coordenador_projeto`, `coordenador_nucleo`, `professor`, `monitor`, `colaborador`.

Cadastro de equipe em `/admin/professores` (tela "Equipe"). Regras de hierarquia (Etapa 9-10), aplicadas em `AdminProfessoresController`:

- Só super_admin pode atribuir o cargo `presidente`.
- Presidente/coordenador geral podem criar/editar coordenadores de projeto/núcleo, professores, monitores, colaboradores.
- Coordenador de projeto/núcleo só cria/edita professores, monitores, colaboradores.
- **Nunca** dá pra conceder a outra pessoa uma permissão ou escopo que você mesmo não tem — `Permissao::salvar()` e `Escopo::salvar()` filtram automaticamente qualquer tentativa de escalonamento, mesmo que alguém manipule o formulário manualmente.
- Ninguém edita/inativa um cargo igual ou superior ao próprio (`podeGerenciar()`), exceto super_admin.

A tela Equipe só mostra quem atua dentro do escopo de quem consulta (`Escopo::filtroPessoas()`). Se a pessoa também atua fora dele, os vínculos externos são preservados e e-mail, senha e inativação ficam com o super_admin.

Cargo `professor`: os núcleos marcados viram `nucleo_professores` e definem onde ele registra aulas. Pode haver vários professores no núcleo e vários núcleos por professor. Cargo `monitor`: registra chamada, atividade, fotos e check-in nos núcleos do escopo dele, sempre em nome do professor da aula (`professor_id` = responsável, `registrado_por` = quem digitou). Ver `app/helpers/Operacional.php`.

## 6. Cronograma e aulas

Igual à sessão anterior desta refatoração (não mudou): `grade_horarios` é a regra recorrente; `aulas_previstas` é a ocorrência concreta, gerada por cron (`cron/processar_cronograma.php`) ou lazy no acesso do professor, e nunca reescrita quando o cronograma muda depois. Status: `prevista` → `realizada`/`justificativa_pendente` → (`justificada`/`cancelada`). Só quem tem `cronograma.administrar` mexe no cronograma — professor nunca edita o próprio horário.

**Prazo da chamada:** `projetos.prazo_chamada_dias` (0 = só no próprio dia, 1 = até o fim do dia seguinte, padrão 1). Dentro do prazo a aula continua `prevista` e pode ser lançada; depois vira `justificativa_pendente`. Cada chamada comprova uma única aula. Datas e horários usam o fuso `America/Sao_Paulo`, fixado em `app/models/Database.php`.

## 7. Chamada, correção e histórico

`chamadas` + `chamada_presencas` (presença por aluno). Correção de presença só com permissão `chamadas.corrigir` (tela `/admin/chamadas/{id}`), sempre gera linha em `chamada_presenca_historico` (de/para/quem/quando) e no `audit_log`.

## 8. Fluxo sem internet (Etapa 15-16)

Justificativa de ausência ganhou `tipo` (sem_internet, chuva, problema_local, imprevisto, outro). Quando `tipo=sem_internet`:

1. Professor envia a justificativa normalmente (libera o bloqueio operacional).
2. No histórico de justificativas aparece "Lançar chamada" pra aquela aula específica.
3. `/professor/frequencia/nova?retroativa={aula_prevista_id}` — a **data é travada** na data real da aula (nunca confia em input do usuário), permite anexar fotos de evidência (`Upload::evidencias`) e, ao salvar, marca `chamadas.registrado_retroativamente=1` + vincula `justificativa_ausencia_id`.
4. Data da aula (`data_aula`), data real do lançamento (`criado_em`, sempre o timestamp real do servidor) e motivo ficam todos preservados e distintos — nunca se falsifica quando o lançamento aconteceu de verdade.

## 9. Evidências geolocalizadas

Cada foto é guardada duas vezes: o **arquivo original intacto** em `uploads/originais/` (`arquivo_original`) e uma cópia WebP para tela, sem corte (`arquivo_path`). Limite de 20 MB por foto; se uma foto do lote falhar, nada é gravado e a pessoa é avisada. `Upload::image()`, com recorte quadrado, é só para foto de perfil e logo.

Arquivos em `/uploads` exigem login e escopo: o `.htaccess` manda tudo para `ArquivoController`.

O app externo do professor já grava data/hora/latitude/longitude na própria imagem, o sistema não tenta extrair nem alterar esses metadados. `atividade_evidencias.latitude/longitude/capturado_em` existem no schema pra uso futuro se algum dia for necessário ler EXIF, mas hoje ficam `NULL` (infra pronta, não usada — evita inventar parsing de EXIF sem necessidade real).

## 10. Check-in geolocalizado (auditado, já existia)

`CheckinController::store()` — validação sempre no backend (Haversine, raio fixo de 200m), nunca confia no frontend. Status: `dentro_raio`/`fora_raio`/`sem_coordenadas`. Agora também salva `precisao_m` (accuracy do GPS do navegador, quando disponível).

## 11. Atividades diárias e checklist configurável

`/professor/atividades` — professor registra o que aconteceu (data, horário, descrição, observações, fotos). O checklist do projeto (`/admin/projetos/{id}/requisitos`, configurado pelo admin) aparece como guia informativo na tela de registro — **nunca bloqueia**, porque as exigências reais de cada projeto (Futebol, Transformando Vidas, Vida em Movimento etc.) ainda não foram definidas pelos responsáveis.

## 12. Relatórios e Prestação de Contas

- `/admin/relatorios` — landing que organiza Inscritos (novo, consolidado por Instituto→Projeto→Núcleo), Frequência (novo, exportável em CSV), e linka pro que já existe (Aulas, Check-ins, Monitoramento, Exportação de alunos) sem duplicar.
- `/admin/prestacao-contas`: por termo de fomento, reúne números por núcleo, metas, situação dos relatórios e anexos do período, com impressão e pacote ZIP.

### Metas, relatórios e prestação por projeto

Cada projeto define suas regras, sem mexer no código:

- **Termo** (`/admin/termos/{id}`): concedente, processo, valor, primeiro repasse, aditivos, metas e prazos.
- **Modelos de relatório** (`/admin/projetos/{id}/modelos`): por núcleo ou do projeto todo, com periodicidade, prazo, mínimo de fotos e seções próprias. Modelos prontos: mensal, bimestral e Relatório de Execução do Objeto.
- **Relatório** (`/relatorios`): os números vêm de `RelatorioDados`, sempre dos registros. Fluxo rascunho, enviado, devolvido ou aprovado. O PDF usa FPDF (`app/lib/fpdf`).
- **Consolidado e pacote** (`/admin/prestacao-contas/{termo}`): o ZIP traz anexos do termo, relatórios aprovados, planilhas, fotos originais, pagamentos (só para quem tem `despesas.visualizar`) e um LEIA-ME com o que está faltando.

"Sem registro" nunca vira 0%. Aula fora do cronograma aparece como extra e não encobre aula que faltou.

### Aulas antigas

`/admin/historico` (`historico.lancar`) lança aulas dadas antes do sistema. Foto e origem da comprovação são obrigatórias. O lançamento fica marcado com autor e data real, e não entra em período com relatório já enviado ou aprovado. Dias da grade sem prova, anteriores ao primeiro uso do sistema no núcleo, aparecem como lacuna. Participante fora do cadastro entra como inativo.

### Prazos

`app/helpers/Alertas.php` reúne prazos do termo, relatórios atrasados e certidões a vencer, dentro do escopo de cada pessoa. Aparece no Dashboard e em Relatórios. `cron/notificar_prazos.php`, uma vez por dia, envia e-mail 30, 7, 3 e 1 dia antes, no dia, um dia depois e a cada 7 dias de atraso.

### Equipe, pagamentos, uniformes e pesquisa

| Tela | Permissão | Observação |
|---|---|---|
| `/admin/documentos` | `documentos.visualizar`, `documentos.editar` | Certidão vence em 6 meses, salvo outra validade |
| `/admin/despesas` | `despesas.visualizar`, `despesas.editar` | Só para quem tem o projeto inteiro no escopo |
| `/entregas` | professor, monitor ou `entregas.editar` | Uniformes e materiais por aluno |
| `/admin/pesquisas` | `pesquisas.editar` | Link público `/pesquisa/{token}`, resposta sem nome |

## 13. Auditoria

`audit_log` registra usuário, ação, tabela, registro, IP, user-agent, e agora também `dados_anteriores`/`dados_novos` (JSON) para correções sensíveis (ex. correção de presença). `Security::auditLog()` aceita esses dois parâmetros extras opcionalmente — chamadas antigas continuam funcionando sem eles.

## 14. Arquivos principais

- `app/helpers/Permissao.php`, `app/helpers/Escopo.php` — motor de permissões e escopo.
- `app/controllers/Admin{Institutos,Projetos,Nucleos,Professores,TermosFomento,ProjetoRequisitos,Cronograma,Aulas,Chamadas,Monitor,Checkins,Exportacao,Relatorios,PrestacaoContas,Depoimentos,Evidencias}Controller.php`
- `app/controllers/Professor{Agenda,Frequencia,Atividades,Alunos}Controller.php`, `JustificativaController.php`
- `database/aplicar_migrations.php` — schema completo, idempotente.
- `database/test_cronograma.php`, `database/test_multi_instituto.php` — testes (CLI, transação com rollback, seguros contra o banco de produção).

## 15. Como rodar os testes

```bash
php database/test_cronograma.php
php database/test_multi_instituto.php
```

Ambos rodam dentro de uma transação e sempre fazem ROLLBACK no final — nunca alteram dados reais, seguros de rodar em produção quantas vezes quiser.

## 16. Senhas

`/senha` permite a qualquer pessoa logada trocar a própria senha. Quem entra com uma senha padrão conhecida (`Security::ehSenhaPadrao()`) é obrigado a trocar antes de usar o sistema. `database/seed.php` sorteia senhas, recusa produção e só apaga dados com `--force`.
