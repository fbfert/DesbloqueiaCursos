<?php

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Models\FinConta;
use PDO;

/**
 * Conciliação bancária (openspec/changes/financeiro-conciliacao).
 * D2: parser OFX/CSV. D3: sugestões e conciliação (1 linha → N lançamentos). D4: lançar pela
 * linha e regras de classificação. D5: resumo do período.
 */
class ConciliacaoService
{
    const MAX_BYTES = 5242880;
    const MAX_LINHAS = 5000;
    const JANELA_DIAS = 5;
    const JANELA_AUTO = 3;
    const STATUS = array('pendente' => 'Pendente', 'conciliada' => 'Conciliada', 'ignorada' => 'Ignorada');
    const DIRECOES = array('ambas' => 'Entradas e saídas', 'saida' => 'Só saídas', 'entrada' => 'Só entradas');

    // ------------------------------------------------------------------
    // Importação (D2)
    // ------------------------------------------------------------------

    /** Importa um arquivo enviado (o controller já validou o upload). */
    public function importarArquivo($contaId, $caminho, $nome, $actorUserId = null, $ip = null, $ua = null)
    {
        if (!is_file($caminho) || filesize($caminho) > self::MAX_BYTES) {
            return array('ok' => false, 'errors' => array('Envie um arquivo OFX ou CSV de até 5 MB.'));
        }

        return $this->importarConteudo($contaId, (string) file_get_contents($caminho), $nome, $actorUserId, $ip, $ua);
    }

