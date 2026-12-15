<?php
// Consulta um CNPJ na API da Nume (PHP 7.4 ou mais novo, com a extensão curl).
//   export NUME_API_KEY=nume_live_SUA_CHAVE   (crie em https://nume.solutions/conta/api)
//   php consulta.php 00.000.000/0001-91 [completo]

$key = getenv('NUME_API_KEY') ?: '';
$cnpj = preg_replace('/\D/', '', $argv[1] ?? '');
if ($key === '' || strlen($cnpj) !== 14) {
    fwrite(STDERR, "Uso: NUME_API_KEY=nume_live_... php consulta.php <CNPJ> [completo]\n");
    exit(1);
}

$url = "https://api.nume.solutions/v1/empresas/{$cnpj}";
if (($argv[2] ?? '') === 'completo') {
    $url .= '?completo=1';
}

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_HTTPHEADER => ["Authorization: Bearer {$key}"],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 30,
]);
$raw = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

if ($raw === false) {
    fwrite(STDERR, "Falha de conexão\n");
    exit(2);
}
$body = json_decode($raw, true);

if ($status !== 200) {
    // invalid_key, rate_limited, credits_exhausted, plan_required, not_found, removed_by_holder...
    fwrite(STDERR, "HTTP {$status}: {$body['error']}: {$body['message']}\n");
    exit(2);
}

$e = $body['estabelecimento'] ?? [];
echo "{$body['razao_social']} ({$body['cnpj']})\n";
echo 'Situação: ' . ($e['situacao_cadastral'] ?? '-') . ' desde ' . ($e['data_situacao'] ?? '-') . "\n";
echo 'Abertura: ' . ($e['data_abertura'] ?? '-') . "\n";
if (isset($body['socios']) && is_array($body['socios'])) {
    echo 'Sócios: ' . count($body['socios']) . "\n";
}
