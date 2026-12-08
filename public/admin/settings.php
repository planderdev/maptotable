<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/admin.php';
requireAdmin();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    checkCsrf();
    $contact = mb_substr(trim((string)($_POST['contact'] ?? '')), 0, 120);
    $url = rtrim(trim((string)($_POST['public_url'] ?? '')), '/');
    if ($url !== '' && !preg_match('#^https?://[^\s/]+$#', $url)) {
        flash('전시 주소는 https://example.com 처럼 경로 없이 적어 주세요.', 'error');
        redirectTo('/admin/settings.php');
    }
    saveSetting('contact', $contact);
    saveSetting('public_url', $url);
    flash('설정을 저장했습니다.');
    redirectTo('/admin/settings.php');
}
adminHead('설정', 'settings');
?>
<div class="admin-title"><h1>설정</h1></div>
<form method="post" class="admin-form"><?= csrfField() ?>
    <fieldset class="admin-panel"><legend>정정과 삭제 요청 창구</legend>
        <label for="contact">연락 방법</label><input class="admin-input" id="contact" name="contact" maxlength="120" value="<?= e(contactText()) ?>" placeholder="예: 이메일 주소나 카카오톡 채널 이름">
        <p class="admin-help">전시 화면 아래쪽과 참여 입력의 공개 여부 단계, 기록을 보낸 뒤의 화면에 그대로 나옵니다. 비워 두면 "문의 창구는 정해지는 대로 넣습니다"가 나옵니다. 요청이 오면 참여 기록 화면에서 기록 번호로 찾아 내리거나 지웁니다.</p>
    </fieldset>
    <fieldset class="admin-panel"><legend>전시 주소</legend>
        <label for="public_url">QR에 넣을 주소</label><input class="admin-input" id="public_url" name="public_url" inputmode="url" value="<?= e(setting('public_url')) ?>" placeholder="https://">
        <p class="admin-help">비워 두면 지금 접속한 주소(<?= e(publicBaseUrl()) ?>)를 씁니다. 실제 배포 주소가 정해지면 넣어 주세요.</p>
    </fieldset>
    <div class="admin-submit"><button class="button button--primary" type="submit">저장하기</button></div>
</form>
<?php adminFoot(); ?>
