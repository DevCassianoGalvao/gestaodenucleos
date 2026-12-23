<?php
/**
 * Conteúdo da Central de Ajuda (/ajuda).
 *
 * REGRA: mudou uma tela, um botão, um nome ou uma regra do sistema? Atualize aqui no mesmo trabalho
 * e registre em 'novidades'. `php database/test_ajuda.php` acusa tela do menu sem artigo e link quebrado.
 *
 * Cada artigo:
 *   categoria  chave de 'categorias'
 *   titulo     a pergunta, do jeito que a pessoa faria
 *   resumo     uma frase que já responde
 *   para       perfis que enxergam: professor, monitor, gestao, aluno. Sem isso, vale 'perm'
 *   perm       permissões da gestão (basta ter uma). Sem 'para' nem 'perm', todos enxergam
 *   telas      chaves de menu ($activePage) em que o artigo aparece no botão "Ajuda" da tela
 *   passos     passo a passo; **texto** vira negrito
 *   dicas      observações importantes (opcional)
 *   abrir      [caminho, texto do botão] (opcional)
 *   busca      outras palavras que a pessoa pode digitar (opcional)
 */
return [

'categorias' => [
    'comecar'   => ['Primeiros passos',      'play-circle',    'Entrar, senha, menu e como o sistema se organiza'],
    'aulas'     => ['Aulas e chamada',       'list-checks',    'Presença, atividades, fotos, chegada e justificativas'],
    'alunos'    => ['Alunos e uniformes',    'users',          'Cadastro, convite por link e entrega de material'],
    'relatorios'=> ['Relatórios',            'clipboard-text', 'Preencher, enviar, avaliar e acompanhar prazos'],
    'cadastros' => ['Cadastros e equipe',    'buildings',      'Institutos, projetos, núcleos, pessoas e horários'],
    'contas'    => ['Prestação de contas',   'files',          'Termos, metas, documentos, pagamentos e pacote final'],
    'acompanhar'=> ['Acompanhar e consultar','chart-bar',      'Painel, listas, planilhas e atividade da equipe'],
],

// Trechos entre ** que são só destaque, não nome de botão ou campo (o teste não procura nas telas).
'enfase' => ['Marcar presente', 'Marcar ausente', 'foto ou inicial', 'três risquinhos', 'nome de um grupo', 'termo com as metas', 'dia e o horário', 'onde a pessoa atua', 'o que ela pode fazer', 'dias sem registro'],

'novidades' => [
    ['2026-12-23', 'Menu recolhido melhor', 'Agora ele fica estreito de verdade, com o nome embaixo de cada ícone. Toque em um grupo e as opções abrem ao lado.'],
    ['2026-12-23', 'Chamada sem internet', 'Sem sinal no local? Faça a chamada assim mesmo. Ela fica guardada no celular e é enviada quando a internet voltar.'],
    ['2026-12-23', 'Alunos faltando', 'Mostra quem tem 3 faltas seguidas ou mais, com botão para chamar a família no WhatsApp.'],
    ['2026-12-23', 'Ficha completa do aluno', 'Agora guarda responsável, contato de emergência, cuidados de saúde e autorização de uso de imagem.'],
    ['2026-12-23', 'Vagas e lista de espera', 'Cada núcleo pode ter um limite de alunos. Com a turma cheia, quem se cadastra entra na lista de espera.'],
    ['2026-12-23', 'Certificados e declarações', 'Escolha o núcleo e o período e baixe o PDF pronto para imprimir e assinar.'],
    ['2026-12-23', 'Avisos e feriados', 'A coordenação manda recados para a tela inicial e cancela de uma vez as aulas de um feriado.'],
    ['2026-12-23', 'Cores mais claras no Painel', 'Nos gráficos, verde é bom, amarelo pede atenção e vermelho precisa de ação.'],
    ['2026-12-23', 'Meus dados', 'Toque no seu nome, no alto da tela, para mudar seu nome, e-mail, telefone e foto.'],
    ['2026-12-23', 'Menu maior e tela cheia', 'As letras e os ícones do menu cresceram, e no computador as telas agora ocupam a largura toda.'],
    ['2026-12-23', 'Central de Ajuda', 'Explica cada parte do sistema. O botão Ajuda, no alto da tela, abre as explicações da tela em que você está.'],
    ['2026-12-23', 'Menu que recolhe', 'Toque no nome de um grupo para abrir ou fechar. No computador, "Recolher menu" deixa o menu estreito.'],
    ['2026-12-23', 'Painel mais fácil de ler', 'O gráfico diz em uma frase como está a frequência, e tocar em uma situação das aulas abre a lista daquelas aulas.'],
    ['2026-12-23', 'Chamada com o botão sempre à vista', 'O total de presentes e o botão Salvar chamada acompanham a lista enquanto você rola a tela.'],
    ['2026-12-23', 'Nomes mais claros no menu', '"Evidências" virou "Fotos das aulas", "Monitor" virou "Atividade dos professores", "Exportação" virou "Baixar lista de alunos" e, para o professor, "Frequência" virou "Chamadas".'],
],

'artigos' => [

// ─── Primeiros passos ───────────────────────────────────────────────────────
'entrar' => [
    'categoria' => 'comecar', 'titulo' => 'Como entro no sistema?',
    'resumo' => 'Com o e-mail e a senha do seu cadastro.',
    'passos' => ['Abra o endereço do sistema no celular ou no computador.', 'Digite o **e-mail** e a **senha** do seu cadastro. O desenho do olho mostra a senha digitada.', 'Toque em **Entrar**.'],
    'dicas' => ['Depois de 5 tentativas erradas, o acesso fica bloqueado por 15 minutos. Espere e tente de novo com calma.', 'Se o sistema pedir uma senha nova logo ao entrar, é porque a sua era uma senha padrão. Crie a sua para continuar.'],
    'busca' => 'login acesso acessar bloqueado',
],
'senha' => [
    'categoria' => 'comecar', 'titulo' => 'Como troco minha senha?',
    'resumo' => 'Toque no seu nome, no alto à direita, e em "Alterar senha".',
    'passos' => ['Toque na sua **foto ou inicial**, no alto da tela, à direita.', 'Escolha **Alterar senha**.', 'Digite a senha atual e, duas vezes, a senha nova, com pelo menos 8 caracteres.', 'Toque em **Salvar nova senha**.'],
    'dicas' => ['Esqueceu a senha e é da equipe? Peça à coordenação: quem administra a equipe pode criar uma nova no seu cadastro.'],
    'abrir' => ['/senha', 'Alterar minha senha'], 'busca' => 'esqueci mudar recuperar perdi',
],
'meus-dados' => [
    'categoria' => 'comecar', 'titulo' => 'Como mudo meu nome, e-mail ou foto?',
    'resumo' => 'Toque no seu nome, no alto à direita, e em "Meus dados".',
    'passos' => ['Toque na sua **foto ou inicial**, no alto da tela, à direita.', 'Escolha **Meus dados**.', 'Mude o que precisar. Se trocar o e-mail, digite também a sua **Senha atual**.', 'Toque em **Salvar meus dados**.'],
    'dicas' => ['Trocou o e-mail? É com o novo que você entra da próxima vez.', 'Aluno: se o nome estiver errado, peça ao professor para corrigir.'],
    'telas' => ['conta'], 'abrir' => ['/conta', 'Abrir meus dados'], 'busca' => 'perfil usuario editar conta telefone cadastro alterar email',
],
'menu' => [
    'categoria' => 'comecar', 'titulo' => 'Como uso e recolho o menu?',
    'resumo' => 'O menu reúne tudo por assunto. Você abre só o grupo de que precisa.',
    'passos' => ['No celular, toque nos **três risquinhos**, no alto à esquerda. No computador, o menu já fica aberto.', 'Toque no **nome de um grupo**, como "Cadastros", para abrir ou fechar.', 'No computador, toque em **Recolher menu**, embaixo, para deixar o menu estreito e ganhar espaço. Nele, toque em um grupo e as opções abrem ao lado. Para voltar, toque em **Abrir menu**.'],
    'dicas' => ['O sistema lembra como você deixou o menu neste aparelho.', 'Cada pessoa vê só o que faz parte do trabalho dela. Se falta alguma coisa no seu menu, fale com a coordenação.'],
    'busca' => 'esconder navegar achar encontrar tela',
],
'como-se-organiza' => [
    'categoria' => 'comecar', 'titulo' => 'O que é instituto, projeto, núcleo e termo?',
    'resumo' => 'O instituto tem projetos, cada projeto tem núcleos, e o termo de fomento é o contrato que paga o projeto.',
    'passos' => ['**Instituto**: a organização responsável.', '**Projeto**: um trabalho do instituto, com regras e relatórios próprios.', '**Núcleo**: o lugar onde as aulas acontecem, com seus professores e alunos.', '**Termo de fomento**: o acordo com o órgão que repassa o dinheiro. Dele saem as metas e os prazos.', '**Aditivo**: uma mudança no termo depois de assinado, como mais prazo ou outro valor.'],
    'busca' => 'significado glossario palavras',
],
'preparar' => [
    'categoria' => 'comecar', 'titulo' => 'Por onde começo a configurar o sistema?',
    'resumo' => 'Do maior para o menor: instituto, projeto, núcleo, equipe e horários.',
    'perm' => ['projetos.editar'], 'telas' => ['dashboard'],
    'passos' => ['Cadastre o **instituto**, em Cadastros.', 'Cadastre o **projeto** dentro do instituto.', 'Cadastre os **núcleos** do projeto.', 'Cadastre a **equipe** ou envie um convite aos professores.', 'Monte os horários em **Cronograma**. É por eles que o sistema sabe que aula esperar.', 'Em Projetos, registre o **termo com as metas** e crie os **modelos de relatório**.'],
    'dicas' => ['Com isso pronto, o professor já consegue fazer chamada e o sistema passa a avisar os prazos.'],
    'busca' => 'inicio configurar implantar comecar',
],

// ─── Aulas e chamada ────────────────────────────────────────────────────────
'fazer-chamada' => [
    'categoria' => 'aulas', 'titulo' => 'Como faço a chamada?',
    'resumo' => 'Todos já vêm marcados como presentes. Você só desmarca quem faltou.',
    'para' => ['professor', 'monitor'], 'telas' => ['dashboard', 'inicio_operacional', 'frequencia'],
    'passos' => ['Na tela **Início**, toque em **Fazer chamada**, ao lado da aula.', 'Confira a aula escolhida: dia e horário.', 'Toque no nome de quem **faltou** para mudar para Ausente.', 'Confira o total de presentes e toque em **Salvar chamada**.'],
    'dicas' => ['Cada projeto tem um prazo para lançar a chamada. Ele aparece junto da aula. Depois do prazo, é preciso justificar.', 'A aula não estava no cronograma? Escolha **Aula fora do cronograma** e informe a data.', 'Salvou com erro? Quem corrige é a coordenação. Avise qual aluno e qual dia.'],
    'abrir' => ['/professor/frequencia/nova', 'Fazer chamada'], 'busca' => 'presenca frequencia falta lista ausente',
],
'chamada-monitor' => [
    'categoria' => 'aulas', 'titulo' => 'Sou monitor: como registro a aula de um professor?',
    'resumo' => 'Do mesmo jeito que o professor, indicando de quem é a aula.',
    'para' => ['monitor'], 'telas' => ['inicio_operacional', 'frequencia', 'atividades'],
    'passos' => ['Escolha o **núcleo**, se você atende mais de um.', 'Faça a chamada ou registre a atividade.', 'Se a aula for fora do cronograma, escolha o **professor da aula**.'],
    'dicas' => ['O registro fica no nome do professor e guarda que foi você quem lançou.'],
    'busca' => 'ajudante em nome',
],
'registrar-atividade' => [
    'categoria' => 'aulas', 'titulo' => 'Como registro a atividade e envio fotos?',
    'resumo' => 'Conte o que foi feito na aula e anexe as fotos. Elas vão para o relatório.',
    'para' => ['professor', 'monitor'], 'telas' => ['atividades', 'dashboard', 'inicio_operacional'],
    'passos' => ['Na tela **Início**, toque em **Atividade e fotos**.', 'Escolha a **aula**. Se não houve chamada, escolha **Aula sem chamada** e informe a data.', 'Escreva **o que aconteceu**, em poucas linhas.', 'Escolha as **fotos** da aula.', 'Toque em **Salvar atividade** e espere o envio terminar.'],
    'dicas' => ['A foto é guardada inteira, sem corte, com o carimbo de data e local se ela tiver.', 'Se aparecer aviso de tamanho, envie menos fotos por vez.', 'Se o projeto tem um checklist, ele aparece no alto da tela e mostra o que não pode faltar.'],
    'abrir' => ['/professor/atividades/nova', 'Registrar atividade'], 'busca' => 'imagem evidencia comprovar foto camera',
],
'checkin' => [
    'categoria' => 'aulas', 'titulo' => 'Como registro que cheguei no núcleo (check-in)?',
    'resumo' => 'Um toque no botão registra a hora e confirma que você está no local.',
    'para' => ['professor', 'monitor'], 'telas' => ['dashboard', 'inicio_operacional'],
    'passos' => ['Quando chegar, abra a tela **Início**.', 'Toque em **Registrar chegada**.', 'Se o celular perguntar, **permita** o uso da localização.', 'Espere a mensagem de confirmação.'],
    'dicas' => ['O sistema confere se você está a até 200 metros do núcleo. Se estiver mais longe, a chegada é registrada com essa observação.', 'Não funcionou? Ligue o GPS e tente em um lugar aberto.'],
    'busca' => 'localizacao gps ponto cheguei',
],
'justificar' => [
    'categoria' => 'aulas', 'titulo' => 'O sistema travou pedindo justificativa. O que eu faço?',
    'resumo' => 'Uma aula passou do prazo sem chamada. Explique o motivo e o sistema libera.',
    'para' => ['professor'], 'telas' => ['justificativas', 'agenda'],
    'passos' => ['Veja o **dia e o horário** da aula em aberto.', 'Escolha o **motivo**: chuva, problema no local, falta de internet, imprevisto ou outro.', 'Explique em poucas palavras o que aconteceu.', 'Toque em **Enviar justificativa**. Repita se houver mais de uma aula.'],
    'dicas' => ['Da próxima vez sem sinal, faça a chamada assim mesmo: ela fica guardada no celular.', 'A aula aconteceu, mas faltou internet? Escolha **Falta de internet no local**. Depois aparece o botão **Lançar chamada** para aquele dia.', 'Enquanto houver aula sem explicação, as outras telas ficam bloqueadas. A ajuda continua funcionando.'],
    'abrir' => ['/professor/justificativas', 'Ver justificativas'], 'busca' => 'bloqueado preso nao consigo abrir pendente atrasada',
],
'agenda' => [
    'categoria' => 'aulas', 'titulo' => 'Onde vejo meus horários de aula?',
    'resumo' => 'Em "Minha agenda" ficam as aulas de hoje e os horários da semana.',
    'para' => ['professor'], 'telas' => ['agenda'],
    'passos' => ['Abra o menu e toque em **Minha agenda**.', 'No alto estão as aulas de **hoje** e a situação de cada uma.', 'Abaixo, os **horários da semana** em todos os seus núcleos.'],
    'dicas' => ['Aula cancelada por feriado não precisa de justificativa.', 'Horário errado ou faltando? Quem muda é a coordenação, no Cronograma.'],
    'abrir' => ['/professor/agenda', 'Ver minha agenda'], 'busca' => 'calendario dia semana',
],
'acompanhar-aulas' => [
    'categoria' => 'aulas', 'titulo' => 'Como acompanho ou cancelo uma aula?',
    'resumo' => 'A tela Aulas mostra cada aula prevista e o que aconteceu com ela.',
    'perm' => ['aulas.visualizar'], 'telas' => ['aulas'],
    'passos' => ['Abra **Aulas**, no grupo Aulas.', 'Use os filtros para achar por professor, turma, situação ou data.', 'Para ver a lista de presença, toque em **Ver chamada**.', 'Para cancelar uma aula que não vai acontecer, toque em **Cancelar aula** e escreva o motivo.'],
    'dicas' => ['Para cancelar um dia inteiro, use **Feriados**.', '**Prevista**: ainda sem chamada. **Realizada**: tem chamada. **Justificativa pendente**: passou do prazo e o professor precisa explicar. **Justificada**: já explicada. **Cancelada**: não conta como falta de registro.'],
    'abrir' => ['/admin/aulas', 'Ver aulas'], 'busca' => 'cancelar feriado situacao status',
],
'corrigir-chamada' => [
    'categoria' => 'aulas', 'titulo' => 'Como corrijo a presença de um aluno?',
    'resumo' => 'Abra a chamada e troque a presença. A mudança fica registrada.',
    'perm' => ['chamadas.corrigir'], 'telas' => ['aulas'],
    'passos' => ['Em **Aulas**, encontre o dia e toque em **Ver chamada**.', 'Ao lado do aluno, toque em **Marcar presente** ou **Marcar ausente**.', 'Confirme.'],
    'dicas' => ['O histórico de correções mostra quem mudou, quando e o que era antes.'],
    'busca' => 'errado alterar falta presenca',
],
'fotos-aulas' => [
    'categoria' => 'aulas', 'titulo' => 'Onde vejo as fotos enviadas pelos professores?',
    'resumo' => 'Em "Fotos das aulas", separadas por núcleo.',
    'perm' => ['evidencias.visualizar'], 'telas' => ['evidencias'],
    'passos' => ['Abra **Fotos das aulas**, no grupo Aulas.', 'Escolha um núcleo, se quiser.', 'Toque na foto para abrir a original, no tamanho em que foi enviada.'],
    'abrir' => ['/admin/evidencias', 'Ver fotos'], 'busca' => 'evidencia imagem',
],
'depoimentos' => [
    'categoria' => 'aulas', 'titulo' => 'Como guardo o depoimento de um aluno ou responsável?',
    'resumo' => 'Escreva o que a pessoa disse e, se quiser, junte uma foto.',
    'perm' => ['depoimentos.visualizar'], 'telas' => ['depoimentos'],
    'passos' => ['Abra **Depoimentos**, no grupo Aulas, e toque em **Novo depoimento**.', 'Escolha o **núcleo** e informe quem falou.', 'Escreva o **depoimento** e anexe uma foto, se tiver.', 'Toque em **Registrar**.'],
    'abrir' => ['/admin/depoimentos', 'Ver depoimentos'], 'busca' => 'relato historia mae',
],

'sem-internet' => [
    'categoria' => 'aulas', 'titulo' => 'Como faço a chamada sem internet?',
    'resumo' => 'Do mesmo jeito. A chamada fica guardada no celular e é enviada quando o sinal voltar.',
    'para' => ['professor', 'monitor'], 'telas' => ['frequencia', 'dashboard', 'inicio_operacional'],
    'passos' => ['Antes de ir para a aula, abra o sistema com sinal, no celular que você vai usar. Ele guarda a lista de alunos.', 'No local, abra o sistema. Sem sinal, aparece a tela **Sem internet** com a lista.', 'Escolha a **aula**, toque em quem faltou e depois em **Guardar no celular**.', 'Quando tiver sinal, abra o sistema de novo. A chamada é enviada sozinha e aparece um aviso.'],
    'dicas' => ['A chamada guardada precisa ser enviada em até 7 dias, pelo mesmo celular e com a mesma conta.', 'Não limpe os dados do navegador e não use janela anônima antes de a chamada ser enviada.', 'Só a chamada funciona sem internet. Fotos e atividade são enviadas depois, com sinal.', 'A chamada mostra a hora em que foi feita e a hora em que foi enviada.'],
    'busca' => 'offline sinal wifi rede caiu sem conexao dados moveis',
],
'avisos' => [
    'categoria' => 'aulas', 'titulo' => 'Como mando um aviso para os professores?',
    'resumo' => 'O recado aparece na tela inicial de cada um, até a pessoa tocar em "Entendi".',
    'perm' => ['avisos.editar'], 'telas' => ['avisos'],
    'passos' => ['Abra **Avisos**, no grupo Aulas, e toque em **Escrever aviso**.', 'Escreva o **título** e a **mensagem**.', 'Em **Quem recebe**, escolha o projeto ou o núcleo.', 'Escolha até que dia ele aparece e toque em **Publicar aviso**.'],
    'dicas' => ['Para os alunos verem também, marque **Mostrar também para os alunos**.', 'Cada aviso mostra quantos professores já leram. Toque para ver os nomes.', 'O aviso aparece dentro do sistema. Ele não é enviado por WhatsApp nem por e-mail.'],
    'abrir' => ['/admin/avisos', 'Escrever aviso'], 'busca' => 'recado comunicado mensagem mural',
],
'feriados' => [
    'categoria' => 'aulas', 'titulo' => 'Como cancelo as aulas de um feriado?',
    'resumo' => 'Marque o dia em "Feriados". Todas as aulas daquele dia são canceladas de uma vez.',
    'perm' => ['aulas.cancelar'], 'telas' => ['feriados', 'aulas'],
    'passos' => ['Abra **Feriados**, no grupo Aulas.', 'Em **Quem não terá aula**, escolha todos, um projeto ou um núcleo.', 'Marque os feriados nacionais da lista ou preencha a **data** e o **motivo** de outro dia.', 'Toque em **Cancelar as aulas** e confirme.'],
    'dicas' => ['O professor não precisa justificar aula cancelada por feriado. Ele vê o aviso na tela inicial nos 7 dias anteriores.', 'Aula que já tem chamada não é cancelada.', 'Marcou errado? Toque em **Retirar**. Se o dia ainda não passou, as aulas voltam para o cronograma.'],
    'abrir' => ['/admin/feriados', 'Ver feriados'], 'busca' => 'natal carnaval recesso folga dia sem aula cancelar todas',
],

// ─── Alunos e uniformes ─────────────────────────────────────────────────────
'cadastrar-aluno' => [
    'categoria' => 'alunos', 'titulo' => 'Como cadastro um aluno?',
    'resumo' => 'Só o nome é obrigatório. O resto pode ser completado depois.',
    'para' => ['professor'], 'telas' => ['alunos', 'dashboard'],
    'passos' => ['Abra **Alunos** e toque em **Cadastrar aluno**.', 'Preencha o **nome completo**. Se tiver, coloque nascimento, telefone e foto.', 'Preencha o **responsável**, a **emergência**, os cuidados de saúde e o **uso de imagem**.', 'Toque em **Cadastrar aluno**.'],
    'dicas' => ['O aluno aparece já na próxima chamada do núcleo. Se a turma estiver cheia, ele entra na lista de espera.', 'Para muitos alunos de uma vez, use o link de convite: cada um preenche o próprio cadastro.'],
    'abrir' => ['/professor/alunos/novo', 'Cadastrar aluno'], 'busca' => 'inscrever matricula inscricao novo',
],
'convidar-alunos' => [
    'categoria' => 'alunos', 'titulo' => 'Como convido alunos por link?',
    'resumo' => 'Gere um link, mande no WhatsApp e cada aluno faz o próprio cadastro.',
    'para' => ['professor'], 'telas' => ['alunos'],
    'passos' => ['Abra **Alunos** e toque em **Link de convite**.', 'Toque em **Gerar novo link de convite**.', 'Toque em **Enviar via WhatsApp** ou em **Copiar link**.'],
    'dicas' => ['O mesmo link serve para vários alunos e vale por 7 dias.', 'No link, a família já informa responsável, emergência e se autoriza o uso de imagem.', 'Gerar outro link cancela o anterior.'],
    'abrir' => ['/professor/alunos/convite', 'Criar link'], 'busca' => 'whatsapp inscricao grupo',
],
'inativar-aluno' => [
    'categoria' => 'alunos', 'titulo' => 'O aluno saiu do projeto. O que eu faço?',
    'resumo' => 'Inative o aluno. Ele sai da chamada, mas o histórico continua guardado.',
    'para' => ['professor'], 'telas' => ['alunos'],
    'passos' => ['Abra **Alunos** e procure pelo nome.', 'Toque em **Inativar** e confirme.'],
    'dicas' => ['Para ver quem já saiu, troque o filtro de "Ativos" para "Inativos". O aluno voltou? Toque em **Reativar**.'],
    'abrir' => ['/professor/alunos', 'Ver alunos'], 'busca' => 'excluir apagar remover desistiu',
],
'ficha-aluno' => [
    'categoria' => 'alunos', 'titulo' => 'Onde vejo a ficha do aluno?',
    'resumo' => 'Toque no nome do aluno. A ficha mostra quem chamar em uma emergência e os cuidados de saúde.',
    'para' => ['professor', 'monitor'], 'perm' => ['alunos.visualizar'], 'telas' => ['alunos'],
    'passos' => ['Abra **Alunos** e toque no nome.', 'No alto aparecem os **cuidados de saúde**, se houver.', 'Toque no telefone para ligar ou em **WhatsApp** para mandar mensagem.', 'Para o professor completar o que falta, toque em **Editar ficha**.'],
    'dicas' => ['Para achar quem está com dados faltando, use o filtro "Ficha incompleta".', 'Quem não autorizou o uso de imagem aparece em um aviso na tela de registrar atividade.', 'Os cuidados de saúde só aparecem para quem dá aula no núcleo e para a coordenação. Eles não vão na planilha de alunos.'],
    'abrir' => ['/alunos', 'Ver alunos'], 'busca' => 'responsavel mae pai emergencia saude alergia remedio imagem foto autorizacao',
],
'alunos-faltando' => [
    'categoria' => 'alunos', 'titulo' => 'Como vejo quem está faltando muito?',
    'resumo' => 'Em "Alunos faltando" ficam os nomes de quem tem 3 faltas seguidas ou mais.',
    'para' => ['professor', 'monitor'], 'perm' => ['alunos.visualizar'], 'telas' => ['faltando', 'dashboard', 'inicio_operacional'],
    'passos' => ['Abra **Alunos faltando** no menu.', 'Toque em **Chamar no WhatsApp**. A mensagem já vem escrita, é só enviar.', 'Depois, toque em **Anotar conversa**, escreva o que a família disse e toque em **Salvar conversa**.'],
    'dicas' => ['Depois de anotada a conversa, o aluno passa para "Já falamos com a família". Se faltar mais 3 vezes, ele volta para o alto da lista.', 'Quando o aluno vem à aula, o nome sai da lista sozinho.', 'A mensagem vai para o responsável. Sem ele, vai para o telefone do aluno ou o de emergência.'],
    'abrir' => ['/alunos/faltando', 'Ver quem está faltando'], 'busca' => 'faltoso sumiu evasao abandono busca ativa familia',
],
'lista-espera' => [
    'categoria' => 'alunos', 'titulo' => 'Como funciona a lista de espera?',
    'resumo' => 'Com a turma cheia, quem se cadastra entra na lista de espera, por ordem de chegada.',
    'para' => ['professor', 'monitor'], 'perm' => ['alunos.visualizar', 'nucleos.visualizar'], 'telas' => ['alunos', 'nucleos'],
    'passos' => ['Em **Alunos**, escolha o filtro "Lista de espera". O primeiro nome é o próximo da fila.', 'Quando abrir vaga, toque em **Chamar para a turma**. O aluno já aparece na próxima chamada.', 'Avise a família. O sistema não manda mensagem sozinho.'],
    'dicas' => ['Uma vaga abre quando um aluno é inativado ou quando a coordenação aumenta o número de vagas.', 'A coordenação define o limite em **Núcleos**, no campo **Vagas para alunos**. Em branco, não há limite.', 'Quem está na espera não aparece na chamada nem conta nos relatórios.'],
    'abrir' => ['/alunos', 'Ver alunos'], 'busca' => 'vaga fila cheio lotado limite turma',
],
'certificados' => [
    'categoria' => 'alunos', 'titulo' => 'Como faço certificado ou declaração?',
    'resumo' => 'Escolha o núcleo e o período, marque os alunos e baixe o PDF pronto para assinar.',
    'para' => ['professor', 'monitor'], 'perm' => ['alunos.visualizar'], 'telas' => ['certificados'],
    'passos' => ['Abra **Certificados** no menu.', 'Escolha o **núcleo** e o período e toque em **Mostrar alunos**.', 'Confira os alunos marcados. Já vêm marcados os que têm 75% de presença ou mais.', 'Escreva o nome e o cargo de quem assina.', 'Toque em **Baixar certificados** ou em **Baixar declarações**.'],
    'dicas' => ['O certificado é para entregar ao aluno. A declaração traz a frequência e serve para escola, trabalho ou benefício.', 'O PDF vem com uma página por aluno. Imprima e assine.', 'As marcas do instituto e do projeto aparecem se estiverem no cadastro deles.'],
    'abrir' => ['/certificados', 'Fazer certificado'], 'busca' => 'diploma comprovante escola participacao pdf',
],
'minha-ficha' => [
    'categoria' => 'alunos', 'titulo' => 'Sou aluno: como completo minha ficha?',
    'resumo' => 'Em "Minha ficha" você informa responsável, emergência, saúde e uso de imagem.',
    'para' => ['aluno'], 'telas' => ['ficha', 'dashboard'],
    'passos' => ['Abra **Minha ficha** no menu.', 'Preencha quem é o **responsável**, se você tem menos de 18 anos.', 'Informe um **telefone de emergência** e os cuidados de saúde, se houver.', 'Responda se você pode aparecer nas fotos e toque em **Salvar ficha**.'],
    'dicas' => ['Se você tem menos de 18 anos, peça ao responsável para responder sobre as fotos.', 'Só o professor e a coordenação veem esses dados.'],
    'abrir' => ['/aluno/ficha', 'Completar ficha'], 'busca' => 'responsavel emergencia saude foto imagem dados',
],
'uniformes' => [
    'categoria' => 'alunos', 'titulo' => 'Como registro a entrega de uniformes e materiais?',
    'resumo' => 'Escolha o item, marque quem recebeu e salve.',
    'para' => ['professor', 'monitor'], 'perm' => ['entregas.editar'], 'telas' => ['entregas'],
    'passos' => ['Abra **Uniformes** no menu.', 'Escreva o **item**, como "camiseta", e confira a data e a quantidade por pessoa.', 'Marque os **alunos** que receberam e o tamanho de cada um.', 'Toque em **Registrar entrega**.'],
    'dicas' => ['Ao lado do nome aparece o que o aluno já recebeu.', 'Errou? Exclua a linha na lista "Entregues" e lance de novo.'],
    'abrir' => ['/entregas', 'Registrar entrega'], 'busca' => 'camisa camiseta kimono material kit',
],
'aluno-inicio' => [
    'categoria' => 'alunos', 'titulo' => 'Sou aluno: o que encontro aqui?',
    'resumo' => 'Sua frequência, os horários do núcleo e suas últimas presenças.',
    'para' => ['aluno'], 'telas' => ['dashboard'],
    'passos' => ['Na tela **Início**, veja o resumo das suas presenças.', 'Em **Horários do núcleo**, confira os dias e horas das aulas.', 'Em **Últimas presenças**, veja se está tudo certo.'],
    'dicas' => ['Uma presença está errada? Fale com seu professor.', 'Se aparecer que você está na **lista de espera**, aguarde o professor avisar que abriu vaga.'],
    'busca' => 'minhas faltas horario',
],

// ─── Relatórios ─────────────────────────────────────────────────────────────
'enviar-relatorio' => [
    'categoria' => 'relatorios', 'titulo' => 'Como preencho e envio o relatório do núcleo?',
    'resumo' => 'O sistema monta quase tudo com as chamadas e atividades. Você completa o que falta e envia.',
    'para' => ['professor', 'monitor'], 'perm' => ['relatorios.preencher'], 'telas' => ['relatorios_periodo'],
    'passos' => ['Abra **Relatórios** e toque em **Começar** no período desejado.', 'Leia o quadro **Falta para enviar**, no alto.', 'Escreva os textos pedidos, marque as fotos e explique as metas não atingidas.', 'Toque em **Salvar rascunho** quando quiser parar e continuar depois.', 'Com tudo pronto, toque em **Enviar para aprovação**.'],
    'dicas' => ['Os números vêm dos registros das aulas. Para corrigir um número, corrija a chamada ou a atividade.', 'Depois de enviado, só dá para mudar se a coordenação devolver.', 'As fotos que aparecem são as que foram enviadas em Atividades naquele período.'],
    'abrir' => ['/relatorios', 'Ver relatórios'], 'busca' => 'mensal bimestral entregar prazo rascunho',
],
'relatorio-devolvido' => [
    'categoria' => 'relatorios', 'titulo' => 'Meu relatório foi devolvido. E agora?',
    'resumo' => 'Leia o comentário, corrija e envie de novo.',
    'para' => ['professor', 'monitor'], 'perm' => ['relatorios.preencher'], 'telas' => ['relatorios_periodo'],
    'passos' => ['Abra **Relatórios** e toque em **Continuar** no relatório devolvido.', 'Leia no alto **o que precisa ser corrigido**.', 'Ajuste e toque em **Enviar para aprovação**.'],
    'busca' => 'recusado correcao voltou',
],
'avaliar-relatorio' => [
    'categoria' => 'relatorios', 'titulo' => 'Como aprovo ou devolvo um relatório?',
    'resumo' => 'Os que esperam por você ficam no alto da tela Relatórios.',
    'perm' => ['relatorios.aprovar'], 'telas' => ['relatorios_periodo'],
    'passos' => ['Abra **Relatórios** e veja **Aguardando sua avaliação**.', 'Toque em **Avaliar** e confira o conteúdo.', 'Toque em **Aprovar** ou escreva um comentário e toque em **Devolver para correção**.'],
    'dicas' => ['Depois de aprovado, o relatório não muda mais e o PDF final fica disponível.', 'Para devolver, o comentário é obrigatório: é por ele que a pessoa sabe o que corrigir.'],
    'abrir' => ['/relatorios', 'Ver relatórios'], 'busca' => 'aprovar avaliar conferir pdf',
],
'acompanhar-relatorios' => [
    'categoria' => 'relatorios', 'titulo' => 'Como sei quais núcleos estão com relatório atrasado?',
    'resumo' => 'Escolha o relatório e o período para ver a situação de cada núcleo.',
    'perm' => ['relatorios.aprovar', 'relatorios.visualizar', 'prestacao_contas.visualizar'], 'telas' => ['relatorios_periodo'],
    'passos' => ['Abra **Relatórios**, em Prestação de contas.', 'Escolha o **relatório** e o **período**.', 'Veja quantos estão aprovados, aguardando, pendentes e atrasados e, abaixo, a lista por núcleo.'],
    'dicas' => ['Com o envio de e-mails configurado, o sistema avisa quem precisa entregar quando o prazo se aproxima e quando ele vence.'],
    'abrir' => ['/relatorios', 'Ver relatórios'], 'busca' => 'atrasado pendente prazo cobrar',
],
'modelos-relatorio' => [
    'categoria' => 'relatorios', 'titulo' => 'Como defino o relatório de cada projeto?',
    'resumo' => 'Crie um modelo: quem entrega, de quanto em quanto tempo e o que não pode faltar.',
    'perm' => ['projetos.editar'], 'telas' => ['projetos'],
    'passos' => ['Em **Projetos**, toque em **Relatórios** no projeto.', 'Escolha um ponto de partida: **Mensal do núcleo**, **Bimestral da coordenação** ou **Execução do Objeto**. Também dá para copiar de outro projeto.', 'Informe quem entrega, a periodicidade, o início e o prazo em dias.', 'Inclua, tire ou mude a ordem das **seções**. Marque as obrigatórias e o mínimo de fotos.', 'Toque em **Salvar modelo**.'],
    'dicas' => ['Depois do primeiro relatório, o tipo, a periodicidade e o início não mudam. Se precisar, desative o modelo e crie outro.'],
    'abrir' => ['/admin/projetos', 'Ver projetos'], 'busca' => 'modelo secao periodicidade exigencia',
],

// ─── Cadastros e equipe ─────────────────────────────────────────────────────
'institutos' => [
    'categoria' => 'cadastros', 'titulo' => 'Como cadastro um instituto?',
    'resumo' => 'É o primeiro cadastro. Os projetos ficam dentro dele.',
    'perm' => ['institutos.visualizar'], 'telas' => ['institutos'],
    'passos' => ['Abra **Institutos** e toque em **Novo instituto**.', 'Preencha o nome e, se tiver, CNPJ, responsável, contato e logotipo.', 'Toque em **Criar instituto**.'],
    'dicas' => ['Inativar um instituto não apaga os projetos dele.'],
    'abrir' => ['/admin/institutos', 'Ver institutos'], 'busca' => 'organizacao entidade logo cnpj',
],
'projetos' => [
    'categoria' => 'cadastros', 'titulo' => 'Como cadastro um projeto?',
    'resumo' => 'Escolha o instituto, dê o nome e defina o prazo para lançar chamada.',
    'perm' => ['projetos.visualizar'], 'telas' => ['projetos'],
    'passos' => ['Abra **Projetos** e toque em **Novo projeto**.', 'Escolha o **instituto** e escreva o **nome**.', 'Defina o **prazo da chamada**: 0 é só no próprio dia, 1 é até o fim do dia seguinte.', 'Toque em **Criar projeto**.'],
    'dicas' => ['Na lista, cada projeto tem atalhos para **Termos e metas**, **Relatórios** e **Checklist**.'],
    'abrir' => ['/admin/projetos', 'Ver projetos'], 'busca' => 'prazo chamada novo',
],
'checklist' => [
    'categoria' => 'cadastros', 'titulo' => 'Para que serve o checklist do projeto?',
    'resumo' => 'É a lista do que o professor precisa registrar. Aparece quando ele lança uma atividade.',
    'perm' => ['projetos.editar'], 'telas' => ['projetos'],
    'passos' => ['Em **Projetos**, toque em **Checklist** no projeto.', 'Escreva o que é pedido, como "Foto da atividade", e uma orientação curta.', 'Informe a quantidade mínima e se é obrigatório. Toque em **Adicionar**.'],
    'busca' => 'requisito exigencia obrigatorio',
],
'nucleos' => [
    'categoria' => 'cadastros', 'titulo' => 'Como cadastro um núcleo?',
    'resumo' => 'Escolha o projeto, dê o nome e informe a cidade.',
    'perm' => ['nucleos.visualizar'], 'telas' => ['nucleos'],
    'passos' => ['Abra **Núcleos** e toque em **Novo núcleo**.', 'Escolha o **projeto** e preencha nome, município e estado.', 'Para conferir a chegada dos professores, preencha a **latitude** e a **longitude**. No Google Maps, clique com o botão direito no local e copie os dois números.', 'Se a turma tem limite de alunos, preencha **Vagas para alunos**.', 'Toque em **Criar núcleo**.'],
    'dicas' => ['Sem a localização, a chegada é registrada, mas o sistema não confirma se a pessoa estava no local.'],
    'abrir' => ['/admin/nucleos', 'Ver núcleos'], 'busca' => 'mapa coordenadas polo local endereco',
],
'equipe' => [
    'categoria' => 'cadastros', 'titulo' => 'Como coloco alguém na equipe?',
    'resumo' => 'Cadastre a pessoa você mesmo ou, para professor, envie um convite.',
    'perm' => ['equipe.visualizar'], 'telas' => ['professores'],
    'passos' => ['Abra **Equipe**.', 'Para professor, toque em **Gerar convite de professor**, escolha o núcleo e envie o link. Ele preenche os próprios dados.', 'Para outros cargos, toque em **Cadastrar pessoa** e preencha nome, e-mail, senha e cargo.', 'Marque **onde a pessoa atua** e **o que ela pode fazer**.'],
    'dicas' => ['O convite de professor vale por 7 dias, serve para uma pessoa e aparece uma única vez. Copie na hora.', '**Inativar** tira o acesso da pessoa, mas mantém tudo o que ela registrou. Para devolver o acesso, toque em **Reativar**.'],
    'abrir' => ['/admin/professores', 'Ver equipe'], 'busca' => 'professor coordenador monitor usuario convite novo',
],
'permissoes' => [
    'categoria' => 'cadastros', 'titulo' => 'Como controlo o que cada pessoa vê e faz?',
    'resumo' => 'Duas escolhas no cadastro: onde ela atua (escopo) e o que ela pode fazer (permissões).',
    'perm' => ['equipe.permissoes'], 'telas' => ['professores'],
    'passos' => ['Em **Equipe**, toque em **Editar** na pessoa.', 'Em **Escopo de acesso**, marque os institutos, projetos ou núcleos. Marcar um instituto já inclui tudo que está dentro dele.', 'Em **Permissões**, marque o que ela pode ver e fazer.', 'Salve.'],
    'dicas' => ['Você só consegue dar acesso ao que você mesmo tem.', 'Professor registra só nos núcleos marcados. Monitor registra em todos os núcleos do acesso dele.', 'Se a pessoa diz que uma tela não aparece, confira primeiro as permissões.'],
    'busca' => 'acesso liberar bloquear escopo cargo',
],
'redefinir-senha' => [
    'categoria' => 'cadastros', 'titulo' => 'Alguém da equipe esqueceu a senha. Como resolvo?',
    'resumo' => 'Crie uma senha nova no cadastro da pessoa.',
    'perm' => ['equipe.editar'], 'telas' => ['professores'],
    'passos' => ['Em **Equipe**, procure a pessoa e toque em **Editar**.', 'No campo **Senha**, digite uma nova, com pelo menos 8 caracteres.', 'Salve e passe a senha só para ela.', 'Peça que ela troque a senha depois de entrar.'],
    'busca' => 'recuperar perdeu nova senha',
],
'cronograma' => [
    'categoria' => 'cadastros', 'titulo' => 'Como monto os horários das aulas?',
    'resumo' => 'Um horário por dia da semana. A partir dele, o sistema espera a chamada de cada aula.',
    'perm' => ['cronograma.visualizar'], 'telas' => ['cronograma'],
    'passos' => ['Abra **Cronograma** e toque em **Novo horário**.', 'Escolha o professor, a turma, o dia da semana e o horário.', 'Toque em **Cadastrar horário**. Repita para cada dia de aula.'],
    'dicas' => ['Mudar um horário não altera as aulas que já passaram.', 'Desativar um horário cancela as aulas futuras dele.'],
    'abrir' => ['/admin/cronograma', 'Ver cronograma'], 'busca' => 'grade agenda dia hora',
],

// ─── Prestação de contas ────────────────────────────────────────────────────
'termo' => [
    'categoria' => 'contas', 'titulo' => 'Como registro o termo de fomento, as metas e os prazos?',
    'resumo' => 'Fica dentro do projeto, em "Termos e metas".',
    'perm' => ['termos_fomento.visualizar'], 'telas' => ['projetos', 'prestacao_contas'],
    'passos' => ['Em **Projetos**, toque em **Termos e metas** e depois em **Novo termo**.', 'Preencha número, datas, órgão que repassa o dinheiro (concedente), valor e data do primeiro repasse.', 'Abra **Metas e prazos** e inclua as metas, uma por uma.', 'Inclua os **prazos** de entrega. O sistema avisa antes de vencer.', 'Se o termo mudar, registre em **Aditivos**. Os dados originais ficam guardados.'],
    'dicas' => ['A maioria das metas é calculada sozinha: alunos, frequência, aulas e horas. Em "Outra meta", o resultado é escrito no relatório.', 'Em cada termo dá para anexar o documento assinado, em PDF.'],
    'abrir' => ['/admin/projetos', 'Ver projetos'], 'busca' => 'contrato convenio repasse aditivo vigencia meta',
],
'pacote' => [
    'categoria' => 'contas', 'titulo' => 'Como gero o pacote da prestação de contas?',
    'resumo' => 'Um botão baixa um arquivo com relatórios aprovados, planilhas e documentos do termo.',
    'perm' => ['prestacao_contas.visualizar'], 'telas' => ['prestacao_contas'],
    'passos' => ['Abra **Termos e entregas** e toque em **Ver consolidado** no termo.', 'Confira o **período** e, se mudar as datas, toque em **Recalcular período**.', 'Veja os números, as metas e o que está **sem registro**.', 'Toque em **Baixar pacote (ZIP)**.'],
    'dicas' => ['Relatório que ainda não foi aprovado fica fora do pacote e aparece na lista de avisos.', 'O botão do pacote só aparece para quem tem acesso ao projeto inteiro.'],
    'abrir' => ['/admin/prestacao-contas', 'Ver termos e entregas'], 'busca' => 'zip baixar entregar ministerio consolidado',
],
'aulas-antigas' => [
    'categoria' => 'contas', 'titulo' => 'Como lanço aulas dadas antes do sistema?',
    'resumo' => 'Em "Aulas antigas", sempre com foto ou lista assinada que comprove.',
    'perm' => ['historico.lancar'], 'telas' => ['historico'],
    'passos' => ['Abra **Aulas antigas** e escolha o **núcleo** e o **mês**.', 'Toque em um dos **dias sem registro** para preencher data e horário.', 'Escreva o que foi feito e **de onde vem a comprovação**.', 'Anexe as **fotos** da aula ou da lista assinada.', 'Se houver lista, marque quem esteve presente. Toque em **Lançar aula**.'],
    'dicas' => ['Aula sem comprovação não pode ser lançada. Ela aparece no relatório como sem registro.', 'Na lista, quem ficar em branco não conta como falta.'],
    'abrir' => ['/admin/historico', 'Lançar aulas antigas'], 'busca' => 'retroativo passado historico comprovacao',
],
'documentos' => [
    'categoria' => 'contas', 'titulo' => 'Como guardo contratos e certidões da equipe?',
    'resumo' => 'Envie o arquivo e o sistema avisa 30 dias antes de vencer.',
    'perm' => ['documentos.visualizar'], 'telas' => ['documentos'],
    'passos' => ['Abra **Documentos da equipe**.', 'Escolha a **pessoa** e o **tipo** de documento.', 'Informe a data de emissão e, se tiver, a validade.', 'Escolha o arquivo (PDF ou foto) e toque em **Guardar documento**.'],
    'dicas' => ['Certidões vencem em 6 meses, a não ser que você informe outra validade.', 'Ao enviar um documento novo do mesmo tipo, o antigo fica guardado como versão anterior.'],
    'abrir' => ['/admin/documentos', 'Ver documentos'], 'busca' => 'certidao antecedentes contrato rg cpf vencimento',
],
'pagamentos' => [
    'categoria' => 'contas', 'titulo' => 'Como lanço um pagamento?',
    'resumo' => 'Registre o valor e anexe a nota ou o RPA e o comprovante.',
    'perm' => ['despesas.visualizar'], 'telas' => ['despesas'],
    'passos' => ['Abra **Pagamentos** e escolha o **termo**.', 'Toque em **Lançar pagamento**.', 'Informe para quem foi, o que é, o valor e as datas.', 'Anexe o **documento** (RPA, nota ou recibo) e o **comprovante**.', 'Toque no botão **Lançar pagamento**.'],
    'dicas' => ['Etiquetas amarelas mostram o que ainda falta anexar.', '**Baixar planilha** gera a lista para abrir no Excel.'],
    'abrir' => ['/admin/despesas', 'Ver pagamentos'], 'busca' => 'despesa nota fiscal rpa recibo dinheiro gasto saldo',
],
'pesquisas' => [
    'categoria' => 'contas', 'titulo' => 'Como faço uma pesquisa de satisfação com os alunos?',
    'resumo' => 'Crie as perguntas e envie o link. O aluno responde sem login e sem dizer o nome.',
    'perm' => ['pesquisas.editar'], 'telas' => ['pesquisas'],
    'passos' => ['Abra **Pesquisas** e depois **Nova pesquisa**.', 'Escolha o projeto e revise as perguntas, uma por linha.', 'Toque em **Criar pesquisa** e copie o **link para os alunos**.', 'Acompanhe em **Resultados**. Quando terminar, toque em **Encerrar**.'],
    'dicas' => ['Cada pergunta recebe nota de 1 a 5. Depois de criada, as perguntas não mudam.'],
    'abrir' => ['/admin/pesquisas', 'Ver pesquisas'], 'busca' => 'opiniao nota avaliacao formulario',
],

// ─── Acompanhar e consultar ─────────────────────────────────────────────────
'painel' => [
    'categoria' => 'acompanhar', 'titulo' => 'Como leio o Painel?',
    'resumo' => 'É o resumo de tudo: alunos, presença, aulas e prazos.',
    'perm' => ['dashboard.visualizar'], 'telas' => ['dashboard'],
    'passos' => ['No alto, escolha o **período**, o **projeto** e a **cidade**.', 'Os quatro números mostram núcleos, alunos, frequência média e professores que fizeram chamada.', 'No **gráfico de frequência**, toque em um ponto para ver o dia ou a semana. O botão ao lado do título mostra os números em tabela.', 'Em **Situação das aulas**, toque em uma linha para ver aquelas aulas.', 'Em **Núcleos**, toque no título de uma coluna para mudar a ordem.'],
    'dicas' => ['**Frequência** é quantos alunos foram às aulas. 70% quer dizer que, de cada 10, 7 foram.', 'Verde é 75% ou mais, amarelo vai de 50% a 74% e vermelho é menos de 50%.', '**Sem registro** são aulas que já passaram e ficaram sem chamada nem justificativa.', 'A **pontuação** do professor vai de 0 a 100 e junta frequência (60%) e alunos alcançados (40%).'],
    'abrir' => ['/admin/dashboard', 'Ver o Painel'], 'busca' => 'grafico dashboard porcentagem numeros',
],
'atividade-professores' => [
    'categoria' => 'acompanhar', 'titulo' => 'Como sei quem parou de registrar aulas?',
    'resumo' => 'A tela "Atividade dos professores" mostra a última chamada de cada um.',
    'perm' => ['monitoramento.visualizar'], 'telas' => ['monitor'],
    'passos' => ['Abra **Atividade dos professores**, em Acompanhamento.', 'Veja quem registrou nos últimos 7 dias e quem está há mais de 14 dias sem registrar.', 'Use os filtros para olhar um projeto ou núcleo.'],
    'abrir' => ['/admin/monitor', 'Ver atividade'], 'busca' => 'inativo monitorar parado cobrar',
],
'ver-checkins' => [
    'categoria' => 'acompanhar', 'titulo' => 'Como confiro se o professor chegou no local?',
    'resumo' => 'A tela "Check-ins" lista cada chegada, com hora e distância do núcleo.',
    'perm' => ['checkins.visualizar'], 'telas' => ['checkins'],
    'passos' => ['Abra **Check-ins**, em Acompanhamento.', 'Filtre por professor, núcleo, situação ou data.'],
    'dicas' => ['**No local**: a até 200 metros do núcleo. **Fora do raio**: mais longe que isso. **Sem coordenadas**: o núcleo não tem a localização cadastrada. Preencha em Núcleos.'],
    'abrir' => ['/admin/checkins', 'Ver check-ins'], 'busca' => 'localizacao gps ponto chegada',
],
'consultas' => [
    'categoria' => 'acompanhar', 'titulo' => 'Como consulto inscritos e frequência por aluno?',
    'resumo' => 'Em "Consultas" ficam as listas prontas, que podem ser baixadas em planilha.',
    'perm' => ['relatorios.visualizar'], 'telas' => ['relatorios'],
    'passos' => ['Abra **Consultas**, em Acompanhamento.', 'Escolha **Inscritos** ou **Frequência**.', 'Em Frequência, escolha o núcleo e as datas e toque em **Filtrar**.', 'Toque em **Baixar planilha** para abrir no Excel.'],
    'abrir' => ['/admin/relatorios', 'Ver consultas'], 'busca' => 'excel csv planilha lista inscritos',
],
'baixar-alunos' => [
    'categoria' => 'acompanhar', 'titulo' => 'Como baixo a lista de alunos?',
    'resumo' => 'Escolha os filtros e baixe uma planilha para abrir no Excel.',
    'perm' => ['exportacao.executar'], 'telas' => ['exportacao'],
    'passos' => ['Abra **Baixar lista de alunos**, em Acompanhamento.', 'Escolha projeto, núcleo, cidade ou faixa de nascimento. Sem filtro, vêm todos os alunos do seu acesso.', 'Toque em **Baixar planilha .xlsx**.'],
    'dicas' => ['A planilha traz também responsável, emergência e autorização de imagem.', 'A lista tem dados pessoais. Guarde com cuidado e envie só a quem precisa.'],
    'abrir' => ['/admin/exportacao', 'Baixar lista'], 'busca' => 'exportar excel xlsx aniversariantes',
],
],
];
