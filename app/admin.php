<?php
declare(strict_types=1);
// Operator area: sign-in, CSRF, layout and media uploads. The password hash comes from
// MAPTOTABLE_ADMIN_PASSWORD_HASH (server environment or .env.local), never from the repository.
require_once __DIR__ . '/bootstrap.php';

if (!$storeReady) {
    http_response_code(503);
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    echo '<!doctype html><html lang="ko"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>운영자 화면 | MAP TO TABLE</title><link rel="stylesheet" href="/assets/styles.php"><link rel="stylesheet" href="/assets/admin.css"></head><body class="admin-body"><main class="admin-main"><section class="admin-login"><h1>운영자 화면</h1><p>이 배포에는 기록과 사진을 남길 저장 공간이 없어서 운영자 화면을 쓸 수 없습니다. 운영자 화면은 PHP 호스팅이나 로컬 서버에서 씁니다. 자세한 내용은 저장소의 README에 있습니다.</p><a class="text-link" href="/index.html">전시로 돌아가기</a></section></main></body></html>';
    exit;
}

const ADMIN_IDLE_SECONDS = 8 * 3600;
const PHOTO_MAX_BYTES = 30 * 1024 * 1024;
const VIDEO_MAX_BYTES = 500 * 1024 * 1024;
const STATUS_LABELS = ['new' => '새 기록', 'published' => '전시 중', 'hidden' => '내림'];

