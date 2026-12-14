# Briefing de produção — curso 137 (Regulamentos da ANPD para Concursos)

Curso: "Regulamentos da ANPD para Concursos" (id 137, slug `concursos-regulamentos-anpd`, 30 h/a, EAD, sem
vídeos). Quarto curso da categoria **Concursos**, no padrão do curso 134 (6 módulos × 3 aulas + 1 revisão).

Público: candidatos a concursos na área de proteção de dados, **em especial o concurso da própria Agência
Nacional de Proteção de Dados** (cargo de Especialista em Regulação de Proteção de Dados). A banca contratada
para esse concurso usa itens de **certo ou errado**. O curso trata **só dos regulamentos da ANPD** e do
funcionamento dela como agência reguladora; a LGPD em si é o curso 134 (pré-requisito recomendado): não
reensine a LGPD, use-a só onde o regulamento depende dela. O curso ensina **como as bancas cobram**: letra
da norma, prazos, percentuais, distinções finas e as trocas de palavra que tornam uma assertiva errada.

## Fontes: a única base factual do curso

Pasta (caminho absoluto): `/home/desbloqueiacursos/public_html/resources/templates/concursos/anpd/fontes/`.
Cada arquivo abre com uma linha `[Nota do curso: ...]` que diz de onde veio o texto; um dispositivo por linha.

| Arquivo | O que é |
|---|---|
| `lei-13709-lgpd-vigente.txt` | LGPD compilada (Planalto, dez/2026). Arts. 55-A a 55-M = a ANPD |
| `lei-15352-2026.txt` | Lei 15.352/2026: transformou a ANPD em **Agência** e criou a carreira. Quase todo o texto altera outras leis; use os arts. 12 a 17 (transição) e, para o texto vigente da LGPD, o arquivo da LGPD |
| `lei-13848-2019-vigente.txt` | Lei 13.848/2019 (**Lei das Agências Reguladoras**). A ANPD entrou no art. 2º, XII. Do art. 41 em diante a lei reescreve outras leis: "Art. 6º O mandato..." perto do fim é **da Lei 9.986**, não da 13.848 |
| `lei-10871-2004-arts1a4.txt` | Lei 10.871/2004, arts. 1º a 4º: carreiras das agências; inciso XXI do art. 1º = carreira de Regulação e Fiscalização de Proteção de Dados |
| `res-cd-anpd-01-2021.txt` | **Res. CD/ANPD 1/2021**: Regulamento do Processo de Fiscalização e do Processo Administrativo Sancionador (consolidado com a Res. 4/2023) |
| `res-cd-anpd-04-2023.txt` | **Res. CD/ANPD 4/2023**: Regulamento de Dosimetria e Aplicação de Sanções; Apêndices I (metodologia) e II (mínimos) no fim. Linhas `[fórmula]` = fórmula transcrita da imagem oficial |
| `res-cd-anpd-15-2024.txt` | **Res. CD/ANPD 15/2024**: Regulamento de Comunicação de Incidente de Segurança |
| `res-cd-anpd-18-2024.txt` | **Res. CD/ANPD 18/2024**: Regulamento sobre a atuação do encarregado |
| `res-cd-anpd-02-2022.txt` | **Res. CD/ANPD 2/2022**: agentes de tratamento de pequeno porte (consolidada com a Res. 15/2024) |
| `res-cd-anpd-19-2024.txt` | **Res. CD/ANPD 19/2024**: Regulamento de Transferência Internacional e cláusulas-padrão (Anexo II), com a retificação de 18/08/2025 |
| `res-cd-anpd-32-2026.txt` | **Res. CD/ANPD 32/2026**: reconhecimento da União Europeia (decisão de adequação) |
| `res-cd-anpd-05-2023.txt` | Res. 5/2023: Agenda de Avaliação de Resultado Regulatório 2023-2026 |
| `res-cd-anpd-10-2023.txt` / `res-cd-anpd-30-2025.txt` | Mapas de Temas Prioritários 2024-2025 e **2026-2027** (vigente) |
| `res-cd-anpd-23-2024.txt` / `res-cd-anpd-31-2025.txt` | Agenda Regulatória 2025-2026: a Res. 23 aprova e define as fases; **o anexo vigente é o da Res. 31/2025**, que substituiu o da Res. 23 |
| `enunciado-cd-anpd-01-2023.txt` | Enunciado CD/ANPD 1/2023 (dados de crianças e adolescentes) |

**Antes de escrever, leia na fonte os dispositivos do seu tema** (`grep -n "^Art\. 47\." arquivo`, `sed -n`).
Atenção: nas resoluções, o texto da resolução tem arts. 1º e 2º e o **regulamento anexo recomeça a numeração**
no art. 1º. Quando citar, cite o **artigo do regulamento** ("Res. CD/ANPD 1/2021, art. 47"), que é como as
provas cobram.

