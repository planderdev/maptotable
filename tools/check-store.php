<?php
declare(strict_types=1);
// Storage rules on a throwaway database: saving, consent-gated publishing, hiding and story seeding.
$db = tempnam(sys_get_temp_dir(), 'mtt') . '.sqlite';
putenv('MAPTOTABLE_DB=' . $db);
require dirname(__DIR__) . '/app/bootstrap.php';
$failures = [];
$assert = function(bool $ok, string $message) use (&$failures): void { if (!$ok) $failures[] = $message; };
try {
    $assert(count(loadStories()) === 6, 'Six stories seeded from content.php');
    $assert(array_column(array_filter(loadStories(), fn($s) => $s['status'] === 'published'), 'id') === [1, 2, 3], 'Seed keeps published IDs');
    $yes = saveRecord(3, ['음식', '', '기억', ''], 'yes', 'test');
    $no = saveRecord(null, ['비공개'], 'no', 'test');
    $assert($yes['code'] === 'MT-0001', 'Record numbers start at MT-0001');
    try { saveRecord(null, ['', '', '', ''], 'yes', 'test'); $assert(false, 'Empty record refused'); } catch (InvalidArgumentException) {}
    try { saveRecord(null, [str_repeat('가', RECORD_ANSWER_MAX + 1)], 'yes', 'test'); $assert(false, 'Long answer refused'); } catch (InvalidArgumentException) {}
    $assert(saveRecord(5, ['준비 중 이야기'], 'yes', 'test') && recordsByStatus('new')[0]['story_id'] === null, 'Unpublished story falls back to the whole exhibition');
    $assert(publishedRecords() === [], 'Nothing public before review');
    $assert(setRecordStatus($no['id'], 'published') === false, 'Consent-no record cannot be published');
    $assert(setRecordStatus($yes['id'], 'published') === true, 'Consent-yes record can be published');
    $assert(count(publishedRecords(3)) === 1 && count(publishedRecords(2)) === 0, 'Published record shows on its own story only');
    setRecordStatus($yes['id'], 'hidden');
    $assert(publishedRecords() === [], 'Hidden record leaves the exhibition');
    $formula = saveRecord(3, ['=HYPERLINK("x")', '', '', '쉼표, "따옴표"'], 'yes', 'test');
    $csv = consentCsv(recordsByStatus('all'), [3 => '이야기 03'], ['q1', 'q2', 'q3', 'q4']);
    $rows = array_map(fn($line) => str_getcsv($line, ',', '"', ''), explode("\n", trim(substr($csv, 3))));
    $assert(str_starts_with($csv, "\xEF\xBB\xBF"), 'Consent CSV starts with a UTF-8 BOM');
    $assert(count($rows) === 5 && $rows[1][0] === 'MT-0001' && $rows[1][2] === '공개 동의' && $rows[2][2] === '공개하지 않음', 'Consent CSV lists every record in number order with its choice');
    $assert($rows[1][1] === '이야기 03' && $rows[2][1] === '전시 전체', 'Consent CSV names the story each record came from');
    $last = end($rows);
    $assert($last[6] === "'=HYPERLINK(\"x\")" && $last[9] === '쉼표, "따옴표"', 'Consent CSV neutralises formulas and keeps commas and quotes');
    deleteRecord($formula['id']);
    $assert(deleteRecord($no['id']) && recordCounts()['all'] === 2, 'Delete removes the record');
    for ($i = 0; $i < RECORD_RATE_LIMIT; $i++) { try { saveRecord(null, ['x'], 'no', 'flood'); } catch (InvalidArgumentException) {} }
    try { saveRecord(null, ['x'], 'no', 'flood'); $assert(false, 'Rate limit applies'); } catch (InvalidArgumentException) {}
} finally {
    foreach ([$db, $db . '-wal', $db . '-shm', substr($db, 0, -7)] as $file) if (is_file($file)) unlink($file);
}
if ($failures) { fwrite(STDERR, implode("\n", $failures) . "\n"); exit(1); }
echo "Record saving, consent-gated publishing, hiding, deletion, rate limit and story seeding passed.\n";
