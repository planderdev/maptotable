<?php
declare(strict_types=1);
// SQLite storage for participation records, story content, uploaded photos and operator settings.
// The database lives outside public/ (storage/ by default, MAPTOTABLE_DB to override).

const RECORD_ANSWER_MAX = 3000;
const RECORD_RATE_LIMIT = 20;          // submissions per IP hash per hour
const VILLAGE_CENTER = [33.5264, 126.6198]; // 신촌리, 조천읍 (OpenStreetMap boundary centre)

function envValue(string $key): ?string {
    static $file = null;
    $value = getenv($key);
    if ($value !== false && $value !== '') return $value;
    if ($file === null) {
        $file = [];
        foreach ([ROOT . '/.env.local', ROOT . '/.env'] as $path) {
            if (!is_file($path)) continue;
            foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) continue;
                [$k, $v] = array_map('trim', explode('=', $line, 2));
                $file[$k] ??= trim($v, "\"'");
            }
        }
    }
    return ($file[$key] ?? '') !== '' ? $file[$key] : null;
}

/** Thrown where the host has no lasting storage, such as the Vercel deployment. */
final class StorageUnavailable extends RuntimeException {}

/** Vercel functions get a read-only file system that is wiped between requests, so records would vanish. */
function storageAvailable(): bool {
    return envValue('MAPTOTABLE_DB') !== null || envValue('VERCEL') === null;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    if (!storageAvailable()) throw new StorageUnavailable('이 배포에는 기록을 남길 저장 공간이 없습니다.');
    $path = envValue('MAPTOTABLE_DB') ?? ROOT . '/storage/maptotable.sqlite';
    if (!is_dir(dirname($path))) mkdir(dirname($path), 0775, true);
    $pdo = new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $pdo->exec('PRAGMA journal_mode = WAL; PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000;');
    migrate($pdo);
    return $pdo;
}

function migrate(PDO $pdo): void {
    $pdo->exec(<<<'SQL'
        CREATE TABLE IF NOT EXISTS stories (
            id INTEGER PRIMARY KEY, label TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'pending',
            name TEXT NOT NULL DEFAULT '', food TEXT NOT NULL DEFAULT '', legacy_color TEXT NOT NULL DEFAULT '#8a8a8a',
            cover TEXT, cover_position TEXT NOT NULL DEFAULT '50% 40%', photos TEXT NOT NULL DEFAULT '[]',
            video TEXT, body TEXT NOT NULL DEFAULT '', commentary TEXT NOT NULL DEFAULT '',
            place TEXT NOT NULL DEFAULT '', lat REAL, lng REAL, updated_at TEXT
        );
        CREATE TABLE IF NOT EXISTS photos (
            id TEXT PRIMARY KEY, orientation TEXT NOT NULL, focus TEXT NOT NULL DEFAULT '50% 40%',
            alt TEXT NOT NULL DEFAULT '', created_at TEXT NOT NULL
        );
        CREATE TABLE IF NOT EXISTS records (
            id INTEGER PRIMARY KEY AUTOINCREMENT, story_id INTEGER, answers TEXT NOT NULL,
            consent TEXT NOT NULL CHECK (consent IN ('yes','no')),
            status TEXT NOT NULL DEFAULT 'new' CHECK (status IN ('new','published','hidden')),
            created_at TEXT NOT NULL, reviewed_at TEXT
        );
        CREATE INDEX IF NOT EXISTS records_status ON records(status, story_id);
        CREATE TABLE IF NOT EXISTS settings (key TEXT PRIMARY KEY, value TEXT NOT NULL);
        CREATE TABLE IF NOT EXISTS submissions (ip_hash TEXT NOT NULL, created_at INTEGER NOT NULL);
    SQL);
    if ((int)$pdo->query('SELECT COUNT(*) FROM stories')->fetchColumn() === 0) seedStories($pdo);
}

function seedStories(PDO $pdo): void {
    $seed = require ROOT . '/app/content.php';
    $insert = $pdo->prepare('INSERT INTO stories (id, label, status, name, food, legacy_color, cover, cover_position, photos, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?)');
    foreach ($seed['stories'] as $s) {
        $insert->execute([$s['id'], $s['label'], $s['status'], $s['name'], $s['food'], $s['legacyColor'], $s['cover'], $s['coverPosition'] ?? '50% 40%', json_encode($s['photos']), now()]);
    }
}

