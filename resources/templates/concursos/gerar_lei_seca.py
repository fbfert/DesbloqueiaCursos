"""Gera o corpo HTML de uma aula de "lei seca anotada" da categoria Concursos.

O texto legal NUNCA é digitado pelo autor: é copiado da fonte oficial (pasta fontes/ do curso)
pelo número do artigo. O autor escreve só um JSON com a seleção, os destaques e as notas.
Assim a transcrição é sempre literal.

Uso:
  python3 -I gerar_lei_seca.py espec.json saida.html

Formato do JSON:
{
  "fontes_dir": "/caminho/para/fontes",            # opcional; padrão: lgpd/fontes ao lado deste script
  "titulo": "Lei seca anotada: módulo 1",           # = título exato do item
  "abertura": ["parágrafo", "..."],                 # como usar a página
  "secoes": [
    {"titulo": "Objeto e fundamentos",
     "artigos": [
       {"fonte": "lgpd", "artigo": "2", "linhas": ["caput", "I", "§ 6º/I"], # opcional (padrão: artigo inteiro); "§ 6º/I" = inciso I do § 6º
        "destaques": ["trecho exato a destacar"],                         # cada um precisa existir no texto
        "incidencia": "alta|media|baixa",
        "nota": "comentário curto: o que cai e como",
        "pegadinha": "opcional: a troca que a banca faz",
        "aula": "título da aula que explica (opcional)"},
       {"fonte": "res04", "trecho": {"de": "início exato da 1ª linha", "ate": "início exato da última linha"},
        "rotulo": "Resolução CD/ANPD 4/2023, Apêndice I, Tabela 1", ...}   # texto sem número de artigo
     ]}
  ],
  "exercicios": [ {"tipo": "ce", "assertiva": "...", "gabarito": "Certo|Errado", "comentario": "..."} ],
  "resumo": ["item do card-resumo", "..."]
}
"""
import html
import json
import os
import re
import sys

FONTES = {
    'lgpd': ('lei-13709-lgpd-vigente.txt', 'Lei 13.709/2018'),
    'eca': ('lei-15211-2025-eca-digital.txt', 'Lei 15.211/2025 (ECA Digital)'),
    'res01': ('res-cd-anpd-01-2021.txt', 'Resolução CD/ANPD 1/2021'),
    'res02': ('res-cd-anpd-02-2022.txt', 'Resolução CD/ANPD 2/2022'),
    'res04': ('res-cd-anpd-04-2023.txt', 'Resolução CD/ANPD 4/2023'),
    'res15': ('res-cd-anpd-15-2024.txt', 'Resolução CD/ANPD 15/2024'),
    'res18': ('res-cd-anpd-18-2024.txt', 'Resolução CD/ANPD 18/2024'),
    'res19': ('res-cd-anpd-19-2024.txt', 'Resolução CD/ANPD 19/2024'),
    'res32': ('res-cd-anpd-32-2026.txt', 'Resolução CD/ANPD 32/2026'),
    # curso 135 (ECA Digital): use "fontes_dir": ".../concursos/eca-digital/fontes"
    'dec12880': ('dec-12880-2026.txt', 'Decreto 12.880/2026'),
    'dec12622': ('dec-12622-2025.txt', 'Decreto 12.622/2025'),
    'eca8069': ('lei-8069-eca-vigente.txt', 'Lei 8.069/1990 (ECA)'),
    'cdc': ('lei-8078-cdc-vigente.txt', 'Lei 8.078/1990 (CDC)'),
    'cf': ('cf-1988-art227.txt', 'Constituição Federal'),
    # curso 136 (Lei 14.133/2021): use "fontes_dir": ".../concursos/licitacoes/fontes"
    'l14133': ('lei-14133-2021-vigente.txt', 'Lei 14.133/2021'),
    'dec12807': ('dec-12807-2025-valores-2026.txt', 'Decreto 12.807/2025'),
    'dec11246': ('dec-11246-2022.txt', 'Decreto 11.246/2022'),
    'dec11462': ('dec-11462-2023.txt', 'Decreto 11.462/2023'),
    'lc123': ('lc-123-2006-arts42a49.txt', 'Lei Complementar 123/2006'),
    'cp': ('cp-arts337E-337P.txt', 'Código Penal'),
    'cflic': ('cf-1988-arts22-37-173.txt', 'Constituição Federal'),
    # curso 137 (Regulamentos da ANPD): use "fontes_dir": ".../concursos/anpd/fontes"; vale também
    # lgpd, res01, res02, res04, res15, res18, res19 e res32 (mesmos nomes de arquivo)
    'res05': ('res-cd-anpd-05-2023.txt', 'Resolução CD/ANPD 5/2023'),
    'res10': ('res-cd-anpd-10-2023.txt', 'Resolução CD/ANPD 10/2023'),
    'res23': ('res-cd-anpd-23-2024.txt', 'Resolução CD/ANPD 23/2024'),
    'res30': ('res-cd-anpd-30-2025.txt', 'Resolução CD/ANPD 30/2025'),
    'res31': ('res-cd-anpd-31-2025.txt', 'Resolução CD/ANPD 31/2025'),
    'enun01': ('enunciado-cd-anpd-01-2023.txt', 'Enunciado CD/ANPD 1/2023'),
    'l13848': ('lei-13848-2019-vigente.txt', 'Lei 13.848/2019'),
    'l10871': ('lei-10871-2004-arts1a4.txt', 'Lei 10.871/2004'),
}
PRIMEIRA_OCORRENCIA = {'l14133', 'l13848'}
SELO = {'alta': ('selo vermelho', 'Incidência alta'), 'media': ('selo', 'Incidência média'),
        'baixa': ('selo verde', 'Incidência baixa')}
