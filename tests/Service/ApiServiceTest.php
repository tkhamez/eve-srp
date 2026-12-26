<?php

namespace Test\Service;

use EveSrp\Service\ApiService;
use EveSrp\Settings;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Slim\Psr7\Factory\RequestFactory;

class ApiServiceTest extends TestCase
{
    public function testGetEveSdkDataFollowsRedirect(): void
    {
        $requests = [];
        $service = $this->createService([
            new Response(
                302,
                ['Location' => '/tranquility/20261217T111834Z/types/52694.json'],
                '<a href="/next">Found</a>',
            ),
            new Response(200, [], '{"name":"Test type"}'),
        ], $requests);

        $result = $service->getEveSdkData('/types/52694.json');

        self::assertIsObject($result);
        self::assertSame('Test type', $result->name);
        self::assertCount(2, $requests);
        self::assertSame(
            'https://sde.evetech.net/tranquility/latest/types/52694.json',
            (string) $requests[0]->getUri(),
        );
        self::assertSame(
            'https://sde.evetech.net/tranquility/20261217T111834Z/types/52694.json',
            (string) $requests[1]->getUri(),
        );
    }

    public function testGetJsonDataDoesNotFollowRedirectByDefault(): void
    {
        $requests = [];
        $service = $this->createService([
            new Response(302, ['Location' => '/next']),
        ], $requests);

        $service->getJsonData('https://example.test/start');

        self::assertCount(1, $requests);
        self::assertSame('https://example.test/start', (string) $requests[0]->getUri());
    }

    private function createService(array $responses, array &$requests): ApiService
    {
        $httpClient = $this->createMock(ClientInterface::class);
        $httpClient->expects(self::exactly(count($responses)))
            ->method('sendRequest')
            ->willReturnCallback(static function (RequestInterface $request) use (&$requests, &$responses) {
                $requests[] = $request;

                return array_shift($responses);
            });

        return new ApiService($httpClient, new RequestFactory(), new Settings([
            'URLs' => [
                'esi' => 'https://esi.evetech.net',
                'eveSdk' => 'https://sde.evetech.net/tranquility/latest',
                'zkillboard' => '',
            ],
            'HTTP_USER_AGENT' => 'phpunit',
            'ESI' => ['compatibility_date' => '2026-11-19'],
        ]));
    }
}
