<?php
/*
* File: ImapProtocolTest.php
* Category: -
* Author: M.Goldenbaum
* Created: 28.12.22 18:11
* Updated: -
*
* Description:
*  -
*/

namespace Tests;

use PHPUnit\Framework\TestCase;
use Webklex\PHPIMAP\Config;
use Webklex\PHPIMAP\Connection\Protocols\Response;
use Webklex\PHPIMAP\Connection\Protocols\ImapProtocol;
use Webklex\PHPIMAP\Exceptions\ConnectionFailedException;
use Webklex\PHPIMAP\Exceptions\ImapServerErrorException;

class ImapProtocolTest extends TestCase {

    /** @var Config $config */
    protected Config $config;

    /**
     * Setup the test environment.
     *
     * @return void
     */
    public function setUp(): void {
        $this->config = Config::make();
    }


    public function testSearchWithoutUntaggedResults(): void {
        $protocol = new class($this->config, false) extends ImapProtocol {
            public array $lines = [];

            public function sendRequest(string $command, array $tokens = [], ?string &$tag = null): Response {
                $tag = 'TAG1';
                return Response::make(1);
            }

            public function nextLine(Response $response): string {
                $line = array_shift($this->lines);
                $response->addResponse($line);
                return $line;
            }
        };

        $ok = "TAG1 OK SEARCH completed\r\n";
        $protocol->lines = [$ok];
        self::assertSame([], $protocol->search(['ALL'])->validatedData());

        $protocol->lines = ["* SEARCH\r\n", $ok];
        self::assertSame([], $protocol->search(['ALL'])->validatedData());

        $protocol->lines = ["* SEARCH 12 34\r\n", $ok];
        self::assertSame(['12', '34'], $protocol->search(['ALL'])->validatedData());

        $protocol->lines = ["TAG1 NO SEARCH rejected\r\n"];
        $this->expectException(ImapServerErrorException::class);
        $protocol->search(['ALL']);
    }

    /**
     * ImapProtocol test
     *
     * @return void
     */
    public function testImapProtocol(): void {

        $protocol = new ImapProtocol($this->config, false);
        self::assertSame(false, $protocol->getCertValidation());
        self::assertSame("", $protocol->getEncryption());

        $protocol->setCertValidation(true);
        $protocol->setEncryption("ssl");

        self::assertSame(true, $protocol->getCertValidation());
        self::assertSame("ssl", $protocol->getEncryption());

        $protocol->setSslOptions([
            'verify_peer' => true,
            'cafile' => '/dummy/path/for/testing',
            'peer_fingerprint' => ['md5' => 40],
        ]);

        self::assertSame([
            'verify_peer' => true,
            'cafile' => '/dummy/path/for/testing',
            'peer_fingerprint' => ['md5' => 40],
        ], $protocol->getSslOptions());
    }
}