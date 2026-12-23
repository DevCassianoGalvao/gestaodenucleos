# Plano de ação — Gestão de Núcleos

23/12/2026. Fontes: três áudios do gestor, relatório de dezembro do núcleo Amparo, Edital 005/2026, conversa do gestor com o ChatGPT e análise do código.

## O que o gestor pediu

1. **Padrão único de relatório.** Hoje cada professor entrega de um jeito.
2. **Acompanhamento pela equipe administrativa:** ver o que cada professor já fez e o que falta.
3. **Provas claras** de que as aulas acontecem conforme o projeto aprovado. A consultoria já cobrou isso.
4. **Metas visíveis para o professor:** 10 núcleos, 50 pessoas em cada, e se a frequência está boa.
5. **Recuperar o passado:** montar o histórico do Amparo desde o início, com fotos e presenças que a equipe vai enviar.
6. **Daqui para a frente, automático:** o professor entra no dia e horário da aula e registra.

## O que o relatório atual não prova

O relatório do Amparo tem capa, 4 fotos de atividade, textos, 4 fotos de reunião e campos de assinatura.

| Falta hoje | De onde virá no sistema |
|---|---|
| Data, horário e local de cada foto e aula | Aula, check-in e foto |
| Quantos alunos participaram | Chamada |
| Inscritos e frequência contra a meta de 50 | Alunos + metas do termo |
| Aulas previstas contra realizadas | Cronograma |
| Atividades por semana (a capa promete, o texto é do mês todo) | Registro de atividades |
| Assinatura de fato (só há os nomes) | Envio e aprovação com usuário, data e hora |

## Como cada projeto terá sua própria regra

Cada Termo de Fomento terá uma configuração, editável pelo administrador:

- **Metas:** núcleos, beneficiários por núcleo, frequência mínima, aulas e horas.
- **Modelos de relatório:** quais seções entram, em que ordem, periodicidade, quem preenche e quem aprova.
- **Exigências:** quantidade mínima de fotos, textos e documentos, obrigatórios ou não.
- **Prazos:** relatórios e prestação de contas, com alerta.

As seções virão de uma lista pronta (identificação, metas, aulas, frequência, atividades por semana, fotos, reunião de planejamento, texto livre, assinaturas). Assim há liberdade sem perder o padrão. Relatório aprovado fica congelado: mudar o modelo depois não altera os antigos.

## Etapas

### Etapa 0 — Identidade (feita)
- [x] Retirar menções ao deputado da tela de login, menu, e-mails e dados de exemplo.

### Etapa 1 — Segurança dos registros, antes de entregar qualquer senha (feita)
- [x] Foto sem corte, com o arquivo original guardado.
- [x] Permitir a chamada após o fim da aula, dentro de um prazo configurável por projeto.
- [x] Fixar o fuso horário de Brasília.
- [x] Permitir que o monitor registre presença e fotos.
- [x] Permitir mais de um professor no núcleo e mais de um núcleo por professor.
- [x] Limitar a tela Equipe ao escopo do gestor.
- [x] Exigir login para abrir fotos e documentos.
- [x] Trocar senhas padrão e de demonstração; corrigir a instalação e o teste quebrado.

**Pronto quando:** uma aula completa funciona no celular, com check-in, chamada, atividade e foto íntegra.

### Etapa 2 — Metas e regras por projeto (feita)
- [x] Completar o termo: concedente, processo, valor, vigência, primeiro repasse e aditivos.
- [x] Criar metas, modelos de relatório, exigências e prazos.
- [x] Mostrar ao professor um painel com inscritos, frequência e aulas contra a meta.
- [x] Separar "sem registro" de "0% de presença" e corrigir a contagem de aulas previstas, que hoje ignora as já realizadas.

**Pronto quando:** dois projetos com regras diferentes convivem sem mexer no código.

### Etapa 3 — Relatório mensal padrão (feita; falta o gestor aprovar o formato)
- [x] O sistema monta o relatório com os dados do mês; o professor só escolhe fotos e completa os textos.
- [x] Impedir o envio se faltar exigência, dizendo o que falta.
- [x] Fluxo: rascunho → enviado → devolvido com comentário ou aprovado.
- [x] Gerar PDF igual para todos, com a marca do projeto.
- [x] Painel da equipe administrativa: núcleos em dia, atrasados e pendentes.

