<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/admin.php';
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
if (isAdmin()) redirectTo('/admin/records.php');

$error = null;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    checkCsrf();
    if (!adminPasswordHash()) $error = '운영자 비밀번호가 아직 설정되지 않았습니다.';
    elseif (loginLocked()) $error = '비밀번호가 여러 번 틀려 15분 동안 들어올 수 없습니다.';
    elseif (attemptLogin((string)($_POST['password'] ?? ''))) redirectTo('/admin/records.php');
    else $error = '비밀번호가 맞지 않습니다.';
}
adminHead('들어가기');
?>
<section class="admin-login">
    <h1>운영자 화면</h1>
    <p>참여 기록을 검토해 전시에 등록하고, 주민 이야기를 채우는 곳입니다.</p>
    <?php if (!adminPasswordHash()): ?>
        <div class="admin-panel admin-panel--warn"><h2>비밀번호를 먼저 설정해 주세요.</h2><p>저장소 폴더에서 <code>php tools/admin-password.php</code>를 실행하면 비밀번호 해시가 나옵니다. 그 한 줄을 서버 환경 변수나 저장소의 <code>.env.local</code> 파일에 <code>MAPTOTABLE_ADMIN_PASSWORD_HASH</code>로 넣어 주세요.</p></div>
    <?php else: ?>
        <form method="post" class="admin-form admin-login-form"><?= csrfField() ?>
            <label for="password">비밀번호</label><input class="admin-input" type="password" id="password" name="password" autocomplete="current-password" required autofocus>
            <?php if ($error): ?><p class="field-error" role="alert"><?= e($error) ?></p><?php endif; ?>
            <button class="button button--primary" type="submit">들어가기</button>
        </form>
    <?php endif; ?>
</section>
<?php adminFoot(); ?>
