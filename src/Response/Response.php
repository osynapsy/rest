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

    public function __construct($channel)
    {
        $this->body = curl_exec($channel);
        $this->code = curl_getinfo($channel, CURLINFO_HTTP_CODE);
        $this->type = curl_getinfo($channel, CURLINFO_CONTENT_TYPE);
        $this->headers = explode("\r\n", curl_getinfo($channel, CURLINFO_HEADER_OUT));
        $this->error = curl_error($channel);  
        $this->validate();
        curl_close($channel);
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
