# Backoffice no caderno (Fichário): plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** trocar o visual e a navegação de admin, revisor e professor pelo caderno, modelo
Fichário: 11 áreas no menu, divisórias e subabas por área, busca Ctrl+K, sino, componentes
refeitos na base e formulários em seções.

**Architecture:** um registro de navegação (`App\Support\NavegacaoBackoffice`) alimenta menu,
abas, migalhas e busca. Um shell comum (`resources/views/backoffice/_shell.php`) substitui os
shells do admin e do revisor e passa a envolver o professor. Um CSS novo
(`assets/css/backoffice-caderno.css`), carregado depois do `admin.css`, reestiliza as classes
que as 147 telas já usam. Telas mudam só onde quebrarem e nos formulários escolhidos.

**Tech Stack:** PHP 8.2–8.4 sem framework, views PHP, CSS e JS puros (sem build), fontes locais
em `assets/caderno/fontes/`.

**Spec:** `docs/superpowers/specs/2026-12-24-backoffice-caderno-design.md` (ler inteiro, com a
seção "Respostas à revisão do desenho"). Esboços de referência:
`.superpowers/brainstorm/169-1798144214/content/direcao-caderno-v2.html` (modelo A) e
`fichario-telas.html` (lista e formulário). Copie medidas, cores e classes de lá.

## Global Constraints

- Nada muda em regras, rotas existentes, permissões, campos ou validações. Rotas novas só de interface (`GET /admin/pendencias/resumo`).
- Toda tela alcançável hoje continua alcançável pelo menu, pelas divisórias/subabas ou pela busca.
- Tabelas e números nunca giram, nunca ficam sobre pauta ou textura.
- Nenhuma biblioteca nova. Fontes: `assets/caderno/fontes/{geist-vf,instrument-serif-400,instrument-serif-400-italic,kalam-400}.woff2`.
- Tokens do caderno (copiar de `assets/caderno/caderno.css` linhas 13–22): `--papel:#FCFCFA; --pauta:rgba(64,104,196,.15); --margem:rgba(214,64,64,.36); --tinta:#1F3FA8; --violeta:#22104A; --texto2:#5A5078; --linha:#D6D1E2; --laranja:#FF6A00; --laranja-texto:#B84A00; --verde:#1E7A55; --vermelho:#C2362B; --postit:#FFE98A; --mesa:#E7E6EC; --apagado:#9B93B3`. Prefixo das classes novas: `bo-`.
- Assets novos em `assets/` da raiz (servidos em `/assets/`), versionados por `filemtime` sem `@`.
- PHP: nada de `Tipo $x = null` (use `?Tipo`), nada de `@`; avisos viram 500.
- Texto visível em PT-BR com acentuação. Contraste AA em texto, foco visível, teclado em menu/abas/busca, `prefers-reduced-motion`.
- Fins de linha: preservar o EOL de cada arquivo existente (conferir `git diff --stat` com e sem `--ignore-cr-at-eol`).
- Teste unitário: `docker exec desbloqueia-app-1 php tests/Unit/<arquivo>.php`. Smoke: `php tests/Smoke/smoke.php http://127.0.0.1:8010`. Lint: `php -l` (PHP 8.4 local) e `node --check`.
- Ambiente local: Docker na porta 8010; helpers de login em `C:\Users\Dell\AppData\Local\Temp\claude\s\778693268791\scratchpad\fin_http.sh`.

## Review Focus

1. Usuário com uma permissão só (ex.: só `pedidos.ver`): o menu mostra só Vendas, as divisórias mostram só as telas permitidas, nenhum link leva a 403. Teste em Task 1.
2. Tela de detalhe sem item no menu (ex.: `/admin/pedidos/show?id=9`, `/admin/financeiro/lancamentos/editar?id=3`): a área e a divisória certas ficam marcadas, pelo prefixo mais longo. Teste em Task 1.
3. Nomes longos (curso com 120 caracteres, e-mail sem espaços) numa tabela: a folha não estoura; a tabela rola na horizontal dentro do próprio quadro. Conferido em Task 3 com dado de teste.
4. Celular (≤ 900 px): o menu vira gaveta com botão, divisórias e subabas rolam na horizontal, barra de ações fixa não cobre o último campo. Conferido em Task 3 e Task 5.
5. Sem JavaScript: menu, divisórias, filtros e botões de escolha funcionam (são links e rádios); a busca Ctrl+K e o sino simplesmente não aparecem. Conferido em Task 4.

