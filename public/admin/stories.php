<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/admin.php';
requireAdmin();
$records = [];
foreach (db()->query("SELECT story_id, COUNT(*) n FROM records WHERE status = 'published' GROUP BY story_id")->fetchAll() as $row) $records[(int)$row['story_id']] = (int)$row['n'];
adminHead('이야기 콘텐츠', 'stories');
$mark = fn(bool $ok) => $ok ? '<span class="admin-check">있음</span>' : '<span class="admin-muted">없음</span>';
?>
<div class="admin-title"><h1>이야기 콘텐츠</h1><p>주민 이야기 6건의 사진, 영상, 원고, 해설, 지도 위치를 넣고 공개 상태를 바꿉니다. 공개하려면 대표 사진이 있어야 합니다.</p></div>
<div class="admin-table-wrap"><table class="admin-table">
    <thead><tr><th scope="col">이야기</th><th scope="col">이름</th><th scope="col">상태</th><th scope="col">사진</th><th scope="col">영상</th><th scope="col">원고</th><th scope="col">해설</th><th scope="col">지도 위치</th><th scope="col">전시 중인 참여 기록</th><th scope="col"><span class="sr-only">작업</span></th></tr></thead>
    <tbody><?php foreach ($content['stories'] as $s): ?><tr>
        <th scope="row"><?= e($s['label']) ?></th><td><?= $s['name'] !== '' ? e($s['name']) : '<span class="admin-muted">미정</span>' ?></td>
        <td><span class="admin-badge <?= $s['status'] === 'published' ? 'admin-badge--published' : 'admin-badge--hidden' ?>"><?= $s['status'] === 'published' ? '공개' : '준비 중' ?></span></td>
        <td><?= count($s['photos']) ?>장</td><td><?= $mark((bool)$s['video']) ?></td><td><?= $mark(trim($s['body']) !== '') ?></td><td><?= $mark(trim($s['commentary']) !== '') ?></td><td><?= $mark($s['lat'] !== null) ?></td><td><?= $records[$s['id']] ?? 0 ?>건</td>
        <td class="admin-row-actions"><a class="button button--outline" href="/admin/story.php?id=<?= $s['id'] ?>">고치기</a><?php if ($s['status'] === 'published'): ?><a class="text-link" href="/story.html?id=<?= $s['id'] ?>" target="_blank" rel="noopener">보기</a><?php endif; ?></td>
    </tr><?php endforeach; ?></tbody>
</table></div>
<?php adminFoot(); ?>
