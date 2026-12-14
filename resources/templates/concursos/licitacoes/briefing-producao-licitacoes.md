# Briefing de produção — curso 136 (Nova Lei de Licitações para Concursos)

Curso: "Nova Lei de Licitações para Concursos (Lei nº 14.133/2021)" (id 136, slug `concursos-lei-14133`,
20 h/a, EAD, sem vídeos). Terceiro curso da categoria **Concursos**, no formato dos cursos 134 e 135.

Público: candidatos a concursos públicos cujo edital cobra a Lei 14.133/2021 (carreiras administrativas,
de controle, tribunais, tribunais de contas, Ministério Público, polícias, áreas fiscais) e servidores de
compras. Não precisam saber Direito. O curso ensina a lei **como as bancas cobram**: letra da lei,
prazos, percentuais, distinções finas e as trocas de palavra que tornam uma assertiva errada.

A lei tem 194 artigos e o curso tem 12 aulas de conteúdo: **priorize o que mais cai** (o mapa abaixo
já diz o que entra em cada aula). O que for de baixa incidência fica fora da aula; não tente cobrir tudo.

## Fontes: a única base factual do curso

Pasta (caminho absoluto): `/home/desbloqueiacursos/public_html/resources/templates/concursos/licitacoes/fontes/`

| Arquivo | O que é |
|---|---|
| `lei-14133-2021-vigente.txt` | **Lei 14.133/2021**, texto compilado do Planalto (dez/2026), sem trechos revogados, um dispositivo por linha. Alterada pelas Leis 14.628/2023, 14.770/2023, 15.210/2025, 15.266/2025, 15.471/2026 e pela LC 198/2023 |
| `dec-12807-2025-valores-2026.txt` | **Decreto 12.807, de 29/12/2025**: valores da lei atualizados, em vigor desde 1º/01/2026 (anexo no fim do arquivo) |
| `dec-11246-2022.txt` | Decreto 11.246/2022: agente de contratação, equipe de apoio, comissão, gestor e fiscal **no âmbito federal** |
| `dec-11462-2023.txt` | Decreto 11.462/2023: sistema de registro de preços **no âmbito federal** |
| `lc-123-2006-arts42a49.txt` | LC 123/2006, arts. 42 a 49 (microempresas e empresas de pequeno porte nas licitações) |
| `cp-arts337E-337P.txt` | Código Penal, arts. 337-E a 337-P (crimes em licitações, incluídos pela Lei 14.133) |
| `cf-1988-arts22-37-173.txt` | Constituição: art. 22, XXVII; art. 37, caput e XXI; art. 173, § 1º, III (só esses trechos) |

**Antes de escrever, leia os artigos do seu tema na fonte** (`grep -n "^Art\. 75\." arquivo`, `sed -n`).
Cada dispositivo está numa linha. Cuidados com o arquivo da lei:
- **do art. 178 em diante a lei reescreve outras leis** (Código Penal, Lei 8.987, Lei 11.079 etc.). Linhas
  como "Art. 37 ......", "Art. 10. A contratação de parceria público-privada..." e "Art. 337-E" no fim
  do arquivo **não são artigos da Lei 14.133**. Para os crimes, use o arquivo do Código Penal;
- "(VETADO)" seguido de um parágrafo com o mesmo número e "(Promulgação partes vetadas)" = veto
  derrubado: **o texto promulgado vale** (ex.: art. 54, § 1º, extrato do edital no diário oficial e em
  jornal diário de grande circulação; art. 37, § 2º);
- o art. 191 aparece duas vezes: a redação da MP 1.167/2023 ("Vigência encerrada") não vale.

## Travas (aulas E questões: nunca violar, nem em gabarito nem em distrator explicado)

