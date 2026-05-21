<?php
/**
 * Freepaid SOAP client for LulaVend.
 * Supports PHP SoapClient when available and a cURL SOAP fallback for shared hosts.
 */

class FreepaidApiException extends RuntimeException
{
    public array $reply;

    public function __construct(string $message, array $reply = [], int $code = 0)
    {
        parent::__construct($message, $code);
        $this->reply = $reply;
    }
}

function freepaid_provider_settings(PDO $pdo, string $serviceType = 'airtime'): array
{
    $stmt = $pdo->prepare("SELECT * FROM provider_settings WHERE service_type = ? AND status = 'active' ORDER BY id DESC LIMIT 1");
    $stmt->execute([$serviceType]);
    $settings = $stmt->fetch();

    if (!$settings) {
        return [
            'provider_name' => 'Freepaid',
            'service_type' => $serviceType,
            'api_base_url' => 'https://ws.freepaid.co.za/airtimeplus/',
            'api_username' => '',
            'api_key' => '',
            'mode' => 'mock',
            'status' => 'active',
        ];
    }

    return $settings;
}

function freepaid_network_code(string $network, string $type = 'airtime'): string
{
    $key = strtolower(trim($network));
    $map = [
        'mtn' => 'mtn',
        'vodacom' => 'vodacom',
        'cell c' => 'cellc',
        'cellc' => 'cellc',
        'telkom' => 'heita',
        'heita' => 'heita',
    ];

    if (!isset($map[$key])) {
        throw new InvalidArgumentException('Unsupported network selected.');
    }

    // Freepaid pinless airtime uses p-network. Pinless data uses pd-network.
    return ($type === 'data' ? 'pd-' : 'p-') . $map[$key];
}

function freepaid_normalize_phone(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone);

    if (str_starts_with($digits, '27') && strlen($digits) === 11) {
        $digits = '0' . substr($digits, 2);
    }

    if (strlen($digits) !== 10 || $digits[0] !== '0') {
        throw new InvalidArgumentException('Please enter a valid South African mobile number, for example 0821234567.');
    }

    return $digits;
}

function freepaid_is_enabled(array $settings): bool
{
    return strtolower((string)($settings['provider_name'] ?? '')) === 'freepaid'
        && strtolower((string)($settings['mode'] ?? '')) === 'live'
        && !empty($settings['api_username'])
        && !empty($settings['api_key']);
}

function freepaid_call(array $settings, string $method, array $request): array
{
    $endpoint = rtrim($settings['api_base_url'] ?: 'https://ws.freepaid.co.za/airtimeplus/', '/') . '/';

    if (class_exists('SoapClient')) {
        try {
            $client = new SoapClient($endpoint . '?wsdl', [
                'trace' => true,
                'exceptions' => true,
                'cache_wsdl' => WSDL_CACHE_NONE,
                'connection_timeout' => 45,
            ]);
            $reply = $client->__soapCall($method, [['request' => $request]]);
            return freepaid_to_array($reply);
        } catch (Throwable $e) {
            throw new FreepaidApiException('Freepaid SOAP error: ' . $e->getMessage(), []);
        }
    }

    if (!function_exists('curl_init')) {
        throw new FreepaidApiException('PHP SOAP and cURL extensions are not available on this server. Enable one of them to use Freepaid.');
    }

    return freepaid_curl_soap_call($endpoint, $method, $request);
}

