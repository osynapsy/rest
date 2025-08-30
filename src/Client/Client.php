<?php
namespace Osynapsy\Rest\Client;

use Osynapsy\Rest\Response\Response;

/**
 * Description of Client
 *
 * @author Pietro Celeste <p.celeste@osynapsy.net>
 */
class Client extends AbstractClient
{
    public function formatData($data)
    {
        return $data;
    }

    public function responseFactory($channel)
    {
        return new Response($channel);
    }
}