function now(): string { return (new DateTimeImmutable('now', new DateTimeZone('Asia/Seoul')))->format('Y-m-d H:i:s'); }

function storyFromRow(array $row): array {
    return [
        'id' => (int)$row['id'], 'label' => $row['label'], 'status' => $row['status'], 'name' => $row['name'], 'food' => $row['food'],
        'legacyColor' => $row['legacy_color'], 'cover' => $row['cover'] ?: null, 'coverPosition' => $row['cover_position'],
        'photos' => json_decode($row['photos'], true) ?: [], 'video' => $row['video'] ?: null, 'body' => $row['body'],
        'commentary' => $row['commentary'], 'place' => $row['place'],
        'lat' => $row['lat'] === null ? null : (float)$row['lat'], 'lng' => $row['lng'] === null ? null : (float)$row['lng'],
    ];
}

function loadStories(): array {
    return array_map('storyFromRow', db()->query('SELECT * FROM stories ORDER BY id')->fetchAll());
}

function uploadedPhotos(): array {
    $photos = [];
    foreach (db()->query('SELECT * FROM photos ORDER BY created_at')->fetchAll() as $p) {
        $photos[$p['id']] = [$p['orientation'], $p['focus'], $p['focus'], $p['alt'], 'uploads'];
    }
    return $photos;
}

function setting(string $key, string $default = ''): string {
    $stmt = db()->prepare('SELECT value FROM settings WHERE key = ?');
    $stmt->execute([$key]);
    $value = $stmt->fetchColumn();
    return $value === false ? $default : (string)$value;
}

function saveSetting(string $key, string $value): void {
    db()->prepare('INSERT INTO settings (key, value) VALUES (?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value')->execute([$key, $value]);
}

function recordCode(int $id): string { return 'MT-' . str_pad((string)$id, 4, '0', STR_PAD_LEFT); }

function recordFromRow(array $row): array {
    $row['id'] = (int)$row['id'];
    $row['story_id'] = $row['story_id'] === null ? null : (int)$row['story_id'];
    $row['answers'] = json_decode($row['answers'], true) ?: [];
    $row['code'] = recordCode($row['id']);
    return $row;
}

/** Saves a participation record. Returns the new record or throws InvalidArgumentException with a user-facing message. */
function saveRecord(?int $storyId, array $answers, string $consent, string $ipHash): array {
    $pdo = db();
    $clean = [];
    for ($i = 0; $i < 4; $i++) {
        $text = trim(str_replace("\r\n", "\n", (string)($answers[$i] ?? '')));
        if (mb_strlen($text) > RECORD_ANSWER_MAX) throw new InvalidArgumentException('한 질문의 답은 ' . number_format(RECORD_ANSWER_MAX) . '자까지 적을 수 있습니다.');
        $clean[] = $text;
    }
    if (implode('', $clean) === '') throw new InvalidArgumentException('질문 하나 이상에 답을 적어 주세요.');
    if (!in_array($consent, ['yes', 'no'], true)) throw new InvalidArgumentException('공개 여부를 선택해 주세요.');
    if ($storyId !== null) {
        $stmt = $pdo->prepare("SELECT 1 FROM stories WHERE id = ? AND status = 'published'");
        $stmt->execute([$storyId]);
        if (!$stmt->fetchColumn()) $storyId = null;
    }
    $since = time() - 3600;
    $pdo->prepare('DELETE FROM submissions WHERE created_at < ?')->execute([$since]);
    $count = $pdo->prepare('SELECT COUNT(*) FROM submissions WHERE ip_hash = ? AND created_at >= ?');
    $count->execute([$ipHash, $since]);
    if ((int)$count->fetchColumn() >= RECORD_RATE_LIMIT) throw new InvalidArgumentException('짧은 시간에 기록이 많이 들어왔습니다. 잠시 뒤에 다시 보내 주세요.');
    $pdo->beginTransaction();
    $pdo->prepare('INSERT INTO records (story_id, answers, consent, created_at) VALUES (?, ?, ?, ?)')->execute([$storyId, json_encode($clean, JSON_UNESCAPED_UNICODE), $consent, now()]);
    $id = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO submissions (ip_hash, created_at) VALUES (?, ?)')->execute([$ipHash, time()]);
    $pdo->commit();
    return ['id' => $id, 'code' => recordCode($id)];
}

