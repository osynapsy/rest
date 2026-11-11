<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Osynapsy\Rest\Client\AbstractClient;
use Osynapsy\Rest\Request\Request;
use Osynapsy\Rest\Response\Response;
use Osynapsy\Rest\Response\JsonNdResponse;

/**
 * Test di integrazione del client REST contro un server PHP locale (php -S).
 *
 * Verifica: risposta normale, streaming progressivo NDJSON, riga finale senza "\n",
 * riga spezzata su due chunk di rete, errori HTTP.
 */
class RestClientTest extends TestCase
{
    private const HOST = '127.0.0.1';
    private const PORT = 8765;

    private static $server;
    private static string $dir;

    public static function setUpBeforeClass(): void
    {
        self::$dir = sys_get_temp_dir() . '/rest_client_test_' . getmypid();
        mkdir(self::$dir);
        file_put_contents(self::$dir . '/router.php', self::routerSource());
        
        $cmd = sprintf('exec php -S %s:%d %s', self::HOST, self::PORT, escapeshellarg(self::$dir . '/router.php'));
        self::$server = proc_open(
            $cmd,
            [1 => ['file', self::$dir . '/server.log', 'w'], 2 => ['file', self::$dir . '/server.log', 'w']],
            $pipes
        );

        // attende che il server sia raggiungibile (max 3 secondi)
        for ($i = 0; $i < 30; $i++) {
            $fp = @fsockopen(self::HOST, self::PORT, $errno, $errstr, 0.1);
            if ($fp) {
                fclose($fp);
                return;
            }
            usleep(100000);
        }
        self::fail('Server di test non avviato');
    }

    public static function tearDownAfterClass(): void
    {
        if (is_resource(self::$server)) {
            proc_terminate(self::$server);
            proc_close(self::$server);
        }
        @unlink(self::$dir . '/router.php');
        @rmdir(self::$dir);
    }

    private static function routerSource(): string
    {
        return <<<'PHP'
<?php
while (ob_get_level() > 0) { ob_end_flush(); }
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
switch ($path) {
    case '/json':
        header('Content-Type: application/json');
        echo json_encode(['ok' => true]);
        break;
    case '/stream':
        header('Content-Type: application/x-ndjson');
        for ($i = 1; $i <= 3; $i++) {
            echo json_encode(['n' => $i]) . "\n";
            flush();
            usleep(200000);
        }
        break;
    case '/stream-no-final-newline':
        header('Content-Type: application/x-ndjson');
        echo json_encode(['n' => 1]) . "\n";
        flush();
        usleep(100000);
        echo json_encode(['n' => 2]);   // niente "\n" finale
        break;
    case '/stream-split':
        header('Content-Type: application/x-ndjson');
        $line = json_encode(['text' => 'hello world']);
        echo substr($line, 0, 7);        // riga spezzata su due chunk
        flush();
        usleep(150000);
        echo substr($line, 7) . "\n";
        break;
    case '/stream-invalid-line':
        header('Content-Type: application/x-ndjson');
        echo json_encode(['n' => 1]) . "\n" . "non json\n" . json_encode(['n' => 2]) . "\n";
        break;
    case '/error':
        http_response_code(404);
        echo json_encode(['error' => 'model not found']);
        break;
}
PHP;
    }

    // ---------------------------------------------------------------- helpers

    private function url(string $path): string
    {
        return sprintf('http://%s:%d%s', self::HOST, self::PORT, $path);
    }

    /** Client concreto minimale: usa Response o NdjsonResponse a seconda dello streaming. */
    private function makeClient(): AbstractClient
    {
        return new class extends AbstractClient {
            public function formatData($data)
            {
                return json_encode($data);
            }

            public function responseFactory($channel, ?callable $lineHandler = null)
            {
                return $lineHandler ? new JsonNdResponse($channel, $lineHandler) : new Response($channel);
            }
        };
    }

