<?php
/**
 * SIMcloud JSON API client for LulaVend.
 * Integrates airtime, data, SMS and network lookup.
 * Docs:
 * - https://simcloud.co.za/api/airtime.html
 * - https://simcloud.co.za/api/data.html
 * - https://simcloud.co.za/api/sms.html
 * - https://simcloud.co.za/api/network.html
 */

class SimcloudApiException extends RuntimeException
{
    public array $reply;
    public int $httpStatus;

    public function __construct(string $message, array $reply = [], int $httpStatus = 0)
    {
        parent::__construct($message, $httpStatus);
        $this->reply = $reply;
        $this->httpStatus = $httpStatus;
    }
}

function simcloud_provider_settings(PDO $pdo, string $serviceType = 'airtime'): array
{
    $stmt = $pdo->prepare("SELECT * FROM provider_settings WHERE service_type = ? AND status = 'active' ORDER BY CASE WHEN LOWER(provider_name)='simcloud' THEN 0 ELSE 1 END, id DESC LIMIT 1");
    $stmt->execute([$serviceType]);
    $settings = $stmt->fetch();

    if (!$settings) {
        $base = [
            'airtime' => 'https://simcloud.co.za/api/airtime.php',
            'data' => 'https://simcloud.co.za/api/data.php',
            'sms' => 'https://simcloud.co.za/api/sms.php',
            'network_lookup' => 'https://simcloud.co.za/api/network.php',
        ][$serviceType] ?? 'https://simcloud.co.za/api/airtime.php';

        return [
            'provider_name' => 'SIMcloud',
            'service_type' => $serviceType,
            'api_base_url' => $base,
            'api_username' => '',
            'api_key' => '',
            'mode' => 'mock',
            'status' => 'active',
        ];
    }

    return $settings;
}

function simcloud_is_enabled(array $settings): bool
{
    return strtolower((string)($settings['provider_name'] ?? '')) === 'simcloud'
        && strtolower((string)($settings['mode'] ?? '')) === 'live'
        && !empty($settings['api_key']);
}

function simcloud_normalize_phone(string $phone, bool $plusFormat = false): string
{
    $digits = preg_replace('/\D+/', '', $phone);

    if (str_starts_with($digits, '27') && strlen($digits) === 11) {
        return $plusFormat ? '+' . $digits : '0' . substr($digits, 2);
    }

    if (strlen($digits) === 10 && $digits[0] === '0') {
        return $plusFormat ? '+27' . substr($digits, 1) : $digits;
    }

    throw new InvalidArgumentException('Please enter a valid South African mobile number, for example 0821234567.');
}

function simcloud_network_code(string $network, string $serviceType = 'airtime'): string
{
    $key = strtolower(trim($network));
    $map = [
        'mtn' => 'mtn',
        'vodacom' => 'vodacom',
        'cell c' => 'cellc',
        'cell-c' => 'cellc',
        'cellc' => 'cellc',
        'telkom' => 'heita',
        'heita' => 'heita',
    ];

    if (!isset($map[$key])) {
        throw new InvalidArgumentException('Unsupported network selected.');
    }

    return ($serviceType === 'data' ? 'pd-' : 'p-') . $map[$key];
}

function simcloud_call(array $settings, string $method = 'GET', array $payload = [], array $query = []): array
{
    if (!function_exists('curl_init')) {
        throw new SimcloudApiException('PHP cURL extension is required for SIMcloud API calls.');
    }

    $url = (string)($settings['api_base_url'] ?? '');
    if (!$url) {
        throw new SimcloudApiException('SIMcloud API URL is missing in provider settings.');
    }

    if ($query) {
        $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($query);
    }

    $method = strtoupper($method);
    $headers = [
        'Accept: application/json',
        'Authorization: Bearer ' . (string)($settings['api_key'] ?? ''),
    ];

    $ch = curl_init($url);
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_HTTPHEADER => $headers,
    ];

    if ($method === 'POST') {
        $headers[] = 'Content-Type: application/json';
        $options[CURLOPT_HTTPHEADER] = $headers;
        $options[CURLOPT_POST] = true;
        $options[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_UNESCAPED_SLASHES);
    }

    curl_setopt_array($ch, $options);
    $body = curl_exec($ch);
    $error = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($body === false) {
        throw new SimcloudApiException('SIMcloud HTTP error: ' . $error, [], $status);
    }

    $reply = json_decode($body, true);
    if (!is_array($reply)) {
        throw new SimcloudApiException('SIMcloud returned an unreadable response.', ['raw' => $body], $status);
    }

    if ($status >= 400 || strtolower((string)($reply['status'] ?? '')) === 'error') {
        throw new SimcloudApiException((string)($reply['message'] ?? 'SIMcloud rejected the request.'), $reply, $status);
    }

    return $reply;
}

