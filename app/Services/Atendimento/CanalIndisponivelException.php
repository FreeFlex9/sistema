<?php

namespace App\Services\Atendimento;

use RuntimeException;

/** O canal não está configurado ou recusou o envio; a mensagem diz o motivo em português. */
class CanalIndisponivelException extends RuntimeException {}
