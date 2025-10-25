<?php

namespace app\service;

use Dotenv\Dotenv;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\BadResponseException;
use RuntimeException;

class PaypalService
{
    private Client $httpClient;
    private string $clientId;
    private string $clientSecret;
    private ?string $domains;

    public function __construct()
    {
        $this->bootstrapEnvironment();

        $this->clientId = (string) getenv('PAYPAL_SANDBOX_CLIENT_ID');
        $this->clientSecret = (string) getenv('PAYPAL_SANDBOX_CLIENT_SECRET');
        $this->domains = getenv('DOMAINS') ?: null;

        if ($this->clientId === '' || $this->clientSecret === '') {
            throw new RuntimeException('Missing PayPal API credentials.');
        }

        $baseUrl = getenv('PAYPAL_API_BASE_URL') ?: 'https://api-m.sandbox.paypal.com';

        $this->httpClient = new Client([
            'base_uri' => rtrim($baseUrl, '/') . '/',
            'timeout' => 30,
        ]);
    }

    public function getBrowserSafeClientToken(): array
    {
        [$status, $response] = $this->requestAccessToken([
            'response_type' => 'client_token',
            'intent' => 'client_sdk',
        ]);

        if ($status >= 400) {
            return [$status, $response];
        }

        $payload = [
            'accessToken' => $response['access_token'] ?? '',
            'expiresIn' => isset($response['expires_in']) ? (int) $response['expires_in'] : 0,
            'scope' => $response['scope'] ?? '',
            'tokenType' => $response['token_type'] ?? '',
        ];

        return [$status, $payload];
    }

    public function createOrder(array $payload, ?string $paypalRequestId = null): array
    {
        $normalizedPayload = $this->convertKeysToSnakeCase($payload);

        return $this->postWithAccessToken(
            'v2/checkout/orders',
            $normalizedPayload,
            [
                'Prefer' => 'return=minimal',
                'PayPal-Request-Id' => $paypalRequestId,
            ],
        );
    }

    public function createOrderWithSampleData(): array
    {
        $payload = [
            'intent' => 'CAPTURE',
            'purchase_units' => [
                [
                    'amount' => [
                        'currency_code' => 'USD',
                        'value' => '100.00',
                    ],
                ],
            ],
        ];

        return $this->createOrder($payload);
    }

    public function captureOrder(string $orderId): array
    {
        return $this->postWithAccessToken(
            sprintf('v2/checkout/orders/%s/capture', $orderId),
            [],
            [
                'Prefer' => 'return=minimal',
            ],
        );
    }

    public function createSetupTokenWithSampleDataForPayPal(): array
    {
        $payload = [
            'payment_source' => [
                'paypal' => [
                    'experience_context' => [
                        'cancel_url' => 'https://example.com/cancelUrl',
                        'return_url' => 'https://example.com/returnUrl',
                        'vault_instruction' => 'ON_PAYER_APPROVAL',
                    ],
                    'usage_type' => 'MERCHANT',
                ],
            ],
        ];

        return $this->postWithAccessToken(
            'v3/vault/setup-tokens',
            $payload,
            [
                'PayPal-Request-Id' => (string) time(),
            ],
        );
    }

    public function createPaymentToken(string $vaultSetupToken, ?string $paypalRequestId = null): array
    {
        $payload = [
            'payment_source' => [
                'token' => [
                    'id' => $vaultSetupToken,
                    'type' => 'SETUP_TOKEN',
                ],
            ],
        ];

        return $this->postWithAccessToken(
            'v3/vault/payment-tokens',
            $payload,
            [
                'PayPal-Request-Id' => $paypalRequestId ?: (string) time(),
            ],
        );
    }

    private function requestAccessToken(array $additionalFormParams = []): array
    {
        $formParams = array_merge([
            'grant_type' => 'client_credentials',
        ], $additionalFormParams);

        $domains = $this->parseDomains();

        if (!empty($domains)) {
            $formParams['domains'] = $domains;
        }

        try {
            $response = $this->httpClient->post('v1/oauth2/token', [
                'auth' => [$this->clientId, $this->clientSecret],
                'headers' => [
                    'Accept' => 'application/json',
                    'Accept-Language' => 'en_US',
                ],
                'form_params' => $formParams,
            ]);

            $data = $this->decodeResponse($response->getBody()->getContents());

            return [$response->getStatusCode(), $data];
        } catch (BadResponseException $exception) {
            $response = $exception->getResponse();
            $statusCode = $response ? $response->getStatusCode() : 500;
            $data = $response ? $this->decodeResponse($response->getBody()->getContents()) : ['message' => $exception->getMessage()];

            return [$statusCode, $data];
        }
    }

    private function postWithAccessToken(string $endpoint, array $payload, array $headers = []): array
    {
        [$status, $accessTokenResponse] = $this->requestAccessToken();

        if ($status >= 400) {
            return [$status, $accessTokenResponse];
        }

        $accessToken = $accessTokenResponse['access_token'] ?? null;

        if ($accessToken === null) {
            return [500, ['message' => 'Failed to retrieve access token.']];
        }

        $headers = array_filter(array_merge([
            'Authorization' => sprintf('Bearer %s', $accessToken),
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ], $headers), function ($value) {
            return $value !== null && $value !== '';
        });

        $body = $payload;

        if ($body === []) {
            $body = new \stdClass();
        }

        try {
            $response = $this->httpClient->post($endpoint, [
                'headers' => $headers,
                'json' => $body,
            ]);

            $data = $this->decodeResponse($response->getBody()->getContents());

            return [$response->getStatusCode(), $data];
        } catch (BadResponseException $exception) {
            $response = $exception->getResponse();
            $statusCode = $response ? $response->getStatusCode() : 500;
            $data = $response ? $this->decodeResponse($response->getBody()->getContents()) : ['message' => $exception->getMessage()];

            return [$statusCode, $data];
        }
    }

    private function decodeResponse(string $body): array
    {
        if ($body === '') {
            return [];
        }

        $decoded = json_decode($body, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function convertKeysToSnakeCase($value)
    {
        if (is_array($value)) {
            if ($this->isAssoc($value)) {
                $converted = [];
                foreach ($value as $key => $item) {
                    $converted[$this->camelToSnake((string) $key)] = $this->convertKeysToSnakeCase($item);
                }

                return $converted;
            }

            return array_map(function ($item) {
                return $this->convertKeysToSnakeCase($item);
            }, $value);
        }

        return $value;
    }

    private function camelToSnake(string $value): string
    {
        $snake = preg_replace('/(?<!^)[A-Z]/', '_$0', $value);

        return strtolower($snake ?? $value);
    }

    private function isAssoc(array $array): bool
    {
        return array_keys($array) !== range(0, count($array) - 1);
    }

    private function parseDomains(): array
    {
        if ($this->domains === null || $this->domains === '') {
            return [];
        }

        $domains = array_filter(array_map('trim', explode(',', $this->domains)));

        return array_values($domains);
    }

    private function bootstrapEnvironment(): void
    {
        $paths = [
            realpath(__DIR__ . '/../..'), // server/thinkphp
            realpath(__DIR__ . '/../../..'), // server
            realpath(__DIR__ . '/../../../..'), // repository root
        ];

        foreach ($paths as $path) {
            if ($path && file_exists($path . '/.env')) {
                Dotenv::createImmutable($path)->safeLoad();
            }
        }
    }
}
