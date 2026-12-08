<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/admin.php';
requireAdmin();
$base = publicBaseUrl();
$isLocal = (bool)preg_match('#//(127\.0\.0\.1|localhost|\[::1\])(:\d+)?$#', $base);
$codes = [['name' => 'map-to-table-전시', 'title' => '전시 첫 화면', 'url' => $base . '/', 'note' => '현장 안내판과 리플릿에 씁니다.']];
foreach ($content['stories'] as $s) {
    $codes[] = ['name' => 'map-to-table-참여-' . sprintf('%02d', $s['id']), 'title' => $s['label'] . ' 참여 입력', 'url' => $base . '/join.html?id=' . $s['id'],
        'note' => $s['status'] === 'published' ? '이 이야기에 남기는 기록으로 저장됩니다.' : '아직 준비 중이라 지금은 전시 전체에 남기는 기록으로 열립니다. 공개하면 이 이야기로 이어집니다.'];
}
adminHead('QR', 'qr');
?>
<div class="admin-title"><h1>QR</h1><p>휴대폰 카메라로 찍으면 아래 주소가 열립니다. 이야기 6건의 참여 주소는 그 이야기에 남기는 기록으로 저장됩니다.</p></div>
<?php if ($isLocal): ?><p class="admin-flash admin-flash--error">지금 주소(<?= e($base) ?>)는 이 컴퓨터에서만 열립니다. 배포 주소가 정해지면 <a href="/admin/settings.php">설정</a>에 넣은 뒤 QR을 내려받아 주세요.</p><?php endif; ?>
<ul class="admin-qr-grid">
<?php foreach ($codes as $code): ?>
    <li class="admin-panel admin-qr" data-qr="<?= e($code['url']) ?>" data-name="<?= e($code['name']) ?>">
        <h2><?= e($code['title']) ?></h2>
        <div class="admin-qr-image" aria-hidden="true"></div>
        <p class="admin-qr-url"><a href="<?= e($code['url']) ?>" target="_blank" rel="noopener"><?= e($code['url']) ?></a></p>
        <p class="admin-help"><?= e($code['note']) ?></p>
        <div class="admin-actions"><button class="button button--outline" type="button" data-qr-download="png">PNG 내려받기</button><button class="button button--outline" type="button" data-qr-download="svg">SVG 내려받기</button></div>
    </li>
<?php endforeach; ?>
</ul>
<script defer src="/assets/vendor/qrcode.js"></script>
<?php adminFoot(); ?>