## Travas (aulas E questões: nunca violar, nem em gabarito nem em distrator explicado)

1. **Todo número de artigo, inciso, parágrafo, prazo, valor ou percentual citado tem que estar na fonte** e
   ser conferido com `grep` antes de entregar. Proibido número derivado que a fonte não traz (conta feita por
   você apresentada como se fosse da norma). Exercício de cálculo da multa é permitido **só** na aula do
   cálculo e na revisão do módulo 4, com os dados do enunciado e as fórmulas e tabelas do Apêndice I, mostrando
   a conta; o resultado é "o cálculo dá", nunca "a norma fixa". Proibido inventar dispositivo, resolução,
   portaria, guia, nota técnica, decisão da ANPD, súmula ou acórdão. Diga sempre a norma do artigo
   ("Res. CD/ANPD 15/2024, art. 6º"; "LGPD, art. 55-J, XIII"; "Lei 13.848/2019, art. 9º").
2. **Só o texto vigente.** Não ensine conteúdo de minuta, consulta pública ou tomada de subsídios. Pode dizer,
   porque está na agenda vigente (anexo da Res. 31/2025, item 14), que a revisão das Res. 1/2021 e 4/2023
   para incluir a fiscalização e a sanção do ECA Digital está prevista; e (item 16) que a revisão da Portaria
   16/2021 está prevista. Nada além disso sobre o que mudará.
3. **Portaria 16/2021** (processo de regulamentação da ANPD): não temos o texto; cite-a só como "a Portaria
   ANPD nº 16/2021, que disciplina o processo de regulamentação e cuja revisão está na agenda". O processo
   normativo é ensinado pela **Lei 13.848/2019** (arts. 4º a 9º, 10, 13 e 21) e pelas Res. 5, 23 e 31.
4. **Mandato do Conselho Diretor.** A LGPD (art. 55-D, § 3º) diz 4 anos. A Lei 15.352/2026 manteve os
   mandatos em curso até o término (art. 12) e mandou que as nomeações seguintes observem as Leis 9.986/2000,
   13.709/2018 e 13.848/2019, com a regra de transição do art. 50 da Lei 13.848 (art. 17). Ensine exatamente
   isso, sem afirmar uma duração única "atual"; **nenhuma questão ou exercício cobra a duração do mandato**.
5. **Unidades da ANPD.** Os regulamentos falam em "Coordenação-Geral de Fiscalização" e "Conselho Diretor";
   use os nomes como o regulamento usa ("o regulamento atribui à Coordenação-Geral de Fiscalização..."). Não
   cite superintendências ou outras unidades que não estejam nas fontes.
