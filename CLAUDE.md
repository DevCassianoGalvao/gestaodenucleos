# Gestão de Núcleos

PHP 8.3 sem framework e sem build. Entrada em `public/index.php` (rotas no próprio arquivo), controllers em `app/controllers`, telas em `app/views`, regras em `app/helpers`.
Quem usa são pessoas leigas, muitas no celular: texto curto, sem termo técnico.

## Central de ajuda: atualizar sempre

A central (`/ajuda`) explica todas as funcionalidades. Toda mudança no sistema (tela, botão, regra, nome ou permissão) vem com a central atualizada no mesmo trabalho:

1. Ajustar ou criar o artigo em `app/ajuda/artigos.php`. Nome de botão ou campo entre `**` precisa ser igual ao da tela.
2. Se a pessoa for notar a mudança, incluir uma linha no começo de `novidades`, no mesmo arquivo.
3. Rodar `php database/test_ajuda.php`. Ele acusa item do menu sem artigo, link quebrado e nome que não existe em nenhuma tela.

## Testes

`php database/test_ajuda.php` não usa banco. `test_cronograma.php` e `test_multi_instituto.php`, na mesma pasta, usam o banco configurado: rodar em banco de teste, um depois do outro.
