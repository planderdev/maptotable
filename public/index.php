<?php
require_once __DIR__ . '/../app/bootstrap.php';
head('제주 신촌 주민의 음식 이야기', 'home', '64A9115');
siteHeader();
?>
<main id="main">
    <div class="opening" id="top">
        <section class="hero hero--immersive" aria-label="주민의 음식 이야기 전시">
            <div class="hero-visual hero-slider swiper" tabindex="0" role="region" aria-roledescription="캐러셀" aria-label="주민 사진 슬라이드"><div class="swiper-wrapper">
                <?php foreach ($content['sequence'] as $i => $image): $owner = ownerOf($image); ?>
                    <figure class="hero-scene swiper-slide <?= $i === 0 ? 'is-active' : '' ?>" data-owner="<?= $owner['id'] ?>" data-photo="<?= e($image) ?>"><?php photo($image, '', $i === 0, null, '100vw'); ?></figure>
                <?php endforeach; ?>
            </div></div>
            <div class="hero-shade" aria-hidden="true"></div>
            <div class="hero-content">
                <h1 class="hero-title"><span>MAP</span> <span>TO</span> <span>TABLE</span></h1>
                <p class="hero-subcopy">제주 신촌의 음식, 삶, 기억을 담은 온라인 전시.</p>
                <div class="hero-footer"><div class="hero-progress" role="progressbar" aria-label="히어로 사진 진행" aria-valuemin="1" aria-valuemax="<?= count($content['sequence']) ?>" aria-valuenow="1"><span class="hero-progress-fill"></span></div><div class="hero-controls"><span class="hero-count" aria-live="polite" aria-atomic="true">1 / <?= count($content['sequence']) ?></span><button class="icon-button hero-autoplay" type="button" aria-label="히어로 자동재생 일시정지" hidden><span data-hero-pause><?= icon('pause') ?></span><span data-hero-play hidden><?= icon('play') ?></span></button><button class="icon-button hero-prev" type="button" aria-label="히어로 이전 사진" disabled><?= icon('arrow-left') ?></button><button class="icon-button hero-next" type="button" aria-label="히어로 다음 사진"><?= icon('arrow-right') ?></button></div></div>
            </div>
        </section>
    </div>
    <section class="intro-narrative" id="say" aria-labelledby="intro-title">
        <div class="intro-stage">
            <h2 class="intro-statement" id="intro-title"><?php foreach (['제주의 음식에는', '사람들의 삶과 계절,', '기억이 담겨 있습니다.'] as $line): ?><span class="intro-mask"><span class="intro-mask-base" aria-hidden="true"><?= e($line) ?></span><span class="intro-mask-text"><?= preg_replace('/(삶|계절|기억)/u', '<span class="intro-highlight">$1</span>', e($line)) ?></span></span><?php endforeach; ?></h2>
        </div>
    </section>
    <section class="intro intro-reading" id="introduction" aria-label="전시 소개">
        <?php $sentences = array_merge(preg_split('/(?<=[.!?])\s+/u', $content['intro']['body']) ?: [], [$content['intro']['operator']]); ?>
        <div class="intro-reading-sequence"><div class="intro-reading-stage">
            <div class="intro-sentence-window"><?php foreach ($sentences as $sentence): ?><div class="intro-sentence"><div class="intro-sentence-inner"><p class="intro-sentence-text"><?= e($sentence) ?></p></div></div><?php endforeach; ?></div>
            <div class="photo-marquee" tabindex="0" role="region" aria-label="주민 사진 모음. 마우스를 올리거나 키보드 초점을 두면 움직임이 멈춥니다." data-marquee><div class="photo-marquee-track"><?php for ($copy = 0; $copy < 2; $copy++): ?><div class="photo-marquee-group" <?= $copy ? 'aria-hidden="true" inert' : '' ?>><?php foreach ($content['sequence'] as $image): ?><figure class="photo-marquee-item"><?php photo($image, '', false, null, '(max-width:767px) 240px, (max-width:1680px) 25vw, 420px'); ?></figure><?php endforeach; ?></div><?php endfor; ?></div></div>
        </div></div>
    </section>
    <?php ambientVideo('ambient-sea', true); ?>
    <section class="stories-section stories-rise" id="list" aria-labelledby="stories-title">
        <div class="stories-exhibition">
            <div class="stories-title-layer"><div class="section-heading"><h2 id="stories-title"><span>음식</span><span>삶</span><span>기억</span></h2></div></div>
            <div class="story-grid story-grid--rise container"><?php foreach ($content['stories'] as $story) if ($story['status'] === 'published' && $story['cover']) storyCard($story, true); ?></div>
        </div>
    </section>
    <?php $pins = array_values(array_map(fn($s) => ['id' => $s['id'], 'label' => $s['label'], 'name' => $s['name'], 'food' => $s['food'], 'place' => $s['place'], 'lat' => $s['lat'], 'lng' => $s['lng']], array_filter($content['stories'], fn($s) => $s['status'] === 'published' && $s['cover'] && $s['lat'] !== null && $s['lng'] !== null))); ?>
    <section class="story-map-section section" id="map" aria-labelledby="map-title">
        <div class="container story-map-layout">
            <div class="story-map-copy" data-aos="fade-up"><h2 id="map-title">지도에서<br>이야기를 찾아보세요.</h2><p>제주 신촌리 주민의 음식 이야기를 지도 위에서 고릅니다. 목록으로 보려면 <a class="inline-link" href="#list">음식 이야기 목록</a>으로 가세요.</p><?php if ($pins): ?><ol class="story-map-list"><?php foreach ($pins as $pin): ?><li><a href="/story.html?id=<?= $pin['id'] ?>"><span><?= sprintf('%02d', $pin['id']) ?></span><?= e($pin['name'] !== '' ? $pin['name'] : $pin['label']) ?><?= $pin['place'] !== '' ? '<small>' . e($pin['place']) . '</small>' : '' ?></a></li><?php endforeach; ?></ol><?php else: ?><p class="story-map-note">주민의 위치를 확인하는 대로 지도에 표시합니다.</p><?php endif; ?></div>
            <div class="story-map" data-story-map data-center="<?= e(json_encode(VILLAGE_CENTER)) ?>" data-points="<?= e(json_encode($pins, JSON_UNESCAPED_UNICODE)) ?>"><div class="story-map-canvas" id="story-map" role="region" aria-label="제주 신촌리 지도"></div><noscript><p class="story-map-note">지도를 보려면 JavaScript를 켜 주세요. 목록에서도 같은 이야기를 볼 수 있습니다.</p></noscript></div>
        </div>
    </section>
    <link rel="stylesheet" href="/assets/vendor/leaflet/leaflet.css"><script defer src="/assets/vendor/leaflet/leaflet.js"></script><script defer src="/assets/map.js"></script>
    <section class="join-invitation section" id="join"><div class="container join-invitation-grid"><div data-aos="fade-up"><h2>나의 음식 기억을<br>기록해 주세요.</h2><?php button('참여 입력 열기', '/join.html', 'dark'); ?><p class="join-note">현장에서는 QR로 들어옵니다.<br>공개에 동의한 기록만 운영자가 검토한 뒤 전시에 등록합니다.</p></div><ol class="question-list"><?php foreach ($content['questions'] as $i => $q): ?><li data-aos="fade-up" data-aos-delay="<?= $i * 50 ?>"><?= icon($q['icon']) ?><h3><?= e($q['title']) ?></h3></li><?php endforeach; ?></ol></div></section>
    <?php $shared = $storeReady ? publishedRecords(null, 6) : []; if ($shared): ?><section class="shared-records section container" id="records" aria-labelledby="records-title"><h2 id="records-title" data-aos="fade-up">함께 남긴 기억</h2><?php recordList($shared, true); ?></section><?php endif; ?>
    <section class="program-section program-section--immersive section" id="program" aria-labelledby="program-title">
        <div class="section-heading program-heading container" data-aos="fade-up"><h2 id="program-title">전시의 이야기를<br>현장의 해설과 음식 경험으로 잇습니다.</h2></div>
        <div class="carousel-block program-carousel program-carousel--fullbleed" data-carousel>
            <div class="swiper" tabindex="0" role="region" aria-roledescription="캐러셀" aria-label="연계 프로그램"><div class="swiper-wrapper"><?php foreach ($content['programs'] as $i => $program): ?><div class="swiper-slide"><?php programCard($program, $i); ?></div><?php endforeach; ?></div></div>
            <div class="program-controls container"><div class="carousel-controls"><p class="section-note program-note">프로그램별 일정, 장소, 구성, 참가비, 예약 방법은 정해지는 대로 안내합니다.</p><div><button class="icon-button carousel-prev" type="button" aria-label="프로그램 이전"><?= icon('arrow-left') ?></button><button class="icon-button carousel-next" type="button" aria-label="프로그램 다음"><?= icon('arrow-right') ?></button></div></div></div>
        </div>
    </section>
</main>
<?php footer(); ?>