---

### Task 1: Registro de navegação do admin

**Files:**
- Create: `app/Support/NavegacaoBackoffice.php`
- Test: `tests/Unit/navegacao_backoffice.php`

**Interfaces:**
- Produces:
  - `NavegacaoBackoffice::__construct(?RbacService $rbac = null)`
  - `areas(string $perfil): array` — registro cru. Área: `['chave','rotulo','icone','grupo','cor','href','divisorias'=>[['rotulo','telas'=>[['rotulo','href','permissoes'=>[],'prefixos'=>[]]]]]]`. Área com uma única divisória sem rótulo = área sem divisórias visíveis.
  - `menu(string $perfil, int $usuarioId): array` — áreas e telas filtradas por permissão; área sem tela permitida some; `href` da área = primeira tela permitida.
  - `localizar(string $perfil, string $path, array $menu): array` — `['area'=>chave|null,'divisoria'=>int|null,'tela'=>href|null,'migalhas'=>[['rotulo','href']]]`, prefixo mais longo por segmento (mesma regra de `ManualAdmin::capituloDaRota`), comparando o path sem query string.
  - `indiceBusca(string $perfil, int $usuarioId): array` — `[['rotulo','caminho'=>'Área › Divisória','href','tipo'=>'tela'|'manual']]`; capítulos do manual (via `ManualAdminService::indice`) só no perfil `admin`.
  - Perfis: `'admin'` nesta task; `'revisor'` e `'professor'` entram nas Tasks 7 e 8.

- [ ] **Step 1: Write the failing test** `tests/Unit/navegacao_backoffice.php`, no padrão de `tests/Unit/admin_painel.php` (RbacFalso com lista de permissões). Casos:
  - `todos os links do menu antigo continuam no registro`: lista fixa no teste com os 58 hrefs do `_shell.php` atual (extrair com `grep "'href' =>" resources/views/admin/_shell.php` antes de mexer nele) mais `/admin/pedidos/excluidos`, `/admin/pedidos/recuperacao`, `/admin/emails/fila`, `/admin/certificados/retidos`, `/admin/configuracoes-globais/{certificados,financeiro,frontend,seguranca}`, `/admin/financeiro/relatorios/{dre,fluxo-caixa,cursos,centros-custo}`, `/admin/financeiro/conciliacao/regras`, `/admin/financeiro/retencoes/tabelas`, `/admin/cupons/resumo`, `/admin/turmas/emails`, `/admin/avisos/alunos`, `/admin/financeiro/extrato-professor`; cada um aparece como tela de alguma área (Manual sai: `/admin/manual` não é tela).
  - `são 11 áreas na ordem do desenho`: chaves `painel,cursos,turmas,certificados,vendas,financeiro,comunicacao,norminha,site,acessos,ajustes`.
  - `financeiro tem as cinco divisórias`: rótulos `Visão geral, Movimento, Repasses, Relatórios, Cadastros`.
  - `só pedidos.ver vê só Vendas (e Painel)`: `menu('admin',1)` com RbacFalso(['pedidos.ver']) devolve chaves `painel,vendas`; Vendas não contém `/admin/pedidos/excluidos` (exige `pedidos.gerenciar`) nem Cupons.
  - `superadmin vê as 11`.
  - `permissão de cada tela confere com o middleware da rota`: para cada tela, ler `routes/web.php` e achar a linha `$app->get('<href sem query>'`; se houver `permission:x`, `x` está em `permissoes` da tela (ou a tela tem `permissoes` vazio e a rota não exige permissão).
  - `localizar marca detalhe pelo prefixo`: `/admin/pedidos/show` → área `vendas`, tela `/admin/pedidos`; `/admin/financeiro/lancamentos/editar` → `financeiro`, divisória Movimento; `/admin/financeiro` → Visão geral (não Movimento); `/admin/rota-inexistente` → área null.
  - `busca não traz tela sem permissão e traz o manual`: com só `pedidos.ver`, nenhum item com href começando por `/admin/financeiro`; há itens `tipo=manual`.
