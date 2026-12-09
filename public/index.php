<?php
require_once __DIR__ . '/../app/bootstrap.php';
// LIKING home: five foodtellers. Scrolling changes the person; the photo opens that person's foodtelling story.
// Text comes from the client's file 홈페이지 넣을 텍스트.docx. Headline and group photo first: client request (2026-12-09).
head('푸드텔러', 'liking', null, 'LIKING', '푸드텔링으로 사람과 문화를 연결하고 더 나은 라이프스타일을 디자인 합니다.');
siteHeader();
$archive = storyById(1);
?>
<main id="main" class="liking">
    <section class="liking-intro" id="top" aria-labelledby="liking-title">
        <figure class="liking-group"><?php likingImg('group', '앞치마를 입고 라이킹의 L자 손동작을 한 푸드텔러들', '100vw', '', true); ?></figure>
        <div class="liking-intro-copy container">
            <p class="liking-kicker">LIKING FOODTELLERS</p>
            <h1 id="liking-title">푸드텔링으로 사람과 문화를 연결하고<br>더 나은 라이프스타일을 <span class="nowrap">디자인 합니다.</span></h1>
        </div>
    </section>

    <section class="tellers-stage" id="tellers" aria-label="푸드텔러" data-tellers style="--teller-count: <?= count($tellers) ?>">
        <div class="tellers-sticky">
            <ol class="tellers-list">
                <?php foreach ($tellers as $i => $t): ?>
                <li class="teller-slide <?= $i === 0 ? 'is-active' : '' ?>" id="teller-slide-<?= $t['id'] ?>" data-teller="<?= $t['id'] ?>">
                    <a class="teller-photo" href="/foodteller.html?id=<?= $t['id'] ?>" data-open-teller="<?= $t['id'] ?>" aria-label="<?= e($t['name']) ?>의 푸드텔링 스토리 보기">
                        <?php likingImg('teller-' . $t['id'], $t['name'] . ' 푸드텔러의 프로필 사진', '(max-width: 767px) 72vw, 38vw', '', $i === 0); ?>
                        <span class="teller-photo-cue" aria-hidden="true">스토리 보기 <?= icon('arrow-up-right') ?></span>
                    </a>
                    <span class="teller-bignum" aria-hidden="true"><?= e($t['number']) ?></span>
                    <div class="teller-copy">
                        <p class="teller-number">FOODTELLER <?= e($t['number']) ?> <span>/ <?= sprintf('%02d', count($tellers)) ?></span></p>
                        <h2 class="teller-food"><?= e($t['food']) ?><?php if ($t['foodEn'] !== ''): ?><span><?= e($t['foodEn']) ?></span><?php endif; ?></h2>
                        <p class="teller-name"><?= e($t['name']) ?><span><?= e($t['origin']) ?></span></p>
                        <p class="teller-title"><?= e($t['title']) ?></p>
                        <blockquote class="teller-quote"><p><?= e($t['quote']) ?></p></blockquote>
                        <a class="button button--liking teller-more" href="/foodteller.html?id=<?= $t['id'] ?>" data-open-teller="<?= $t['id'] ?>">스토리 읽기 <?= icon('arrow-right') ?></a>
                    </div>
                </li>
                <?php endforeach; ?>
            </ol>
            <nav class="tellers-index" aria-label="푸드텔러 고르기">
                <?php foreach ($tellers as $i => $t): ?><a href="#teller-step-<?= $t['id'] ?>" data-teller-jump="<?= $t['id'] ?>" <?= $i === 0 ? 'aria-current="true"' : '' ?>><span><?= e($t['number']) ?></span><?= e($t['name']) ?></a><?php endforeach; ?>
            </nav>
        </div>
        <div class="tellers-steps" aria-hidden="true"><?php foreach ($tellers as $t): ?><div class="teller-step" id="teller-step-<?= $t['id'] ?>" data-step="<?= $t['id'] ?>"></div><?php endforeach; ?></div>
    </section>

    <?php if (is_file(ROOT . '/public/media/liking/video/liking-film.mp4')): ?>
    <section class="liking-film container" id="film" aria-labelledby="film-title">
        <div class="liking-film-frame" data-aos="fade-up"><video class="liking-film-video" src="/media/liking/video/liking-film.mp4" <?= is_file(ROOT . '/public/media/liking/video/liking-film.jpg') ? 'poster="/media/liking/video/liking-film.jpg"' : '' ?> muted loop playsinline controls preload="none" data-film-autoplay aria-label="라이킹 영상"></video></div>
    </section>
    <?php endif; ?>

    <section class="liking-archive container" aria-labelledby="archive-title">
        <div class="liking-archive-copy" data-aos="fade-up">
            <p class="liking-kicker">SINCHON ARCHIVE</p>
            <h2 id="archive-title">신촌 아카이빙</h2>
            <p>Map to Table. 신촌리 마을 이야기를 음식을 통해 전달합니다.</p>
            <a class="button button--liking" href="/sinchon.html">신촌 아카이빙 보기 <?= icon('arrow-right') ?></a>
        </div>
        <?php if ($archive && $archive['cover']): ?><a class="liking-archive-photo" href="/sinchon.html" tabindex="-1" aria-hidden="true" data-aos="fade"><?php photo($archive['cover'], '', false, $archive['coverPosition'], '(max-width: 767px) 92vw, 50vw'); ?></a><?php endif; ?>
    </section>

    <?php foreach ($tellers as $t): ?>
    <dialog class="teller-dialog" id="teller-<?= $t['id'] ?>" aria-labelledby="teller-<?= $t['id'] ?>-name">
        <div class="teller-dialog-bar"><span class="liking-logo" aria-hidden="true"></span><button class="icon-button teller-dialog-close" type="button" data-close-teller aria-label="스토리 닫기"><?= icon('x') ?></button></div>
        <?php tellerStory($t, true); ?>
    </dialog>
    <?php endforeach; ?>
</main>
<script defer src="/assets/liking.js"></script>
<?php footer('LIKING', '/index.html'); ?>