6. **Prazos e números que as bancas exploram** (confirme cada um na fonte antes de usar):
   - Res. 1/2021: prazos em **dias úteis**, contados da ciência oficial, excluído o dia do começo e incluído
     o do vencimento (art. 8º); ciência ficta **dez dias úteis** após o envio da intimação eletrônica não
     consultada (confira o artigo); defesa em **dez dias úteis** (art. 47); manifestação facultada em dez dias
     úteis se houver prova nova antes do relatório de instrução (art. 53); recurso ao **Conselho Diretor**,
     instância máxima, em **dez dias úteis** (art. 58); terceiros interessados, até dez dias úteis no
     arquivamento (art. 59); efeito suspensivo **limitado à matéria contestada** (art. 60); hipóteses de não
     conhecimento (art. 61); juízo de reconsideração **sem agravamento** (art. 62, § 2º) e reexame necessário
     se exonerar totalmente (§ 5º); gravame ao recorrente → alegações em dez dias úteis (confira o artigo);
     **não cabe recurso contra o despacho de instauração** (art. 38); procedimento preparatório pode tramitar
     em **sigilo** (art. 40, parágrafo único); TAC proposto à CGF e **deliberado pelo Conselho Diretor**, com
     suspensão do processo só **após a assinatura** (art. 43). Fiscalização = monitoramento, orientação e
     atuação preventiva (art. 2º); atuação repressiva é o processo sancionador.
   - **Ciclo de monitoramento**: a Res. 1 diz **anual**, podendo o Conselho Diretor fixar prazo superior
     (art. 19, parágrafo único); as Res. 10/2023 e 30/2025 o fixaram **bianual**. **Mapa de temas
     prioritários: bianual** (Res. 1, art. 21). Mapa 2026-2027 (Res. 30/2025): **quatro temas** — direitos
     dos titulares; crianças e adolescentes no ambiente digital (LGPD e Lei 15.211/2025); Poder Público;
     inteligência artificial e tecnologias emergentes. Temas do mapa têm prioridade sobre pedidos de
     fiscalização fora dele (art. 1º, § 2º).
   - Res. 4/2023: infração **leve, média ou grave** (art. 8º; leve = nenhuma hipótese de média ou grave);
     reincidência **específica** × **genérica**, ambas em **5 anos** do trânsito em julgado (art. 2º);
     agravantes (art. 12): **10%** por reincidência específica até **40%**; **5%** por genérica até **20%**;
     **20%** por medida de orientação ou preventiva descumprida até **80%**; **30%** por medida corretiva
     descumprida até **90%**; atenuantes (art. 13): cessação **75% / 50% / 30%** conforme o momento; **20%**
     boas práticas e governança; reparação **20% / 10%**; **5%** cooperação ou boa-fé (confira a redação de
     cada inciso); limite **2% do faturamento** no Brasil no último exercício, excluídos tributos, **até
     R$ 50.000.000,00 por infração** (art. 15); multa paga em **até 20 dias úteis** (art. 17); renúncia ao
     recurso = redução de **25%** se pagar no prazo (art. 18); pagar não impede recorrer (art. 19).
     Apêndice I: **Abase = [(A2 − A1)/3] × GD + A1**; **Vbase = Abase × (Faturamento − Tributos)**; sem
     faturamento: **Vbase = [(V2 − V1)/3] × GD + V1**; **Vmulta = Vbase × (1 + Agravantes − Atenuantes)**;
     Vfinal entre Vmin (maior entre o mínimo do Apêndice II e o **dobro da vantagem auferida**) e Vmax (menor
     entre 2% do faturamento e R$ 50 milhões). Tabelas: alíquotas leve 0,08%–0,15%, média 0,13%–0,50%, grave
     0,45%–1,50%; grau do dano de 0 a 3; sem faturamento V1–V2 leve 1.500–3.500, média 3.000–7.000, grave
     6.750–15.750; mínimos do Apêndice II: sem faturamento 1.000 / 2.000 / 4.000, demais 3.000 / 6.000 /
     12.000 (reais). Copie da fonte, não daqui.
   - Res. 15/2024: comunicação à ANPD em **3 dias úteis** (art. 6º), complementação em **20 dias úteis**
     (§ 3º); ao titular em **3 dias úteis** do conhecimento de que o incidente afetou dados pessoais (art. 9º);
     **prazos em dobro** para agentes de pequeno porte (art. 6º, § 8º; art. 9º, § 6º); registro do incidente,
     **inclusive o não comunicado**, por no mínimo **5 anos** (art. 10). Quem comunica é o **controlador**.
   - Res. 18/2024: indicação por **ato formal** (art. 3º); substituto formalmente designado (art. 4º);
     operador: indicação **facultativa**, conta como boa prática (art. 6º); divulgação pública da identidade e
     do contato (arts. 8º e 9º); encarregado pode ser pessoa natural ou jurídica (confira o art. 12); sem
     inscrição, certificação ou formação específica (art. 14); pode acumular funções e atender mais de um
     agente (art. 19); **a responsabilidade pela conformidade é do agente de tratamento, não do encarregado**
     (arts. 11 e 17); conflito de interesse (arts. 18, 20 e 21).
   - Res. 2/2022: pequeno porte (art. 2º) e **exclusões** (art. 3º: tratamento de alto risco, receita acima
     dos limites legais, grupo econômico — confira); pequeno porte **não é obrigado a indicar encarregado**,
     mas deve disponibilizar canal (art. 11); **prazo em dobro** (art. 14, confira os incisos); declaração
     simplificada em até **15 dias** (art. 15); comprovar o enquadramento em até **15 dias** quando solicitado
     (art. 5º); a ANPD pode exigir obrigações dispensadas (art. 16).
   - Res. 19/2024: cláusulas-padrão adotadas **integralmente e sem alteração** (art. 16); prazo de **12 meses**
     da publicação para incorporá-las aos contratos (art. 2º, parágrafo único, da Res. 19/2024, fora do regulamento anexo); pedido de
     reconsideração de decisões do Conselho Diretor em **10 dias úteis** (art. 34); no Anexo II, atendimento
     ao titular em **15 dias** (cláusula 15.3) e incidente em **3 dias úteis** (cláusula 16.1). Mecanismos da
     LGPD, art. 33 (decisão de adequação, cláusulas-padrão, cláusulas específicas, normas corporativas
     globais e demais hipóteses): confira na LGPD.
   - Res. 32/2026: União Europeia como **organismo internacional** com proteção adequada; vale para os
     Estados-membros e os três países indicados no parágrafo único do art. 1º (confira); **não se aplica** às
     transferências para fins exclusivos de segurança pública, defesa nacional, segurança do Estado ou
     atividades de investigação e repressão de infrações penais (art. 2º); **reavaliação em
     4 anos** (art. 4º, § 1º); não impede os demais mecanismos (art. 5º).
   - Lei 13.848/2019: AIR antes de atos normativos de interesse geral (art. 6º); decisão **colegiada**
     (art. 7º); reuniões deliberativas **públicas e gravadas**, pauta com **3 dias úteis** (art. 8º);
     **consulta pública de no mínimo 45 dias**, salvo urgência e relevância motivadas (art. 9º, § 2º);
     audiência pública **facultativa**, aviso com **5 dias úteis** (art. 10); controle externo pelo Congresso
     com auxílio do TCU (art. 14); agenda regulatória (art. 21); ouvidor com mandato de **3 anos**, vedada a
     recondução (art. 23, § 1º).
   - ANPD (LGPD): autarquia de **natureza especial**, vinculada ao **Ministério da Justiça e Segurança
     Pública**, com autonomia funcional, técnica, decisória, administrativa e financeira (art. 55-A);
     composição (art. 55-C, com **Procuradoria** e **Auditoria** incluídas pela Lei 15.352); Conselho Diretor
     de **5 diretores**, nomeados pelo Presidente após aprovação do **Senado** (art. 55-D); perda do cargo só
     nas hipóteses do art. 55-E; aplicação de sanções **exclusiva** da ANPD (art. 55-K). Carreira: Lei
     10.871/2004, art. 1º, XXI.