- [ ] **Step 2: Run** `docker exec desbloqueia-app-1 php tests/Unit/navegacao_backoffice.php` → falha (classe inexistente).
- [ ] **Step 3: Implement** `App\Support\NavegacaoBackoffice` com o mapa do desenho. Permissões: as `permissions_any` atuais do `_shell.php`; telas novas usam a permissão do middleware. Painel sem permissão. Cores das divisórias: escolha livre entre os tokens.
- [ ] **Step 4: Run** o teste → todos passam.
- [ ] **Step 5: Commit** `git add app/Support/NavegacaoBackoffice.php tests/Unit/navegacao_backoffice.php && git commit -m "Backoffice: registro de navegação do admin"` (com a linha Co-Authored-By).

### Task 2: Shell do backoffice no admin (menu, topo, folha, divisórias)

**Files:**
- Create: `resources/views/backoffice/_shell.php`, `resources/views/backoffice/_icones.php`, `assets/css/backoffice-caderno.css`, `assets/js/backoffice.js`
- Modify: `resources/views/admin/_shell.php` (vira um adaptador de ~20 linhas que monta `$bo = [...]` e inclui o shell comum), `resources/views/layout.php` (carregar o CSS e o JS novos para admin/revisor/professor, depois do `admin.css`), `tests/Smoke/smoke.php` ou `tests/Smoke/rotas.php` (marcador)
- Test: smoke

**Interfaces:**
- Consumes: Task 1 (`menu`, `localizar`).
- Produces: o shell recebe `$bo = ['perfil'=>string,'menu'=>array,'local'=>array,'titulo'=>string,'usuario_nome'=>string,'acoes_topo'=>string(html),'lembrete'=>?string]` e `$content`. Marcador `data-bo-shell="<perfil>"` no elemento raiz, uma vez por página. Ícones: `<svg class="bo-i"><use href="#bo-i-<nome>"/></svg>` com os nomes `casa,livro,turma,cert,carrinho,cofre,carta,norminha,site,chave,ajuste,busca,manual,sino,seta,alerta,menu,fechar` (desenhos do esboço; os que faltarem, no mesmo traço).

- [ ] **Step 1: Write the failing check**: em `tests/Smoke/rotas.php`, para as rotas autenticadas do admin, a guarda conta `data-bo-shell="admin"` exatamente 1 vez (siga como a guarda de layout existente conta o componente da Norminha). Rodar o smoke autenticado não é possível sem usuário de teste; então, além disso, script de conferência local no scratchpad: logar (`fin_login`) e, para `/admin/dashboard`, `/admin/pedidos`, `/admin/financeiro/lancamentos`, `/admin/manual`, checar `grep -c 'data-bo-shell="admin"'` = 1 e ausência de `Fatal|Warning:|Deprecated`.
- [ ] **Step 2: Run** o script → falha (marcador ausente).
- [ ] **Step 3: Implement** o shell, conforme o esboço A:
  - menu claro (232 px) com marca, rótulos de grupo em Kalam, item ativo com faixa laranja, área ativa expandida mostrando as divisórias, divisórias coloridas na borda direita, post-it de lembrete opcional no pé;
  - topo com busca (só o gatilho; a paleta é da Task 4), botões Manual (link para `ManualAdmin::capituloDaRota`) e Assistente (move o botão flutuante do `_assistente.php` para o topo quando o usuário pode usar; mantém o painel lateral), sino (placeholder vazio até a Task 4), nome e avatar com inicial;
  - folha com margem vermelha, furos e pauta só no cabeçalho; divisórias `.bo-abas` presas no alto da folha; subabas `.bo-subabas` com marca-texto na ativa; migalhas acima do título;
  - mensagens de sucesso/erro e o `$content` dentro da folha;
  - celular ≤ 900 px: menu vira gaveta (botão no topo, `aria-expanded`, Esc fecha), abas e subabas com rolagem horizontal;
  - o assistente (`_assistente.php`) continua incluído pelo shell nas mesmas condições.
  - Remover do `admin/_shell.php` o array de menu antigo e o HTML antigo.
