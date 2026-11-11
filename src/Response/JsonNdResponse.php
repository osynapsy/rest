<?php
namespace Osynapsy\Rest\Response;

/**
 * Description of JsonNdResponse
 *
 * @author Pietro Celeste <p.celeste@osynapsy.net>
 */
class JsonNdResponse extends Response
{
    private ?array $rows = null;
    private array $invalidLines = [];

    public function getArray(): array
    {
        if ($this->rows !== null) {
            return $this->rows;
        }
        $this->rows = [];
        $body = $this->getBody();
        foreach (preg_split('/\R/', (string) $body) as $raw) {
            $raw = trim($raw);
            if ($raw === '') {
                continue;
            }
            $row = json_decode($raw, true);
            if (is_array($row)) {
                $this->rows[] = $row;
            } else {
                $this->invalidLines[] = $raw;
            }
        }
        return $this->rows;
    }

    public function getInvalidLines(): array
    {
        $this->getArray(); // assicura che il parsing sia avvenuto
        return $this->invalidLines;
    }
}
