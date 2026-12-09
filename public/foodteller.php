<?php
require_once __DIR__ . '/../app/bootstrap.php';
// One foodteller's story as its own page. The home page opens the same story in a dialog.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 1;
$t = tellerById($id);
if (!$t) {
    http_response_code(404); head('푸드텔러를 찾을 수 없습니다', 'teller', null, 'LIKING'); siteHeader();
    ?><main class="container error-page" id="main"><h1>푸드텔러를 찾을 수 없습니다.</h1><?php button('푸드텔러 보기', '/index.html#tellers'); ?></main><?php footer('LIKING', '/index.html'); return;
}
head($t['name'] . ', ' . $t['food'], 'teller', null, 'LIKING', $t['title']);
siteHeader();
?>
<main id="main" class="liking teller-page container">
    <a class="text-link back-link" href="/index.html#teller-step-<?= $t['id'] ?>">푸드텔러 목록</a>
    <?php tellerStory($t, false); ?>
</main>
<script defer src="/assets/liking.js"></script>
<?php footer('LIKING', '/index.html'); ?>
