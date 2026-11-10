<?php

/*
 * This file is part of the Osynapsy package.
 *
 * (c) Pietro Celeste <p.celeste@osynapsy.net>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Osynapsy\Rest\Client;

use Osynapsy\Rest\Request\Request;

abstract class AbstractClient
{
    private $options = [];
    private $lineHandler;

    public function __construct(bool $sslVerify = true)
    {
        $this->addOption(\CURLOPT_COOKIEFILE, '');
        //$this->addOption(\CURLOPT_COOKIEJAR, true);
        $this->addOption(\CURLINFO_HEADER_OUT, true);
        $this->addOption(\CURLOPT_RETURNTRANSFER, true);
        $this->setSslVerify($sslVerify);
        $this->setUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/74.0.3729.131 Safari/537.36');
    }

    public function addOption($id, $value)
    {
        $this->options[$id] = $value;
    }

    public function getOption($id)
    {
        return $this->options[$id] ?? null;
    }

    public function setProxy($proxy)
    {
        if (!empty($proxy)) {
            $proxyPart = explode(':', $proxy);
            $this->addOption(\CURLOPT_PROXY, $proxyPart[0]);
            $this->addOption(\CURLOPT_PROXYPORT, $proxyPart[1]);
        }
        return $this;
    }

    public function getUserAgent()
    {
        return $this->getOption(\CURLOPT_USERAGENT);
    }

    public function setUserAgent($userAgent)
    {
        $this->addOption(\CURLOPT_USERAGENT, $userAgent);
        return $this;
    }

    public function setSslVerify(bool $value)
    {
        $this->addOption(\CURLOPT_SSL_VERIFYHOST, $value ? 2 : 0);
        $this->addOption(\CURLOPT_SSL_VERIFYPEER, $value);
    }

    public function execute(Request $request)
    {
        $channel = curl_init($request->getUrl());
        $this->addOption(\CURLOPT_CUSTOMREQUEST, $request->getMethod());
        if ($request->hasHeaders()) {
            $this->setHeaders($channel, $request->getHeaders());
        }
        if ($request->getMethod() !== Request::GET) {
            $this->addOption(\CURLOPT_POSTFIELDS, $this->formatData($request->getData()));
        }
        $this->setOptions($channel, $this->options);
        return $this->responseFactory($channel, $this->lineHandler);
    }

    private static function setHeaders($channel, array $rawheaders = [])
    {
        $headers = [];
        foreach($rawheaders as $key => $value) {
            $headers[] = strtolower($key) . ': ' . $value;
        }
        if (!empty($headers)) {
            curl_setopt($channel, \CURLOPT_HTTPHEADER, $headers);
        }
    }

    private function setOptions($channel)
    {
        foreach ($this->options as $option => $value) {
            curl_setopt($channel, $option, $value);
        }
    }

    public function enableStreaming(callable $lineHadler)
    {
        $this->lineHandler = $lineHadler;
        return $this;
    }

    public function disableStreaming(): self
    {
        $this->lineHandler = null;
        return $this;
    }

    abstract public function formatData($data);

    abstract public function responseFactory($channel);
}
