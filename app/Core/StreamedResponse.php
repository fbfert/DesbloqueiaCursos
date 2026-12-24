<?php

namespace App\Core;

/**
 * Resposta enviada aos poucos a partir de um iterável de pedaços de texto (ex.: CSV grande),
 * sem montar o corpo inteiro na memória.
 */
class StreamedResponse extends Response
{
    private $partes;
    private $statusStream;
    private $headersStream;

    public function __construct($partes, $status = 200, array $headers = array())
    {
        parent::__construct('', $status, $headers);
        $this->partes = $partes;
        $this->statusStream = $status;
        $this->headersStream = $headers;
    }

    public function send()
    {
        http_response_code($this->statusStream);
        foreach ($this->headersStream as $name => $value) {
            header($name . ': ' . $value);
        }

        $n = 0;
        foreach ($this->partes as $parte) {
            echo $parte;
            if (++$n % 200 === 0) {
                flush();
            }
        }
    }
}
