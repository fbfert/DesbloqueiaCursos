# Design

## D1. Um registro, três perfis

`NavegacaoBackoffice::areas($perfil, $cursos)` devolve o registro cru (áreas → divisórias →
telas, cada tela com rótulo, destino, permissões e prefixos). `menu()` filtra pela permissão (o
superadmin vê tudo) e descarta divisória e área vazias; o destino de uma divisória ou área é a
primeira tela permitida. O teste `tests/Unit/navegacao_backoffice.php` confere que todo link do
menu antigo continua no registro e que a permissão de cada tela bate com o middleware da rota.

## D2. Marcação da tela atual

`localizar($perfil, $uri, $menu)` escolhe a tela pelo prefixo de caminho mais longo entre o
destino e os prefixos declarados (assim `/admin/pedidos/show?id=9` marca Vendas › Pedidos). Em
empate (os cursos do revisor, que dividem o caminho `/revisor/curso`), vence a tela cuja
querystring aparece igual na URL atual.

## D3. Shell comum

`resources/views/backoffice/_shell.php` recebe `$bo` (perfil, menu, local, índice, início,
nome, subtítulo, manual, assistente, sino, lembrete) e desenha menu, topo, folha, divisórias,
subabas e migalhas. Os shells de admin, revisor e professor só montam `$bo`. O `layout.php` marca
o body com `bo-body` e carrega `backoffice-caderno.css` depois do `admin.css`; o professor passa a
receber `app-admin app-professor`, porque o `admin.css` é escopado em `.app-admin`.

## D4. Visual por cima

O CSS novo reestiliza as classes que as ~147 telas já usam (`admin-page__*`, `status-card`,
`admin-table`, `button-link`, `badge`…), com os tokens do caderno. Tabelas e números ficam sobre
fundo branco, nunca sobre a pauta. Telas mudam só onde quebraram na varredura e nos formulários
escolhidos.

## D5. Sino leve

`PainelAdminService::resumoUrgente($usuarioId)` calcula só o necessário (contagem de PIX e
pendências do financeiro), filtra `nivel === 'urgente'` e guarda o resultado 5 minutos em
`$_SESSION['bo_pendencias_<id>']`. O JavaScript busca depois da página; sem JavaScript o sino e a
busca simplesmente não aparecem (ficam `hidden` no HTML).

## D6. Formulários em seções

`resources/views/backoffice/_form.php` oferece `bo_secao_abrir/fechar` e `bo_escolha` (rádios
estilizados, que funcionam sem JavaScript e com setas). Os `name` dos campos ficam idênticos:
conferido renderizando a tela antes e depois. A barra fixa vem do partial comum `form-actions.php`.
