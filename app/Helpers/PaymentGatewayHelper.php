<?php
/**
 * ═══════════════════════════════════════════════════════════════════════════
 * PaymentGatewayHelper — Midtrans Integration untuk SPP Online
 * ═══════════════════════════════════════════════════════════════════════════
 * Handles:
 * - Snap transaction creation
 * - Payment token generation
 * - Callback/webhook processing
 * - Payment status verification
 * ═══════════════════════════════════════════════════════════════════════════
 */

class PaymentGatewayHelper
{
    // Midtrans configuration
    private static $serverKey;
    private static $clientKey;
    private static $snapUrl = 'https://app.midtrans.com/snap/v1/transactions';
    private static $coreApiUrl = 'https://api.midtrans.com/v2/charge';
    private static $statusUrl = 'https://api.midtrans.com/v2/{order_id}/status';
    private static $isSandbox = true;

    /**
     * Initialize dengan credentials dari .env
     */
    public static function init(): void
    {
        self::$serverKey = getenv('MIDTRANS_SERVER_KEY') ?? '';
        self::$clientKey = getenv('MIDTRANS_CLIENT_KEY') ?? '';
        self::$isSandbox = (getenv('MIDTRANS_SANDBOX') ?? 'true') === 'true';

        if (self::$isSandbox) {
            self::$snapUrl = 'https://app.sandbox.midtrans.com/snap/v1/transactions';
            self::$coreApiUrl = 'https://api.sandbox.midtrans.com/v2/charge';
            self::$statusUrl = 'https://api.sandbox.midtrans.com/v2/{order_id}/status';
        }

        if (!self::$serverKey || !self::$clientKey) {
            throw new Exception('Midtrans credentials not configured in .env');
        }
    }

