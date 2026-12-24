<?php
// Arquivo: ajax/get_embed_token.php
// Gera o embed token para um relatório específico

// Verificar se o usuário está logado
Session::checkLoginUser();

// Verificar permissões
Session::checkRight("powerbireports", READ);

use GlpiPlugin\Powerbireports\Config;
use GlpiPlugin\Powerbireports\ReportItem;

// Define o header para indicar que a resposta é JSON
header('Content-Type: application/json');

// Recebe apenas o número do relatório do plugin; os IDs do Power BI vêm do cadastro
$id     = (int) ($_GET['id'] ?? 0);
$report = ReportItem::getReportById($id);
if (!$report || !ReportItem::canUserViewReport(Session::getLoginUserID(), $id)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Acesso negado']);
    return;
}

$guid      = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD';
$group_id  = trim($report['group_id']);
$report_id = trim($report['report_id']);
if (!preg_match($guid, $group_id) || !preg_match($guid, $report_id)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Relatório com cadastro inválido']);
    return;
}

// Obter configuração
$config = Config::getConfig();

if (empty($config['tenant_id']) || empty($config['client_id']) || empty($config['client_secret'])) {
    echo json_encode([
        'success' => false,
        'error' => 'Power BI API credentials are not configured'
    ]);
    return;
}

// Gerar Access Token (autenticação com Azure AD)
$access_token = Config::generateAccessToken();

if (!$access_token) {
    echo json_encode([
        'success' => false,
        'error' => 'Failed to generate access token. Check your API credentials.'
    ]);
    return;
}

// Gerar Embed Token para o relatório específico
$embed_url = "https://api.powerbi.com/v1.0/myorg/groups/{$group_id}/reports/{$report_id}/GenerateToken";

$ch = curl_init($embed_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $access_token,
    'Content-Type: application/json'
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'accessLevel' => 'View',
    'allowSaveAs' => false
]));

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code !== 200) {
    $error_data = json_decode($response, true);
    $error_message = $error_data['error']['message'] ?? 'Unknown error generating embed token';
    echo json_encode([
        'success' => false,
        'error' => $error_message
    ]);
    return;
}

$token_data = json_decode($response, true);

if (!isset($token_data['token'])) {
    echo json_encode([
        'success' => false,
        'error' => 'Invalid response from Power BI API'
    ]);
    return;
}

// Retornar os dados necessários para embed
echo json_encode([
    'success' => true,
    'token' => $token_data['token'],
    'embedUrl' => "https://app.powerbi.com/reportEmbed?reportId={$report_id}&groupId={$group_id}",
    'reportId' => $report_id,
    'expiration' => $token_data['expiration'] ?? null
]);