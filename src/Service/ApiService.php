<?php

declare(strict_types=1);

namespace EveSrp\Service;

use EveSrp\Settings;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;

class ApiService
{
    private const URL_PART_KILL_MAILS = 'killmails';

    private const REDIRECT_STATUS_CODES = [301, 302, 303, 307, 308];

    private string $esiBaseUrl;

    private string $eveSdeBaseUrl;

    private string $killboardBaseUrl;

    private mixed $esiUserAgent;

    private $esiCompatibilityDate;

    public function __construct(
        private readonly ClientInterface $httpClient,
        private readonly RequestFactoryInterface $requestFactory,
        Settings $settings,
    ) {
        $this->esiBaseUrl = $settings['URLs']['esi'];
        $this->eveSdeBaseUrl = $settings['URLs']['eveSde'];
        $this->killboardBaseUrl = $settings['URLs']['zkillboard'];
        $this->esiUserAgent = $settings['HTTP_USER_AGENT'];
        $this->esiCompatibilityDate = $settings['ESI']['compatibility_date'];
    }

    /**
     * All requests to the SDE are made with this method.
     */
    public function getEveSdeData(string $path): array|\stdClass|null
    {
        $path = ltrim($path, '/');
        $request = $this->requestFactory->createRequest('GET', "$this->eveSdeBaseUrl/$path");
        return $this->sendRequest($request, 1);
    }

    /**
     * All ESI requests are made with this method.
     */
    public function getEsiData(string $path): array|\stdClass|null
    {
        $path = ltrim($path, '/');
        $request = $this->requestFactory->createRequest('GET', "$this->esiBaseUrl/$path");
        $request = $request->withHeader('X-Compatibility-Date', $this->esiCompatibilityDate);
        $request = $request->withHeader('User-Agent', $this->esiUserAgent);
        return $this->sendRequest($request);
    }

    /**
     * Makes an HTTP request and returns the decoded JSON response.
     *
     * Do not use for ESI or SDE.
     */
    public function getJsonData(string $url): array|\stdClass|null
    {
        $request = $this->requestFactory->createRequest('GET', $url);
        return $this->sendRequest($request);
    }

    /**
     * @param string $url e.g. https://zkillboard.com/kill/82474608/
     * @return string|null
     */
    public function getEsiPathFromZKillboardUrl(string $url): ?string
    {
        $urlParts = explode('/', rtrim($url, '/'));
        $killId = end($urlParts);
        if (!is_numeric($killId)) {
            error_log(__METHOD__ . ': Invalid zKillboard URL ' . $url);
            return null;
        }

        $hash = $this->getEsiHashFromZKillboard((int) $killId);

        return $this->getEsiKillPath((int) $killId, (string) $hash);
    }

    public function getHashFromEsiPath(string $esiUrl): ?string
    {
        $parts = explode('/', $esiUrl);
        if (($parts[1] ?? null) === self::URL_PART_KILL_MAILS) {
            return $parts[3] ?? null;
        }
        return null;
    }

    public function getEsiHashFromZKillboard(int $killId): ?string
    {
        if ($this->killboardBaseUrl) {
            $killboardData = $this->getJsonData("$this->killboardBaseUrl/api/killID/$killId/");
        }

        if (!isset($killboardData[0])) {
            return null;
        }

        return $killboardData[0]->zkb->hash;
    }

    public function getKillMailEsiPathWithoutVersion(string $esiUrl): string
    {
        $temp = str_replace($this->esiBaseUrl, '', $esiUrl);
        $parts = explode('/', $temp);
        if (($parts[2] ?? null) === self::URL_PART_KILL_MAILS) {
            // Old URL with a version, remove it.
            unset($parts[1]);
        }
        // no slash at the beginning, the first element of $parts is empty
        return implode('/', $parts);
    }

    public function getKillIdFromEsiPath(string $esiPath): int
    {
        $parts = explode('/', $esiPath);
        if (($parts[1] ?? null) === self::URL_PART_KILL_MAILS) {
            return (int) ($parts[2] ?? 0);
        }
        return 0;
    }

    public function getEsiKillPath(int $killId, string $hash): string
    {
        if ($hash) {
            return '/' . self::URL_PART_KILL_MAILS . "/$killId/$hash/";
        }
        return '';
    }

    public function hasKillboardUrl(): bool
    {
        return !empty($this->killboardBaseUrl);
    }

    public function getKillboardUrl(int $killId): string
    {
        if ($this->killboardBaseUrl) {
            return "$this->killboardBaseUrl/kill/$killId/";
        }
        return '';
    }

    /**
     * @param RequestInterface $request
     * @param int $followRedirects Maximum numbers of redirects to follow.
     * @return array|\stdClass|null
     */
    private function sendRequest(RequestInterface $request, int $followRedirects = 0): array|\stdClass|null
    {
        $redirectCount = 0;
        while (true) {
            try {
                $apiResponse = $this->httpClient->sendRequest($request);
            } catch (ClientExceptionInterface $e) {
                error_log(__METHOD__ . " Request: " . $e->getMessage());
                return null;
            }

            $status = $apiResponse->getStatusCode();
            $location = $apiResponse->getHeaderLine('Location');

            if (
                $followRedirects === 0
                || !in_array($status, self::REDIRECT_STATUS_CODES, true)
                || $location === ''
            ) {
                break;
            }

            if ($redirectCount >= $followRedirects) {
                error_log(__METHOD__ . ' Request: Too many redirects');
                return null;
            }

            try {
                $redirectUri = UriResolver::resolve($request->getUri(), new Uri($location));
                $request = $request->withUri($redirectUri);
            } catch (\InvalidArgumentException $e) {
                error_log(__METHOD__ . ' Request: Invalid redirect URL: ' . $e->getMessage());
                return null;
            }

            $redirectCount++;
        }

        $url = $request->getUri()->__toString();
        $body = $apiResponse->getBody()->__toString();

        $apiData = null;
        if ($body !== '') {
            try {
                $apiData = \json_decode($apiResponse->getBody()->__toString());
            } catch (\ValueError $e) {
                error_log(__METHOD__ . " Json:" . $e->getMessage() . "; $url, $status, $body");
                return null;
            }
            if (json_last_error() !== \JSON_ERROR_NONE) {
                error_log(__METHOD__ . ' Json: ' . json_last_error_msg() . "; $url, $status, $body");
                return null;
            }
        }

        if ($status >= 400) {
            error_log(__METHOD__ . " Status: $url, $status, " . \json_encode($apiData));
            return null;
        }

        return $apiData;
    }
}
