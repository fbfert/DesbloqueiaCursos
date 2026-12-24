<?php

namespace App\Services;

use App\Core\Database;
use App\Models\FinRegraRepasse;
use App\Models\Usuario;
use PDO;

/**
 * Regra de repasse por curso/turma (openspec/changes/financeiro-repasses-v2).
 *
 * D2: percentual total nunca acima do teto configurado (no máximo 75%); uma regra ativa por curso/turma.
 * D3: na apuração, regra da turma > regra do curso > padrão (teto dividido igualmente).
 */
class RegraRepasseService
{
    const MODOS = array('igual' => 'Dividir igualmente entre os professores vinculados', 'por_professor' => 'Percentual por professor');

    private $model;

    public function __construct()
    {
        $this->model = new FinRegraRepasse();
    }

    public static function teto()
    {
        $teto = (float) (new ConfiguracaoGlobalService())->financeiro()['percentual_rateio_maximo'];

        return $teto > 0 ? min(75.0, $teto) : 75.0;
    }

    public function listar()
    {
        return $this->model->all();
    }

    public function buscar($id)
    {
        $regra = $this->model->findById($id);
        if ($regra) {
            $regra['participantes'] = $this->model->participantes($id);
        }

        return $regra;
    }

    public function opcoesFormulario()
    {
        $pdo = Database::connection();

        return array(
            'cursos' => $pdo->query('SELECT id, nome FROM cursos_eventos WHERE deleted_at IS NULL ORDER BY nome')->fetchAll(PDO::FETCH_ASSOC),
            'turmas' => $pdo->query('SELECT id, nome, curso_evento_id FROM turmas WHERE deleted_at IS NULL ORDER BY nome')->fetchAll(PDO::FETCH_ASSOC),
            'professores' => (new Usuario())->professores(),
            'teto' => self::teto(),
        );
    }

