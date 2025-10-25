<?php

namespace app\controller;

use app\service\PaypalService;
use think\Request;
use think\response\Json;

class PaypalController
{
    protected PaypalService $paypalService;

    public function __construct()
    {
        $this->paypalService = new PaypalService();
    }

    public function browserSafeClientToken(): Json
    {
        [$status, $payload] = $this->paypalService->getBrowserSafeClientToken();

        return json($payload, $status);
    }

    public function createOrder(Request $request): Json
    {
        $body = $this->decodeJsonBody($request);
        $paypalRequestId = $request->header('paypal-request-id');

        [$status, $payload] = $this->paypalService->createOrder($body, $paypalRequestId);

        return json($payload, $status);
    }

    public function createOrderWithSampleData(): Json
    {
        [$status, $payload] = $this->paypalService->createOrderWithSampleData();

        return json($payload, $status);
    }

    public function captureOrder(string $orderId): Json
    {
        [$status, $payload] = $this->paypalService->captureOrder($orderId);

        return json($payload, $status);
    }

    public function createSetupTokenWithSampleDataForPayPal(): Json
    {
        [$status, $payload] = $this->paypalService->createSetupTokenWithSampleDataForPayPal();

        return json($payload, $status);
    }

    public function createPaymentToken(Request $request): Json
    {
        $body = $this->decodeJsonBody($request);
        $vaultSetupToken = $body['vaultSetupToken'] ?? null;

        if (empty($vaultSetupToken)) {
            return json([
                'status' => 'ERROR',
                'description' => 'Missing vaultSetupToken in request body.',
            ], 400);
        }

        [$status, $payload] = $this->paypalService->createPaymentToken($vaultSetupToken);

        if ($status < 300 && isset($payload['id'])) {
            // Normally you would persist the payment token in your database for later use.
            return json([
                'status' => 'SUCCESS',
                'description' => 'Payment token saved to database for future transactions.',
            ], $status);
        }

        return json($payload, $status);
    }

    protected function decodeJsonBody(Request $request): array
    {
        $content = $request->getContent();

        if ($content === '' || $content === null) {
            return [];
        }

        $data = json_decode($content, true);

        return is_array($data) ? $data : [];
    }
}