function simcloud_map_order_status(array $reply): string
{
    $status = strtolower((string)($reply['status'] ?? $reply['final_order_status'] ?? $reply['queue_status'] ?? ''));
    if (in_array($status, ['delivered', 'success', 'successful', 'sent'], true)) return 'successful';
    if (in_array($status, ['failed', 'error', 'cancelled', 'reversed'], true)) return 'failed';
    return 'processing';
}

function simcloud_order_mobile(array $settings, string $serviceType, string $network, string $phone, float $amount, string $ref, string $bundle = ''): array
{
    $payload = [
        'msisdn' => simcloud_normalize_phone($phone, false),
        'network' => simcloud_network_code($network, $serviceType),
        'amount' => $amount,
        'reference' => $ref . ($bundle ? ' - ' . $bundle : ''),
    ];

    $place = simcloud_call($settings, 'POST', $payload);
    $requestId = (string)($place['request_id'] ?? '');
    $query = [];

    // SIMcloud queues orders. Query immediately once; final delivery may still remain processing.
    if ($requestId !== '') {
        try {
            $query = simcloud_call($settings, 'GET', [], ['request_id' => $requestId]);
        } catch (Throwable $ignored) {
            $query = [];
        }
    }

    $final = $query ?: $place;
    $status = simcloud_map_order_status($final);

    return [
        'status' => $status,
        'provider_ref' => (string)($final['platform_order_number'] ?? $place['request_id'] ?? $ref),
        'request_id' => $requestId,
        'response_code' => $status === 'successful' ? '00' : ($status === 'processing' ? '001' : '199'),
        'response_message' => (string)($final['error'] ?? $place['message'] ?? ucfirst($serviceType) . ' order submitted to SIMcloud.'),
        'request_payload' => $payload,
        'place_response' => $place,
        'query_response' => $query,
    ];
}

function simcloud_send_sms(array $settings, string $recipient, string $message): array
{
    $message = trim($message);
    if ($message === '' || mb_strlen($message) > 459) {
        throw new InvalidArgumentException('SMS message must be between 1 and 459 characters.');
    }

    $payload = [
        'recipient' => simcloud_normalize_phone($recipient, true),
        'message' => $message,
    ];

    $reply = simcloud_call($settings, 'POST', $payload);
    $status = strtolower((string)($reply['status'] ?? '')) === 'success' ? 'processing' : simcloud_map_order_status($reply);

    return [
        'status' => $status,
        'provider_ref' => (string)($reply['sms_id'] ?? ''),
        'response_code' => '001',
        'response_message' => (string)($reply['message'] ?? 'SMS queued successfully.'),
        'request_payload' => $payload,
        'place_response' => $reply,
        'query_response' => [],
        'sms_count' => (int)($reply['sms_count'] ?? 1),
    ];
}

function simcloud_lookup_network(array $settings, string $phone): array
{
    $msisdn = simcloud_normalize_phone($phone, false);
    $reply = simcloud_call($settings, 'GET', [], ['msisdn' => $msisdn]);
    return [
        'status' => strtolower((string)($reply['status'] ?? '')) === 'success' ? 'successful' : 'failed',
        'msisdn' => (string)($reply['msisdn'] ?? $msisdn),
        'network' => (string)($reply['network'] ?? ''),
        'response' => $reply,
    ];
}
?>