7. **Pessoas e organizações dos exemplos são fictícias** e **sempre as mesmas ao longo do curso**: "a Clínica
   Bem-Estar Ltda." (dados de saúde), "a Fintech PagaFácil S.A." (grande porte, faturamento alto), "a Loja
   Virtual Casa & Cia ME" (pequeno porte), "a startup EduKids Tecnologia" (dados de crianças), "a Prefeitura
   de Vale Serrano", "a empresa Nuvem Sul Serviços de Dados" (operador e transferência internacional).
   Nomes de pessoas brasileiros e diversos. Nunca órgão, empresa, caso ou processo real da ANPD.
8. **Português brasileiro com acentuação correta.** Nunca cite "trava N" nem este briefing no texto. Exemplos
   e pegadinhas são frases completas: **nunca escreva reticências como molde** nem copie os exemplos deste
   briefing literalmente.
9. **Trechos de norma entre aspas = transcrição literal da fonte**, e cada linha de uma caixa `.lei` pertence
   ao dispositivo citado na `<cite>` (no curso anterior, uma caixa citava o § 1º e trazia os incisos do
   caput: confira). Se adaptar, tire as aspas e escreva "o regulamento prevê que...".

## Mapa do curso (não invada o tema de outra aula; remeta pelo título, nunca pelo id)

