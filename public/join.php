<?php
require_once __DIR__ . '/../app/bootstrap.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$from = storyById($id);
if ($from && ($from['status'] !== 'published' || !$from['cover'])) $from = null;
// Without JavaScript the form posts to the API, which redirects back here with the record number or an error.
$saved = preg_match('/^MT-\d{4,}$/', (string)($_GET['saved'] ?? '')) ? $_GET['saved'] : null;
$error = $saved ? null : mb_substr(trim((string)($_GET['error'] ?? '')), 0, 120);
$contact = safeContact();
$back = $from ? '/story.html?id=' . $from['id'] : '/index.html#list';
head('나의 음식 기억 기록하기', 'join'); siteHeader();
?>
<main id="main" class="join-page container">
    <aside class="join-sidebar"><a class="text-link" href="<?= $from ? '/story.html?id=' . $from['id'] : '/index.html#join' ?>"><?= $from ? '이야기로 돌아가기' : '전시로 돌아가기' ?></a><h1 data-aos="fade-up">나의 음식<br>기억을 기록해<br>주세요.</h1><?php if ($from): ?><div class="join-context" data-aos="fade" data-aos-delay="50"><?php photo($from['cover'], '', false, $from['coverPosition']); ?><span><?= e($from['label']) ?>에 남기는 기록</span></div><?php endif; ?><p class="demo-notice"><span><?php if ($storeReady): ?>이름이나 연락처는 받지 않습니다.<br>보낸 기록은 운영자만 봅니다. 공개에 동의한 기록만 운영자가 검토한 뒤 전시에 등록합니다.<?php else: ?>이 주소는 화면을 미리 보는 곳입니다.<br>여기서 보낸 내용은 저장되지 않습니다. 운영 주소에서는 저장되고 운영자가 검토합니다.<?php endif; ?></span></p></aside>
    <div class="join-form-wrap">
        <?php if ($saved): ?>
        <section class="join-step join-done join-done--static"><h2>기록을 남겼습니다.</h2><p class="join-code">기록 번호 <strong><?= e($saved) ?></strong></p><p>고치거나 지워 달라고 요청할 때 이 번호를 알려 주세요.<?= $contact !== '' ? ' 요청 창구: ' . e($contact) : '' ?></p><div class="form-actions"><?php button('다른 기억 기록하기', '/join.html' . ($from ? '?id=' . $from['id'] : ''), 'outline'); ?></div><a class="text-link" href="<?= $back ?>"><?= $from ? '이야기로 돌아가기' : '목록으로 돌아가기' ?></a></section>
        <?php else: ?>
        <?php if ($error): ?><p class="form-alert" role="alert"><?= e($error) ?></p><?php endif; ?>
        <div class="join-progress" aria-label="참여 진행"><ol><?php foreach ([...array_column($content['questions'], 'title'), '공개 동의'] as $i => $label): ?><li <?= $i === 0 ? 'aria-current="step"' : '' ?>><span><?= $i + 1 ?></span><span class="sr-only"><?= e($label) ?></span></li><?php endforeach; ?></ol><p class="join-progress-text" aria-live="polite">1 / 5</p></div>
        <form class="join-form" method="post" action="/api/records.php" data-story="<?= $from['id'] ?? '' ?>">
            <input type="hidden" name="story" value="<?= $from['id'] ?? '' ?>">
            <div class="form-trap" aria-hidden="true"><label for="website">이 칸은 비워 두세요</label><input id="website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
        <?php foreach ($content['questions'] as $i => $q): ?>
            <section class="join-step" data-step="<?= $i ?>"><h2 tabindex="-1"><?= e($q['ask']) ?></h2><p class="join-question-type"><?= e($q['title']) ?></p><?php textareaField($i, $q['ask'], 'maxlength="' . RECORD_ANSWER_MAX . '"'); ?><div class="form-actions"><?php if ($i): button('이전', null, 'outline', '', 'data-step-back'); endif; button('다음', null, 'primary', '', 'data-step-next'); ?></div></section>
        <?php endforeach; ?>
            <section class="join-step" data-step="4"><h2 tabindex="-1">공개 여부를 선택해 주세요.</h2><p class="join-question-type">이름이나 연락처는 받지 않습니다.</p><?php consentChoice(); ?><p class="consent-note">공개에 동의한 기록만 운영자가 검토한 뒤 전시에 등록합니다. 고치거나 지워 달라는 요청은 보낸 뒤에 받는 기록 번호와 함께 운영자에게 알려 주세요.<?= $contact !== '' ? ' 요청 창구: ' . e($contact) : '' ?></p><p class="field-error form-status" role="alert" hidden></p><div class="form-actions"><?php button('이전', null, 'outline', '', 'data-step-back'); button('기록 보내기', null, 'primary', '', 'data-form-finish'); ?></div><noscript><button class="button button--primary" type="submit">기록 보내기</button></noscript></section>
            <section class="join-step join-done" data-step="done"><h2 tabindex="-1">기록을 남겼습니다.</h2><p class="join-code">기록 번호 <strong data-record-code></strong></p><p data-consent-message></p><p>고치거나 지워 달라고 요청할 때 이 번호를 알려 주세요.<?= $contact !== '' ? ' 요청 창구: ' . e($contact) : '' ?></p><div class="join-recap"></div><div class="form-actions"><?php button('작성 내용 내려받기', null, 'outline', '', 'data-export'); button('다른 기억 기록하기', '/join.html' . ($from ? '?id=' . $from['id'] : ''), 'primary'); ?></div><a class="text-link" href="<?= $back ?>"><?= $from ? '이야기로 돌아가기' : '목록으로 돌아가기' ?></a></section>
        </form><noscript><style>.form-actions{display:none}</style><p class="demo-notice">JavaScript가 꺼져 있어 모든 질문을 한 화면에 표시합니다. 마지막의 기록 보내기 단추로 보낼 수 있습니다.</p></noscript>
        <?php endif; ?>
    </div>
</main>
<?php footer(); ?>