function ipHash(): string {
    $salt = setting('ip_salt');
    if ($salt === '') { $salt = bin2hex(random_bytes(16)); saveSetting('ip_salt', $salt); }
    return hash('sha256', $salt . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
}

function publishedRecords(?int $storyId = null, int $limit = 50): array {
    if ($storyId === null) {
        $stmt = db()->prepare("SELECT * FROM records WHERE status = 'published' AND consent = 'yes' ORDER BY reviewed_at DESC, id DESC LIMIT ?");
        $stmt->execute([$limit]);
    } else {
        $stmt = db()->prepare("SELECT * FROM records WHERE status = 'published' AND consent = 'yes' AND story_id = ? ORDER BY reviewed_at DESC, id DESC LIMIT ?");
        $stmt->execute([$storyId, $limit]);
    }
    return array_map('recordFromRow', $stmt->fetchAll());
}

function recordsByStatus(string $status): array {
    $sql = 'SELECT * FROM records' . ($status === 'all' ? '' : ' WHERE status = :status') . ' ORDER BY id DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute($status === 'all' ? [] : ['status' => $status]);
    return array_map('recordFromRow', $stmt->fetchAll());
}

function recordCounts(): array {
    $counts = ['new' => 0, 'published' => 0, 'hidden' => 0];
    foreach (db()->query('SELECT status, COUNT(*) n FROM records GROUP BY status')->fetchAll() as $row) $counts[$row['status']] = (int)$row['n'];
    $counts['all'] = array_sum($counts);
    return $counts;
}

/** Publishing only works for records whose author chose to make them public. */
function setRecordStatus(int $id, string $status): bool {
    if (!in_array($status, ['published', 'hidden', 'new'], true)) return false;
    $sql = $status === 'published'
        ? "UPDATE records SET status = 'published', reviewed_at = ? WHERE id = ? AND consent = 'yes'"
        : 'UPDATE records SET status = ?, reviewed_at = ? WHERE id = ?';
    $stmt = db()->prepare($sql);
    $stmt->execute($status === 'published' ? [now(), $id] : [$status, now(), $id]);
    return $stmt->rowCount() === 1;
}

function deleteRecord(int $id): bool {
    $stmt = db()->prepare('DELETE FROM records WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->rowCount() === 1;
}

/**
 * Builds the consent export (공개 동의 자료) for the result report: every record in number order,
 * its consent choice, exhibition status, times and the four answers. UTF-8 with BOM so Excel reads Korean.
 * @param array<int, string> $storyLabels story id => label
 * @param array<int, string> $questionTitles
 */
function consentCsv(array $records, array $storyLabels, array $questionTitles): string {
    $labels = ['new' => '새 기록', 'published' => '전시 중', 'hidden' => '내림'];
    // A cell starting with = + - @ (or tab/CR) would run as a formula in spreadsheet apps.
    $cell = fn(string $v) => preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
    $out = fopen('php://temp', 'w+');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, array_merge(['기록 번호', '들어온 이야기', '공개 여부', '전시 상태', '작성 시각', '검토 시각'], $questionTitles), ',', '"', '');
    usort($records, fn($a, $b) => $a['id'] <=> $b['id']);
    foreach ($records as $r) {
        $row = [
            $r['code'], $r['story_id'] ? ($storyLabels[$r['story_id']] ?? '이야기 ' . $r['story_id']) : '전시 전체',
            $r['consent'] === 'yes' ? '공개 동의' : '공개하지 않음', $labels[$r['status']] ?? $r['status'],
            $r['created_at'], $r['reviewed_at'] ?? '',
        ];
        foreach (array_keys($questionTitles) as $i) $row[] = (string)($r['answers'][$i] ?? '');
        fputcsv($out, array_map($cell, $row), ',', '"', '');
    }
    rewind($out);
    $csv = stream_get_contents($out);
    fclose($out);
    return $csv;
}

function contactText(): string { return trim(setting('contact')); }

function publicBaseUrl(): string {
    $saved = rtrim(trim(setting('public_url')), '/');
    if ($saved !== '') return $saved;
    $https = ($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off';
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? '127.0.0.1:8080');
}