    /**
     * Create Snap transaction & return token
     * @param array $params {
     *     'order_id': 'KWT-20260307-00001',  // Unique order ID
     *     'gross_amount': 500000,             // Amount in IDR
     *     'customer_name': 'Budi Santoso',
     *     'customer_email': 'budi@example.com',
     *     'customer_phone': '081234567890',
     *     'item_details': [
     *         ['id' => 'SPP-JAN', 'price' => 500000, 'quantity' => 1, 'name' => 'SPP Januari']
     *     ]
     * }
     * @return array {
     *     'success': true,
     *     'snapToken': 'abc123...',
     *     'redirectUrl': '...'
     * }
     */
    public static function createSnapTransaction(array $params): array
    {
        try {
            self::init();

            $payload = [
                'transaction_details' => [
                    'order_id' => $params['order_id'],
                    'gross_amount' => (int) $params['gross_amount']
                ],
                'customer_details' => [
                    'first_name' => $params['customer_name'],
                    'email' => $params['customer_email'],
                    'phone' => $params['customer_phone'] ?? ''
                ],
                'item_details' => $params['item_details'] ?? [],
                'callbacks' => [
                    'finish' => url('/spp/payment-success'),
                    'error' => url('/spp/payment-error'),
                    'pending' => url('/spp/payment-pending')
                ],
                'enabled_payments' => [
                    'credit_card', 'bank_transfer', 'bank_transfer_mandate', 
                    'cimb_clicks', 'bca_clicks', 'bca_klikpay', 'bri_epay',
                    'gopay', 'ovo', 'dana', 'qris'
                ]
            ];

            $response = self::curlRequest('POST', self::$snapUrl, $payload);

            if ($response['status_code'] == 201) {
                return [
                    'success' => true,
                    'snapToken' => $response['token'] ?? null,
                    'redirectUrl' => $response['redirect_url'] ?? null,
                    'orderId' => $params['order_id']
                ];
            }

            return [
                'success' => false,
                'message' => $response['status_message'] ?? 'Transaction creation failed'
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Verify payment status dari Midtrans
     * @param string $orderId
     * @return array {
     *     'status': 'settlement|pending|cancel|deny|expire',
     *     'transactionStatus': '...',
     *     'grossAmount': 500000,
     *     'orderTime': '...',
     *     'paymentType': 'credit_card|bank_transfer|gopay|...'
     * }
     */
    public static function checkPaymentStatus(string $orderId): array
    {
        try {
            self::init();

            $url = str_replace('{order_id}', $orderId, self::$statusUrl);
            $response = self::curlRequest('GET', $url, null);

            if ($response['status_code'] == 200) {
                return [
                    'status' => self::mapTransactionStatus($response['transaction_status']),
                    'transactionStatus' => $response['transaction_status'],
                    'orderId' => $response['order_id'],
                    'grossAmount' => $response['gross_amount'] ?? 0,
                    'fraudStatus' => $response['fraud_status'] ?? 'accept',
                    'paymentType' => $response['payment_type'] ?? '',
                    'settlementTime' => $response['settlement_time'] ?? null
                ];
            }

            return ['status' => 'unknown'];
        } catch (Exception $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    /**
     * Verify webhook notification signature
     * @param string $orderId
     * @param string $signature
     * @return bool
     */
    public static function verifySignature(string $orderId, string $statusCode, string $grossAmount, string $signature): bool
    {
        self::init();

        // Signature = SHA512(order_id + status_code + gross_amount + ServerKey)
        $signString = $orderId . $statusCode . $grossAmount . self::$serverKey;
        $calculatedSignature = hash('sha512', $signString);

        return hash_equals($calculatedSignature, $signature);
    }

    /**
     * Process webhook notification dari Midtrans
     * @param array $notification {
     *     'order_id': '...',
     *     'transaction_status': 'settlement|pending|cancel|...',
     *     'fraud_status': 'accept|deny',
     *     'gross_amount': 500000,
     *     'signature_key': '...'
     * }
     * @return array
     */
    public static function processNotification(array $notification): array
    {
        try {
            self::init();

            // Verify signature
            if (!self::verifySignature(
                $notification['order_id'],
                $notification['status_code'],
                $notification['gross_amount'],
                $notification['signature_key']
            )) {
                return [
                    'success' => false,
                    'message' => 'Invalid signature'
                ];
            }

            // Map transaction status to payment status
            $transactionStatus = $notification['transaction_status'];
            $fraudStatus = $notification['fraud_status'] ?? 'accept';
            $paymentStatus = 'belum';

            if ($transactionStatus == 'settlement' || 
                ($transactionStatus == 'capture' && $fraudStatus == 'accept')) {
                $paymentStatus = 'lunas';
            } elseif ($transactionStatus == 'pending') {
                $paymentStatus = 'pending';
            } elseif (in_array($transactionStatus, ['deny', 'cancel', 'expire', 'failure'])) {
                $paymentStatus = 'gagal';
            }

            return [
                'success' => true,
                'orderId' => $notification['order_id'],
                'status' => $paymentStatus,
                'transactionStatus' => $transactionStatus,
                'paymentType' => $notification['payment_type'] ?? '',
                'grossAmount' => $notification['gross_amount'] ?? 0
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Map Midtrans transaction status ke payment status lokal
     */
    private static function mapTransactionStatus(string $status): string
    {
        $map = [
            'settlement' => 'lunas',
            'capture' => 'lunas',
            'pending' => 'pending',
            'deny' => 'gagal',
            'cancel' => 'gagal',
            'expire' => 'gagal',
            'failure' => 'gagal'
        ];

        return $map[$status] ?? 'unknown';
    }

    /**
     * Get client key untuk Snap JS
     */
    public static function getClientKey(): string
    {
        self::init();
        return self::$clientKey;
    }

    /**
     * Curl request helper untuk Midtrans API
     */
    private static function curlRequest(string $method, string $url, ?array $data = null): array
    {
        $ch = curl_init();

        $auth = base64_encode(self::$serverKey . ':');

        $options = [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            CURLOPT_USERPWD => self::$serverKey . ':',
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json'
            ]
        ];

        if ($data !== null) {
            $options[CURLOPT_POSTFIELDS] = json_encode($data);
        }

        curl_setopt_array($ch, $options);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded = json_decode($response, true) ?? [];
        $decoded['status_code'] = $httpCode;

        return $decoded;
    }
}