- [ ] **Step 4: Run** o script e `php tests/Smoke/smoke.php http://127.0.0.1:8010` → marcador 1×, smoke 82/82. Abrir no Chrome `/admin/dashboard` e `/admin/financeiro/lancamentos` em 1440 px e 390 px; comparar com o esboço.
- [ ] **Step 5: Commit** "Backoffice: shell Fichário no admin".

### Task 3: Componentes comuns na base

**Files:**
- Modify: `assets/css/backoffice-caderno.css`
- Modify pontualmente: views do admin cujo estilo inline brigar com a base (registrar a lista no commit)

**Interfaces:**
- Produces (classes para as Tasks 5–8): `.bo-cab` (título serif + `.bo-nota` em Kalam), `.bo-filtros` (+ `.bo-chip` com ✕), `.bo-tabela` (aplicada também a `.admin-table`), `.bo-selo` (`.verde,.laranja,.tinta,.vermelho,.apagado`; aplicada a `.badge` e `.pill`), `.bo-kpi` e `.bo-kpi--alerta` (aplicadas a `.status-card`), `.bo-postit`, `.bo-foto` (capa colada; sem imagem mostra a inicial), `.bo-vazio`, `.bo-paginacao`, botões (`.button-link`, `--primary` laranja, `--ghost`).

- [ ] **Step 1: Prepare a tela de conferência**: dado de teste local com um curso de nome de 120 caracteres e um usuário com e-mail longo sem espaços (criar pelo admin local, anotar ids para apagar no fim).
- [ ] **Step 2: Implement** o reestilo das classes existentes e as novas, seguindo `fichario-telas.html`: tabela branca com cabeçalho em versalete e linha violeta, hover amarelado, valores com `tabular-nums` e `white-space:nowrap`, quadro com `overflow-x:auto`; campos de formulário como linha de caderno (borda inferior `--pauta`, foco laranja), `select` e `textarea` no mesmo estilo; filtros numa faixa tracejada.
- [ ] **Step 2b: Fotos coladas**: aplicar `.bo-foto` (imagem de `cursos_eventos.thumbnail`, pelo mesmo helper de URL que o site usa; sem imagem, a inicial) em "Cursos mais vendidos" do painel e na coluna de nome da lista de cursos.
- [ ] **Step 3: Verify** no Chrome, 1440 px e 390 px: `/admin/pedidos`, `/admin/cursos` (com o curso de nome longo), `/admin/usuarios`, `/admin/financeiro/lancamentos`, `/admin/financeiro/relatorios/dre`, `/admin/cupons`, `/admin/certificados`, `/admin/emails/fila`. Nada estoura a folha; tabelas rolam no próprio quadro; nenhum texto sobre pauta.
- [ ] **Step 4: Run** smoke → 82/82.
- [ ] **Step 5: Commit** "Backoffice: componentes comuns no Fichário".

### Task 4: Busca Ctrl+K e sino de pendências

**Files:**
- Modify: `assets/js/backoffice.js`, `resources/views/backoffice/_shell.php`, `routes/web.php`
- Create: `app/Controllers/Admin/PendenciasController.php`
- Modify: `app/Services/PainelAdminService.php` (método novo)
- Test: `tests/Unit/navegacao_backoffice.php` (casos novos), `tests/Unit/admin_painel.php` (casos novos)

