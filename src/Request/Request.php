<?php
namespace Osynapsy\Rest\Request;

/**
 * Description of Response
 *
 * @author Pietro Celeste <p.celeste@qanda.cc>
 */
class Request
{
    public const GET    = 'GET';
    public const POST   = 'POST';
    public const PUT    = 'PUT';
    public const DELETE = 'DELETE';
    public const PATCH  = 'PATCH';

    // Lista dei metodi validi
    private const VALID_METHODS = [
        self::GET,
        self::POST,
        self::PUT,
        self::DELETE,
        self::PATCH,
    ];

    private $url;
    private $authorizationToken;
    private $headers = [];
    private $method;
    private array|string|null $data = null;

    public function __construct($method, $url)
    {
        $this->setMethod($method);
        $this->setUrl($url);
    }

    public function setMethod($rawmethod)
    {
        $method = strtoupper($rawmethod);
        if (!in_array($method, self::VALID_METHODS, true)) {
            throw new InvalidArgumentException("Metodo HTTP non valido: $method");
        }
        $this->method = $method;
    }

    public function getMethod()
    {
        return $this->method;
    }

    public function getData()
    {
        return $this->data;
    }

    public function hasData()
    {
        return !empty($this->data);
    }

    public function setData(array|string $data)
    {
        $this->data = $data;
        return $this;
    }

    public function getHeaders()
    {
        return $this->headers;
    }

    public function hasHeaders()
    {
        return !empty($this->headers);
    }

    public function addHeader($header, $value)
    {
        $this->headers[$header] = $value;
        return $this;
    }

    public function setHeaders(array $headers)
    {
        $this->headers = $headers;
        return $this;
    }

    public function getEndpoint()
    {
        return $this->getUrl();
    }
    
    public function getUrl()
    {
        $data = '';
        if ($this->getMethod() === self::GET && $this->hasData()) {
            $data .= '?' . http_build_query($this->getData());
        }
        return $this->url . $data;
    }

    public function setEndpoint($endpoint)
    {
        $this->url = $endpoint;
    }
    
    public function setUrl($url)
    {
        $this->url = $url;
    }

    public function setAuthorizationToken($token)
    {
        $this->authorizationToken = $token;
        $this->addHeader('Authorization', sprintf('Bearer %s', $token));
        return $this;
    }
    
    public function getAuthorizationToken()
    {
        return $this->authorizationToken;
    }
}
