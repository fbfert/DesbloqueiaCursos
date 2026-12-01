# Guia de figuras — coleção "Prepare-se para o estágio" (cursos 130 e 131)

As figuras são **SVG desenhado no próprio HTML da aula**, sem arquivo externo nem imagem
em base64. São esquemas didáticos no estilo infográfico, não ilustração artística. Cada
figura precisa **acrescentar informação** que o texto sozinho passa pior: onde as coisas
estão, quanto tempo passa, o que a criança vê. Figura decorativa não entra.

## O que desenhar (bons tipos)

- **Planta vista de cima**: sala, roda, refeitório, parque. Mostra onde ficam a porta, a
  janela, as mesas, a fonte de ruído, a criança, o regente e o estagiário.
- **Roda ou fila em esquema**: crianças como círculos numerados, com uma seta mostrando por
  onde passa o dado ou a vez e quantas esperas há até chegar de novo.
- **Linha do tempo / antes–durante–depois**: faixas horizontais com o que aconteceu em cada
  momento.
- **O objeto que a criança consulta**: o card do próximo passo, a rotina em figuras, o
  cartão de pausa. É desenhado como ele seria de verdade, com pictogramas simples.
- **Comparação lado a lado**: "antes do ajuste" × "depois do ajuste" na mesma planta.

## Estilo (obrigatório)

- Estrutura:
  ```html
  <figure class="figura">
    <svg viewBox="0 0 680 360" role="img" aria-label="Descrição curta e completa do que a figura mostra">
      …
    </svg>
    <figcaption>Legenda que diz o que observar na figura.</figcaption>
  </figure>
  ```
  Use **`aria-label` no `<svg>`**, e **não** use `<title>`/`<desc>` dentro dele: o validador de
  HTML do gravador trata `<title>` fora do `<head>` como erro. A largura do `viewBox` é
  sempre 680; a altura fica livre, entre 220 e 480.
- **Cores**, só estas, em hexadecimal nos atributos `fill`/`stroke` (não use `var()`):
  roxo `#4B008E`, violeta `#7c3aed`, laranja `#FF6A00`, verde-água `#00C9A7`,
  texto `#1f2937`, cinza `#6b7280`, fundo `#faf7ff`, borda `#ede8f5`, branco `#ffffff`.
  Tons claros para áreas grandes: `#f3edff` (lilás), `#fff1e6` (pêssego), `#e6faf6` (verde).
- **Pessoas**: figura simples, com cabeça (círculo) e corpo (retângulo arredondado), **sem
  rosto desenhado** e sem traços que sugiram diagnóstico. Varie o tom de pele entre
  `#8d5524`, `#c68642`, `#e0ac69` e `#f1c27d`. Crianças menores que adultos. Destaque a
  criança do caso com um contorno laranja e rotule-a pelo nome usado na aula.
- **Texto no SVG**: `font-family="inherit"`, tamanho mínimo **14** no viewBox, em português
  com acentuação. Rótulos curtos, de 1 a 4 palavras; a explicação fica no texto e na legenda.
- Traços `stroke-width` de 2 a 3, cantos arredondados (`rx`), muito espaço em branco.
  Use `<marker>` para pontas de seta.
- **Tamanho**: no máximo **9 KB por figura**. Use `<g>`/`<use>` para repetir elementos.
- Nada de `<script>`, `<image>`, `href` externo, atributo `on*`, `<foreignObject>` ou fonte
  externa.

## Onde pôr na aula

- **Duas figuras por aula**, logo depois do trecho que cada uma ilustra. Não as coloque no
  cabeçalho nem antes da cena de abertura.
- Uma delas, de preferência, ancorada na **cena principal** da aula.
- As figuras também respeitam as travas do curso: nenhuma criança "rotulada", nada clínico.

## Como trabalhar

```bash
cd /home/desbloqueiacursos/public_html
php scripts/gravar_aula_tea.php [--slug=…] --item=ID --exportar=PASTA/corpo-ID.html   # corpo atual, do banco
# edite: só INSIRA as <figure>; não reescreva o texto existente
php scripts/gravar_aula_tea.php [--slug=…] --item=ID --corpo=PASTA/corpo-ID.html --dry-run
php scripts/gravar_aula_tea.php [--slug=…] --item=ID --corpo=PASTA/corpo-ID.html
```
O curso 130 é o padrão (sem `--slug`); o 131 usa `--slug=estagio-tdah-educacao-infantil-anos-iniciais`.
Antes de gravar, renderize para conferir:
`chromium-browser --headless --disable-gpu --no-sandbox --screenshot=PASTA/ID.png --window-size=760,6000 file://PAGINA.html`
(a página completa pode ser montada com o `--dry-run` desligado num arquivo à parte, ou
colando o CSS de `resources/templates/tea/*.css` num `<style>`). Leia o PNG e corrija
sobreposição de textos, rótulos cortados e setas apontando para o lugar errado.

## Lições do piloto (aulas 2064 e 2090 — use como exemplo de qualidade)

Exemplos prontos: `/tmp/claude-0/-home-desbloqueiacursos/figuras/exemplos/aula-2064-com-figuras.html`
e `aula-2090-com-figuras.html` (procure `<figure class="figura">`).
- **Nunca ponha uma figura antes de um exercício cuja resposta ela entregue**; ponha depois da devolutiva.
- Confira cada figura renderizada **isolada** (só a `<figure>` + o CSS dos templates, janela 760 px)
  e procure rótulo sobreposto a pessoa/objeto — foi o defeito que sobrou no piloto.
- Setas: `<marker ... markerUnits="userSpaceOnUse">` para a ponta não ficar gigante.
- Ids de `<defs>` devem ter **prefixo único por figura** (ex.: `a2051f1-seta`): duas figuras na
  mesma página com o mesmo id quebram uma à outra.
- Nomes e idades nas figuras = exatamente os da aula.