**Interfaces:**
- Consumes: `NavegacaoBackoffice::indiceBusca`, `PainelAdminService::pendencias`.
- Produces:
  - Índice embutido: `<script type="application/json" id="bo-indice">` com o resultado de `indiceBusca`.
  - `PainelAdminService::resumoUrgente(int $usuarioId): array` → `['total'=>int,'itens'=>[['quantidade','titulo','href']]]`, só itens `nivel === 'urgente'`, com cache na sessão por 300 s (chave `bo_pendencias_<usuarioId>`, guarda `['em'=>time(),'dados'=>...]`).
  - `GET /admin/pendencias/resumo` (`auth`; quem não acessa o admin recebe 403 JSON) → `{"ok":true,"total":n,"itens":[...]}`.

- [ ] **Step 1: Write failing tests**:
  - `resumoUrgente conta só urgentes`: com pendências de nível `urgente` e `aviso` (use o mesmo arranjo do teste do painel), `total` = soma das urgentes.
  - `resumoUrgente usa o cache da sessão`: segunda chamada dentro de 300 s não consulta de novo (injete um contador via subclasse que sobrescreve o cálculo).
  - `índice de busca traz rótulos com acento e só links internos`: todo item de `indiceBusca('admin', 1)` tem `rotulo` e `caminho` não vazios e `href` começando por `/admin/`; existe item com rotulo `Lançamentos`.
- [ ] **Step 2: Run** → falham.
- [ ] **Step 3: Implement**:
  - paleta: Ctrl+K ou ⌘K (e clique no gatilho) abre uma folha central com campo e resultados; busca sem acento e sem caixa; setas navegam, Enter abre, Esc fecha; até 8 resultados agrupados (Telas, Manual); atalhos: texto só com dígitos ou no formato do código de pedido leva a `/admin/pedidos?busca=<texto>`; prefixo "aluno " leva a `/admin/usuarios?busca=<resto>` (confira os nomes reais dos parâmetros de busca nas duas telas e use-os);
  - sino: carrega depois da página com `fetch('/admin/pendencias/resumo')`; mostra o número quando > 0 e uma lista ao clicar; sem JS ele não é renderizado (criado pelo JS);
  - lembrete do menu: o primeiro item urgente do mesmo resumo vira o post-it no pé do menu ("Lembrete: 1 conta a pagar vencida"), com link; sem item urgente, o post-it não aparece.
- [ ] **Step 4: Run** os testes e o smoke; no Chrome, Ctrl+K → "lanç" → Enter abre Lançamentos; com JS desligado (DevTools) a página continua navegável.
- [ ] **Step 5: Commit** "Backoffice: busca Ctrl+K e sino de pendências".

### Task 5: Formulário em seções e o lançamento financeiro

**Files:**
- Create: `resources/views/backoffice/_form.php` (helpers de apresentação: `bo_secao_abrir(int $n, string $titulo)`, `bo_secao_fechar()`, `bo_escolha(string $nome, array $opcoes, string $valor, string $rotulo)` que gera rádios estilizados)
- Modify: `assets/css/backoffice-caderno.css` (`.bo-form`, `.bo-secao`, `.bo-escolha`, `.bo-lado`, `.bo-resumo`, `.bo-barra`), view do formulário de lançamento (`resources/views/admin/financeiro/lancamentos/form.php` ou o nome real), view do formulário de conta a pagar/receber se for outro arquivo
- Modify: `app/Controllers/Admin/FinanceiroGerencialController.php` (passar `saldos_contas` = `[conta_id => saldo_atual]` de `listarContas(true)`)

**Interfaces:**
- Consumes: classes da Task 3.
- Produces: helpers de `_form.php` usados nas Tasks 6–8.

