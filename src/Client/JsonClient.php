<?php
namespace Osynapsy\Rest\Client;

use Osynapsy\Rest\Response\JsonResponse;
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

    public function responseFactory($channel)
    {
        return new JsonResponse($channel);
    }
}
