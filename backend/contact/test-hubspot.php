<?php
declare(strict_types=1);
require __DIR__.'/hubspot.php';
use function CreAid\Contact\recordHubSpotContact;

$config = require __DIR__.'/config.example.php';
$config['allowed_origins'] = ['https://vorschau.creaid-media.de'];
$config['hubspot_origins'] = $config['allowed_origins'];
$config['hubspot_token'] = 'test-private-app-token';
$data = [
    'name' => 'Deniz Yılmaz', 'email' => 'deniz@example.invalid',
    'company' => 'Beispiel', 'phone' => '',
    'service' => 'Webdesign & Entwicklung', 'message' => 'Nur per E-Mail',
];
$payloads = [];
$post = static function(string $token, array $properties) use (&$payloads): int {
    if ($token !== 'test-private-app-token') throw new RuntimeException('Unexpected test token');
    $payloads[] = $properties;
    return count($payloads) === 1 ? 201 : 409;
};
function same(mixed $actual, mixed $expected): void {
    if ($actual !== $expected) throw new RuntimeException('Unexpected HubSpot behavior');
}

same(recordHubSpotContact($data, $config, $post), 'disabled');
$config['hubspot_enabled'] = true;
same(recordHubSpotContact($data, $config, $post), 'configuration_error');
$config['turnstile_required'] = true;
same(recordHubSpotContact($data, array_replace($config, ['hubspot_token' => "bad\r\nvalue"]), $post), 'configuration_error');
same(recordHubSpotContact($data, array_replace($config, ['allowed_origins' => ['https://creaid-media.de']]), $post), 'configuration_error');
same(recordHubSpotContact($data, array_replace($config, ['hubspot_origins' => ['https://example.invalid']]), $post), 'configuration_error');
same(recordHubSpotContact($data, array_replace($config, ['hubspot_origins' => []]), $post), 'disabled_origin');
same($payloads, []);
same(recordHubSpotContact($data, $config, $post), 'created');
same(recordHubSpotContact($data, $config, $post), 'existing');
$expected = ['email' => $data['email'], 'firstname' => 'Deniz', 'lastname' => 'Yılmaz', 'company' => 'Beispiel'];
same($payloads, [$expected, $expected]);
$production=$config;
$production['allowed_origins'][]='https://creaid-media.de';
$production['turnstile_hostname']='creaid-media.de';
same(recordHubSpotContact($data, $production, $post), 'disabled_origin');
unset($production['hubspot_origins']);
same(recordHubSpotContact($data, $production, $post), 'disabled_origin');
$production['hubspot_origins']=['https://creaid-media.de'];
$productionData=array_replace($data,['name'=>'Deniz','company'=>'','phone'=>'+49 000 000']);
same(recordHubSpotContact($productionData, $production, static function ($token, $properties): int {
    same($properties, ['email'=>'deniz@example.invalid','firstname'=>'Deniz','phone'=>'+49 000 000']);
    return 201;
}), 'created');
$production['turnstile_hostname']='preview.example.invalid';
same(recordHubSpotContact($data, $production, $post), 'configuration_error');
foreach ([400 => 'invalid_properties', 401 => 'authorization_error', 403 => 'authorization_error', 429 => 'rate_limited', 503 => 'unavailable', 0 => 'unavailable'] as $status => $result) {
    same(recordHubSpotContact($data, $config, static fn() => $status), $result);
}
same(recordHubSpotContact($data, $config, static function() {throw new RuntimeException('Network failure');}), 'unavailable');
echo "PASS: disabled mode, map, create, duplicate, HTTP failures and configuration guards without contacting the CRM.\n";
