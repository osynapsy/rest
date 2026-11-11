<?php
namespace Osynapsy\Rest\Client;

use Osynapsy\Rest\Response\JsonResponse;
use Osynapsy\Rest\Response\JsonNdResponse;
use Osynapsy\Rest\Request\Request;

/**
 * Description of JsonClient
 *
 * @author Pietro Celeste <p.celeste@osynapsy.net>
 */
class JsonClient extends AbstractClient
{
    public function execute(Request $request)
    {
        $request->addHeader('Content-Type', 'application/json');
        return parent::execute($request);
    }

    public function formatData($data)
    {
        return json_encode($data);
    }

    public function responseFactory($channel, ?callable $lineHandler = null)
    {
        $class = $lineHandler ? JsonNdResponse::class : JsonResponse::class;
        return new $class($channel, $lineHandler);
    }
}