ICONE_LIVRO = ('<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" '
               'stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 '
               '4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>')
ICONE_SECAO = ('<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" '
               'stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>'
               '<polyline points="14 2 14 8 20 8"/></svg>')
_cache = {}


def erro(msg):
    sys.stderr.write('ERRO: ' + msg + '\n')
    sys.exit(1)


def linhas_fonte(chave, pasta):
    if chave not in FONTES:
        erro(f'fonte desconhecida: {chave}')
    if chave not in _cache:
        txt = open(os.path.join(pasta, FONTES[chave][0]), encoding='utf-8').read()
        if chave.startswith('res'):
            # resoluções da ANPD têm rubricas em linha própria antes do artigo ("Termo de ajustamento de conduta",
            # "Efeito suspensivo"): não são texto do dispositivo anterior, então saem antes de juntar as linhas
            ls0 = txt.split('\n')
            prox = lambda i: next((x.strip() for x in ls0[i + 1:] if x.strip()), '')
            txt = '\n'.join(l for i, l in enumerate(ls0)
                             if not (l.strip() and len(l.strip()) < 120 and not re.search(r'[.;:,)”"]$', l.strip())
                                     and not re.match(r'(Art\.|§|Parágrafo|[IVXLC]+ ?[-–]|[a-z]\)|CAPÍTULO|(?:SUB)?SEÇÃO|(?:Sub)?[Ss]eção|TÍTULO|ANEXO|APÊNDICE|CLÁUSULA|\[|Tabela)', l.strip())
                                     and re.match(r'Art\. ?\d', prox(i))))
        txt = re.sub(r'[ \t]+', ' ', txt)
        # o CDC e outras leis antigas escrevem o ordinal com o sinal de grau ("§ 2°"): uniformiza para "º"
        txt = re.sub(r'(\d)°', '\\1º', txt)
        # marca de navegação do Planalto ("(Regulamento)" com link para o decreto): não é texto da lei
        txt = re.sub(r' ?\(Regulamento\)', '', txt)
        # normaliza: cada dispositivo numa linha
        txt = re.sub(r'\s+', ' ', txt)
        # Art./CAPÍTULO/Seção/TÍTULO sempre abrem linha; §, incisos, alíneas e parágrafo único só depois de
        # fim de frase (. ; : ou nota entre parênteses), para não partir remissões como "no § 4º deste artigo"
        txt = re.sub(r' (?=(Art\. ?\d|CAPÍTULO|(?:Sub)?[Ss]eção [IVXLC]|SUBSEÇÃO [IVXLC]|SEÇÃO [IVXLC]|TÍTULO|ANEXO\b|APÊNDICE\b|CLÁUSULA \d))', '\n', txt)
        txt = re.sub(r'(?:(?<=[.;:)])|(?<=; e)|(?<=; ou)|(?<=VETADO\)\.)|(?<=Vigência)|(?<=Promulgação)|(?<=Regulamento)|(?<=efeitos)|(?<=efeito)|(?<= de \d{4})) (?=(§ ?\d|Parágrafo único|[IVXLC]+(-[A-Z])? ?[-–] |[a-z]\) ))', '\n', txt)
        _cache[chave] = [l.strip() for l in txt.split('\n') if l.strip()]
    return _cache[chave]


