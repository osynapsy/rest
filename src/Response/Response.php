<?php
namespace Osynapsy\Rest\Response;

/**
 * Description of Response
 *
 * @author Pietro Celeste <p.celeste@oynapsy.net>
 */
class Response
{
    private $code;
    private $body;
    private $headers;
    private $type;
    private $error;
    private string $streamBuffer = '';
    private string $pending = '';

    public function __construct($channel, ?callable $lineHandler = null)
    {
        $this->lineHandler = $lineHandler;
        if ($lineHandler !== null) {
            curl_setopt($channel, \CURLOPT_WRITEFUNCTION, [$this, 'writeStream']);
            curl_setopt($channel, \CURLOPT_TIMEOUT, 0);
        }

        $raw = curl_exec($channel);                 // UNA sola esecuzione, dopo le opzioni

        if ($lineHandler !== null) {
            $this->flushStream();                   // ultima riga senza "\n", se c'è
        }
        $this->body = ($raw === true) ? $this->streamBuffer : $raw;
        $this->code = curl_getinfo($channel, \CURLINFO_HTTP_CODE);
        $this->type = curl_getinfo($channel, \CURLINFO_CONTENT_TYPE);
        $this->headers = explode("\r\n", curl_getinfo($channel, \CURLINFO_HEADER_OUT));
        $this->error = curl_error($channel);
        $this->validate();
        curl_close($channel);
    }

    public function writeStream($ch, string $chunk): int
    {
        if (connection_aborted()) {
            return 0; // il browser ha chiuso: curl interrompe la richiesta
        }

        $this->streamBuffer .= $chunk;     // copia fedele, prima di qualsiasi elaborazione
        $this->pending .= $chunk;

        $offset = 0;
        while (($pos = strpos($this->pending, "\n", $offset)) !== false) {
            $line = trim(substr($this->pending, $offset, $pos - $offset));
            $offset = $pos + 1;
            if ($line !== '' && $this->lineHandler) {
                ($this->lineHandler)($line);
            }
        }
        // tiene solo la parte non ancora terminata da "\n"
        $this->pending = $offset > 0 ? substr($this->pending, $offset) : $this->pending;

        return strlen($chunk);
    }

    public function flushStream(): void
    {
        $rest = trim($this->pending);
        $this->pending = '';
        if ($rest !== '' && $this->lineHandler) {
            ($this->lineHandler)($rest);   // ultima riga senza "\n"
        }
    }

    private function validate()
    {
        if ($this->body === false) {
            throw new \Exception(sprintf('Error false %s - %s', $this->code, $this->error), $this->code);
        }
        if ($this->code !== 200) {
            throw new \Exception(sprintf('Error !200 %s - %s', $this->code, $this->body), $this->code);
        }
    }

    public function getCode()
    {
        return $this->code;
    }

    public function getCookies()
    {
        $cookies = [];
        foreach($this->headers as $header) {
            if (str_contains($header, 'cookie:')) {
                $cookies[] = str_replace('cookie: ', '', $header);
            } elseif (str_contains($header, 'Set-Cookie:')) {
                $cookies[] = str_replace('Set-Cookie: ', '', $header);
            }
        }
        return $cookies;
    }

    public function getBody()
    {
        return $this->getRawBody();
    }

    final public function getRawBody()
    {
        return $this->body;
    }

    public function getError()
    {
        return $this->error;
    }

    public function getType()
    {
        return $this->type;
    }

    public function getHeaders()
    {
        return $this->headers;
    }
}
