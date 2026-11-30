<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Exceção de regra de negócio segura para exibir ao usuário.
 * Mensagens devem ser amigáveis (sem detalhes internos/SQL).
 */
class DomainException extends RuntimeException
{
}
