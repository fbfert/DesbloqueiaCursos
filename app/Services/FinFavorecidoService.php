<?php

namespace App\Services;

use App\Core\Validator;
use App\Models\FinCategoria;
use App\Models\FinFavorecido;

/**
 * Fornecedores e favorecidos do financeiro gerencial (openspec/changes/financeiro-favorecidos).
 */
class FinFavorecidoService
{
    const TIPOS_PESSOA = array('pj' => 'Pessoa jurídica', 'pf' => 'Pessoa física');

    const TIPOS_CHAVE_PIX = array(
        'cnpj' => 'CNPJ',
        'cpf' => 'CPF',
        'email' => 'E-mail',
        'telefone' => 'Telefone',
        'aleatoria' => 'Chave aleatória',
    );

    private $model;
    private $categoriaModel;
    private $auditService;
    private $trashService;

    public function __construct()
    {
        $this->model = new FinFavorecido();
        $this->categoriaModel = new FinCategoria();
        $this->auditService = new AuditService();
        $this->trashService = new TrashService();
    }

    /** Favorecidos com o total pago/recebido nos últimos 12 meses. */
    public function listar($busca = '', $somenteAtivos = false)
    {
        $totais = $this->model->totaisUltimos12Meses();
        $lista = $this->model->all($somenteAtivos, $busca);
        foreach ($lista as &$f) {
            $t = isset($totais[(int) $f['id']]) ? $totais[(int) $f['id']] : array('pago' => 0.0, 'recebido' => 0.0);
            $f['total_pago_12m'] = $t['pago'];
            $f['total_recebido_12m'] = $t['recebido'];
        }
        unset($f);

        return $lista;
    }

    public function buscar($id)
    {
        return $this->model->findById($id);
    }

    public function salvar(array $data, $actorUserId = null, $ip = null, $ua = null)
    {
        $id = isset($data['id']) ? (int) $data['id'] : 0;
        $atual = $id > 0 ? $this->model->findById($id) : null;
        if ($id > 0 && !$atual) {
            return array('ok' => false, 'message' => 'Favorecido não encontrado.');
        }

        $texto = function ($campo, $max) use ($data) {
            $v = trim((string) (isset($data[$campo]) ? $data[$campo] : ''));
            if ($v === '') {
                return null;
            }

            return function_exists('mb_substr') ? mb_substr($v, 0, $max) : substr($v, 0, $max);
        };

        $payload = array(
            'tipo_pessoa' => isset($data['tipo_pessoa']) ? (string) $data['tipo_pessoa'] : '',
            'nome' => (string) $texto('nome', 160),
            'nome_fantasia' => $texto('nome_fantasia', 160),
            'documento' => preg_replace('/\D+/', '', (string) (isset($data['documento']) ? $data['documento'] : '')),
            'email' => $texto('email', 160),
            'telefone' => $texto('telefone', 30),
            'chave_pix_tipo' => !empty($data['chave_pix_tipo']) ? (string) $data['chave_pix_tipo'] : null,
            'chave_pix' => $texto('chave_pix', 120),
            'banco' => $texto('banco', 120),
            'agencia' => $texto('agencia', 30),
            'conta' => $texto('conta', 40),
            'categoria_padrao_id' => !empty($data['categoria_padrao_id']) ? (int) $data['categoria_padrao_id'] : null,
            'observacoes' => $texto('observacoes', 2000),
            'ativo' => !empty($data['ativo']) ? 1 : 0,
        );
        if ($payload['documento'] === '') {
            $payload['documento'] = null;
        }

        $erros = array();
        if ($payload['nome'] === '') {
            $erros[] = 'Informe o nome (razão social ou nome completo).';
        }
        if (!isset(self::TIPOS_PESSOA[$payload['tipo_pessoa']])) {
            $erros[] = 'Escolha se é pessoa física ou jurídica.';
        }
        if ($payload['documento'] !== null) {
            if ($payload['tipo_pessoa'] === 'pj' && !Validator::cnpj($payload['documento'])) {
                $erros[] = 'O CNPJ informado não é válido.';
            } elseif ($payload['tipo_pessoa'] === 'pf' && !Validator::cpf($payload['documento'])) {
                $erros[] = 'O CPF informado não é válido.';
            } else {
                $outro = $this->model->findByDocumento($payload['documento']);
                if ($outro && (int) $outro['id'] !== $id) {
                    $erros[] = 'Este ' . ($payload['tipo_pessoa'] === 'pj' ? 'CNPJ' : 'CPF') . ' já está cadastrado para "' . $outro['nome'] . '".';
                }
            }
        }
        if ($payload['email'] !== null && !Validator::email($payload['email'])) {
            $erros[] = 'Informe um e-mail válido.';
        }
        if ($payload['chave_pix_tipo'] !== null && !isset(self::TIPOS_CHAVE_PIX[$payload['chave_pix_tipo']])) {
            $erros[] = 'Escolha o tipo da chave PIX.';
        }
        if ($payload['chave_pix'] !== null && $payload['chave_pix_tipo'] === null) {
            $erros[] = 'Informe o tipo da chave PIX.';
        }
        if ($payload['chave_pix'] === null) {
            $payload['chave_pix_tipo'] = null;
        }
        if ($payload['categoria_padrao_id'] !== null && !$this->categoriaModel->findById($payload['categoria_padrao_id'])) {
            $erros[] = 'Categoria padrão não encontrada.';
        }
        if ($erros) {
            return array('ok' => false, 'errors' => $erros, 'id' => $id);
        }

        if ($atual) {
            $this->model->update($id, $payload);
            $this->auditService->record('financeiro.favorecido.atualizado', 'fin_favorecido', $id, array('antes' => $atual, 'depois' => $payload), $actorUserId, $ip, $ua);
        } else {
            $id = $this->model->create($payload);
            $this->auditService->record('financeiro.favorecido.criado', 'fin_favorecido', $id, $payload, $actorUserId, $ip, $ua);
        }

        return array('ok' => true, 'id' => $id);
    }

    public function excluir($id, $justificativa, $actorUserId = null, $ip = null, $ua = null)
    {
        $favorecido = $this->model->findById($id);
        if (!$favorecido) {
            return array('ok' => false, 'message' => 'Favorecido não encontrado.');
        }
        if ($this->model->contarLancamentos($id) > 0) {
            return array('ok' => false, 'message' => 'Este favorecido tem lançamentos e não pode ser excluído. Desative-o para que não apareça em novos lançamentos.');
        }
        if (trim((string) $justificativa) === '') {
            return array('ok' => false, 'message' => 'Informe a justificativa da exclusão.');
        }

        $this->trashService->record('fin_favorecido', $id, $justificativa, $favorecido, $actorUserId, $ip, $ua);
        $this->model->softDelete($id);
        $this->auditService->record('financeiro.favorecido.excluido', 'fin_favorecido', $id, array('justificativa' => $justificativa), $actorUserId, $ip, $ua);

        return array('ok' => true);
    }

    /** "11.222.333/0001-81" ou "123.456.789-09"; outro tamanho volta como veio. */
    public static function formatarDocumento($documento)
    {
        $d = preg_replace('/\D+/', '', (string) $documento);
        if (strlen($d) === 14) {
            return substr($d, 0, 2) . '.' . substr($d, 2, 3) . '.' . substr($d, 5, 3) . '/' . substr($d, 8, 4) . '-' . substr($d, 12, 2);
        }
        if (strlen($d) === 11) {
            return substr($d, 0, 3) . '.' . substr($d, 3, 3) . '.' . substr($d, 6, 3) . '-' . substr($d, 9, 2);
        }

        return (string) $documento;
    }
}
