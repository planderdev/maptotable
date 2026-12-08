<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/admin.php';
requireAdmin();

$tab = $_GET['status'] ?? 'new';
if (!in_array($tab, ['new', 'published', 'hidden', 'all'], true)) $tab = 'new';
$query = strtoupper(trim((string)($_GET['q'] ?? '')));

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    checkCsrf();
    $id = (int)($_POST['id'] ?? 0);
    $code = recordCode($id);
    switch ($_POST['action'] ?? '') {
        case 'publish':
            setRecordStatus($id, 'published') ? flash($code . ' 기록을 전시에 등록했습니다.') : flash($code . ' 기록은 공개에 동의하지 않아 등록할 수 없습니다.', 'error');
            break;
        case 'hide':
            if (setRecordStatus($id, 'hidden')) flash($code . ' 기록을 전시에 올리지 않는 상태로 두었습니다.');
            break;
        case 'restore':
            if (setRecordStatus($id, 'new')) flash($code . ' 기록을 새 기록으로 되돌렸습니다.');
            break;
        case 'delete':
            if (deleteRecord($id)) flash($code . ' 기록을 지웠습니다.');
            break;
    }
    redirectTo('/admin/records.php?' . http_build_query(['status' => $tab]));
}

$records = recordsByStatus($tab);
if ($query !== '') {
    $records = array_values(array_filter(recordsByStatus('all'), fn($r) => $r['code'] === $query || str_contains($r['code'], $query)));
}
$counts = recordCounts();
adminHead('참여 기록', 'records');
?>
<div class="admin-title"><h1>참여 기록</h1><p>공개에 동의한 기록만 전시에 등록할 수 있습니다. 고치거나 지워 달라는 요청이 오면 기록 번호로 찾아 내리거나 지웁니다.</p></div>
<div class="admin-toolbar">
    <nav class="admin-tabs" aria-label="기록 상태"><?php foreach (['new' => '새 기록', 'published' => '전시 중', 'hidden' => '내림', 'all' => '모두'] as $key => $label): ?><a href="?status=<?= $key ?>" <?= $tab === $key && $query === '' ? 'aria-current="page"' : '' ?>><?= $label ?> <span><?= $counts[$key] ?></span></a><?php endforeach; ?></nav>
    <form class="admin-search" method="get"><label class="sr-only" for="q">기록 번호로 찾기</label><input class="admin-input" id="q" name="q" placeholder="기록 번호 MT-0001" value="<?= e($query) ?>"><button class="button button--outline" type="submit">찾기</button></form>
</div>
<p class="admin-export"><a class="button button--outline" href="/admin/export.php" download>공개 동의 자료 내려받기 (CSV)</a><span class="admin-help">모든 기록의 번호, 들어온 이야기, 공개 여부, 전시 상태, 작성 시각, 검토 시각, 답을 한 파일로 받습니다. 결과보고서의 공개 동의 자료에 씁니다.</span></p>
<?php if (!$records): ?>
    <div class="empty-state"><div><h3><?= $query !== '' ? e($query) . ' 기록이 없습니다.' : '이 상태의 기록이 없습니다.' ?></h3><p>참여 입력에서 보낸 기록이 여기에 쌓입니다.</p></div></div>
<?php else: ?>
<ol class="admin-records">
<?php foreach ($records as $r): $story = $r['story_id'] ? storyById($r['story_id']) : null; ?>
    <li class="admin-record admin-record--<?= e($r['status']) ?>">
        <div class="admin-record-head"><strong><?= e($r['code']) ?></strong><span class="admin-badge admin-badge--<?= e($r['status']) ?>"><?= e(STATUS_LABELS[$r['status']]) ?></span><span class="admin-badge <?= $r['consent'] === 'yes' ? 'admin-badge--yes' : 'admin-badge--no' ?>"><?= $r['consent'] === 'yes' ? '공개 동의' : '공개하지 않음' ?></span><span><?= e($story['label'] ?? '전시 전체') ?></span><time><?= e($r['created_at']) ?></time></div>
        <dl><?php foreach ($content['questions'] as $i => $q): ?><dt><?= e($q['title']) ?></dt><dd><?= ($r['answers'][$i] ?? '') !== '' ? nl2br(e($r['answers'][$i]), false) : '<span class="admin-muted">적지 않음</span>' ?></dd><?php endforeach; ?></dl>
        <div class="admin-actions">
            <?php if ($r['consent'] === 'yes' && $r['status'] !== 'published'): ?><form method="post"><?= csrfField() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="button button--primary" name="action" value="publish">전시에 등록</button></form><?php endif; ?>
            <?php if ($r['status'] === 'published'): ?><form method="post"><?= csrfField() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="button button--outline" name="action" value="hide">전시에서 내리기</button></form><?php endif; ?>
            <?php if ($r['status'] === 'hidden'): ?><form method="post"><?= csrfField() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="button button--outline" name="action" value="restore">새 기록으로 되돌리기</button></form><?php endif; ?>
            <?php if ($r['status'] === 'new'): ?><form method="post"><?= csrfField() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="button button--outline" name="action" value="hide">등록하지 않음</button></form><?php endif; ?>
            <form method="post" data-confirm="<?= e($r['code']) ?> 기록을 지웁니다. 지운 기록은 되살릴 수 없습니다."><?= csrfField() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="button button--danger" name="action" value="delete">지우기</button></form>
        </div>
    </li>
<?php endforeach; ?>
</ol>
<?php endif; ?>
<?php adminFoot(); ?>