function freepaid_curl_soap_call(string $endpoint, string $method, array $request): array
{
    $namespace = 'https://ws.freepaid.co.za:443/airtimeplus/';
    $items = '';
    foreach ($request as $key => $value) {
        $items .= '<' . htmlspecialchars($key, ENT_XML1) . ' xsi:type="xsd:string">' . htmlspecialchars((string)$value, ENT_XML1) . '</' . htmlspecialchars($key, ENT_XML1) . '>';
    }

    $xml = '<?xml version="1.0" encoding="UTF-8"?>'
        . '<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/" xmlns:xsd="http://www.w3.org/2001/XMLSchema" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xmlns:SOAP-ENC="http://schemas.xmlsoap.org/soap/encoding/" xmlns:tns="' . $namespace . '">'
        . '<SOAP-ENV:Body SOAP-ENV:encodingStyle="http://schemas.xmlsoap.org/soap/encoding/">'
        . '<tns:' . $method . '><request xsi:type="tns:' . $method . 'In">' . $items . '</request></tns:' . $method . '>'
        . '</SOAP-ENV:Body></SOAP-ENV:Envelope>';

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: text/xml; charset=utf-8',
            'SOAPAction: ' . $namespace . $method,
        ],
        CURLOPT_POSTFIELDS => $xml,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_TIMEOUT => 60,
    ]);

    $body = curl_exec($ch);
    $error = curl_error($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($body === false || $status >= 400) {
        throw new FreepaidApiException('Freepaid HTTP error: ' . ($error ?: 'HTTP ' . $status));
    }

    $parsed = @simplexml_load_string($body);
    if (!$parsed) {
        throw new FreepaidApiException('Freepaid returned an unreadable SOAP response.');
    }

    $namespaces = $parsed->getNamespaces(true);
    $soap = $parsed->children($namespaces['SOAP-ENV'] ?? 'http://schemas.xmlsoap.org/soap/envelope/');
    $response = $soap->Body->children()->{0} ?? null;
    if (!$response) {
        $response = $soap->Body->children()->children();
    }

    return freepaid_xml_to_array($response);
}

function freepaid_xml_to_array($xml): array
{
    $json = json_encode($xml);
    $arr = json_decode($json, true) ?: [];

    // NuSOAP replies are commonly wrapped as reply => [...]
    if (isset($arr['reply']) && is_array($arr['reply'])) {
        return $arr['reply'];
    }

    return $arr;
}

function freepaid_to_array($value): array
{
    if (is_array($value)) return array_map('freepaid_to_plain', $value);
    if (is_object($value)) return array_map('freepaid_to_plain', get_object_vars($value));
    return ['value' => $value];
}

function freepaid_to_plain($value)
{
    if (is_array($value)) return array_map('freepaid_to_plain', $value);
    if (is_object($value)) return array_map('freepaid_to_plain', get_object_vars($value));
    return $value;
}

function freepaid_success(array $reply): bool
{
    $status = (string)($reply['status'] ?? '');
    $errorCode = (string)($reply['errorcode'] ?? $reply['errorCode'] ?? '');
    return $status === '1' && ($errorCode === '' || $errorCode === '000');
}

function freepaid_pending(array $reply): bool
{
    $errorCode = (string)($reply['errorcode'] ?? $reply['errorCode'] ?? '');
    $message = strtolower((string)($reply['message'] ?? ''));
    return $errorCode === '001' || str_contains($message, 'pending') || str_contains($message, 'busy');
}

function freepaid_order_pinless(array $settings, string $type, string $network, string $phone, float $amount, string $ref): array
{
    $request = [
        'user' => (string)$settings['api_username'],
        'pass' => (string)$settings['api_key'],
        'refno' => $ref,
        'network' => freepaid_network_code($network, $type),
        'sellvalue' => number_format($amount, 2, '.', ''),
        'count' => '1',
        'extra' => freepaid_normalize_phone($phone),
    ];

    $place = freepaid_call($settings, 'placeOrder', $request);
    $orderNo = (string)($place['orderno'] ?? $place['orderNo'] ?? '');

    if (!freepaid_success($place) && !freepaid_pending($place)) {
        throw new FreepaidApiException((string)($place['message'] ?? 'Freepaid rejected the order.'), $place);
    }

    $query = [];
    if ($orderNo !== '') {
        $query = freepaid_call($settings, 'queryOrder', [
            'user' => (string)$settings['api_username'],
            'pass' => (string)$settings['api_key'],
            'orderno' => $orderNo,
        ]);
    }

    $final = $query ?: $place;
    $isSuccess = freepaid_success($final);
    $isPending = !$isSuccess && freepaid_pending($final);

    return [
        'status' => $isSuccess ? 'successful' : ($isPending ? 'processing' : 'failed'),
        'provider_ref' => $orderNo ?: $ref,
        'response_code' => (string)($final['errorcode'] ?? $final['errorCode'] ?? ''),
        'response_message' => (string)($final['message'] ?? ($isSuccess ? 'Freepaid recharge processed successfully.' : 'Freepaid recharge is being processed.')),
        'request_payload' => $request,
        'place_response' => $place,
        'query_response' => $query,
    ];
}