- [ ] **Step 1: Write the failing check**: script local que posta um lançamento pelo formulário novo (mesmos nomes de campo de hoje: `tipo`, `situacao`, `valor`, `data_caixa`, `competencia`, `conta_id`, `categoria_id`, `descricao`, anexo) e confere no banco que gravou igual ao formulário antigo; e que a página contém `class="bo-secao"` 3× e `name="tipo"` como rádio.
- [ ] **Step 2: Run** → falha (sem seções).
- [ ] **Step 3: Implement** conforme o esboço 2: seções "O quê", "Quando e onde", "Comprovante"; Tipo e Situação como botões de escolha; post-it de dica; quadro "Antes de salvar" com saldo da conta escolhida e saldo depois (JS atualiza ao trocar conta/valor/tipo; sem JS mostra só o saldo atual); barra de ações fixa com os botões que o formulário já tem (`submit_action`). Na edição, a Situação mostra o valor atual e respeita as regras atuais (ex.: transferência não pode ser prevista: a validação continua no serviço).
- [ ] **Step 4: Run** o script, `tests/Unit/financeiro_lancamentos.php` e o smoke; Chrome 1440/390 px: a barra fixa não cobre o último campo.
- [ ] **Step 5: Commit** "Backoffice: formulário em seções no lançamento financeiro".

### Task 6: Seções nos formulários mais usados

**Files:**
- Modify: views dos formulários de curso, turma, cupom e usuário (`resources/views/admin/cursos/form.php`, `turmas/form.php`, `cupons/form.php`, `usuarios/form.php` ou os nomes reais)

- [ ] **Step 1: Para cada formulário**, anotar os `name` de todos os campos antes (`grep -o 'name="[^"]*"'`), para comparar depois.
- [ ] **Step 2: Implement** seções numeradas agrupando os campos que já existem (sem remover nenhum), botões de escolha para campos de 2–4 opções, post-it de dica onde a tela já tinha texto de ajuda, barra fixa com os botões existentes.
- [ ] **Step 3: Verify**: o conjunto de `name` antes e depois é igual (diff vazio); salvar cada formulário no Docker com um registro de teste e conferir no banco; smoke.
- [ ] **Step 4: Commit** "Backoffice: formulários de curso, turma, cupom e usuário em seções".

### Task 7: Revisor no shell comum

**Files:**
- Modify: `resources/views/revisor/_shell.php` (adaptador), `app/Support/NavegacaoBackoffice.php` (perfil `revisor`: área Painel `/revisor` + uma área "Cursos em revisão" cujas telas são os cursos do revisor, recebidos por parâmetro), `tests/Unit/navegacao_backoffice.php`

**Interfaces:**
- Produces: `menu('revisor', int $usuarioId, array $cursos = [])` onde `$cursos = [['id','nome']]`; a assinatura de `menu` ganha o terceiro parâmetro opcional para todos os perfis.

- [ ] **Step 1: Failing test**: `menu('revisor',1,[['id'=>5,'nome'=>'NR-35']])` contém tela `/revisor/curso?curso_id=5`; `localizar` de `/revisor/curso` marca a área de cursos.
- [ ] **Step 2: Run** → falha.
- [ ] **Step 3: Implement**; o revisor não tem Manual, Assistente nem sino; a busca usa só as telas dele.
- [ ] **Step 4: Run** testes; `php tests/Unit/revisor_permissoes.php`; smoke; Chrome em `/revisor` com o usuário revisor local.
- [ ] **Step 5: Commit** "Backoffice: revisor no Fichário".

### Task 8: Professor no shell comum

**Files:**
- Modify: `resources/views/layout.php` (professor deixa o ramo V4: passa a usar o shell do backoffice como admin/revisor), `app/Support/NavegacaoBackoffice.php` (perfil `professor`), views em `resources/views/professor/**` que dependam de classes V4 (`dc-*` e afins), `tests/Unit/navegacao_backoffice.php`, `tests/Smoke/rotas.php` se alguma guarda esperar o V4 no professor
- Create: `resources/views/professor/_shell.php` (adaptador)