**Pronto quando:** o relatório do Amparo sai do sistema e o gestor aprova o formato.

### Etapa 4 — Histórico do Amparo (tela feita; falta o material)
- [x] Tela para a equipe lançar aulas, presenças e fotos antigas.
- [x] Marcar tudo como "lançado posteriormente", com autor e data real do lançamento.
- [ ] Gerar os relatórios desde o início e repetir nos outros 9 núcleos.

Só entra o que tiver comprovação. Aula sem prova fica como lacuna, nunca preenchida por estimativa.

### Etapa 5 — Consolidação e prestação de contas (feita)
- [x] Relatório bimestral da coordenação, reunindo os 10 núcleos.
- [x] Relatório de Execução do Objeto: metas previstas contra alcançadas, com justificativas.
- [x] Alertas de prazo e pacote de documentos para envio ao Ministério.

### Etapa 6 — Equipe, pagamentos e pesquisa (feita)
- [x] Documentos da equipe, com aviso das certidões que o edital manda renovar a cada 6 meses.
- [x] Pagamentos: contrato, RPA ou nota fiscal e comprovante.
- [x] Demais despesas, entrega de uniformes e pesquisa de satisfação.

## Lançamento

Antes de liberar as senhas:

- Rodar `php database/migrate.php` no servidor, com cópia do banco feita antes.
- Cadastrar no cPanel o cron diário `cron/notificar_prazos.php` e conferir a chave de e-mail (Brevo).
- Dar à equipe as permissões novas, na tela Equipe.
- Em cada projeto: completar o termo, cadastrar metas e criar os modelos de relatório.
- Conferir se o nome do instituto no banco de produção ainda é o antigo e trocar as senhas de demonstração.

1. Etapas 1 a 3 prontas.
2. Piloto só com o Amparo: professor, monitor e equipe administrativa.
3. Ajustes e liberação para os outros 9 núcleos.

A Etapa 4 pode correr em paralelo assim que o material chegar.

## Pontos para confirmar com o gestor

**Urgente**
1. **Data do primeiro repasse.** Segundo a pesquisa do gestor, a prestação anual vence 30 dias após 12 meses do primeiro repasse. Com o termo assinado em 19/11/2025, esse prazo pode vencer a partir de 19/12/2026, ou seja, já pode estar correndo ou vencido. Confirmar a data e a regra com a consultoria.
2. **Termo de Fomento e plano de trabalho aprovado.** O arquivo recebido é o edital de contratação, não o termo. Sem eles, as metas não são oficiais.

**Divergências nos documentos**
3. **Início das aulas:** o relatório de dezembro fala em "quarto mês"; a conversa fala em oito meses.
4. **Carga horária:** o edital prevê 20h por semana; o relatório mensal informa 20h, sem dizer se é por semana ou no mês.
5. **Público:** o edital fala em "crianças e jovens"; as fotos do Amparo mostram principalmente adultos.
6. **Fim da vigência:** 19/03/2027 no Diário Oficial ou 13/05/2027, se houver aditivo.

**Regras a definir**
7. Até quando o professor pode lançar a chamada? Sugestão: até o fim do dia seguinte.
8. Mínimo de fotos por aula e frequência mínima esperada.
9. Quem aprova o relatório mensal e quem aprova o bimestral?
10. A aprovação no sistema basta ou o instituto exige assinatura em papel ou digital?

**Material a receber:** fotos e presenças do Amparo, logo do projeto em boa qualidade e o modelo de ofício citado no áudio ("sistema do Friburgo no mapa").

## Cuidados com a conversa do ChatGPT

- Os números do Amparo (45 inscritos, 32 ativos, 7 de 8 aulas, 40h) são ilustrativos. Não usar.
- Valores, prazos legais, emenda e prorrogação vieram de pesquisa do ChatGPT e não foram conferidos por nós nas fontes oficiais.
- A meta de 50 pessoas por núcleo foi confirmada pelo gestor em áudio; falta conferir no plano de trabalho.