| Mód. | Aulas (item · conteúdo) |
|---|---|
| 1 A ANPD como agência reguladora | **2223** natureza, autonomias e vinculação (LGPD, art. 55-A); composição (55-C); Conselho Diretor (55-D a 55-F, mandato pela trava 4); estrutura e regimento (55-G); competências mais cobradas (55-J, com destaque para IV, V, XIII, XVI, XVII, XVIII, XX) e exclusividade das sanções (55-K); receitas e patrimônio (55-L, 55-M) só no essencial; Lei 15.352/2026 (transformação, transição dos arts. 12 a 17); carreira (Lei 10.871/2004, art. 1º, XXI, e atribuições dos arts. 2º a 4º) · **2224** a ANPD na Lei 13.848/2019 (art. 2º, XII); proporcionalidade e motivação (arts. 4º e 5º); AIR (art. 6º); decisão colegiada e reuniões públicas (arts. 7º e 8º); consulta e audiência pública (arts. 9º a 12); controle externo e planos (arts. 14 a 18) só no essencial; avaliação de resultado regulatório e a Res. 5/2023; Portaria 16/2021 só citada (trava 3) · **2225** agenda regulatória (Lei 13.848, art. 21; Res. 23/2024, arts. 1º a 3º e as fases; anexo vigente da Res. 31/2025: itens e fases mais relevantes, inclusive os itens 13 a 16); LGPD, art. 55-J, XIII e XX (deliberar sobre a interpretação); o Enunciado 1/2023 e sua relação com os arts. 7º, 11 e 14 da LGPD · **2226** REVISÃO |
| 2 Fiscalização | **2227** Res. 1/2021, Título I (arts. 1º a 14): objetivo, o que é fiscalização (art. 2º), definições (art. 4º), deveres dos agentes regulados (art. 5º), obstrução (art. 6º), prazos (art. 8º), comunicação dos atos, interessados, atendimento prioritário · **2228** Título II sem o ciclo e o mapa: disposições gerais (arts. 15 a 17), requerimentos, petição de titular e denúncia (arts. 24 a 26), orientação (arts. 27 a 29), atuação preventiva (arts. 30 a 36: divulgação, aviso, solicitação de regularização e informe, plano de conformidade) · **2229** monitoramento (arts. 18 a 23: ciclo, relatório, mapa de temas prioritários); Res. 10/2023 e Res. 30/2025 (ciclo bianual, temas do biênio 2026-2027, prioridade do art. 1º, § 2º) · **2230** REVISÃO |
| 3 Processo administrativo sancionador | **2231** atuação repressiva: processo sancionador e formas de instauração (art. 37), irrecorribilidade da instauração (art. 38), princípios (art. 39), procedimento preparatório e sigilo (arts. 40 a 42), termo de ajustamento de conduta (arts. 43 e 44) · **2232** instauração e instrução (arts. 45 a 54: auto de infração, defesa em dez dias úteis, diligências, terceiros, provas, relatório de instrução) e decisão de primeira instância (arts. 55 a 57) · **2233** recurso (arts. 58 a 65: prazo, efeito suspensivo, não conhecimento, reconsideração, relatoria, julgamento), cumprimento e dívida ativa (arts. 66 e 67), revisão (arts. 68 e 69), disposições finais (arts. 70 e 71) · **2234** REVISÃO |
| 4 Sanções e dosimetria | **2235** Res. 4/2023: objeto e definições (arts. 1º e 2º, reincidências), sanções e critérios do art. 52 da LGPD (arts. 3º a 7º), classificação leve, média e grave (art. 8º) · **2236** advertência (art. 9º), multa diária (art. 16), pagamento, juros, multa moratória e renúncia ao recurso (arts. 17 a 19), publicização, bloqueio, eliminação, suspensões e proibição (arts. 20 a 26), proporcionalidade (art. 27) · **2237** multa simples (arts. 10 a 15: quando cabe, valor-base, agravantes, atenuantes, limites) e o Apêndice I passo a passo, com o Apêndice II; dois exemplos de cálculo completos (um com faturamento, um sem) · **2238** REVISÃO |
| 5 Obrigações dos agentes | **2239** Res. 15/2024 inteira: definições, critérios de risco ou dano relevante (art. 5º), comunicação à ANPD e ao titular, registro do incidente, processo de comunicação de incidente · **2240** Res. 18/2024 inteira, com a LGPD, art. 41 · **2241** Res. 2/2022 inteira (com as alterações da Res. 15/2024 e o prazo em dobro do Regulamento de Incidente) · **2242** REVISÃO |
| 6 Transferência internacional | **2243** Res. 19/2024, arts. 1º a 9º: objetivo, diretrizes, definições (exportador, importador, transferência × coleta internacional), requisitos gerais, caracterização, aplicação da LGPD, hipótese legal e mecanismo; LGPD, arts. 33 a 36 só no que o regulamento usa · **2244** cláusulas-padrão (arts. 15 a 20 e a estrutura do Anexo II: seções e cláusulas mandatórias), cláusulas específicas (arts. 21 a 24), normas corporativas globais (arts. 25 a 28), aprovação, transparência e alterações (arts. 29 a 33), reconsideração (art. 34) · **2245** decisão de adequação (Res. 19, arts. 10 a 14) e a Res. 32/2026 inteira · **2246** REVISÃO |
| 7 Avaliação | quiz 65: 30 questões (10 REGULACAO_FISCALIZACAO, 10 SANCIONADOR_DOSIMETRIA, 10 AGENTES_TRANSFERENCIA), 70% |

## Aulas: formato técnico

- Escreva **só o corpo**, num arquivo `.html`, começando exatamente com `<div class="licao">` e terminando no
  `</div>` que fecha a lição. Sem `<html>`, `<head>`, `<style>`, `<script>`, `<iframe>`, atributos `on*`,
  links ou imagens externas. O CSS é colado pelo gravador.
- Cabeçalho obrigatório (título = o título exato do item, como na tabela de itens):
  `<div class="licao-cabecalho"><div class="licao-icone"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">…</svg></div><h1 class="licao-titulo">TÍTULO</h1></div>`
- Subtítulos `<h3><span class="h-icone"><svg …>…</svg></span>Texto</h3>`. Ícones: copie o miolo do SVG de
  `/home/desbloqueiacursos/public_html/.claude/skills/conteudo-html-expandido/icons.php`, com os mesmos
  atributos do `<svg>` acima. Componentes do design system:
  `/home/desbloqueiacursos/public_html/.claude/skills/conteudo-html-expandido/SKILL.md`.
- **Modelos do mesmo formato** (só a forma, não o assunto): `/tmp/claude-0/s/957436429387/scratchpad/lic/modelo-conteudo.html`
  e `/tmp/claude-0/s/957436429387/scratchpad/lic/modelo-revisao.html`. Não copie o texto nem os exemplos.
