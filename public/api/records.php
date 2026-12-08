<?php
declare(strict_types=1);
// Receives a participation record from the join form. JSON for the enhanced form, form POST without JavaScript.
require_once __DIR__ . '/../../app/bootstrap.php';
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$isJson = str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json');
function respond(int $status, array $body, bool $isJson, ?int $storyId = null): never {
    if ($isJson) {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($body, JSON_UNESCAPED_UNICODE);
        exit;
    }
    $query = ['saved' => $body['code'] ?? '', 'error' => $body['error'] ?? ''];
    if ($storyId) $query['id'] = $storyId;
    header('Location: /join.html?' . http_build_query(array_filter($query)), true, 303);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { header('Allow: POST'); respond(405, ['error' => '기록은 참여 입력 화면에서 보내 주세요.'], true); }

// Same-origin only: browsers send Origin on POST; reject a different host.
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && parse_url($origin, PHP_URL_HOST) . (parse_url($origin, PHP_URL_PORT) ? ':' . parse_url($origin, PHP_URL_PORT) : '') !== ($_SERVER['HTTP_HOST'] ?? '')) {
    respond(403, ['error' => '이 주소에서는 기록을 받을 수 없습니다.'], $isJson);
}

if ($isJson) {
    $raw = file_get_contents('php://input', false, null, 0, 64 * 1024) ?: '';
    $input = json_decode($raw, true);
    if (!is_array($input)) respond(400, ['error' => '보낸 내용을 읽지 못했습니다. 다시 시도해 주세요.'], true);
} else {
    $input = ['story' => $_POST['story'] ?? null, 'answers' => [$_POST['q0'] ?? '', $_POST['q1'] ?? '', $_POST['q2'] ?? '', $_POST['q3'] ?? ''], 'consent' => $_POST['consent'] ?? 'no', 'website' => $_POST['website'] ?? ''];
}

$storyId = filter_var($input['story'] ?? null, FILTER_VALIDATE_INT) ?: null;
// Honeypot field hidden from people; filled in by simple bots.
if (trim((string)($input['website'] ?? '')) !== '') respond(200, ['ok' => true, 'code' => 'MT-0000'], $isJson, $storyId);

try {
    $answers = is_array($input['answers'] ?? null) ? array_values($input['answers']) : [];
    $record = saveRecord($storyId, array_map(fn($a) => is_string($a) ? $a : '', $answers), (string)($input['consent'] ?? 'no'), ipHash());
    respond(201, ['ok' => true, 'code' => $record['code']], $isJson, $storyId);
} catch (StorageUnavailable $error) {
    respond(503, ['error' => '이 주소는 화면을 미리 보는 곳이라 기록을 저장하지 않습니다. 운영 주소에서는 저장되고 운영자가 검토합니다.'], $isJson, $storyId);
} catch (InvalidArgumentException $error) {
    respond(422, ['error' => $error->getMessage()], $isJson, $storyId);
} catch (Throwable $error) {
    error_log('MAP TO TABLE record save failed: ' . $error->getMessage());
    respond(500, ['error' => '기록을 저장하지 못했습니다. 적은 내용은 그대로 있으니 잠시 뒤에 다시 보내 주세요.'], $isJson, $storyId);
}