1. **Todo número de artigo, inciso, parágrafo, prazo, valor ou percentual citado tem que estar na
   fonte** e ser conferido com `grep` antes de entregar. Na dúvida, descreva sem número ("a lei
   prevê..."). Proibido inventar dispositivo, decreto, portaria, instrução normativa, súmula ou
   acórdão. Formato das provas: "art. 75, II", "art. 75, § 1º", "art. 6º, XLI". Diga sempre de qual
   norma é o artigo quando não for da Lei 14.133 ("Decreto 11.462/2023, art. 22"; "CP, art. 337-E";
   "LC 123/2006, art. 44").
2. **Valores: letra da lei × valor atualizado.** A lei manda atualizar os valores todo ano pelo IPCA-E
   (art. 182). O texto da lei ainda mostra os valores originais; **os valores vigentes em 2026 são os do
   Decreto 12.807/2025**:

   | Dispositivo | Texto da lei | Valor para 2026 (Dec. 12.807/2025) |
   |---|---|---|
   | art. 75, I (obras, serviços de engenharia, manutenção de veículos) | R$ 100.000,00 | R$ 130.984,20 |
   | art. 75, II (outros serviços e compras) | R$ 50.000,00 | R$ 65.492,11 |
   | art. 75, IV, "c" (pesquisa e desenvolvimento, obras e serviços de engenharia) | R$ 300.000,00 | R$ 392.952,63 |
   | art. 75, § 7º (manutenção de veículos, fora da regra do § 1º) | R$ 8.000,00 | R$ 10.478,74 |
   | art. 95, § 2º (contrato verbal) | R$ 10.000,00 | R$ 13.098,41 |
   | art. 6º, XXII (grande vulto) | R$ 200.000.000,00 | R$ 261.968.421,04 |
   | art. 37, § 2º e art. 70, III | R$ 300.000,00 | R$ 392.952,63 |

   Ensine os dois e diga de onde vem cada um ("o texto da lei fala em R$ 50.000,00; atualizado para 2026
   pelo Decreto 12.807/2025, o limite é R$ 65.492,11"). Provas costumam cobrar a letra da lei. **Em
   questão ou exercício que dependa de valor, o enunciado diz qual base usa** ("segundo o texto da Lei
   14.133" ou "considerando os valores atualizados para 2026"); nunca deixe as duas leituras possíveis.
   O art. 3º do Decreto 12.807/2025 delegou à autoridade máxima do Ministério da Gestão e da Inovação em
   Serviços Públicos as atualizações dos exercícios seguintes: diga que os valores mudam todo ano.
3. **Regra federal × norma geral.** A Lei 14.133 traz **normas gerais** para União, Estados, DF e
   Municípios (art. 1º; CF, art. 22, XXVII). Os Decretos 11.246/2022 e 11.462/2023 regulamentam **no
   âmbito federal**: cite-os assim, nunca como regra para estados e municípios.
4. **Normas que podem ser citadas, e só estas:** as dos arquivos da pasta, no que estiver neles. Leis
   8.666/1993, 10.520/2002 e 12.462/2011 (RDC) só como "as leis anteriores, revogadas" (art. 193), sem
   detalhar o conteúdo delas. Lei 13.303/2016 só como o art. 1º, § 1º, a menciona. Nada de instruções
   normativas, portarias, jurisprudência do TCU, súmulas, casos reais, órgãos ou empresas reais em
   exemplo, nomes de autores ou de bancas reais em enunciado. Pode dizer "no estilo de banca".
5. **Trechos de lei entre aspas = transcrição literal da fonte.** Se adaptar, tire as aspas e escreva
   "a lei prevê que...".
6. **Distinções que as bancas exploram e o curso tem que deixar nítidas** (confirme cada uma na fonte):
   - **modalidades** (art. 28): pregão, concorrência, concurso, leilão e diálogo competitivo; vedadas
     outras modalidades e a combinação delas (§ 2º). Convite e tomada de preços **não existem** na Lei
     14.133. Pregão é **obrigatório** para bens e serviços **comuns**, com critério menor preço ou maior
     desconto (art. 6º, XLI); não se aplica a serviços técnicos especializados de natureza
     predominantemente intelectual nem a obras e serviços de engenharia, **exceto** os serviços comuns de
     engenharia (art. 29, parágrafo único). Leilão: alienação de imóveis ou de móveis inservíveis ou
     legalmente apreendidos, maior lance (art. 6º, XL). Diálogo competitivo: hipóteses restritas do
     art. 32; prazo mínimo de **25 dias úteis** para manifestação de interesse; comissão de pelo menos
     **3** servidores efetivos ou empregados públicos;
   - **critérios de julgamento** (art. 33, seis) × **regimes de execução** (art. 46, sete) × modalidades:
     não misture as três listas;
   - **fases** (art. 17, em sequência): preparatória, divulgação do edital, propostas e lances,
     julgamento, habilitação, recursal, homologação. Habilitação **depois** do julgamento; a inversão
     exige ato motivado e previsão no edital (§ 1º). Forma eletrônica preferencial; presencial motivada,
     com sessão gravada em áudio e vídeo (§ 2º);
   - **agente de contratação** (art. 8º): servidor efetivo ou empregado público dos quadros
     permanentes; responde individualmente, salvo se induzido a erro pela equipe (§ 1º); comissão de no
     mínimo **3** membros para bens ou serviços especiais (§ 2º); no pregão, é o **pregoeiro** (§ 5º);
   - **prazos mínimos do art. 55** (dias **úteis**, da divulgação do edital): bens 8 (menor preço ou
     maior desconto) ou 15; serviços e obras 10 (comuns) ou 25 (especiais), 60 (contratação integrada),
     35 (semi-integrada e demais); maior lance 15; técnica e preço ou melhor técnica 35. Impugnação e
     esclarecimento: **qualquer pessoa**, até **3 dias úteis** antes da abertura; resposta em até 3 dias
     úteis, limitada ao último dia útil anterior à abertura (art. 164);
   - **inexequibilidade em obras e serviços de engenharia**: abaixo de **75%** do orçado (art. 59, § 4º);
     garantia adicional abaixo de **85%** (§ 5º);
   - **encerramento** (art. 71): revogação por conveniência e oportunidade, motivada por **fato
     superveniente** comprovado (§ 2º) × anulação por **ilegalidade insanável**, de ofício ou por
     provocação; em ambas, **prévia manifestação dos interessados** (§ 3º);
   - **recursos** (art. 165): recurso em **3 dias úteis**; pedido de reconsideração em **3 dias úteis**;
     intenção de recorrer imediata, sob pena de preclusão, contra julgamento e habilitação (§ 1º); a
     autoridade reconsidera em 3 dias úteis ou encaminha, e a superior decide em até **10 dias úteis**
     (§ 2º); contrarrazões com o mesmo prazo (§ 4º);
   - **inexigibilidade** (art. 74: competição **inviável**, rol exemplificativo, "em especial") ×
     **dispensa** (art. 75: competição viável, a lei permite não licitar, rol taxativo) × **licitação
     dispensada** (art. 76: alienações). Inexigibilidade **vedada** para serviços de publicidade e
     divulgação (art. 74, III); artista consagrado pela crítica especializada ou pela opinião pública
     (II). Dispensa por valor: somatório no **exercício financeiro** e no **mesmo ramo de atividade**
     (art. 75, § 1º); valores **duplicados** para consórcio público e agência executiva (§ 2º); aviso
     preferencial de **3 dias úteis** (§ 3º); emergência e calamidade no inciso VIII (confira prazo e
     vedação de prorrogação na fonte);
   - **ata de registro de preços**: vigência de **1 ano**, prorrogável **por igual período** se o preço
     for vantajoso (art. 84);
   - **garantia** (arts. 96 a 99): exigência a critério da autoridade, prevista no edital; **o contratado
     escolhe** a modalidade (caução, seguro-garantia, fiança bancária, título de capitalização); até
     **5%**, majorável a **10%** (art. 98); obras de grande vulto: seguro-garantia com cláusula de
     retomada de até **30%** (art. 99);
   - **duração**: serviços e fornecimentos contínuos com prazo de até **5 anos** (art. 106) e
     prorrogação até **10 anos** (art. 107); confira na fonte os demais prazos (arts. 108 a 114) antes de
     citá-los. Contrato verbal nulo, salvo pequenas compras ou pronto pagamento (art. 95, § 2º; valor no
     quadro da trava 2);
   - **alteração unilateral** (art. 124, I) × **por acordo** (II); limites de **25%** para acréscimos ou
     supressões e **50%** só para **acréscimos** em reforma de edifício ou de equipamento (art. 125);
   - **extinção** (art. 137): motivos do caput; direitos do contratado no § 2º (suspensão por mais de
     **3 meses**; suspensões que somem **90 dias úteis**; atraso de pagamento superior a **2 meses**);
   - **sanções** (art. 156): advertência, multa, impedimento de licitar e contratar, declaração de
     inidoneidade. Multa de **0,5% a 30%** do valor do contrato (§ 3º); impedimento no **ente federativo
     que aplicou**, por no máximo **3 anos** (§ 4º); inidoneidade em **todos os entes**, de **3 a 6
     anos** (§ 5º), precedida de análise jurídica e de competência exclusiva de ministro ou secretário
     (§ 6º); multa cumulável com as demais (§ 7º). Processo de responsabilização (art. 158) por comissão
     de **2 ou mais servidores estáveis**, defesa em **15 dias úteis**, prescrição em **5 anos**.
     Reabilitação após **1 ano** (impedimento) ou **3 anos** (inidoneidade) (art. 163);
   - **linhas de defesa** (art. 169): 1ª agentes e autoridades da governança; 2ª assessoramento jurídico
     e controle interno do próprio órgão; 3ª órgão central de controle interno e tribunal de contas;
   - **crimes**: estão no **Código Penal** (arts. 337-E a 337-P), não na Lei 14.133; multa não inferior
     a **2%** do valor do contrato (art. 337-P). Confira cada pena no arquivo antes de citar;
   - **ME e EPP**: a Lei 14.133 manda aplicar os arts. 42 a 49 da LC 123 (art. 4º), com os limites dos
     §§ 1º e 2º; confira na LC os percentuais de empate ficto e o prazo de regularização fiscal.
7. **Pessoas e organizações dos exemplos são fictícias**: nomes brasileiros diversos; órgãos e empresas
   genéricos e **sempre os mesmos ao longo do curso**: "a Prefeitura de Vale Serrano", "a Secretaria
   Estadual de Saúde de um estado fictício", "a autarquia Instituto Estadual de Pesquisas (Iepe)", "a
   Construtora Alicerce Ltda.", "a Papelaria Ponto Certo ME", "a empresa TecnoServ Soluções". Nunca
   órgão, empresa ou caso real.
8. **Português brasileiro com acentuação correta.** Nunca cite "trava N" nem este briefing no texto.
   Exemplos e pegadinhas são frases completas: **nunca escreva reticências como molde** ("A lei prevê
   ... dias") nem copie os exemplos deste briefing literalmente.

## Mapa do curso (não invada o tema de outra aula; remeta pelo título, nunca pelo id)

| Mód. | Aulas (item · conteúdo) |
|---|---|
| 1 Fundamentos, agentes públicos e fase preparatória | **2198** CF (art. 22, XXVII; art. 37, XXI; art. 173, § 1º, III); âmbito (arts. 1º a 4º, incluindo § 1º do art. 1º, empresas estatais fora, e art. 3º, o que a lei não abrange); ME e EPP (art. 4º e LC 123 só no essencial: o detalhe é de outra aula do módulo 3); princípios (art. 5º); definições mais cobradas do art. 6º (bens e serviços comuns × especiais, obra × serviço de engenharia, grande vulto, ETP, termo de referência, anteprojeto, projeto básico, sobrepreço, superfaturamento); objetivos (art. 11) · **2199** agentes públicos (arts. 7º a 10: gestão por competências, segregação de funções, agente de contratação, comissão, pregoeiro, Decreto 11.246/2022 como regra federal); processo licitatório (arts. 11 a 17: objetivos, fases do art. 17, forma eletrônica); fase preparatória (arts. 18 a 27: ETP, termo de referência, matriz de riscos, orçamento sigiloso, pesquisa de preços do art. 23, plano de contratações anual, catálogo; margem de preferência só citando o art. 26) · **2200** REVISÃO do módulo 1 |
| 2 Modalidades, critérios e regimes | **2201** arts. 28 a 32 (as cinco modalidades, vedações do § 2º, pregão e concorrência no rito comum, art. 29, concurso, leilão, diálogo competitivo); definições do art. 6º, XXXVIII a XLII; quadro "modalidade × objeto × critério" · **2202** critérios de julgamento (arts. 33 a 39: menor preço, maior desconto, melhor técnica ou conteúdo artístico, técnica e preço, maior lance, maior retorno econômico; banca do art. 37); regimes de execução (art. 46 e definições do art. 6º); disposições setoriais só no que ajudar (arts. 40 a 45, compras e serviços: citar sem detalhar) · **2203** REVISÃO do módulo 2 |
| 3 Fase externa | **2204** divulgação do edital (arts. 53 e 54: parecer jurídico, PNCP, extrato no diário oficial e em jornal), prazos mínimos (art. 55), apresentação de propostas e lances (arts. 56 a 58: modos aberto e fechado, garantia de proposta de até 1%, confira), julgamento (arts. 59 a 61: desclassificação, inexequibilidade, desempate do art. 60, negociação do art. 61); impugnação e esclarecimento (art. 164) · **2205** habilitação (arts. 62 a 70: jurídica, técnica, fiscal, social e trabalhista, econômico-financeira; documentação do art. 70); LC 123 (regularização fiscal tardia, empate ficto); encerramento (art. 71: saneamento, revogação, anulação, adjudicação e homologação); recursos e reconsideração (arts. 165 a 168) · **2206** REVISÃO do módulo 3 |
| 4 Contratação direta | **2207** processo de contratação direta (art. 72: documentos; art. 73: responsabilidade solidária por contratação direta indevida); inexigibilidade (art. 74, incisos e §§) · **2208** dispensa (art. 75: valores com o quadro da trava 2, §§ 1º a 7º, incisos mais cobrados: III, IV, VIII emergência e calamidade, e os demais só em quadro); licitação dispensada nas alienações (art. 76, sem esgotar as alíneas); crime do CP, art. 337-E, só como gancho · **2209** REVISÃO do módulo 4 |
| 5 Procedimentos auxiliares e contratos | **2210** procedimentos auxiliares (art. 78): credenciamento (art. 79, incluindo o comércio eletrônico do inciso IV e o Sicx), pré-qualificação (art. 80), procedimento de manifestação de interesse (art. 81), sistema de registro de preços (arts. 82 a 86, com Decreto 11.462/2023 como regra federal), registro cadastral (arts. 87 e 88) · **2211** formalização dos contratos (arts. 89 a 95: cláusulas necessárias, convocação, prazo, instrumento e substitutos, contrato verbal); garantias (arts. 96 a 102); alocação de riscos (art. 103) só no essencial; prerrogativas da Administração (art. 104); duração (arts. 105 a 114) · **2212** REVISÃO do módulo 5 |
| 6 Execução, sanções, controle e crimes | **2213** execução (arts. 115 a 123: fiscal e gestor, preposto, subcontratação, responsabilidade por encargos); alteração (arts. 124 a 136: limites do art. 125, equilíbrio econômico-financeiro, reajuste, repactuação); extinção (arts. 137 a 139); recebimento do objeto (art. 140); pagamento (arts. 141 a 146, ordem cronológica); nulidades (arts. 147 a 150) e meios alternativos de solução de controvérsias (arts. 151 a 154) só no essencial · **2214** infrações (art. 155) e sanções (arts. 156 a 163: dosimetria, processo, prescrição, desconsideração da personalidade jurídica, reabilitação); controle das contratações (arts. 169 a 173: linhas de defesa, tribunais de contas); crimes (CP, arts. 337-E a 337-P: tipos e penas mais cobrados) · **2215** REVISÃO do módulo 6 |
| 7 Avaliação | quiz 64: 30 questões (10 FUNDAMENTOS_MODALIDADES, 10 FASE_EXTERNA_DIRETA, 10 CONTRATOS_SANCOES), 70% |

## Aulas: formato técnico

- Escreva **só o corpo**, num arquivo `.html`, começando exatamente com `<div class="licao">` e
  terminando no `</div>` que fecha a lição. Sem `<html>`, `<head>`, `<style>`, `<script>`,
  `<iframe>`, atributos `on*`, links ou imagens externas. O CSS é colado pelo gravador.
- Cabeçalho obrigatório (título = o título exato do item, como na tabela de itens abaixo):
  `<div class="licao-cabecalho"><div class="licao-icone"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">…</svg></div><h1 class="licao-titulo">TÍTULO</h1></div>`
- Subtítulos `<h3><span class="h-icone"><svg …>…</svg></span>Texto</h3>`. Ícones: copie o miolo do
  SVG de `/home/desbloqueiacursos/public_html/.claude/skills/conteudo-html-expandido/icons.php`, com
  os mesmos atributos do `<svg>` acima. Estruturas dos componentes do design system:
  `/home/desbloqueiacursos/public_html/.claude/skills/conteudo-html-expandido/SKILL.md`.
- **Modelo pronto do mesmo formato** (só a forma, não o assunto):
  `/tmp/claude-0/s/957436429387/scratchpad/lic/modelo-conteudo.html` (aula de conteúdo) e
  `/tmp/claude-0/s/957436429387/scratchpad/lic/modelo-revisao.html` (revisão), do curso 135. Não copie
  o texto nem os exemplos.
- **Tamanho:** texto da aula entre **24 e 36 KB**, mais as figuras (até 9 KB cada). Mínimo técnico
  18 KB (o gravador reprova abaixo).
- **Componentes do design system** (já carregado): `card-pratica`, `card-dica`, `card-resumo`
  (**obrigatório, ao final**), `alerta-educacional`, `grade`/`grade-item`, `fluxo`/`fluxo-passo`/
  `fluxo-num`, `mapa-mental` (`mapa-central`, `mapa-ramos`, `mapa-ramo`, `mapa-ramo-caixa`),
  `linha-tempo`, `comparacao`/`comparacao-lado bom|ruim`, `checklist`, `quadro` (tabela). **Toda aula
  tem um mapa mental** e pelo menos um quadro comparativo ou fluxo; de 4 a 7 componentes.
- **Componentes da categoria Concursos** (`resources/templates/concursos/concursos-extensao.css`):
  - Dispositivo legal (transcrição literal): `<div class="lei"><p>"Art. 75. É dispensável a licitação:"</p><cite>Lei 14.133/2021, art. 75, caput</cite></div>`
  - Pegadinha de banca (frase inteira):
    `<div class="pegadinha"><strong>Pegadinha de prova</strong><p>Na prova aparece: <span class="troca">a revogação da licitação pode se fundar em qualquer motivo de conveniência, ainda que anterior ao edital</span>. O certo é: <span class="certo">o motivo determinante da revogação tem de resultar de fato superveniente devidamente comprovado</span>.</p></div>`
  - Item no formato de banca já resolvido, para estudo (sem pedir resposta): `<div class="item-prova"><span class="selo">Múltipla escolha</span><p class="enunciado">…</p><ol class="alternativas"><li>…</li><li class="correta">…</li>…</ol><p class="fonte">Questão inédita no estilo de banca</p></div>`. Selos: `selo`, `selo verde`, `selo vermelho`.
  - Pergunta de reflexão: `<p class="pergunta">…</p>`
  - **Exercício com gabarito comentado (obrigatório):**
    ```html
    <div class="exercicio"><span class="exercicio-rotulo">Exercício 1 · Múltipla escolha</span>
      <p>Enunciado…</p>
      <ol class="opcoes"><li>…</li><li>…</li><li>…</li><li>…</li></ol>
      <details class="devolutiva"><summary>Ver gabarito comentado</summary>
        <div class="devolutiva-corpo"><p>Gabarito: C. Por quê, com o dispositivo.</p><p>A …; B …; D … (comente cada opção)</p></div>
      </details>
    </div>
    ```
    Formato certo ou errado: `<span class="exercicio-rotulo">Exercício 2 · Certo ou errado</span>`,
    a assertiva num `<p>`, **sem** `ol.opcoes`, e a devolutiva começa com "Gabarito: Certo." ou
    "Gabarito: Errado." e explica a troca de palavra, se houver.
- **Aulas de conteúdo:** cena curta de abertura com um caso concreto (órgão ou empresa fictícios) →
  `checklist` "o que você vai dominar nesta aula" → 3 a 5 seções `h3` que explicam de verdade (o
  porquê, exemplos, a letra da lei em `.lei`, ao menos 2 `.pegadinha`) → **3 a 4 exercícios** (pelo
  menos 1 múltipla escolha e 1 certo ou errado) → `card-resumo` com os pontos que mais caem.
- **Aulas de REVISÃO** (última de cada módulo): mapa mental do módulo inteiro → quadro "não confunda"
  com os pares do módulo → quadro das pegadinhas do módulo → **10 exercícios** comentados (6 múltipla
  escolha, 4 certo ou errado), cobrindo as duas aulas do módulo, todos inéditos (não repita os
  exercícios das aulas) → `card-resumo` "checklist da véspera da prova". Texto de 28 a 40 KB.
- Varie a posição da correta nos exercícios (A, B, C e D aparecem como gabarito na aula) e o
  comprimento: a correta não pode ser sempre a mais longa. Nas devolutivas das aulas, citar a letra
  é permitido. **Conte os itens antes de escrever "três..." ou "quatro..."**, e numere os exercícios em
  sequência.
- **Figuras: duas por aula**, conforme `resources/templates/concursos/guia-figuras-concursos.md`
  (estilo, técnica e regras de conteúdo; onde o guia diz "lgpd/fontes", leia "licitacoes/fontes").
  Bons temas: linha das fases do art. 17 com a inversão; árvore "licitar, dispensar ou inexigir?";
  quadro modalidade × objeto × critério; régua dos prazos do art. 55; régua dos valores (letra × 2026);
  escada das sanções com prazo e alcance; três linhas de defesa; fluxo do recurso do art. 165. Ids de
  `<defs>` com o prefixo do item (ex.: `f2208a-seta`). A figura não traz fato que não esteja no texto
  da aula, e todo rótulo de artigo na figura é conferido na fonte.

## Gravação das aulas

```bash
cd /home/desbloqueiacursos/public_html
php scripts/gravar_aula_tea.php --templates=concursos --slug=concursos-lei-14133 --item=ID --corpo=PASTA/corpo-ID.html --dry-run   # até dar OK
php scripts/gravar_aula_tea.php --templates=concursos --slug=concursos-lei-14133 --item=ID --corpo=PASTA/corpo-ID.html             # grava e publica
```
**Sempre com `--templates=concursos`**. Não grave nada no banco por outro meio.

## Lei seca anotada (um item por módulo, não obrigatório)

O texto legal **nunca é digitado**: o gerador copia da fonte pelo número do artigo. Você escreve só o
JSON (formato no cabeçalho de `resources/templates/concursos/gerar_lei_seca.py`), com
`"fontes_dir": "/home/desbloqueiacursos/public_html/resources/templates/concursos/licitacoes/fontes"`.
Chaves de fonte: `l14133`, `dec12807`, `dec11246`, `dec11462`, `lc123`, `cp`, `cflic`.
- Título = título exato do item de lei seca do módulo (tabela de itens).
- 12 a 22 dispositivos do módulo, os mais cobrados, com `linhas` para recortar artigos longos
  (`"§ 1º/I"` = inciso I do § 1º); `destaques` = trechos exatos que a banca troca (prazos, números,
  "preferencialmente", "vedada", "exclusiva"); `incidencia`, `nota` curta, `pegadinha` quando houver,
  `aula` = título da aula que explica.
- Onde a lei traz valor atualizado (trava 2), a `nota` dá o valor de 2026 e o decreto.
- 4 a 6 `exercicios` certo ou errado inéditos e um `resumo` de 5 a 8 itens.
```bash
python3 -I resources/templates/concursos/gerar_lei_seca.py PASTA/leiseca-ID.json PASTA/corpo-ID.html
php scripts/gravar_aula_tea.php --templates=concursos --slug=concursos-lei-14133 --item=ID --corpo=PASTA/corpo-ID.html --dry-run
```
Depois do OK, grave sem `--dry-run`. A lei seca pode ficar abaixo de 18 KB? Não: se o gravador
reprovar por tamanho, acrescente dispositivos, nunca texto inventado.

## Questões: formato técnico

- Um arquivo JSON por bloco, no formato do cabeçalho de `scripts/importar_questoes_tea.php`:
  `"quiz_id": 64`, `"bloco"` (`FUNDAMENTOS_MODALIDADES` | `FASE_EXTERNA_DIRETA` | `CONTRATOS_SANCOES`),
  `questoes[]` com `enunciado`, `dificuldade` (`facil|media|dificil`), `tema` (≤ 190), `explicacao`,
  `referencia` (≤ 120, o dispositivo: "Lei 14.133/2021, art. 75, § 1º" ou "CP, art. 337-E") e
  `alternativas` = **exatamente 4**, uma correta. Texto puro, sem HTML. **30 questões por bloco.**
- Enunciado ≥ 80 caracteres; explicação ≥ 80, que **ensina**: por que a correta está certa, com o
  dispositivo, e qual é o erro de cada distrator, **sempre pelo conteúdo, nunca pela letra**
  (proibido "a alternativa B", "a opção C", "letra D", "a última opção"; as alternativas são embaralhadas).
- Dificuldade 6/18/6 (fácil/média/difícil) em cada bloco de 30.
- Formatos (misture no bloco): direta ("De acordo com a Lei 14.133/2021, ..."), caso concreto curto
  com órgão ou empresa fictícios (pelo menos 10 das 30), "assinale a INCORRETA" (no máximo 4), e
  assertivas I/II/III com alternativas do tipo "Apenas I e III estão corretas" (no máximo 5).
- **Não repita os exercícios das aulas.** As aulas já estão gravadas: exporte os exercícios com
  `php resources/templates/concursos/exportar_quiz_e_exercicios.php 136 64` e leia os do seu bloco. A
  questão do quiz **não pode repetir o cenário nem a proposição** de exercício de aula (o aluno já viu o
  gabarito). Cubra também o que as aulas ensinam e os exercícios não cobraram. Não cobre o que nenhuma
  aula ensina.
- Distratores bons = trocas reais de banca: "tomada de preços" ou "convite" como modalidade; pregão para
  obra; prazo em dias corridos; 5 dias úteis para recurso; inexigibilidade para publicidade; revogação
  sem fato superveniente; garantia escolhida pela Administração; limite de 50% para supressões;
  impedimento em todos os entes; inidoneidade por até 3 anos; crimes "na Lei 14.133"; valor da letra
  da lei apresentado como vigente em 2026 (ou o contrário). Cada distrator precisa estar **errado à luz
  da fonte**: nunca dois defensáveis. Confira a correta e cada distrator com `grep` na fonte.
- **Comprimento:** alternativas com comprimento parecido e a mesma estrutura gramatical. Num bloco de
  30, a correta é a **mais longa** das quatro em **6 a 9** questões e a **mais curta** em **no mínimo
  4 e no máximo 9**. Corrija alongando ou encurtando DISTRATORES, nunca a correta. **Não alongue
  distratores com o mesmo complemento**: cada complemento é específico daquela questão. Nenhum
  fragmento final de 4+ palavras pode se repetir em mais de 2 alternativas do bloco.
- **Palavras absolutas** ("sempre", "nunca", "qualquer", "exclusivamente", "somente", "em nenhuma
  hipótese", "todos", "vedada") não podem aparecer só nos distratores: use-as também em corretas
  quando a lei usa ("qualquer pessoa é parte legítima para impugnar", "vedada a inexigibilidade para
  serviços de publicidade"), e conte antes de entregar.
- Sem duplicar questões entre si.
- Validar: `php scripts/importar_questoes_tea.php --slug=concursos-lei-14133 --arquivo=lote.json --dry-run`.
  **Nunca rode sem `--dry-run`**: a importação real é feita pelo coordenador depois da conferência.

## Itens

| Item | Título exato |
|---|---|
| 2198 | Âmbito de aplicação, princípios e definições essenciais (arts. 1º a 6º) |
| 2199 | Agentes públicos, processo licitatório e fase preparatória: estudo técnico preliminar, termo de referência, matriz de riscos e pesquisa de preços (arts. 7º a 27) |
| 2200 | Revisão do módulo 1: questões comentadas no estilo de banca |
| 2217 | Lei seca anotada do módulo 1: âmbito, princípios, agentes e fase preparatória (arts. 1º a 27) |
| 2201 | As cinco modalidades: pregão, concorrência, concurso, leilão e diálogo competitivo (arts. 28 a 32) |
| 2202 | Critérios de julgamento e regimes de execução (arts. 33 a 39 e 46) |
| 2203 | Revisão do módulo 2: questões comentadas no estilo de banca |
| 2218 | Lei seca anotada do módulo 2: modalidades, critérios de julgamento e regimes de execução (arts. 28 a 46) |
| 2204 | Divulgação do edital, prazos mínimos, apresentação de propostas e julgamento (arts. 53 a 61) |
| 2205 | Habilitação, encerramento da licitação e recursos (arts. 62 a 71 e 165 a 168) |
| 2206 | Revisão do módulo 3: questões comentadas no estilo de banca |
| 2219 | Lei seca anotada do módulo 3: edital, prazos, julgamento, habilitação e recursos (arts. 53 a 71 e 165 a 168) |
| 2207 | O processo de contratação direta e a inexigibilidade de licitação (arts. 72 a 74) |
| 2208 | Dispensa de licitação e licitação dispensada nas alienações (arts. 75 e 76) |
| 2209 | Revisão do módulo 4: questões comentadas no estilo de banca |
| 2220 | Lei seca anotada do módulo 4: contratação direta (arts. 72 a 76) |
| 2210 | Procedimentos auxiliares: credenciamento, pré-qualificação, manifestação de interesse, registro de preços e registro cadastral (arts. 78 a 88) |
| 2211 | Formalização dos contratos, garantias e duração (arts. 89 a 114) |
| 2212 | Revisão do módulo 5: questões comentadas no estilo de banca |
| 2221 | Lei seca anotada do módulo 5: procedimentos auxiliares e contratos (arts. 78 a 114) |
| 2213 | Execução, alteração, extinção, recebimento e pagamento dos contratos (arts. 115 a 154) |
| 2214 | Infrações e sanções administrativas, controle das contratações e crimes em licitações (arts. 155 a 163, 169 a 173 e arts. 337-E a 337-P do Código Penal) |
| 2215 | Revisão do módulo 6: questões comentadas no estilo de banca |
| 2222 | Lei seca anotada do módulo 6: execução, extinção, sanções, controle e crimes (arts. 115 a 173 e Código Penal) |
