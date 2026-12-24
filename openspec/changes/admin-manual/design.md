# Design

## D1. Conteúdo em Markdown versionado

Os capítulos ficam em `resources/manual/<slug>.md`, fora da área pública, versionados no git.
Editar o manual é editar um arquivo, sem tela de edição: o manual descreve o código e muda junto
com ele.

## D2. Leitor de Markdown mínimo (`App\Support\MarkdownSimples`)

Sem Composer, o projeto não tem biblioteca de Markdown. O leitor próprio aceita só o subconjunto
usado pelos capítulos: `#`/`##`/`###`, parágrafos, listas `-` e `1.`, tabelas com `|`, negrito,
itálico, código curto, links e avisos (`> **Atenção:**`, `> **Dica:**`, `> **Importante:**`).
Todo texto é escapado antes da formatação inline; links só aceitam caminhos internos (`/…`),
âncoras (`#…`) e `https://`. Títulos `##`/`###` recebem id para âncora e alimentam o sumário.

## D3. Registro de capítulos (`App\Support\ManualAdmin`)

Lista fixa com slug, título, resumo, permissões da área e prefixos de rota cobertos.
`capituloDaRota($caminho)` devolve o capítulo do prefixo mais longo que casa com o caminho
(mesma regra de `AdminMenu::hrefAtivo`), e cai em "primeiros-passos" quando nada casa.

## D4. Acesso

Mesma regra do painel do admin (`DashboardService::canAccessAdminDashboard`, exposta como
`podeAcessarAdmin`). Capítulo de área sem permissão é exibido com aviso, porque ler como uma tela
funciona não dá acesso a ela.

## D5. Busca

No navegador: a página de índice traz o texto puro de cada capítulo num atributo; a busca filtra
os capítulos e mostra o trecho em que o termo aparece. Sem índice no servidor.