    public function salvar(array $data, $id = 0, $actorUserId = null, $ipAddress = null, $userAgent = null)
    {
        $id = (int) $id;
        $errors = array();
        $teto = self::teto();
        $pdo = Database::connection();

        if ($id > 0 && !$this->model->findById($id)) {
            return array('ok' => false, 'errors' => array('Regra não encontrada.'));
        }

        $cursoId = (int) (isset($data['curso_evento_id']) ? $data['curso_evento_id'] : 0);
        $turmaId = (int) (isset($data['turma_id']) ? $data['turma_id'] : 0);
        $modo = isset($data['modo']) && isset(self::MODOS[$data['modo']]) ? $data['modo'] : '';
        $ativo = !empty($data['ativo']) ? 1 : 0;
        $observacoes = trim((string) (isset($data['observacoes']) ? $data['observacoes'] : ''));

        $stmt = $pdo->prepare('SELECT id FROM cursos_eventos WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(array('id' => $cursoId));
        if ($cursoId <= 0 || !$stmt->fetchColumn()) {
            $errors['curso_evento_id'] = 'Selecione o curso ou evento.';
        }
        if ($turmaId > 0) {
            $stmt = $pdo->prepare('SELECT curso_evento_id FROM turmas WHERE id = :id AND deleted_at IS NULL');
            $stmt->execute(array('id' => $turmaId));
            if ((int) $stmt->fetchColumn() !== $cursoId) {
                $errors['turma_id'] = 'A turma escolhida não é deste curso.';
            }
        }
        if ($modo === '') {
            $errors['modo'] = 'Escolha como dividir o percentual.';
        }

        $participantes = array();
        if ($modo === 'por_professor') {
            $usuarios = isset($data['participante_usuario_id']) ? (array) $data['participante_usuario_id'] : array();
            $percentuais = isset($data['participante_percentual']) ? (array) $data['participante_percentual'] : array();
            $vistos = array();
            foreach ($usuarios as $i => $u) {
                $u = (int) $u;
                $p = isset($percentuais[$i]) ? self::numero($percentuais[$i]) : 0.0;
                if ($u <= 0 && $p <= 0) {
                    continue;
                }
                if ($u <= 0 || $p <= 0) {
                    $errors['participantes'] = 'Cada linha precisa de um professor e de um percentual maior que zero.';
                    continue;
                }
                if (isset($vistos[$u])) {
                    $errors['participantes'] = 'O mesmo professor aparece mais de uma vez.';
                    continue;
                }
                $vistos[$u] = true;
                $participantes[] = array('usuario_id' => $u, 'percentual' => round($p, 2));
            }
            if (empty($participantes) && !isset($errors['participantes'])) {
                $errors['participantes'] = 'Informe pelo menos um professor com o percentual dele.';
            }
            $percentualTotal = round(array_sum(array_column($participantes, 'percentual')), 2);
        } else {
            $percentualTotal = round(self::numero(isset($data['percentual_total']) ? $data['percentual_total'] : 0), 2);
        }

        if ($percentualTotal <= 0) {
            $errors['percentual_total'] = isset($errors['participantes']) ? $errors['participantes'] : 'Informe o percentual total do repasse.';
        } elseif ($percentualTotal > $teto) {
            $errors['percentual_total'] = 'O percentual total (' . self::pct($percentualTotal) . ') passa do teto de rateio configurado (' . self::pct($teto) . ').';
        }

        if (empty($errors) && $ativo && $this->model->ativaPara($cursoId, $turmaId ?: null, $id)) {
            $errors['curso_evento_id'] = $turmaId ? 'Já existe uma regra ativa para esta turma.' : 'Já existe uma regra ativa para este curso (sem turma).';
        }

        if (!empty($errors)) {
            return array('ok' => false, 'errors' => $errors);
        }

        $payload = array(
            'curso_evento_id' => $cursoId,
            'turma_id' => $turmaId ?: null,
            'modo' => $modo,
            'percentual_total' => $percentualTotal,
            'observacoes' => $observacoes !== '' ? $observacoes : null,
            'ativo' => $ativo,
            'criado_por_usuario_id' => $actorUserId,
        );

        $propria = !$pdo->inTransaction();
        if ($propria) {
            $pdo->beginTransaction();
        }
        try {
            if ($id > 0) {
                $this->model->update($id, $payload);
            } else {
                $id = $this->model->create($payload);
            }
            $this->model->substituirParticipantes($id, $participantes);
            if ($propria) {
                $pdo->commit();
            }
        } catch (\Throwable $e) {
            if ($propria && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        (new AuditService())->record('financeiro.regra_repasse.salva', 'fin_regra_repasse', $id, $payload + array('participantes' => $participantes), $actorUserId, $ipAddress, $userAgent);

        return array('ok' => true, 'id' => $id);
    }

    public function excluir($id, $justificativa, $actorUserId = null, $ipAddress = null, $userAgent = null)
    {
        $regra = $this->buscar($id);
        if (!$regra) {
            return array('ok' => false, 'errors' => array('Regra não encontrada.'));
        }
        if (mb_strlen(trim((string) $justificativa)) < 5) {
            return array('ok' => false, 'errors' => array('Informe a justificativa da exclusão (pelo menos 5 caracteres).'));
        }
        (new TrashService())->record('fin_regra_repasse', (int) $id, trim((string) $justificativa), $regra, $actorUserId, $ipAddress, $userAgent);
        $this->model->softDelete($id);

        return array('ok' => true);
    }

    /** Regra ativa aplicável ao grupo: a da turma, senão a do curso (sem turma). Com participantes. */
    public function regraDoGrupo($cursoId, $turmaId)
    {
        $regra = $turmaId ? $this->model->ativaPara($cursoId, $turmaId) : null;
        if (!$regra) {
            $regra = $this->model->ativaPara($cursoId, null);
        }
        if ($regra) {
            $regra['participantes'] = $this->model->participantes((int) $regra['id']);
        }

        return $regra;
    }

    /**
     * Percentuais de cada professor no grupo (D3). Puro: não acessa o banco.
     *
     * @param array|null $regra  com 'modo', 'percentual_total' e 'participantes' (usuario_id, percentual)
     * @param array $vinculados  lista de ['usuario_id' => ...] (professores vinculados ao curso/turma)
     * @return array{origem: string, percentual_total: float, linhas: array<int, array{usuario_id:int, percentual:float}>}
     */
    public static function percentuaisDoGrupo($regra, array $vinculados, $teto)
    {
        $teto = (float) $teto;
        if ($regra && $regra['modo'] === 'por_professor' && !empty($regra['participantes'])) {
            $soma = array_sum(array_map(function ($p) { return (float) $p['percentual']; }, $regra['participantes']));
            $fator = $soma > $teto && $soma > 0 ? $teto / $soma : 1;
            $linhas = array();
            $acumulado = 0.0;
            $n = count($regra['participantes']);
            foreach (array_values($regra['participantes']) as $i => $p) {
                $pct = round((float) $p['percentual'] * $fator, 2);
                if ($fator < 1 && $i === $n - 1) {
                    $pct = round(min($soma, $teto) - $acumulado, 2);
                }
                $acumulado += $pct;
                $linhas[] = array('usuario_id' => (int) $p['usuario_id'], 'percentual' => $pct);
            }

            return array('origem' => 'regra', 'percentual_total' => round($acumulado, 2), 'linhas' => $linhas);
        }

        $total = $regra ? min((float) $regra['percentual_total'], $teto) : $teto;
        $linhas = array();
        $n = count($vinculados);
        if ($n > 0) {
            $base = round($total / $n, 2);
            $soma = 0.0;
            foreach (array_values($vinculados) as $i => $v) {
                $pct = $i === $n - 1 ? round($total - $soma, 2) : $base;
                $soma += $pct;
                $linhas[] = array('usuario_id' => (int) $v['usuario_id'], 'percentual' => $pct);
            }
        }

        return array('origem' => $regra ? 'regra' : 'padrao', 'percentual_total' => round($total, 2), 'linhas' => $linhas);
    }

    private static function numero($v)
    {
        $v = trim((string) $v);
        if (strpos($v, ',') !== false) {
            $v = str_replace(array('.', ','), array('', '.'), $v);
        }

        return is_numeric($v) ? (float) $v : 0.0;
    }

    public static function pct($v)
    {
        return rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',') . '%';
    }
}
