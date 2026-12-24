<?php

namespace App\Services;

/** Escrita em lançamento realizado de mês fechado (openspec/changes/financeiro-fechamento). */
class PeriodoFechadoException extends \DomainException
{
    public static function para($competencia)
    {
        return new self('A competência ' . substr($competencia, 5, 2) . '/' . substr($competencia, 0, 4)
            . ' está fechada. Para corrigir, faça um lançamento de ajuste num mês aberto ou reabra o mês em Financeiro > Fechamento.');
    }
}