    public function importarConteudo($contaId, $conteudo, $nome, $actorUserId = null, $ip = null, $ua = null)
    {
        $conta = (new FinConta())->findById((int) $contaId);
        if (!$conta || !empty($conta['arquivada'])) {
            return array('ok' => false, 'errors' => array('Escolha uma conta ativa para o extrato.'));
        }
        if (!mb_check_encoding($conteudo, 'UTF-8')) {
            $conteudo = mb_convert_encoding($conteudo, 'UTF-8', 'ISO-8859-1');
        }
        $conteudo = preg_replace('/^\xEF\xBB\xBF/', '', $conteudo);
        $ofx = stripos($conteudo, '<STMTTRN>') !== false || stripos($conteudo, 'OFXHEADER') !== false;
        $parse = $ofx ? self::parseOfx($conteudo) : self::parseCsv($conteudo);
        if (!$parse['linhas']) {
            return array('ok' => false, 'errors' => array_merge(array('Nenhuma transação encontrada no arquivo. Use OFX ou CSV com as colunas data, descrição e valor.'), array_slice($parse['erros'], 0, 5)));
        }
        if (count($parse['linhas']) > self::MAX_LINHAS) {
            return array('ok' => false, 'errors' => array('O arquivo tem mais de ' . self::MAX_LINHAS . ' transações. Divida o extrato por período.'));
        }

        $pdo = Database::connection();
        $propria = !$pdo->inTransaction();
        if ($propria) {
            $pdo->beginTransaction();
        }
        try {
            $datas = array_column($parse['linhas'], 'data');
            $pdo->prepare('INSERT INTO fin_extrato_importacoes (conta_id, arquivo_nome, formato, data_inicio, data_fim, criado_por_usuario_id, created_at) VALUES (:c, :n, :f, :i, :fim, :u, NOW())')
                ->execute(array('c' => (int) $contaId, 'n' => mb_substr((string) $nome, 0, 191), 'f' => $ofx ? 'ofx' : 'csv', 'i' => min($datas), 'fim' => max($datas), 'u' => $actorUserId ? (int) $actorUserId : null));
            $importacaoId = (int) $pdo->lastInsertId();
            $ins = $pdo->prepare('INSERT IGNORE INTO fin_extrato_linhas (importacao_id, conta_id, data, valor, descricao, documento, chave, status, created_at)
                                  VALUES (:i, :c, :d, :v, :desc, :doc, :k, "pendente", NOW())');
            $novas = 0;
            $ocorrencias = array();
            foreach ($parse['linhas'] as $l) {
                if ($l['fitid'] !== '') {
                    $chave = sha1('fitid|' . $l['fitid']);
                } else {
                    $base = $l['data'] . '|' . number_format($l['valor'], 2, '.', '') . '|' . self::normalizar($l['descricao']);
                    $ocorrencias[$base] = isset($ocorrencias[$base]) ? $ocorrencias[$base] + 1 : 1;
                    $chave = sha1($base . '|' . $ocorrencias[$base]);
                }
                $ins->execute(array('i' => $importacaoId, 'c' => (int) $contaId, 'd' => $l['data'], 'v' => $l['valor'],
                    'desc' => mb_substr($l['descricao'], 0, 255) ?: null, 'doc' => mb_substr($l['documento'], 0, 80) ?: null, 'k' => $chave));
                $novas += $ins->rowCount();
            }
            $repetidas = count($parse['linhas']) - $novas;
            $pdo->prepare('UPDATE fin_extrato_importacoes SET linhas_novas = :n, linhas_repetidas = :r WHERE id = :id')->execute(array('n' => $novas, 'r' => $repetidas, 'id' => $importacaoId));
            (new AuditService())->record('financeiro.extrato.importado', 'fin_extrato_importacao', $importacaoId, array('conta_id' => (int) $contaId, 'arquivo' => $nome, 'novas' => $novas, 'repetidas' => $repetidas), $actorUserId, $ip, $ua);
            if ($propria) {
                $pdo->commit();
            }
        } catch (\Throwable $e) {
            if ($propria && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Logger::error('financeiro.extrato.importar_falha', array('message' => $e->getMessage()));

            return array('ok' => false, 'errors' => array('Não foi possível importar o extrato.'));
        }

        return array('ok' => true, 'importacao_id' => $importacaoId, 'novas' => $novas, 'repetidas' => $repetidas, 'invalidas' => count($parse['erros']), 'erros' => array_slice($parse['erros'], 0, 5));
    }

    public static function parseOfx($conteudo)
    {
        $linhas = array();
        $erros = array();
        if (!preg_match_all('~<STMTTRN>(.*?)(?:</STMTTRN>|(?=<STMTTRN>)|</BANKTRANLIST>)~is', $conteudo, $blocos)) {
            return array('linhas' => array(), 'erros' => array());
        }
        $tag = function ($bloco, $nome) {
            return preg_match('~<' . $nome . '>\s*([^<\r\n]*)~i', $bloco, $m) ? trim(html_entity_decode($m[1], ENT_QUOTES | ENT_XML1, 'UTF-8')) : '';
        };
        foreach ($blocos[1] as $i => $b) {
            $dt = $tag($b, 'DTPOSTED');
            $valor = self::parseNumero($tag($b, 'TRNAMT'));
            if (!preg_match('/^(\d{4})(\d{2})(\d{2})/', $dt, $d) || !checkdate((int) $d[2], (int) $d[3], (int) $d[1]) || $valor === null) {
                $erros[] = 'Transação ' . ($i + 1) . ' do OFX sem data ou valor válidos.';
                continue;
            }
            $memo = $tag($b, 'MEMO');
            $name = $tag($b, 'NAME');
            $descricao = trim($name !== '' && stripos($memo, $name) === false ? $name . ($memo !== '' ? ' — ' . $memo : '') : ($memo !== '' ? $memo : $name));
            $linhas[] = array(
                'data' => $d[1] . '-' . $d[2] . '-' . $d[3],
                'valor' => round($valor, 2),
                'descricao' => $descricao,
                'documento' => $tag($b, 'CHECKNUM') ?: $tag($b, 'REFNUM'),
                'fitid' => $tag($b, 'FITID'),
            );
        }

        return array('linhas' => $linhas, 'erros' => $erros);
    }

    public static function parseCsv($conteudo)
    {
        $linhas = array();
        $erros = array();
        $rows = preg_split('/\r\n|\r|\n/', trim((string) $conteudo));
        if (!$rows || $rows[0] === '') {
            return array('linhas' => array(), 'erros' => array());
        }
        $sep = substr_count($rows[0], ';') >= substr_count($rows[0], ',') ? ';' : ',';
        foreach ($rows as $n => $row) {
            if (trim($row) === '') {
                continue;
            }
            $c = array_map('trim', str_getcsv($row, $sep, '"', '\\'));
            $data = self::parseData(isset($c[0]) ? $c[0] : '');
            if ($data === null) {
                if ($n > 0) {
                    $erros[] = 'Linha ' . ($n + 1) . ' do CSV sem data válida.';
                }
                continue; // cabeçalho ou linha inválida
            }
            if (count($c) >= 4 && ($c[2] !== '' || $c[3] !== '')) {
                $credito = $c[2] !== '' ? self::parseNumero($c[2]) : 0.0;
                $debito = $c[3] !== '' ? self::parseNumero($c[3]) : 0.0;
                $valor = $credito === null || $debito === null ? null : $credito - abs($debito);
            } else {
                $valor = self::parseNumero(isset($c[2]) ? $c[2] : '');
            }
            if ($valor === null || abs($valor) < 0.005) {
                $erros[] = 'Linha ' . ($n + 1) . ' do CSV sem valor válido.';
                continue;
            }
            $linhas[] = array('data' => $data, 'valor' => round($valor, 2), 'descricao' => isset($c[1]) ? $c[1] : '', 'documento' => '', 'fitid' => '');
        }

        return array('linhas' => $linhas, 'erros' => $erros);
    }

    private static function parseData($v)
    {
        $v = trim($v);
        if (preg_match('~^(\d{2})/(\d{2})/(\d{4})$~', $v, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return $m[3] . '-' . $m[2] . '-' . $m[1];
        }
        if (preg_match('~^(\d{4})-(\d{2})-(\d{2})~', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return $m[1] . '-' . $m[2] . '-' . $m[3];
        }

        return null;
    }

    /** "1.234,56", "-1234.56", "R$ 1.234,56", "(10,00)" → float; inválido → null. */
    public static function parseNumero($v)
    {
        $v = trim(str_replace(array('R$', ' ', "\xC2\xA0"), '', (string) $v));
        $neg = false;
        if (preg_match('/^\((.*)\)$/', $v, $m)) {
            $v = $m[1];
            $neg = true;
        }
        if ($v === '' || !preg_match('/^[+-]?[\d.,]+$/', $v)) {
            return null;
        }
        $virgula = strrpos($v, ',');
        $ponto = strrpos($v, '.');
        if ($virgula !== false && ($ponto === false || $virgula > $ponto)) {
            $v = str_replace(',', '.', str_replace('.', '', $v));
        } else {
            $v = str_replace(',', '', $v);
        }
        if (!is_numeric($v)) {
            return null;
        }

        return $neg ? -abs((float) $v) : (float) $v;
    }

    public static function normalizar($texto)
    {
        $t = mb_strtolower(trim((string) $texto), 'UTF-8');
        $t = strtr($t, array('á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'õ' => 'o', 'ô' => 'o', 'ú' => 'u', 'ü' => 'u', 'ç' => 'c'));

        return preg_replace('/\s+/', ' ', $t);
    }

    // ------------------------------------------------------------------
    // Consulta
    // ------------------------------------------------------------------

    public function linha($id)
    {
        $stmt = Database::connection()->prepare('SELECT * FROM fin_extrato_linhas WHERE id = :id');
        $stmt->execute(array('id' => (int) $id));
        $r = $stmt->fetch(PDO::FETCH_ASSOC);

        return $r ?: null;
    }

    public function importacoes($contaId, $limite = 20)
    {
        $stmt = Database::connection()->prepare('SELECT * FROM fin_extrato_importacoes WHERE conta_id = :c ORDER BY id DESC LIMIT ' . (int) $limite);
        $stmt->execute(array('c' => (int) $contaId));

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Linhas do filtro (conta obrigatória; importação, status e mês opcionais) com o que a tela precisa. */
    public function painel(array $f)
    {
        $contaId = isset($f['conta_id']) ? (int) $f['conta_id'] : 0;
        $where = array('l.conta_id = :c');
        $params = array('c' => $contaId);
        if (!empty($f['importacao_id'])) {
            $where[] = 'l.importacao_id = :i';
            $params['i'] = (int) $f['importacao_id'];
        }
        if (!empty($f['mes']) && FinanceiroGerencialService::competenciaValida($f['mes'])) {
            $where[] = 'l.data BETWEEN :di AND :df';
            $params['di'] = $f['mes'] . '-01';
            $params['df'] = date('Y-m-t', strtotime($f['mes'] . '-01'));
        }
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT l.* FROM fin_extrato_linhas l WHERE ' . implode(' AND ', $where) . ' ORDER BY l.data ASC, l.id ASC');
        $stmt->execute($params);
        $todas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $contagem = array('pendente' => 0, 'conciliada' => 0, 'ignorada' => 0);
        $entradas = 0.0;
        $saidas = 0.0;
        $datas = array();
        foreach ($todas as $l) {
            $contagem[$l['status']]++;
            if ((float) $l['valor'] >= 0) {
                $entradas += (float) $l['valor'];
            } else {
                $saidas += -(float) $l['valor'];
            }
            $datas[] = $l['data'];
        }
        $status = isset($f['status']) && isset(self::STATUS[$f['status']]) ? $f['status'] : '';
        $linhas = $status === '' ? $todas : array_values(array_filter($todas, function ($l) use ($status) { return $l['status'] === $status; }));

        $regras = $this->regrasAtivas();
        foreach ($linhas as &$l) {
            if ($l['status'] === 'pendente') {
                $l['candidatos'] = $this->candidatos($l);
                $l['regra'] = $this->regraPara($l, $regras);
            } elseif ($l['status'] === 'conciliada') {
                $l['lancamentos'] = $this->lancamentosDaLinha((int) $l['id']);
            }
        }
        unset($l);

        $resumo = null;
        if ($datas) {
            $resumo = $this->resumo($contaId, min($datas), max($datas));
            $resumo['extrato_entradas'] = round($entradas, 2);
            $resumo['extrato_saidas'] = round($saidas, 2);
        }

        return array('linhas' => $linhas, 'contagem' => $contagem, 'resumo' => $resumo);
    }

    public function lancamentosDaLinha($linhaId)
    {
        $stmt = Database::connection()->prepare(
            'SELECT l.id, l.tipo, l.valor, l.data_caixa, l.descricao, c.nome AS categoria_nome
             FROM fin_conciliacoes fc INNER JOIN fin_lancamentos l ON l.id = fc.lancamento_id LEFT JOIN fin_categorias c ON c.id = l.categoria_id
             WHERE fc.linha_id = :l ORDER BY l.id'
        );
        $stmt->execute(array('l' => (int) $linhaId));

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Condição SQL dos lançamentos que mexem na conta na direção pedida (alias l). */
    private static function sqlDirecao($saida)
    {
        return $saida
            ? '((l.tipo = "despesa" AND l.conta_id = :conta) OR (l.tipo = "transferencia" AND l.conta_id = :contab))'
            : '((l.tipo = "receita" AND l.conta_id = :conta) OR (l.tipo = "transferencia" AND l.conta_destino_id = :contab))';
    }

    /** Candidatos para a linha (D3): mesma direção, ±5 dias, ainda não conciliados nesta conta. */
    public function candidatos(array $linha, $limite = 20)
    {
        $saida = (float) $linha['valor'] < 0;
        $stmt = Database::connection()->prepare(
            'SELECT l.id, l.tipo, l.valor, l.data_caixa, l.descricao, l.origem, c.nome AS categoria_nome, f.nome AS favorecido_nome,
                    ABS(DATEDIFF(l.data_caixa, :data)) AS dias, CASE WHEN ABS(l.valor - :valor) < 0.005 THEN 1 ELSE 0 END AS valor_igual
             FROM fin_lancamentos l
             LEFT JOIN fin_categorias c ON c.id = l.categoria_id
             LEFT JOIN fin_favorecidos f ON f.id = l.favorecido_id
             WHERE l.deleted_at IS NULL AND l.status = "realizado" AND ' . self::sqlDirecao($saida) . '
               AND l.data_caixa BETWEEN DATE_SUB(:data2, INTERVAL ' . self::JANELA_DIAS . ' DAY) AND DATE_ADD(:data3, INTERVAL ' . self::JANELA_DIAS . ' DAY)
               AND NOT EXISTS (SELECT 1 FROM fin_conciliacoes fc WHERE fc.lancamento_id = l.id AND fc.conta_id = :conta2)
             ORDER BY valor_igual DESC, dias ASC, l.id ASC
             LIMIT ' . (int) $limite
        );
        $stmt->execute(array('data' => $linha['data'], 'data2' => $linha['data'], 'data3' => $linha['data'], 'valor' => abs((float) $linha['valor']),
            'conta' => (int) $linha['conta_id'], 'contab' => (int) $linha['conta_id'], 'conta2' => (int) $linha['conta_id']));

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ------------------------------------------------------------------
    // Conciliar, ignorar, desfazer (D3)
    // ------------------------------------------------------------------

    public function conciliar($linhaId, array $lancamentoIds, $actorUserId = null, $ip = null, $ua = null)
    {
        $linha = $this->linha($linhaId);
        if (!$linha || $linha['status'] !== 'pendente') {
            return array('ok' => false, 'errors' => array(!$linha ? 'Linha do extrato não encontrada.' : 'Esta linha não está pendente.'));
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $lancamentoIds))));
        if (!$ids) {
            return array('ok' => false, 'errors' => array('Escolha ao menos um lançamento.'));
        }
        $saida = (float) $linha['valor'] < 0;
        $pdo = Database::connection();
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $sql = 'SELECT l.id, l.valor FROM fin_lancamentos l WHERE l.id IN (' . $marcas . ') AND l.deleted_at IS NULL AND l.status = "realizado" AND '
            . str_replace(array(':contab', ':conta'), '?', self::sqlDirecao($saida))
            . ' AND NOT EXISTS (SELECT 1 FROM fin_conciliacoes fc WHERE fc.lancamento_id = l.id AND fc.conta_id = ?)';
        $params = $ids;
        $params[] = (int) $linha['conta_id'];
        $params[] = (int) $linha['conta_id'];
        $params[] = (int) $linha['conta_id'];
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $validos = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        if (count($validos) !== count($ids)) {
            return array('ok' => false, 'errors' => array('Algum lançamento escolhido não pertence a esta conta, está na direção errada ou já foi conciliado.'));
        }
        $soma = round(array_sum(array_map('floatval', $validos)), 2);
        $alvo = round(abs((float) $linha['valor']), 2);
        if (abs($soma - $alvo) > 0.01) {
            return array('ok' => false, 'errors' => array('A soma dos lançamentos (R$ ' . number_format($soma, 2, ',', '.') . ') é diferente do valor da linha (R$ ' . number_format($alvo, 2, ',', '.') . '): diferença de R$ ' . number_format(abs($soma - $alvo), 2, ',', '.') . '.'));
        }

        $propria = !$pdo->inTransaction();
        if ($propria) {
            $pdo->beginTransaction();
        }
        try {
            $ins = $pdo->prepare('INSERT INTO fin_conciliacoes (linha_id, lancamento_id, conta_id, created_at) VALUES (:l, :x, :c, NOW())');
            foreach ($ids as $id) {
                $ins->execute(array('l' => (int) $linha['id'], 'x' => $id, 'c' => (int) $linha['conta_id']));
            }
            $this->marcar((int) $linha['id'], 'conciliada', null, $actorUserId);
            (new AuditService())->record('financeiro.extrato.conciliada', 'fin_extrato_linha', (int) $linha['id'], array('lancamentos' => $ids), $actorUserId, $ip, $ua);
            if ($propria) {
                $pdo->commit();
            }
        } catch (\PDOException $e) {
            if ($propria && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ((string) $e->getCode() === '23000') {
                return array('ok' => false, 'errors' => array('Algum lançamento escolhido já foi conciliado com outra linha.'));
            }
            throw $e;
        }

        return array('ok' => true);
    }

    /** Concilia sozinho só o que é inequívoco (D3). */
    public function conciliarAutomatico($contaId, $importacaoId = null, $actorUserId = null, $ip = null, $ua = null)
    {
        $sql = 'SELECT * FROM fin_extrato_linhas WHERE conta_id = :c AND status = "pendente"' . ($importacaoId ? ' AND importacao_id = :i' : '') . ' ORDER BY data, id';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($importacaoId ? array('c' => (int) $contaId, 'i' => (int) $importacaoId) : array('c' => (int) $contaId));
        $propostas = array();
        $usos = array();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $l) {
            $exatos = array_values(array_filter($this->candidatos($l), function ($c) {
                return (int) $c['valor_igual'] === 1 && (int) $c['dias'] <= self::JANELA_AUTO;
            }));
            if (count($exatos) === 1) {
                $id = (int) $exatos[0]['id'];
                $propostas[(int) $l['id']] = $id;
                $usos[$id] = isset($usos[$id]) ? $usos[$id] + 1 : 1;
            }
        }
        $n = 0;
        foreach ($propostas as $linhaId => $lancId) {
            if ($usos[$lancId] === 1 && !empty($this->conciliar($linhaId, array($lancId), $actorUserId, $ip, $ua)['ok'])) {
                $n++;
            }
        }

        return array('ok' => true, 'quantidade' => $n);
    }

    public function ignorar($linhaId, $motivo, $actorUserId = null, $ip = null, $ua = null)
    {
        $linha = $this->linha($linhaId);
        if (!$linha || $linha['status'] !== 'pendente') {
            return array('ok' => false, 'errors' => array(!$linha ? 'Linha do extrato não encontrada.' : 'Esta linha não está pendente.'));
        }
        $motivo = trim((string) $motivo);
        if (mb_strlen($motivo) < 3) {
            return array('ok' => false, 'errors' => array('Informe o motivo para ignorar a linha.'));
        }
        $this->marcar((int) $linha['id'], 'ignorada', mb_substr($motivo, 0, 255), $actorUserId);
        (new AuditService())->record('financeiro.extrato.ignorada', 'fin_extrato_linha', (int) $linha['id'], array('motivo' => $motivo), $actorUserId, $ip, $ua);

        return array('ok' => true);
    }

    public function desfazer($linhaId, $actorUserId = null, $ip = null, $ua = null)
    {
        $linha = $this->linha($linhaId);
        if (!$linha || $linha['status'] === 'pendente') {
            return array('ok' => false, 'errors' => array(!$linha ? 'Linha do extrato não encontrada.' : 'Esta linha já está pendente.'));
        }
        $lancamentos = array_column($this->lancamentosDaLinha((int) $linha['id']), 'id');
        Database::connection()->prepare('DELETE FROM fin_conciliacoes WHERE linha_id = :l')->execute(array('l' => (int) $linha['id']));
        $this->marcar((int) $linha['id'], 'pendente', null, null);
        (new AuditService())->record('financeiro.extrato.desfeita', 'fin_extrato_linha', (int) $linha['id'], array('status_anterior' => $linha['status'], 'lancamentos' => $lancamentos, 'motivo_ignorada' => $linha['motivo_ignorada']), $actorUserId, $ip, $ua);

        return array('ok' => true);
    }

    private function marcar($linhaId, $status, $motivo, $actorUserId)
    {
        Database::connection()->prepare('UPDATE fin_extrato_linhas SET status = :s, motivo_ignorada = :m, conciliado_por_usuario_id = :u, conciliado_em = :e WHERE id = :id')
            ->execute(array('s' => $status, 'm' => $motivo, 'u' => $status === 'pendente' ? null : ($actorUserId ? (int) $actorUserId : null),
                'e' => $status === 'pendente' ? null : date('Y-m-d H:i:s'), 'id' => (int) $linhaId));
    }

    // ------------------------------------------------------------------
    // Lançar pela linha e regras (D4)
    // ------------------------------------------------------------------

    public function lancarDaLinha($linhaId, array $data, $actorUserId = null, $ip = null, $ua = null)
    {
        $linha = $this->linha($linhaId);
        if (!$linha || $linha['status'] !== 'pendente') {
            return array('ok' => false, 'errors' => array(!$linha ? 'Linha do extrato não encontrada.' : 'Esta linha não está pendente.'));
        }
        $tipo = (float) $linha['valor'] < 0 ? 'despesa' : 'receita';
        $pdo = Database::connection();
        $propria = !$pdo->inTransaction();
        if ($propria) {
            $pdo->beginTransaction();
        }
        try {
            $r = (new FinanceiroGerencialService())->salvarLancamento(array(
                'tipo' => $tipo,
                'situacao' => 'realizado',
                'valor' => number_format(abs((float) $linha['valor']), 2, ',', ''),
                'data_caixa' => $linha['data'],
                'competencia' => substr($linha['data'], 0, 7),
                'conta_id' => (int) $linha['conta_id'],
                'categoria_id' => isset($data['categoria_id']) ? $data['categoria_id'] : '',
                'centro_custo_id' => isset($data['centro_custo_id']) ? $data['centro_custo_id'] : '',
                'favorecido_id' => isset($data['favorecido_id']) ? $data['favorecido_id'] : '',
                'numero_documento' => (string) $linha['documento'],
                'descricao' => isset($data['descricao']) && trim((string) $data['descricao']) !== '' ? $data['descricao'] : (string) $linha['descricao'],
            ), null, $actorUserId, $ip, $ua);
            if (empty($r['ok'])) {
                if ($propria) {
                    $pdo->rollBack();
                }

                return array('ok' => false, 'errors' => isset($r['errors']) ? $r['errors'] : array(isset($r['message']) ? $r['message'] : 'Não foi possível lançar.'));
            }
            $c = $this->conciliar((int) $linha['id'], array((int) $r['id']), $actorUserId, $ip, $ua);
            if (empty($c['ok'])) {
                throw new \RuntimeException(implode(' ', $c['errors']));
            }
            if ($propria) {
                $pdo->commit();
            }
        } catch (\Throwable $e) {
            if ($propria && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e instanceof \DomainException) {
                return array('ok' => false, 'errors' => array($e->getMessage()));
            }
            Logger::error('financeiro.extrato.lancar_falha', array('linha_id' => (int) $linhaId, 'message' => $e->getMessage()));

            return array('ok' => false, 'errors' => array('Não foi possível lançar a partir da linha.'));
        }

        return array('ok' => true, 'lancamento_id' => (int) $r['id']);
    }

    /** Lança as pendentes com regra e sem sugestão de valor igual. Para no primeiro erro. */
    public function lancarPelasRegras($contaId, $importacaoId = null, $actorUserId = null, $ip = null, $ua = null)
    {
        $sql = 'SELECT * FROM fin_extrato_linhas WHERE conta_id = :c AND status = "pendente"' . ($importacaoId ? ' AND importacao_id = :i' : '') . ' ORDER BY data, id';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($importacaoId ? array('c' => (int) $contaId, 'i' => (int) $importacaoId) : array('c' => (int) $contaId));
        $regras = $this->regrasAtivas();
        $n = 0;
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $l) {
            $regra = $this->regraPara($l, $regras);
            if (!$regra) {
                continue;
            }
            foreach ($this->candidatos($l, 5) as $c) {
                if ((int) $c['valor_igual'] === 1) {
                    continue 2; // pode já estar lançado: o admin decide
                }
            }
            $r = $this->lancarDaLinha((int) $l['id'], array('categoria_id' => $regra['categoria_id'], 'centro_custo_id' => $regra['centro_custo_id'], 'favorecido_id' => $regra['favorecido_id']), $actorUserId, $ip, $ua);
            if (empty($r['ok'])) {
                return array('ok' => false, 'quantidade' => $n, 'errors' => array_merge(array($n . ' linha(s) lançada(s). Parou em ' . date('d/m/Y', strtotime($l['data'])) . ' "' . $l['descricao'] . '":'), $r['errors']));
            }
            $n++;
        }

        return array('ok' => true, 'quantidade' => $n);
    }

    // ------------------------------------------------------------------
    // Regras
    // ------------------------------------------------------------------

    public function listarRegras()
    {
        return Database::connection()->query(
            'SELECT r.*, c.nome AS categoria_nome, cc.nome AS centro_nome, f.nome AS favorecido_nome
             FROM fin_regras_conciliacao r
             LEFT JOIN fin_categorias c ON c.id = r.categoria_id
             LEFT JOIN fin_centros_custo cc ON cc.id = r.centro_custo_id
             LEFT JOIN fin_favorecidos f ON f.id = r.favorecido_id
             WHERE r.deleted_at IS NULL ORDER BY r.prioridade ASC, r.id ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function regrasAtivas()
    {
        return array_values(array_filter($this->listarRegras(), function ($r) { return (int) $r['ativa'] === 1; }));
    }

    public function regraPara(array $linha, ?array $regras = null)
    {
        $desc = self::normalizar($linha['descricao']);
        $saida = (float) $linha['valor'] < 0;
        foreach ($regras === null ? $this->regrasAtivas() : $regras as $r) {
            if ($r['direcao'] === 'saida' && !$saida || $r['direcao'] === 'entrada' && $saida) {
                continue;
            }
            if (($r['tipo'] === 'despesa') !== $saida) {
                continue;
            }
            if ($desc !== '' && strpos($desc, self::normalizar($r['texto'])) !== false) {
                return $r;
            }
        }

        return null;
    }

    public function buscarRegra($id)
    {
        $stmt = Database::connection()->prepare('SELECT * FROM fin_regras_conciliacao WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(array('id' => (int) $id));
        $r = $stmt->fetch(PDO::FETCH_ASSOC);

        return $r ?: null;
    }

    public function salvarRegra(array $data, $actorUserId = null, $ip = null, $ua = null)
    {
        $id = !empty($data['id']) ? (int) $data['id'] : 0;
        $atual = $id ? $this->buscarRegra($id) : null;
        if ($id && !$atual) {
            return array('ok' => false, 'errors' => array('Regra não encontrada.'));
        }
        $texto = trim((string) (isset($data['texto']) ? $data['texto'] : ''));
        $tipo = isset($data['tipo']) && $data['tipo'] === 'receita' ? 'receita' : 'despesa';
        $direcao = $tipo === 'despesa' ? 'saida' : 'entrada';
        $erros = array();
        if (mb_strlen($texto) < 3) {
            $erros[] = 'Informe o trecho da descrição do extrato (pelo menos 3 caracteres).';
        }
        $categoria = !empty($data['categoria_id']) ? (new FinanceiroGerencialService())->buscarCategoria((int) $data['categoria_id']) : null;
        if (!$categoria || $categoria['tipo'] !== $tipo) {
            $erros[] = 'Escolha uma categoria de ' . $tipo . '.';
        }
        if ($erros) {
            return array('ok' => false, 'errors' => $erros);
        }
        $payload = array(
            'texto' => mb_substr($texto, 0, 120),
            'direcao' => $direcao,
            'tipo' => $tipo,
            'categoria_id' => (int) $categoria['id'],
            'centro_custo_id' => !empty($data['centro_custo_id']) ? (int) $data['centro_custo_id'] : null,
            'favorecido_id' => !empty($data['favorecido_id']) ? (int) $data['favorecido_id'] : null,
            'ativa' => !isset($data['ativa']) || !empty($data['ativa']) ? 1 : 0,
            'prioridade' => isset($data['prioridade']) && $data['prioridade'] !== '' ? max(0, min(9999, (int) $data['prioridade'])) : 100,
        );
        $pdo = Database::connection();
        if ($atual) {
            $sets = array();
            foreach (array_keys($payload) as $c) {
                $sets[] = $c . ' = :' . $c;
            }
            $pdo->prepare('UPDATE fin_regras_conciliacao SET ' . implode(', ', $sets) . ', updated_at = NOW() WHERE id = :id')->execute(array_merge($payload, array('id' => $id)));
        } else {
            $cols = array_keys($payload);
            $pdo->prepare('INSERT INTO fin_regras_conciliacao (' . implode(', ', $cols) . ', created_at, updated_at) VALUES (:' . implode(', :', $cols) . ', NOW(), NOW())')->execute($payload);
            $id = (int) $pdo->lastInsertId();
        }
        (new AuditService())->record($atual ? 'financeiro.regra_conciliacao.atualizada' : 'financeiro.regra_conciliacao.criada', 'fin_regra_conciliacao', $id, array('antes' => $atual, 'depois' => $payload), $actorUserId, $ip, $ua);

        return array('ok' => true, 'id' => $id);
    }

    public function excluirRegra($id, $justificativa, $actorUserId = null, $ip = null, $ua = null)
    {
        $regra = $this->buscarRegra($id);
        if (!$regra) {
            return array('ok' => false, 'errors' => array('Regra não encontrada.'));
        }
        if (trim((string) $justificativa) === '') {
            return array('ok' => false, 'errors' => array('Informe a justificativa da exclusão.'));
        }
        (new TrashService())->record('fin_regra_conciliacao', (int) $id, $justificativa, $regra, $actorUserId, $ip, $ua);
        Database::connection()->prepare('UPDATE fin_regras_conciliacao SET deleted_at = NOW() WHERE id = :id')->execute(array('id' => (int) $id));
        (new AuditService())->record('financeiro.regra_conciliacao.excluida', 'fin_regra_conciliacao', (int) $id, array('justificativa' => $justificativa), $actorUserId, $ip, $ua);

        return array('ok' => true);
    }

    // ------------------------------------------------------------------
    // Resumo (D5)
    // ------------------------------------------------------------------

    public function resumo($contaId, $inicio, $fim)
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT
                SUM(CASE WHEN (l.tipo = "receita" AND l.conta_id = :c1) OR (l.tipo = "transferencia" AND l.conta_destino_id = :c2) THEN l.valor ELSE 0 END) AS entradas,
                SUM(CASE WHEN (l.tipo IN ("despesa", "transferencia") AND l.conta_id = :c3) THEN l.valor ELSE 0 END) AS saidas
             FROM fin_lancamentos l
             WHERE l.deleted_at IS NULL AND l.status = "realizado" AND l.data_caixa BETWEEN :i AND :f AND (l.conta_id = :c4 OR l.conta_destino_id = :c5)'
        );
        $stmt->execute(array('c1' => $contaId, 'c2' => $contaId, 'c3' => $contaId, 'c4' => $contaId, 'c5' => $contaId, 'i' => $inicio, 'f' => $fim));
        $t = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt = $pdo->prepare(
            'SELECT l.id, l.tipo, l.valor, l.data_caixa, l.descricao, l.conta_id, l.conta_destino_id, c.nome AS categoria_nome
             FROM fin_lancamentos l LEFT JOIN fin_categorias c ON c.id = l.categoria_id
             WHERE l.deleted_at IS NULL AND l.status = "realizado" AND l.data_caixa BETWEEN :i AND :f AND (l.conta_id = :c1 OR l.conta_destino_id = :c2)
               AND NOT EXISTS (SELECT 1 FROM fin_conciliacoes fc WHERE fc.lancamento_id = l.id AND fc.conta_id = :c3)
             ORDER BY l.data_caixa, l.id LIMIT 200'
        );
        $stmt->execute(array('i' => $inicio, 'f' => $fim, 'c1' => $contaId, 'c2' => $contaId, 'c3' => $contaId));

        return array(
            'inicio' => $inicio,
            'fim' => $fim,
            'sistema_entradas' => round((float) $t['entradas'], 2),
            'sistema_saidas' => round((float) $t['saidas'], 2),
            'sem_extrato' => $stmt->fetchAll(PDO::FETCH_ASSOC),
        );
    }
}