function adminSession(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = ($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off';
    session_name('mtt_admin');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
    session_start();
    if (isset($_SESSION['seen']) && time() - $_SESSION['seen'] > ADMIN_IDLE_SECONDS) { $_SESSION = []; session_regenerate_id(true); }
    $_SESSION['seen'] = time();
}

function adminPasswordHash(): ?string { return envValue('MAPTOTABLE_ADMIN_PASSWORD_HASH'); }
function isAdmin(): bool { adminSession(); return ($_SESSION['admin'] ?? false) === true; }

function requireAdmin(): void {
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    if (!isAdmin()) { header('Location: /admin/', true, 303); exit; }
}

function csrfToken(): string {
    adminSession();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
function csrfField(): string { return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">'; }
function checkCsrf(): void {
    if (!hash_equals(csrfToken(), (string)($_POST['csrf'] ?? ''))) { http_response_code(400); exit('요청이 만료되었습니다. 화면을 새로 열어 다시 시도해 주세요.'); }
}

function loginThrottleKey(): string { return 'login_fail:' . substr(ipHash(), 0, 32); }
function loginLocked(): bool {
    $state = json_decode(setting(loginThrottleKey(), '{}'), true) ?: [];
    return ($state['count'] ?? 0) >= 10 && time() - ($state['since'] ?? 0) < 900;
}
function attemptLogin(string $password): bool {
    $hash = adminPasswordHash();
    if (!$hash || loginLocked()) return false;
    if (password_verify($password, $hash)) {
        saveSetting(loginThrottleKey(), '{}');
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        return true;
    }
    $state = json_decode(setting(loginThrottleKey(), '{}'), true) ?: [];
    if (time() - ($state['since'] ?? 0) >= 900) $state = ['count' => 0, 'since' => time()];
    $state['count']++;
    saveSetting(loginThrottleKey(), json_encode($state));
    sleep(1);
    return false;
}

function flash(?string $message = null, string $type = 'ok'): ?array {
    adminSession();
    if ($message !== null) { $_SESSION['flash'] = [$type, $message]; return null; }
    $value = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
    return $value;
}
function redirectTo(string $path): never { header('Location: ' . $path, true, 303); exit; }

function adminHead(string $title, string $active = ''): void {
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    $counts = isAdmin() ? recordCounts() : null;
    ?><!doctype html><html lang="ko"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title><?= e($title) ?> | MAP TO TABLE 운영</title><link rel="icon" href="/assets/favicon.svg" type="image/svg+xml"><link rel="stylesheet" href="/assets/styles.php"><link rel="stylesheet" href="/assets/admin.css"><script defer src="/assets/admin.js"></script></head><body class="admin-body">
    <header class="admin-header"><a class="admin-brand" href="/admin/records.php">MAP TO TABLE <span>운영</span></a><?php if ($counts !== null): ?><nav class="admin-nav" aria-label="운영 메뉴"><?php foreach (['records' => ['/admin/records.php', '참여 기록'], 'stories' => ['/admin/stories.php', '이야기 콘텐츠'], 'qr' => ['/admin/qr.php', 'QR'], 'settings' => ['/admin/settings.php', '설정']] as $key => [$href, $label]): ?><a href="<?= $href ?>" <?= $active === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?><?php if ($key === 'records' && $counts['new']): ?><span class="admin-count" aria-label="새 기록 <?= $counts['new'] ?>건"><?= $counts['new'] ?></span><?php endif; ?></a><?php endforeach; ?><a href="/index.html" target="_blank" rel="noopener">전시 보기</a></nav><form method="post" action="/admin/logout.php" class="admin-logout"><?= csrfField() ?><button type="submit" class="button button--outline">나가기</button></form><?php endif; ?></header>
    <main class="admin-main" id="main"><?php if ($f = flash()): ?><p class="admin-flash admin-flash--<?= e($f[0]) ?>" role="status"><?= e($f[1]) ?></p><?php endif;
}
function adminFoot(): void { ?></main></body></html><?php }

function newId(string $prefix): string { return $prefix . date('ymd') . bin2hex(random_bytes(4)); }

function uploadError(array $file, int $max, string $what): ?string {
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) return $what . ' 파일이 서버의 업로드 한도보다 큽니다.';
    if ($file['error'] !== UPLOAD_ERR_OK) return $what . ' 파일을 받지 못했습니다. 다시 올려 주세요.';
    if ($file['size'] > $max) return $what . ' 파일은 ' . round($max / 1048576) . 'MB까지 올릴 수 있습니다.';
    return null;
}

/** Saves an uploaded photo as a 2400px JPEG plus an 800px copy and registers it. Returns the photo id. */
function storeUploadedPhoto(array $file, string $alt): string {
    if ($error = uploadError($file, PHOTO_MAX_BYTES, '사진')) throw new InvalidArgumentException($error);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $image = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($file['tmp_name']),
        'image/png' => @imagecreatefrompng($file['tmp_name']),
        'image/webp' => @imagecreatefromwebp($file['tmp_name']),
        default => throw new InvalidArgumentException('사진은 JPG, PNG, WebP 파일만 올릴 수 있습니다.'),
    };
    if (!$image) throw new InvalidArgumentException('사진 파일을 읽지 못했습니다.');
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $orientation = (int)(@exif_read_data($file['tmp_name'])['Orientation'] ?? 1);
        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
        if ($angle) $image = imagerotate($image, $angle, 0);
    }
    $id = newId('up');
    $dir = ROOT . '/public/uploads';
    if (!is_dir($dir . '/s')) mkdir($dir . '/s', 0775, true);
    foreach ([[$dir . '/' . $id . '.jpg', 2400], [$dir . '/s/' . $id . '.jpg', 800]] as [$path, $edge]) {
        $w = imagesx($image); $h = imagesy($image);
        $scale = min(1, $edge / max($w, $h));
        $nw = max(1, (int)round($w * $scale)); $nh = max(1, (int)round($h * $scale));
        // imagecopyresampled works on every GD build; imagescale's bicubic mode fails on some.
        $copy = imagecreatetruecolor($nw, $nh);
        imagefill($copy, 0, 0, imagecolorallocate($copy, 255, 255, 255));
        if (!imagecopyresampled($copy, $image, 0, 0, 0, 0, $nw, $nh, $w, $h) || !imagejpeg($copy, $path, 85)) throw new RuntimeException('사진을 저장하지 못했습니다.');
    }
    $orientation = imagesy($image) > imagesx($image) ? 'P' : 'L';
    db()->prepare('INSERT INTO photos (id, orientation, alt, created_at) VALUES (?, ?, ?, ?)')->execute([$id, $orientation, $alt, now()]);
    return $id;
}

/** Stores an uploaded MP4 or WebM and returns its public path. */
function storeUploadedVideo(array $file, int $storyId): string {
    if ($error = uploadError($file, VIDEO_MAX_BYTES, '영상')) throw new InvalidArgumentException($error);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext = ['video/mp4' => 'mp4', 'video/webm' => 'webm'][$mime] ?? null;
    if (!$ext) throw new InvalidArgumentException('영상은 MP4나 WebM 파일만 올릴 수 있습니다. 다른 형식은 MP4로 바꿔 올려 주세요.');
    $dir = ROOT . '/public/uploads/video';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $name = 'story' . $storyId . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) throw new RuntimeException('영상을 저장하지 못했습니다.');
    return '/uploads/video/' . $name;
}

function removeUploadedVideo(?string $path): void {
    if ($path && preg_match('#^/uploads/video/[A-Za-z0-9._-]+$#', $path) && is_file(ROOT . '/public' . $path)) unlink(ROOT . '/public' . $path);
}

/** Normalises $_FILES['x'] with multiple files into a list. */
function uploadedList(string $field): array {
    $files = $_FILES[$field] ?? null;
    if (!$files || !is_array($files['name'])) return [];
    $list = [];
    foreach ($files['name'] as $i => $name) {
        if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
        $list[] = ['name' => $name, 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]];
    }
    return $list;
}