def artigo(chave, num, pasta):
    ls = linhas_fonte(chave, pasta)
    base = num.rstrip('º°')
    # "(?! ?\d)" evita casar "Art. 5" com a linha partida "Art. 5 7. (VETADO)" da compilação
    pad = re.compile(r'^Art\. ?' + re.escape(base) + r'(?:º|°)?\.?(?=\s)(?! ?\d)')
    ini = [i for i, l in enumerate(ls) if pad.match(l)]
    if not ini:
        erro(f'{chave}: art. {num} não encontrado')
    if len(ini) > 1:
        # redação de medida provisória com vigência encerrada não é texto vigente
        ini = [i for i in ini if 'Vigência encerrada' not in ls[i]] or ini
    if len(ini) > 1:
        # anexo de resolução repete numeração: o último é o do regulamento.
        # Na Lei 14.133 é o contrário: o primeiro é o da lei; os seguintes são artigos de outras leis
        # que ela altera ("Art. 37 ....", "Art. 10. A contratação de parceria público-privada ...").
        ini = [ini[0]] if chave in PRIMEIRA_OCORRENCIA else [ini[-1]]
    i = ini[0]
    out = [ls[i]]
    for l in ls[i + 1:]:
        # anexos, apêndices e cláusulas de resolução não são parte do último artigo
        if re.match(r'^(Art\. ?\d|CAPÍTULO|(?:Sub)?[Ss]eção [IVXLC]|SUBSEÇÃO [IVXLC]|SEÇÃO [IVXLC]|TÍTULO|ANEXO\b|APÊNDICE\b|CLÁUSULA \d)', l):
            break
        out.append(l)
    # a última linha da lei carrega o fecho (local, data e assinaturas): corta
    out = [re.split(r' Brasília,? ', l)[0] for l in out]
    # resoluções: a assinatura ("NOME EM MAIÚSCULAS Diretor-Presidente") fecha o último artigo
    out = [re.sub(r'\s+[A-ZÀ-ÚÇ]{2,}(?: [A-ZÀ-ÚÇ]{2,}){2,}\s+Diretor(?:a)?-Presidente.*$', '', l) for l in out]
    # rótulos de link do Planalto que viraram texto: "(Vigência)" e "... de 2019) Vigência"
    out = [re.sub(r'\s*\(Vigência\)|(?<=[.;:)])\s*Vigência\b', '', l).strip() for l in out]
    # veto derrubado: o Planalto marca "(Promulgação partes vetadas)" e fecha a transcrição com aspas sem abertura
    out = [re.sub(r'\s*\(Promulgação partes vetadas\)', '', l) for l in out]
    out = [l[:-1].rstrip() if l.endswith('”') and l.count('”') > l.count('“') else l for l in out]
    # remissões de navegação do Planalto ("(Vide Decreto nº 12.343, de 2024)") não são texto da norma
    out = [re.sub(r'\s*\(Vide [^)]*(?:\)|$)', '', l).strip() for l in out]
    # Código Penal: a rubrica do artigo seguinte ("Frustração do caráter competitivo de licitação") vem colada
    # no fim do artigo, depois da nota de inclusão
    if chave == 'cp':
        out[-1] = re.sub(r'(\(Incluído pela Lei nº 14\.133, de 2021\))\s+[^()]+(\(Incluído pela Lei nº 14\.133, de 2021\)\s*)?$', r'\1', out[-1])
    # rótulos de link do Planalto sem parênteses no fim da linha: "... Regulamento", "... Regulamento Vigência"
    out = [re.sub(r'(?<=[.;:)])\s+Regulamento(\s+Vigência)?$', '', l) for l in out]
    return out