- **Tamanho:** texto da aula entre **24 e 36 KB**, mais as figuras (até 9 KB cada). Mínimo técnico 18 KB.
- **Componentes do design system**: `card-pratica`, `card-dica`, `card-resumo` (**obrigatório, ao final**),
  `alerta-educacional`, `grade`/`grade-item`, `fluxo`/`fluxo-passo`/`fluxo-num`, `mapa-mental` (`mapa-central`,
  `mapa-ramos`, `mapa-ramo`, `mapa-ramo-caixa`), `linha-tempo`, `comparacao`/`comparacao-lado bom|ruim`,
  `checklist`, `quadro` (tabela). **Toda aula tem um mapa mental** e pelo menos um quadro comparativo ou fluxo;
  de 4 a 7 componentes.
- **Componentes da categoria Concursos** (`resources/templates/concursos/concursos-extensao.css`):
  - Dispositivo (transcrição literal): `<div class="lei"><p>"Art. 6º A comunicação de incidente de segurança à ANPD deverá ser realizada pelo controlador no prazo de três dias úteis, ressalvada a existência de prazo para comunicação previsto em legislação específica."</p><cite>Res. CD/ANPD 15/2024, art. 6º, caput</cite></div>`
  - Pegadinha de banca (frase inteira):
    `<div class="pegadinha"><strong>Pegadinha de prova</strong><p>Na prova aparece: <span class="troca">o encarregado responde perante a ANPD pela conformidade do tratamento feito pelo controlador</span>. O certo é: <span class="certo">a responsabilidade pela conformidade é do agente de tratamento; as atividades do encarregado não lhe transferem essa responsabilidade</span>.</p></div>`
  - Item no formato de banca já resolvido, para estudo: `<div class="item-prova"><span class="selo">Certo ou errado</span><p class="enunciado">…</p><p class="fonte">Item inédito no estilo de banca</p></div>`. Selos: `selo`, `selo verde`, `selo vermelho`.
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
    Formato certo ou errado: `<span class="exercicio-rotulo">Exercício 2 · Certo ou errado</span>`, a assertiva
    num `<p>` (pode começar com um breve contexto e "Julgue o item a seguir."), **sem** `ol.opcoes`, e a
    devolutiva começa com "Gabarito: Certo." ou "Gabarito: Errado." e explica a troca de palavra, se houver.
- **Aulas de conteúdo:** cena curta de abertura com um caso concreto (organizações fictícias da trava 7) →
  `checklist` "o que você vai dominar nesta aula" → 3 a 5 seções `h3` que explicam de verdade (o porquê,
  exemplos, a letra da norma em `.lei`, ao menos 2 `.pegadinha`) → **4 exercícios** (pelo menos 1 de múltipla
  escolha e **2 de certo ou errado**) → `card-resumo` com os pontos que mais caem.
- **Aulas de REVISÃO** (última de cada módulo): mapa mental do módulo inteiro → quadro "não confunda" com os
  pares do módulo → quadro das pegadinhas do módulo → **12 exercícios** comentados (**6 de múltipla escolha e
  6 de certo ou errado**, estes no estilo da banca do concurso: assertiva única, com troca sutil de palavra,
  prazo ou competência), cobrindo as três aulas do módulo, todos inéditos (não repita os exercícios das
  aulas) → `card-resumo` "checklist da véspera da prova". Texto de 28 a 40 KB. Nos itens de certo ou errado,
  entre 40% e 60% têm gabarito Certo.
- Varie a posição da correta nos exercícios de múltipla escolha (A, B, C e D aparecem como gabarito) e o
  comprimento: a correta não pode ser sempre a mais longa. **Conte os itens antes de escrever "três..." ou
  "quatro..."**, e numere os exercícios em sequência.
- **Figuras: duas por aula**, conforme `resources/templates/concursos/guia-figuras-concursos.md` (onde o guia
  diz "lgpd/fontes", leia "anpd/fontes"). Bons temas: linha do processo sancionador com os prazos; escada da
  atuação da ANPD (orientação → prevenção → repressão); ciclo de monitoramento; régua das agravantes e
  atenuantes; fluxograma do cálculo da multa; linha do tempo da comunicação de incidente; árvore "é agente de
  pequeno porte?"; mapa dos mecanismos de transferência. Ids de `<defs>` com o prefixo do item (ex.:
  `f2237a-seta`). A figura não traz fato que não esteja no texto da aula, e todo rótulo de artigo, prazo ou
  percentual na figura é conferido na fonte.

## Gravação das aulas

```bash
cd /home/desbloqueiacursos/public_html
php scripts/gravar_aula_tea.php --templates=concursos --slug=concursos-regulamentos-anpd --item=ID --corpo=PASTA/corpo-ID.html --dry-run   # até dar OK
php scripts/gravar_aula_tea.php --templates=concursos --slug=concursos-regulamentos-anpd --item=ID --corpo=PASTA/corpo-ID.html             # grava e publica
```
**Sempre com `--templates=concursos`**. Não grave nada no banco por outro meio.

