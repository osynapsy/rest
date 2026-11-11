<?php
namespace Osynapsy\Rest\Response;

/**
 * Description of ResponseJson
 *
 * @author Pietro Celeste <p.celeste@osynapsy.net>
 */
class JsonResponse extends Response
{
    public function getArray()
    {
        $content = parent::getBody();
        return json_decode($content, true) ?? $content;
    }
}