def trecho(chave, de, ate, pasta):
    """Linhas literais do arquivo de fonte (sem renormalizar), da linha que começa com `de` até a que
    começa com `ate`. Serve para o que não tem número de artigo: enunciado, anexo, apêndice, tabela."""
    if chave not in FONTES:
        erro(f'fonte desconhecida: {chave}')
    ls = [re.sub(r'[ \t]+', ' ', l).strip() for l in open(os.path.join(pasta, FONTES[chave][0]), encoding='utf-8')]
    ls = [l for l in ls if l and not l.startswith('[Nota do curso')]
    ini = [i for i, l in enumerate(ls) if l.startswith(de)]
    if len(ini) != 1:
        erro(f'{chave}: trecho "{de[:50]}" encontrado {len(ini)} vezes (precisa ser 1)')
    fim = [i for i in range(ini[0], len(ls)) if ls[i].startswith(ate or de)]
    if not fim:
        erro(f'{chave}: fim do trecho "{(ate or de)[:50]}" não encontrado depois do início')
    return ls[ini[0]:fim[0] + 1]


def chave_linha(l):
    m = re.match(r'^(§ ?\d+º?|Parágrafo único|[IVXLC]+(-[A-Z])?(?= ?[-–])|[a-z]\))', l)
    return m.group(1).replace('§', '§ ').replace('  ', ' ').strip() if m else None


def nivel(l):
    k = chave_linha(l)
    if k is None:
        return 0
    if k.startswith('§') or k == 'Parágrafo único':
        return 1
    return 3 if k.endswith(')') else 2


def selecionar(ls, linhas):
    if not linhas:
        return ls
    idxs = []
    for k in linhas:
        if k == 'caput':
            idxs.append(0)
            continue
        # "§ 6º/I" = o inciso I que vem depois do § 6º (numeração repetida no mesmo artigo)
        partes = [x.replace('§', '§ ').replace('  ', ' ').strip() for x in k.split('/')]
        inicio = 1
        for pai in partes[:-1]:
            idx = [i for i in range(inicio, len(ls)) if chave_linha(ls[i]) == pai]
            if not idx:
                erro(f'linha "{pai}" não encontrada em: {ls[0][:60]}')
            inicio = idx[0] + 1
        alvo = partes[-1]
        achou = [i for i in range(inicio, len(ls)) if chave_linha(ls[i]) == alvo]
        if not achou:
            erro(f'linha "{k}" não encontrada em: {ls[0][:60]}')
        idxs.append(achou[0])
    # parágrafo ou inciso que termina em ":" sem nenhum filho escolhido leva os filhos junto,
    # para a caixa "literal" não terminar em "para permitir:" (o caput fica de fora: lá a escolha é parcial)
    escolhidos = set(idxs)
    for i in list(idxs):
        sem_nota = re.sub(r'(\s*\((Redação dada|Incluíd[oa]|Vide|Revogad[oa])[^)]*\))+\s*$', '', ls[i])
        if i == 0 or not sem_nota.rstrip().endswith(':'):
            continue
        filhos = []
        for j in range(i + 1, len(ls)):
            if nivel(ls[j]) <= nivel(ls[i]):
                break
            filhos.append(j)
        if filhos and not escolhidos.intersection(filhos):
            escolhidos.update(filhos)
    # inciso ou alínea escolhido sem o parágrafo (ou inciso) a que pertence: o pai entra junto,
    # senão os incisos de um parágrafo único parecem pendurados no caput (caso do art. 10 do Decreto 12.880)
    for i in list(escolhidos):
        filho = i
        while nivel(ls[filho]) >= 2:
            pai = next((j for j in range(filho - 1, 0, -1) if nivel(ls[j]) < nivel(ls[filho])), None)
            if pai is None or nivel(ls[pai]) == 0:
                break
            escolhidos.add(pai)
            filho = pai

    def ordem(i):
        if i in idxs:
            return idxs.index(i)
        antes = [x for x in idxs if x < i]
        if antes:
            return idxs.index(max(antes)) + (i / 10000)
        return idxs.index(min(x for x in idxs if x > i)) - 0.5 + (i / 10000)

    return [ls[i] for i in sorted(escolhidos, key=ordem)]


def e(t):
    return html.escape(t, quote=False)