## Lei seca anotada (um item por módulo, não obrigatório)

O texto normativo **nunca é digitado**: o gerador copia da fonte. Você escreve só o JSON (formato no cabeçalho
de `resources/templates/concursos/gerar_lei_seca.py`), com
`"fontes_dir": "/home/desbloqueiacursos/public_html/resources/templates/concursos/anpd/fontes"`.
Chaves de fonte: `lgpd`, `l13848`, `l10871`, `res01`, `res02`, `res04`, `res05`, `res10`, `res15`, `res18`,
`res19`, `res23`, `res30`, `res31`, `res32`, `enun01`.
- Artigo: `{"fonte": "res01", "artigo": "47"}` (com `linhas` para recortar: `"§ 1º/I"` = inciso I do § 1º).
  Nas resoluções, o artigo é o do **regulamento** (o gerador já pega o do anexo).
- **Texto sem número de artigo** (Enunciado, tabelas e fórmulas do Apêndice I da Res. 4, temas do mapa da
  Res. 30, itens da agenda da Res. 31): `{"fonte": "res04", "trecho": {"de": "Tabela 1 - Alíquotas", "ate":
  "Grave: A1"}, "rotulo": "Resolução CD/ANPD 4/2023, Apêndice I, Tabela 1"}` — `de` e `ate` são o início exato
  da primeira e da última linha no arquivo de fonte; `rotulo` vira a citação.
- Título = título exato do item de lei seca do módulo (tabela de itens).
- 12 a 22 dispositivos do módulo, os mais cobrados; `destaques` = trechos exatos que a banca troca (prazos,
  percentuais, "facultativa", "exclusivamente", "Conselho Diretor"); `incidencia`, `nota` curta, `pegadinha`
  quando houver, `aula` = título da aula que explica.
- 4 a 6 `exercicios` certo ou errado inéditos e um `resumo` de 5 a 8 itens.
```bash
python3 -I resources/templates/concursos/gerar_lei_seca.py PASTA/leiseca-ID.json PASTA/corpo-ID.html
php scripts/gravar_aula_tea.php --templates=concursos --slug=concursos-regulamentos-anpd --item=ID --corpo=PASTA/corpo-ID.html --dry-run
```
Depois do OK, grave sem `--dry-run`. Se o gravador reprovar por tamanho, acrescente dispositivos, nunca texto
inventado.

## Questões: formato técnico

- Um arquivo JSON por bloco, no formato do cabeçalho de `scripts/importar_questoes_tea.php`: `"quiz_id": 65`,
  `"bloco"` (`REGULACAO_FISCALIZACAO` | `SANCIONADOR_DOSIMETRIA` | `AGENTES_TRANSFERENCIA`), `questoes[]` com
  `enunciado`, `dificuldade` (`facil|media|dificil`), `tema` (≤ 190), `explicacao`, `referencia` (≤ 120, o
  dispositivo: "Res. CD/ANPD 1/2021, art. 58") e `alternativas` = **exatamente 4**, uma correta. Texto puro,
  sem HTML. **30 questões por bloco.**
- Enunciado ≥ 80 caracteres; explicação ≥ 80, que **ensina**: por que a correta está certa, com o dispositivo,
  e qual é o erro de cada distrator, **sempre pelo conteúdo, nunca pela posição** (proibido "a alternativa B",
  "a opção C", "letra D", "a última alternativa"; as alternativas são embaralhadas).
- Dificuldade 6/18/6 (fácil/média/difícil) em cada bloco de 30.
- Formatos (misture no bloco): direta, caso concreto curto com as organizações fictícias (pelo menos 10 das
  30), "assinale a INCORRETA" (no máximo 4), assertivas I/II/III com alternativas do tipo "Apenas I e III
  estão corretas" (no máximo 5).
- **Não repita os exercícios das aulas.** Exporte-os com
  `php resources/templates/concursos/exportar_quiz_e_exercicios.php 137 65` e leia os do seu bloco. A questão
  não pode repetir o cenário nem a proposição de exercício de aula. Cubra também o que as aulas ensinam e os
  exercícios não cobraram. Não cobre o que nenhuma aula ensina.
- Distratores bons = trocas reais de banca: dias corridos no lugar de úteis; recurso à CGF em vez do Conselho
  Diretor; recurso contra a instauração; efeito suspensivo total; encarregado responsável pela conformidade;
  operador obrigado a indicar encarregado; pequeno porte obrigado a indicar encarregado; prazo simples para
  pequeno porte; comunicação do incidente pelo operador; cláusulas-padrão adaptáveis; adequação aplicável à
  segurança pública; ciclo de monitoramento anual como regra vigente; agravante sem teto; multa acima de
  R$ 50 milhões por infração. Cada distrator precisa estar **errado à luz da fonte**: nunca dois defensáveis.
  Confira a correta e cada distrator com `grep`. **Nenhuma conta que a fonte não traz** (trava 1); questão de
  cálculo só com os dados no enunciado e a fórmula do Apêndice I, e a explicação mostra a conta.