**Interfaces:**
- Produces: perfil `professor` com áreas: Painel (`/professor/dashboard`, sem permissão), Catálogo (`catalogo.professor.ver`), Área do curso (divisórias: Cursos `/professor/area-curso`, Participantes `/professor/area-curso/participantes`, Material `/professor/area-curso/material`, Avaliações pendentes `/professor/area-curso/conteudo/avaliacoes/pendentes`; `area_curso.professor.ver`), Acadêmico (`academico.ver`), Financeiro (Extrato `/professor/financeiro`, RPA `/professor/financeiro/rpa`; `financeiro.professor.ver`).

- [ ] **Step 1: Failing test**: professor só com `area_curso.professor.ver` vê Painel e Área do curso; `localizar('/professor/area-curso/conteudo/avaliacao/corrigir')` marca Área do curso.
- [ ] **Step 2: Run** → falha.
- [ ] **Step 3: Implement**; levantar com `grep -rl 'class="dc-' resources/views/professor` as telas com classes V4 e trocá-las pelos componentes `bo-`/admin; o professor nunca vê comprovantes PIX (regra existente, não tocar nos controllers).
- [ ] **Step 4: Run** testes, smoke, e no Chrome logar como professor local e abrir cada tela do menu em 1440/390 px.
- [ ] **Step 5: Commit** "Backoffice: professor no Fichário".

### Task 9: Varredura de todas as telas

**Files:** views que quebrarem; `assets/css/backoffice-caderno.css`.

- [ ] **Step 1: Listar** todas as rotas GET de `/admin`, `/professor` e `/revisor` sem parâmetro obrigatório (`grep "\$app->get('/admin" routes/web.php`), e montar um script local que abre cada uma logado e salva status, presença do marcador e ausência de erro PHP.
- [ ] **Step 2: Run** → todas 200 (ou o redirect de hoje), marcador 1×, zero erros.
- [ ] **Step 3: Screenshot pass** no Chrome em todas as telas listadas (1440 px), anotando as que quebraram; corrigir uma a uma (estilo inline conflitante, largura fixa, tabela dentro de tabela). Conferir também as telas de layout próprio: área interna do curso, editor de quiz, modelos de certificado, editor de e-mail (CKEditor).
- [ ] **Step 4: Run** smoke e todos os testes de `tests/Unit/` que já passavam (financeiro_*, admin_*, revisor_permissoes, quiz_system).
- [ ] **Step 5: Commit** "Backoffice: ajustes da varredura de telas".

### Task 10: Manual, OpenSpec e entrega

**Files:**
- Modify: `resources/manual/primeiros-passos.md` (seção de navegação: menu de áreas, divisórias, Ctrl+K, sino), `resources/manual/assistente.md` (botão no topo)
- Create: `openspec/changes/backoffice-caderno/{proposal.md,design.md,specs/backoffice-navegacao/spec.md,tasks.md}`
- Modify: `.gitignore` (já tem `.superpowers/`, commitar)

- [ ] **Step 1:** Atualizar o manual; `php C:/Users/Dell/AppData/Local/Temp/claude/s/778693268791/scratchpad/verifica_manual.php .` → `problemas: 0`; `tests/Unit/admin_manual.php` passa.
- [ ] **Step 2:** Mudança OpenSpec com requisitos (menu por permissão, nenhuma tela perdida, localizar por prefixo, busca por permissão, sino com cache) e cenários; `openspec validate backoffice-caderno` e `--all` válidos.
- [ ] **Step 3:** Commit; fetch e rebase se o remoto andou; push da `frontend-v4`.
- [ ] **Step 4:** Deploy só com pedido do usuário: backup na VPS (`/backup-local/manual/desbloqueiacursos/<data>/` + Drive), conferência de sobreposição com o trabalho não commitado do servidor, `git merge --no-ff FETCH_HEAD`, `chown desbloqueiacursos` nos arquivos do merge, lint, smoke de produção (`SMOKE_GOOGLE=ativo php tests/Smoke/smoke.php https://desbloqueiacursos.com.br`). Sem migration.
