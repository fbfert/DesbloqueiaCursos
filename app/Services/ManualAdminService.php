<?php

namespace App\Services;

use App\Support\ManualAdmin;
use App\Support\MarkdownSimples;

/**
 * Lê e monta os capítulos do manual do admin.
 *
 * Também é a fonte do assistente de IA para perguntas de uso (buscar()).
 */
class ManualAdminService
{
    /** @var RbacService */
    private $rbac;
    /** @var MarkdownSimples */
    private $markdown;
    /** @var array<string,array> capítulos já convertidos nesta requisição */
    private $cache = array();

    public function __construct(?RbacService $rbac = null)
    {
        $this->rbac = $rbac ?: new RbacService();
        $this->markdown = new MarkdownSimples();
    }

    public function podeLer($usuarioId)
    {
        return (new DashboardService())->podeAcessarAdmin((int) $usuarioId);
    }

    /**
     * Lista de capítulos com resumo, aviso de acesso e (opcional) texto puro
     * para a busca no navegador.
     */
    public function indice($usuarioId, $comTexto = true)
    {
        $lista = array();
        foreach (ManualAdmin::capitulos() as $slug => $meta) {
            $c = $this->converter($slug);
            if ($c === null) {
                continue;
            }
            $item = array(
                'slug' => $slug,
                'titulo' => $meta['titulo'],
                'resumo' => $c['resumo'],
                'tem_acesso' => $this->temAcesso($meta, $usuarioId),
            );
            if ($comTexto) {
                $item['texto'] = $c['texto'];
            }
            $lista[] = $item;
        }

        return $lista;
    }

    /**
     * Só slug, título e acesso de cada capítulo, sem ler nem converter o
     * markdown: é o que a busca rápida precisa em toda tela do admin.
     */
    public function titulos($usuarioId)
    {
        $lista = array();
        foreach (ManualAdmin::capitulos() as $slug => $meta) {
            if (!is_readable(ManualAdmin::arquivo($slug))) {
                continue;
            }
            $lista[] = array(
                'slug' => $slug,
                'titulo' => $meta['titulo'],
                'tem_acesso' => $this->temAcesso($meta, $usuarioId),
            );
        }

        return $lista;
    }

    public function capitulo($slug, $usuarioId)
    {
        if (!ManualAdmin::existe($slug)) {
            return null;
        }
        $c = $this->converter($slug);
        if ($c === null) {
            return null;
        }
        $meta = ManualAdmin::capitulos()[$slug];

        return array(
            'slug' => $slug,
            'titulo' => $meta['titulo'],
            'html' => $c['html'],
            'sumario' => $c['sumario'],
            'tem_acesso' => $this->temAcesso($meta, $usuarioId),
        );
    }

    /**
     * Busca simples por termos no texto das seções, para o assistente.
     * Devolve até $limite trechos: capítulo, seção, link e texto da seção.
     */
    public function buscar($consulta, $limite = 3)
    {
        $termos = array_values(array_filter(preg_split('/\s+/u', $this->normalizar($consulta)), function ($t) {
            return mb_strlen($t, 'UTF-8') >= 3;
        }));
        if (empty($termos)) {
            return array();
        }

        $achados = array();
        foreach (ManualAdmin::capitulos() as $slug => $meta) {
            foreach ($this->secoes($slug) as $secao) {
                $alvo = $this->normalizar($secao['titulo'] . ' ' . $secao['texto']);
                $pontos = 0;
                foreach ($termos as $t) {
                    $n = substr_count($alvo, $t);
                    if ($n > 0) {
                        $pontos += 2 + min($n, 5);
                        if (strpos($this->normalizar($secao['titulo']), $t) !== false) {
                            $pontos += 4;
                        }
                    }
                }
                if ($pontos > 0) {
                    $achados[] = array(
                        'pontos' => $pontos,
                        'capitulo' => $meta['titulo'],
                        'secao' => $secao['titulo'],
                        'link' => '/admin/manual/' . $slug . ($secao['id'] !== '' ? '#' . $secao['id'] : ''),
                        'texto' => mb_substr($secao['texto'], 0, 1500, 'UTF-8'),
                    );
                }
            }
        }

        usort($achados, function ($a, $b) {
            return $b['pontos'] - $a['pontos'];
        });

        return array_map(function ($a) {
            unset($a['pontos']);
            return $a;
        }, array_slice($achados, 0, max(1, (int) $limite)));
    }

    /** Seções (##) de um capítulo em texto puro. */
    private function secoes($slug)
    {
        $arquivo = ManualAdmin::arquivo($slug);
        if (!is_readable($arquivo)) {
            return array();
        }
        $secoes = array();
        $atual = array('titulo' => ManualAdmin::capitulos()[$slug]['titulo'], 'id' => '', 'linhas' => array());
        foreach (preg_split('/\r\n|\r|\n/', (string) file_get_contents($arquivo)) as $linha) {
            if (preg_match('/^##\s+(.+)$/', trim($linha), $m)) {
                $secoes[] = $atual;
                $atual = array('titulo' => trim($m[1]), 'id' => MarkdownSimples::slug(preg_replace('/[*`]/', '', $m[1])), 'linhas' => array());
                continue;
            }
            $atual['linhas'][] = $linha;
        }
        $secoes[] = $atual;

        $md = new MarkdownSimples();
        $saida = array();
        foreach ($secoes as $s) {
            $texto = $md->converter(implode("\n", $s['linhas']))['texto'];
            if ($texto !== '') {
                $saida[] = array('titulo' => $s['titulo'], 'id' => $s['id'], 'texto' => $texto);
            }
        }

        return $saida;
    }

    private function converter($slug)
    {
        if (isset($this->cache[$slug])) {
            return $this->cache[$slug];
        }
        $arquivo = ManualAdmin::arquivo($slug);
        if (!is_readable($arquivo)) {
            return null;
        }
        $r = $this->markdown->converter((string) file_get_contents($arquivo));
        $r['resumo'] = '';
        if (preg_match('#<p>(.*?)</p>#s', $r['html'], $m)) {
            $r['resumo'] = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8'));
        }

        return $this->cache[$slug] = $r;
    }

    private function temAcesso(array $meta, $usuarioId)
    {
        if (empty($meta['permissoes'])) {
            return true;
        }
        $usuarioId = (int) $usuarioId;
        if ($usuarioId <= 0) {
            return false;
        }
        if ($this->rbac->isSuperAdmin($usuarioId)) {
            return true;
        }

        return $this->rbac->userHasAnyPermission($usuarioId, $meta['permissoes']);
    }

    private function normalizar($texto)
    {
        return MarkdownSimples::slug($texto) === 'secao' && trim((string) $texto) === ''
            ? ''
            : str_replace('-', ' ', MarkdownSimples::slug($texto));
    }
}
