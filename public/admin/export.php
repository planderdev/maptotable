<?php
declare(strict_types=1);
// 공개 동의 자료: all participation records as CSV for the result report.
require_once __DIR__ . '/../../app/admin.php';
requireAdmin();

$labels = [];
foreach ($content['stories'] as $s) $labels[$s['id']] = $s['label'];
$csv = consentCsv(recordsByStatus('all'), $labels, array_column($content['questions'], 'title'));
$name = 'map-to-table-공개동의-' . (new DateTimeImmutable('now', new DateTimeZone('Asia/Seoul')))->format('Ymd') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header("Content-Disposition: attachment; filename=\"map-to-table-consent.csv\"; filename*=UTF-8''" . rawurlencode($name));
header('Content-Length: ' . strlen($csv));
echo $csv;
