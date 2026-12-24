<?php

namespace App\Models;

use App\Core\Database;
use PDO;
use PDOException;

class FinLancamento
{
    const COLUNAS = array(
        'tipo', 'status', 'data_caixa', 'competencia', 'valor', 'conta_id', 'conta_destino_id',
        'categoria_id', 'centro_custo_id', 'curso_evento_id', 'turma_id', 'favorecido_id', 'origem', 'origem_tipo',
        'origem_id', 'chave_idempotencia', 'estorno_de_id', 'numero_documento', 'descricao',
        'anexo_caminho', 'anexo_nome_original', 'criado_por_usuario_id',
        // Fase 3 (migration 087): contas a pagar e a receber.
        'valor_original', 'desconto', 'parcela_grupo', 'parcela_numero', 'parcela_total', 'recorrencia_id',
    );

    public function findById($id)
    {
        $stmt = Database::connection()->prepare('SELECT * FROM fin_lancamentos WHERE id = :id AND deleted_at IS NULL LIMIT 1');
        $stmt->execute(array('id' => (int) $id));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function findByChave($chave)
    {
        $stmt = Database::connection()->prepare('SELECT * FROM fin_lancamentos WHERE chave_idempotencia = :c LIMIT 1');
        $stmt->execute(array('c' => (string) $chave));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function create(array $data)
    {
        // Fechamento de período (openspec/changes/financeiro-fechamento, D2): rede de segurança.
        \App\Services\FechamentoService::exigirAberto($data + array('status' => 'realizado'));
        $valores = array();
        foreach (self::COLUNAS as $coluna) {
            $valores[$coluna] = array_key_exists($coluna, $data) ? $data[$coluna] : null;
        }
        if ($valores['status'] === null) {
            $valores['status'] = 'realizado';
        }
        if ($valores['origem'] === null) {
            $valores['origem'] = 'manual';
        }

        $stmt = Database::connection()->prepare(
            'INSERT INTO fin_lancamentos (' . implode(', ', self::COLUNAS) . ', created_at, updated_at)
             VALUES (:' . implode(', :', self::COLUNAS) . ', NOW(), NOW())'
        );
        $stmt->execute($valores);

        return (int) Database::connection()->lastInsertId();
    }

    /**
     * Insere um lançamento automático pela chave de idempotência. Devolve o id criado, ou 0 se a
     * chave já existe (inclusive por corrida com outra requisição: a chave é UNIQUE).
     */
    public function createIdempotente(array $data)
    {
        if (empty($data['chave_idempotencia'])) {
            throw new \InvalidArgumentException('Lançamento automático exige chave de idempotência.');
        }
        if ($this->findByChave($data['chave_idempotencia'])) {
            return 0;
        }

        try {
            return $this->create($data);
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000' && $this->findByChave($data['chave_idempotencia'])) {
                return 0;
            }
            throw $e;
        }
    }

    public function update($id, array $data)
    {
        $atual = $this->findById($id);
        if ($atual) {
            \App\Services\FechamentoService::exigirAberto($atual);
            \App\Services\FechamentoService::exigirAberto(array_merge($atual, $data));
        }
        $permitidas = array(
            'tipo', 'data_caixa', 'competencia', 'valor', 'conta_id', 'conta_destino_id', 'categoria_id',
            'centro_custo_id', 'curso_evento_id', 'turma_id', 'favorecido_id', 'numero_documento', 'descricao',
            'anexo_caminho', 'anexo_nome_original', 'status', 'valor_original',
        );
        $sets = array();
        $params = array('id' => (int) $id);
        foreach ($permitidas as $coluna) {
            if (array_key_exists($coluna, $data)) {
                $sets[] = $coluna . ' = :' . $coluna;
                $params[$coluna] = $data[$coluna];
            }
        }
        if (!$sets) {
            return;
        }

        $stmt = Database::connection()->prepare(
            'UPDATE fin_lancamentos SET ' . implode(', ', $sets) . ', updated_at = NOW() WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute($params);
    }

    public function softDelete($id)
    {
        $atual = $this->findById($id);
        if ($atual) {
            \App\Services\FechamentoService::exigirAberto($atual);
        }
        $stmt = Database::connection()->prepare('UPDATE fin_lancamentos SET deleted_at = NOW(), updated_at = NOW() WHERE id = :id');
        $stmt->execute(array('id' => (int) $id));
    }

    /** Lista com nomes de conta, categoria, centro, curso e turma. */
    public function listar(array $filtros, $limite = 500)
    {
        $params = array();
        $where = $this->where($filtros, $params);
        $sql = 'SELECT l.*, c.nome AS conta_nome, cd.nome AS conta_destino_nome,
                       cat.nome AS categoria_nome, cat.codigo_contabil, cat.grupo_dre,
                       cc.nome AS centro_custo_nome, ce.nome AS curso_nome, t.nome AS turma_nome,
                       fav.nome AS favorecido_nome, fav.documento AS favorecido_documento
                FROM fin_lancamentos l
                INNER JOIN fin_contas c ON c.id = l.conta_id
                LEFT JOIN fin_contas cd ON cd.id = l.conta_destino_id
                LEFT JOIN fin_categorias cat ON cat.id = l.categoria_id
                LEFT JOIN fin_centros_custo cc ON cc.id = l.centro_custo_id
                LEFT JOIN cursos_eventos ce ON ce.id = l.curso_evento_id
                LEFT JOIN turmas t ON t.id = l.turma_id
                LEFT JOIN fin_favorecidos fav ON fav.id = l.favorecido_id
                WHERE ' . $where . '
                ORDER BY l.data_caixa ASC, l.id ASC';
        if ($limite > 0) {
            $sql .= ' LIMIT ' . (int) $limite;
        }

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Totais do filtro: receitas, despesas, resultado e quantidade (transferências não entram no resultado). */
    public function totais(array $filtros)
    {
        $params = array();
        $where = $this->where($filtros, $params);
        $stmt = Database::connection()->prepare(
            'SELECT COALESCE(SUM(CASE WHEN l.tipo = "receita" THEN l.valor ELSE 0 END), 0) AS receitas,
                    COALESCE(SUM(CASE WHEN l.tipo = "despesa" THEN l.valor ELSE 0 END), 0) AS despesas,
                    COUNT(*) AS quantidade
             FROM fin_lancamentos l
             WHERE ' . $where
        );
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $receitas = round((float) $row['receitas'], 2);
        $despesas = round((float) $row['despesas'], 2);

        return array(
            'receitas' => $receitas,
            'despesas' => $despesas,
            'resultado' => round($receitas - $despesas, 2),
            'quantidade' => (int) $row['quantidade'],
        );
    }

    public function somaPorCategoria(array $filtros)
    {
        $params = array();
        $where = $this->where($filtros, $params);
        $stmt = Database::connection()->prepare(
            'SELECT l.tipo, cat.id AS categoria_id, cat.nome AS categoria_nome, cat.codigo_contabil, cat.grupo_dre,
                    COUNT(*) AS quantidade, SUM(l.valor) AS total
             FROM fin_lancamentos l
             LEFT JOIN fin_categorias cat ON cat.id = l.categoria_id
             WHERE ' . $where . ' AND l.tipo <> "transferencia"
             GROUP BY l.tipo, cat.id, cat.nome, cat.codigo_contabil, cat.grupo_dre
             ORDER BY l.tipo DESC, total DESC'
        );
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Lançamentos automáticos ligados a uma origem (ex.: pedido_item ou pagamento de repasse). */
    public function porChavePrefixo($prefixo)
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM fin_lancamentos WHERE chave_idempotencia LIKE :p AND deleted_at IS NULL ORDER BY id ASC'
        );
        $stmt->execute(array('p' => str_replace(array('%', '_'), array('\\%', '\\_'), $prefixo) . '%'));

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ------------------------------------------------------------------
    // Contas a pagar e a receber (migration 087)
    // ------------------------------------------------------------------

    /** Trava a linha até o fim da transação (baixa concorrente). */
    public function lockForUpdate($id)
    {
        $stmt = Database::connection()->prepare('SELECT * FROM fin_lancamentos WHERE id = :id AND deleted_at IS NULL FOR UPDATE');
        $stmt->execute(array('id' => (int) $id));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** Lançamentos realizados gerados pelas baixas de uma obrigação (sem os de juros). */
    public function baixasDe($obrigacaoId)
    {
        $stmt = Database::connection()->prepare(
            'SELECT l.*, c.nome AS conta_nome FROM fin_lancamentos l
             INNER JOIN fin_contas c ON c.id = l.conta_id
             WHERE l.origem_tipo = "baixa" AND l.origem_id = :id AND l.deleted_at IS NULL
             ORDER BY l.data_caixa ASC, l.id ASC'
        );
        $stmt->execute(array('id' => (int) $obrigacaoId));

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Lançamento de juros/multa ligado a uma baixa. */
    public function jurosDaBaixa($baixaId)
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM fin_lancamentos WHERE origem_tipo = "baixa_juros" AND origem_id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(array('id' => (int) $baixaId));

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Quantas baixas (com valor ou só desconto) uma obrigação já recebeu. */
    public function temBaixa(array $obrigacao)
    {
        if ($obrigacao['valor_original'] !== null && round((float) $obrigacao['valor'], 2) < round((float) $obrigacao['valor_original'], 2)) {
            return true;
        }

        return count($this->baixasDe($obrigacao['id'])) > 0;
    }

    /**
     * Contas a pagar (tipo despesa) ou a receber (receita). $f: tipo, situacao (vencidas, semana,
     * abertas, quitadas, canceladas), data_inicio, data_fim, favorecido_id, busca.
     */
    public function listarAgenda(array $f, $limite = 500)
    {
        $params = array();
        $where = $this->whereAgenda($f, $params);
        $stmt = Database::connection()->prepare(
            'SELECT l.*, c.nome AS conta_nome, cat.nome AS categoria_nome, cc.nome AS centro_custo_nome,
                    fav.nome AS favorecido_nome, fav.documento AS favorecido_documento,
                    fav.chave_pix_tipo AS favorecido_chave_pix_tipo, fav.chave_pix AS favorecido_chave_pix
             FROM fin_lancamentos l
             INNER JOIN fin_contas c ON c.id = l.conta_id
             LEFT JOIN fin_categorias cat ON cat.id = l.categoria_id
             LEFT JOIN fin_centros_custo cc ON cc.id = l.centro_custo_id
             LEFT JOIN fin_favorecidos fav ON fav.id = l.favorecido_id
             WHERE ' . $where . '
             ORDER BY l.data_caixa ASC, l.id ASC
             LIMIT ' . (int) $limite
        );
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Soma e quantidade do mesmo filtro da agenda. */
    public function totaisAgenda(array $f)
    {
        $params = array();
        $where = $this->whereAgenda($f, $params);
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*) AS quantidade, COALESCE(SUM(l.valor), 0) AS total, COALESCE(SUM(COALESCE(l.valor_original, l.valor)), 0) AS total_original
             FROM fin_lancamentos l
             LEFT JOIN fin_favorecidos fav ON fav.id = l.favorecido_id
             WHERE ' . $where
        );
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return array(
            'quantidade' => (int) $row['quantidade'],
            'total' => round((float) $row['total'], 2),
            'total_original' => round((float) $row['total_original'], 2),
        );
    }

    /** Previstos em aberto de uma recorrência, sem baixa, com vencimento a partir de $desde. */
    public function abertosDaRecorrencia($recorrenciaId, $desde)
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM fin_lancamentos
             WHERE recorrencia_id = :r AND status = "previsto" AND deleted_at IS NULL
               AND valor = valor_original AND data_caixa >= :desde
             ORDER BY data_caixa ASC'
        );
        $stmt->execute(array('r' => (int) $recorrenciaId, 'desde' => $desde));

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function contarPorRecorrencia($recorrenciaId, $comBaixa)
    {
        $sql = 'SELECT COUNT(*) FROM fin_lancamentos WHERE recorrencia_id = :r AND deleted_at IS NULL';
        if ($comBaixa) {
            $sql .= ' AND (status = "quitado" OR valor < valor_original)';
        }
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(array('r' => (int) $recorrenciaId));

        return (int) $stmt->fetchColumn();
    }

    private function whereAgenda(array $f, array &$params)
    {
        $w = array('l.deleted_at IS NULL', 'l.tipo = :tipo');
        $params['tipo'] = isset($f['tipo']) && $f['tipo'] === 'receita' ? 'receita' : 'despesa';
        $hoje = date('Y-m-d');
        $situacao = isset($f['situacao']) ? $f['situacao'] : 'abertas';

        if ($situacao === 'vencidas') {
            $w[] = 'l.status = "previsto" AND l.data_caixa < :hoje';
            $params['hoje'] = $hoje;
        } elseif ($situacao === 'semana') {
            $w[] = 'l.status = "previsto" AND l.data_caixa BETWEEN :hoje AND :semana';
            $params['hoje'] = $hoje;
            $params['semana'] = date('Y-m-d', strtotime('+7 days'));
        } elseif ($situacao === 'quitadas') {
            $w[] = 'l.status = "quitado"';
        } elseif ($situacao === 'canceladas') {
            $w[] = 'l.status = "cancelado"';
        } else {
            $w[] = 'l.status = "previsto"';
        }

        if (!empty($f['data_inicio'])) {
            $w[] = 'l.data_caixa >= :data_ini';
            $params['data_ini'] = $f['data_inicio'];
        }
        if (!empty($f['data_fim'])) {
            $w[] = 'l.data_caixa <= :data_fim';
            $params['data_fim'] = $f['data_fim'];
        }
        if (!empty($f['favorecido_id'])) {
            $w[] = 'l.favorecido_id = :favorecido';
            $params['favorecido'] = (int) $f['favorecido_id'];
        }
        if (!empty($f['busca'])) {
            $w[] = '(l.descricao LIKE :busca OR l.numero_documento LIKE :busca2 OR fav.nome LIKE :busca3)';
            $like = '%' . str_replace(array('%', '_'), array('\\%', '\\_'), $f['busca']) . '%';
            $params['busca'] = $like;
            $params['busca2'] = $like;
            $params['busca3'] = $like;
        }

        return implode(' AND ', $w);
    }

    private function where(array $f, array &$params)
    {
        $w = array('l.deleted_at IS NULL', 'l.status = "realizado"');

        $porCompetencia = isset($f['periodo_por']) && $f['periodo_por'] === 'competencia';
        if ($porCompetencia) {
            if (!empty($f['competencia_inicio'])) {
                $w[] = 'l.competencia >= :comp_ini';
                $params['comp_ini'] = $f['competencia_inicio'];
            }
            if (!empty($f['competencia_fim'])) {
                $w[] = 'l.competencia <= :comp_fim';
                $params['comp_fim'] = $f['competencia_fim'];
            }
        } else {
            if (!empty($f['data_inicio'])) {
                $w[] = 'l.data_caixa >= :data_ini';
                $params['data_ini'] = $f['data_inicio'];
            }
            if (!empty($f['data_fim'])) {
                $w[] = 'l.data_caixa <= :data_fim';
                $params['data_fim'] = $f['data_fim'];
            }
        }

        if (!empty($f['tipo'])) {
            $w[] = 'l.tipo = :tipo';
            $params['tipo'] = $f['tipo'];
        }
        if (!empty($f['conta_id'])) {
            $w[] = '(l.conta_id = :conta_id OR l.conta_destino_id = :conta_id2)';
            $params['conta_id'] = (int) $f['conta_id'];
            $params['conta_id2'] = (int) $f['conta_id'];
        }
        if (!empty($f['categoria_id'])) {
            // A categoria de primeiro nível inclui as subcategorias.
            $w[] = '(l.categoria_id = :cat_id OR l.categoria_id IN (SELECT id FROM fin_categorias WHERE parent_id = :cat_pai))';
            $params['cat_id'] = (int) $f['categoria_id'];
            $params['cat_pai'] = (int) $f['categoria_id'];
        }
        if (!empty($f['centro_custo_id'])) {
            $w[] = 'l.centro_custo_id = :centro';
            $params['centro'] = (int) $f['centro_custo_id'];
        }
        if (!empty($f['curso_evento_id'])) {
            $w[] = 'l.curso_evento_id = :curso';
            $params['curso'] = (int) $f['curso_evento_id'];
        }
        if (!empty($f['favorecido_id'])) {
            $w[] = 'l.favorecido_id = :favorecido';
            $params['favorecido'] = (int) $f['favorecido_id'];
        }
        if (!empty($f['turma_id'])) {
            $w[] = 'l.turma_id = :turma';
            $params['turma'] = (int) $f['turma_id'];
        }
        if (!empty($f['origem'])) {
            if ($f['origem'] === 'manual') {
                $w[] = 'l.origem = "manual"';
            } elseif ($f['origem'] === 'automatico') {
                $w[] = 'l.origem <> "manual"';
            }
        }

        return implode(' AND ', $w);
    }
}