- **Comprimento:** alternativas com comprimento parecido e a mesma estrutura. Num bloco de 30, a correta é a
  **mais longa** em **6 a 9** questões e a **mais curta** em **4 a 9**. Corrija mexendo em DISTRATORES, nunca
  na correta, com complementos específicos de cada questão. Nenhum fragmento final de 4+ palavras se repete
  em mais de 2 alternativas do bloco.
- **Palavras absolutas** ("sempre", "nunca", "qualquer", "exclusivamente", "somente", "vedada") também em
  corretas quando a norma usa; conte antes de entregar.
- Sem duplicar questões entre si.
- Validar: `php scripts/importar_questoes_tea.php --slug=concursos-regulamentos-anpd --arquivo=lote.json --dry-run`.
  **Nunca rode sem `--dry-run`**: a importação real é feita pelo coordenador.

## Itens

| Item | Título exato |
|---|---|
| 2223 | A Agência Nacional de Proteção de Dados: natureza, autonomia, estrutura e competências |
| 2224 | Como a ANPD regula: Lei das Agências Reguladoras, análise de impacto, consulta pública e avaliação de resultado regulatório |
| 2225 | A agenda regulatória 2025-2026 e o Enunciado CD/ANPD nº 1/2023 |
| 2226 | Revisão do módulo 1: questões comentadas no estilo de banca |
| 2248 | Lei seca anotada do módulo 1: a ANPD, o processo normativo e o Enunciado nº 1/2023 (LGPD, Lei nº 13.848/2019 e Resoluções nº 5/2023 e nº 31/2025) |
| 2227 | O Regulamento de Fiscalização: definições, deveres dos agentes regulados e regras processuais (Res. CD/ANPD nº 1/2021) |
| 2228 | Orientação, atuação preventiva e requerimentos |
| 2229 | Ciclo de monitoramento e mapa de temas prioritários (Res. CD/ANPD nº 10/2023 e nº 30/2025) |
| 2230 | Revisão do módulo 2: questões comentadas no estilo de banca |
| 2249 | Lei seca anotada do módulo 2: fiscalização (Resolução CD/ANPD nº 1/2021, arts. 1º a 36, e Resolução CD/ANPD nº 30/2025) |
| 2231 | Atuação repressiva e procedimento preparatório |
| 2232 | Instauração, instrução e decisão em primeira instância |
| 2233 | Recurso, cumprimento da decisão e revisão |
| 2234 | Revisão do módulo 3: questões comentadas no estilo de banca |
| 2250 | Lei seca anotada do módulo 3: processo administrativo sancionador (Resolução CD/ANPD nº 1/2021, arts. 37 a 71) |
| 2235 | O Regulamento de Dosimetria: sanções e classificação das infrações (Res. CD/ANPD nº 4/2023) |
| 2236 | Advertência, multas e demais sanções: critérios de aplicação e proporcionalidade |
| 2237 | O cálculo da multa simples passo a passo (Apêndices I e II) |
| 2238 | Revisão do módulo 4: questões comentadas no estilo de banca |
| 2251 | Lei seca anotada do módulo 4: dosimetria e aplicação de sanções (Resolução CD/ANPD nº 4/2023) |
| 2239 | Comunicação de incidente de segurança (Res. CD/ANPD nº 15/2024) |
| 2240 | O encarregado pelo tratamento de dados pessoais (Res. CD/ANPD nº 18/2024) |
| 2241 | Agentes de tratamento de pequeno porte (Res. CD/ANPD nº 2/2022) |
| 2242 | Revisão do módulo 5: questões comentadas no estilo de banca |
| 2252 | Lei seca anotada do módulo 5: incidente de segurança, encarregado e pequeno porte (Resoluções CD/ANPD nº 15/2024, nº 18/2024 e nº 2/2022) |
| 2243 | O Regulamento de Transferência Internacional: conceitos, requisitos e mecanismos (Res. CD/ANPD nº 19/2024) |
| 2244 | Cláusulas-padrão contratuais, cláusulas específicas e normas corporativas globais |
| 2245 | Decisão de adequação e o reconhecimento da União Europeia (Res. CD/ANPD nº 32/2026) |
| 2246 | Revisão do módulo 6: questões comentadas no estilo de banca |
| 2253 | Lei seca anotada do módulo 6: transferência internacional de dados (Resoluções CD/ANPD nº 19/2024 e nº 32/2026) |
