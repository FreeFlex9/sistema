<?php

namespace App\Services\Site;

use RuntimeException;

/** A API de gestão do site não respondeu como esperado (sem configuração, chave errada, fora do ar). */
class SiteIndisponivelException extends RuntimeException {}