    /** Request di test: non chiama il costruttore reale, così non dipende dalla sua firma. */
    private function makeRequest(string $url, string $method = 'POST', array $data = [])
    {
        return new class($url, $method, $data) extends Request {
            private $u; private $m; private $d;
            public function __construct($u, $m, $d) { $this->u = $u; $this->m = $m; $this->d = $d; }
            public function getUrl() { return $this->u; }
            public function getMethod() { return $this->m; }
            public function hasHeaders() { return false; }
            public function getHeaders() { return []; }
            public function getData() { return $this->d; }
        };
    }

    // ------------------------------------------------------------------ test

    public function testNormalResponseReturnsBody(): void
    {
        $response = $this->makeClient()->execute($this->makeRequest($this->url('/json')));        
        $this->assertSame(200, $response->getCode());
        $this->assertSame(['ok' => true], json_decode($response->getBody(), true));
    }

    public function testStreamingDeliversRowsProgressively(): void
    {
        $arrivals = [];
        $client = $this->makeClient()->enableStreaming(function ($raw) use (&$arrivals) {                       
            $row = json_decode($raw, true);            
            $arrivals[] = ['n' => $row['n'], 't' => microtime(true)];
        });

        $response = $client->execute($this->makeRequest($this->url('/stream')));
        $end = microtime(true);
        $this->assertSame([1, 2, 3], array_column($response->getArray(), 'n'), print_r(str_replace("\n", ',', $response->getBody()), true));
        // le righe sono arrivate a intervalli (~200 ms), non tutte insieme alla fine
        $this->assertGreaterThan(0.3, $arrivals[2]['t'] - $arrivals[0]['t'], 'Le righe sono arrivate tutte insieme');
        $this->assertLessThan($end - 0.2, $arrivals[0]['t'], 'La prima riga è arrivata solo a richiesta conclusa');
        $this->assertCount(3, $response->getArray(), print_R($response->getBody(), true));
    }

    public function testLastLineWithoutTrailingNewlineIsNotLost(): void
    {
        $client = $this->makeClient()->enableStreaming(function ($row) {});
        $response = $client->execute($this->makeRequest($this->url('/stream-no-final-newline')));

        $this->assertSame([['n' => 1], ['n' => 2]], $response->getArray());
    }

    public function testLineSplitAcrossNetworkChunksIsReassembled(): void
    {
        $client = $this->makeClient()->enableStreaming(function ($row) {});
        $response = $client->execute($this->makeRequest($this->url('/stream-split')));

        $this->assertSame([['text' => 'hello world']], $response->getArray());
    }

    public function testInvalidJsonLineIsIgnored(): void
    {
        $client = $this->makeClient()->enableStreaming(function ($row) {});
        $response = $client->execute($this->makeRequest($this->url('/stream-invalid-line')));

        $this->assertSame([['n' => 1], ['n' => 2]], $response->getArray(), print_r($response->getArray(), true));
    }

    public function testHttpErrorThrowsWithServerMessage(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionCode(404);
        $this->expectExceptionMessage('model not found');

        $this->makeClient()->execute($this->makeRequest($this->url('/error')));
    }

    public function testHttpErrorInStreamingModeKeepsServerMessage(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('model not found');

        $client = $this->makeClient()->enableStreaming(function ($row) {});
        $client->execute($this->makeRequest($this->url('/error')));
    }

    public function testDisableStreamingRestoresNormalBehaviour(): void
    {
        $client = $this->makeClient();
        $client->enableStreaming(function ($row) {});
        $client->execute($this->makeRequest($this->url('/stream-split')));

        $client->disableStreaming();
        $response = $client->execute($this->makeRequest($this->url('/json')));

        $this->assertSame(['ok' => true], json_decode($response->getBody(), true));
    }

    public function testStreamingStateDoesNotLeakBetweenRequests(): void
    {
        $client = $this->makeClient()->enableStreaming(function ($row) {});

        $first = $client->execute($this->makeRequest($this->url('/stream-split')));
        $second = $client->execute($this->makeRequest($this->url('/stream-no-final-newline')));

        $this->assertCount(1, $first->getArray());
        $this->assertCount(2, $second->getArray());   // nessuna riga residua della prima richiesta
    }
}