def main():
    espec = json.load(open(sys.argv[1], encoding='utf-8'))
    pasta = espec.get('fontes_dir') or os.path.join(os.path.dirname(os.path.abspath(__file__)), 'lgpd', 'fontes')
    p = []
    p.append(f'<div class="licao">\n<div class="licao-cabecalho"><div class="licao-icone">{ICONE_LIVRO}</div>'
             f'<h1 class="licao-titulo">{e(espec["titulo"])}</h1></div>')
    for par in espec.get('abertura', []):
        p.append(f'<p>{e(par)}</p>')
    p.append('<div class="card-dica"><p><strong>Como ler esta página.</strong> O texto em itálico, dentro das caixas com '
             '§, é a transcrição literal da norma vigente. Os trechos <mark>marcados</mark> são os que as provas '
             'costumam trocar. Abaixo de cada dispositivo vêm a incidência, a nota de estudo e, quando houver, a '
             'pegadinha.</p></div>')
    total_destaques = 0
    for s in espec['secoes']:
        p.append(f'<h3><span class="h-icone">{ICONE_SECAO}</span>{e(s["titulo"])}</h3>')
        for a in s['artigos']:
            if 'trecho' in a:
                if not a.get('rotulo'):
                    erro('trecho sem "rotulo" (ex.: "Resolução CD/ANPD 4/2023, Apêndice I, Tabela 1")')
                ls = trecho(a['fonte'], a['trecho']['de'], a['trecho'].get('ate'), pasta)
            else:
                ls = selecionar(artigo(a['fonte'], str(a['artigo']), pasta), a.get('linhas'))
            corpo = [e(l) for l in ls]
            for d in a.get('destaques', []):
                de = e(d)
                hits = [i for i, l in enumerate(corpo) if de in l]
                if not hits:
                    erro(f'destaque não encontrado em {a.get("artigo") or a.get("rotulo")} ({a["fonte"]}): "{d}"')
                corpo[hits[0]] = corpo[hits[0]].replace(de, f'<mark>{de}</mark>', 1)
                total_destaques += 1
            if 'trecho' in a:
                cite = a['rotulo']
            else:
                omitidas = '' if not a.get('linhas') else ' (trechos selecionados)'
                num = str(a['artigo'])
                num = num + 'º' if num.isdigit() and int(num) < 10 else num
                cite = f'{FONTES[a["fonte"]][1]}, art. {num}{omitidas}'
            p.append('<div class="lei">' + ''.join(f'<p>{l}</p>' for l in corpo) + f'<cite>{e(cite)}</cite></div>')
            inc = a.get('incidencia')
            nota = []
            if inc:
                cls, rot = SELO[inc]
                nota.append(f'<span class="{cls}">{rot}</span> ')
            if a.get('nota'):
                nota.append(e(a['nota']))
            if a.get('aula'):
                nota.append(f' <em>Explicado na aula “{e(a["aula"])}”.</em>')
            if nota:
                p.append('<p class="nota-lei">' + ''.join(nota) + '</p>')
            if a.get('pegadinha'):
                p.append(f'<div class="pegadinha"><strong>Pegadinha de prova</strong><p>{e(a["pegadinha"])}</p></div>')
    for n, x in enumerate(espec.get('exercicios', []), 1):
        if x.get('tipo') != 'ce' or x.get('gabarito') not in ('Certo', 'Errado'):
            erro(f'exercício {n}: só tipo "ce" com gabarito Certo ou Errado')
        p.append(f'<div class="exercicio"><span class="exercicio-rotulo">Exercício {n} · Certo ou errado</span>'
                 f'<p>{e(x["assertiva"])}</p><details class="devolutiva"><summary>Ver gabarito comentado</summary>'
                 f'<div class="devolutiva-corpo"><p>Gabarito: {x["gabarito"]}. {e(x["comentario"])}</p></div></details></div>')
    p.append('<div class="card-resumo"><h3>Para revisar na véspera</h3><ul>'
             + ''.join(f'<li>{e(r)}</li>' for r in espec.get('resumo', [])) + '</ul></div>')
    p.append('</div>')
    out = '\n'.join(p) + '\n'
    open(sys.argv[2], 'w', encoding='utf-8').write(out)
    print(f'OK: {len(out)} bytes, {sum(len(s["artigos"]) for s in espec["secoes"])} dispositivos, '
          f'{total_destaques} destaques, {len(espec.get("exercicios", []))} exercícios')


if __name__ == '__main__':
    main()
