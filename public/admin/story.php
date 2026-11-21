<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/admin.php';
requireAdmin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$story = storyById($id);
if (!$story) { http_response_code(404); adminHead('이야기 없음', 'stories'); ?><p>이야기를 찾을 수 없습니다. <a class="text-link" href="/admin/stories.php">목록으로</a></p><?php adminFoot(); exit; }

$clip = fn(string $key, int $max) => mb_substr(trim(str_replace("\r\n", "\n", (string)($_POST[$key] ?? ''))), 0, $max);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) { flash('올린 파일이 서버의 한 번 보내기 한도(' . ini_get('post_max_size') . ')보다 커서 아무것도 저장하지 못했습니다. 파일을 나눠 올려 주세요.', 'error'); redirectTo('/admin/story.php?id=' . $story['id']); }
    checkCsrf();
    $errors = [];
    $photos = array_values(array_diff($story['photos'], array_map('strval', (array)($_POST['remove'] ?? []))));
    $alt = $clip('new_alt', 200) ?: $story['label'] . '의 주민 사진';
    foreach (uploadedList('new_photos') as $file) {
        try { $photos[] = storeUploadedPhoto($file, $alt); } catch (Throwable $error) { $errors[] = $file['name'] . ': ' . $error->getMessage(); }
    }
    $content['photos'] += uploadedPhotos();
    $cover = (string)($_POST['cover'] ?? '');
    if (!in_array($cover, $photos, true)) $cover = $photos[0] ?? '';
    $position = trim((string)($_POST['cover_position'] ?? ''));
    if (!preg_match('/^\d{1,3}% \d{1,3}%$/', $position)) { if ($position !== '') $errors[] = '대표 사진 초점은 "50% 40%"처럼 가로와 세로 퍼센트로 적어 주세요.'; $position = $story['coverPosition']; }

    $video = $story['video'];
    if (!empty($_POST['remove_video'])) { removeUploadedVideo($video); $video = null; }
    if (($_FILES['video']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try { $newVideo = storeUploadedVideo($_FILES['video'], $story['id']); removeUploadedVideo($video); $video = $newVideo; }
        catch (Throwable $error) { $errors[] = $error->getMessage(); }
    }

    $lat = trim((string)($_POST['lat'] ?? '')); $lng = trim((string)($_POST['lng'] ?? ''));
    if ($lat === '' || $lng === '') { $lat = null; $lng = null; }
    elseif (!is_numeric($lat) || !is_numeric($lng) || $lat < 33.0 || $lat > 34.0 || $lng < 126.0 || $lng > 127.1) { $errors[] = '지도 위치가 제주 범위를 벗어났습니다. 지도를 눌러 다시 골라 주세요.'; $lat = $story['lat']; $lng = $story['lng']; }
    else { $lat = round((float)$lat, 6); $lng = round((float)$lng, 6); }

    $status = ($_POST['status'] ?? 'pending') === 'published' ? 'published' : 'pending';
    if ($status === 'published' && $cover === '') { $errors[] = '대표 사진이 있어야 공개할 수 있습니다. 준비 중으로 저장했습니다.'; $status = 'pending'; }

    db()->prepare('UPDATE stories SET name = ?, food = ?, status = ?, cover = ?, cover_position = ?, photos = ?, video = ?, body = ?, commentary = ?, place = ?, lat = ?, lng = ?, updated_at = ? WHERE id = ?')
        ->execute([$clip('name', 60), $clip('food', 80), $status, $cover ?: null, $position, json_encode($photos), $video, $clip('body', 30000), $clip('commentary', 30000), $clip('place', 120), $lat, $lng, now(), $story['id']]);
    $errors ? flash('저장했지만 확인할 것이 있습니다. ' . implode(' ', $errors), 'error') : flash($story['label'] . '의 내용을 저장했습니다.');
    redirectTo('/admin/story.php?id=' . $story['id']);
}

adminHead($story['label'] . ' 고치기', 'stories');
$number = sprintf('%02d', $story['id']);
?>
<div class="admin-title"><a class="text-link" href="/admin/stories.php">이야기 목록</a><h1><?= e($story['label']) ?></h1><?php if ($story['status'] === 'published'): ?><a class="text-link" href="/story.html?id=<?= $story['id'] ?>" target="_blank" rel="noopener">전시 화면에서 보기</a><?php endif; ?></div>
<form method="post" enctype="multipart/form-data" class="admin-form admin-story-form"><?= csrfField() ?>
    <fieldset class="admin-panel"><legend>공개 상태</legend>
        <label class="admin-radio"><input type="radio" name="status" value="pending" <?= $story['status'] !== 'published' ? 'checked' : '' ?>> 준비 중 (전시에 보이지 않습니다)</label>
        <label class="admin-radio"><input type="radio" name="status" value="published" <?= $story['status'] === 'published' ? 'checked' : '' ?>> 공개 (목록, 지도, 이야기 화면에 보입니다)</label>
    </fieldset>
    <fieldset class="admin-panel"><legend>기본 정보</legend>
        <div class="admin-grid2"><div><label for="name">이름 표기</label><input class="admin-input" id="name" name="name" maxlength="60" value="<?= e($story['name']) ?>" placeholder="실명, 성만, 별칭 가운데 고객사가 정한 표기"></div>
        <div><label for="food">대표 음식</label><input class="admin-input" id="food" name="food" maxlength="80" value="<?= e($story['food']) ?>"></div></div>
    </fieldset>
    <fieldset class="admin-panel"><legend>사진</legend>
        <?php if ($story['photos']): ?><p class="admin-help">대표 사진을 하나 고르고, 뺄 사진에 표시합니다. 뺀 사진은 이 이야기에서만 빠집니다.</p><ul class="admin-photos"><?php foreach ($story['photos'] as $p): $base = photoBase($p); ?><li><img src="/<?= $base ?>/s/<?= e($p) ?>.jpg" alt="<?= e($content['photos'][$p][3] ?? '') ?>" loading="lazy"><label class="admin-radio"><input type="radio" name="cover" value="<?= e($p) ?>" <?= $story['cover'] === $p ? 'checked' : '' ?>> 대표 사진</label><label class="admin-radio"><input type="checkbox" name="remove[]" value="<?= e($p) ?>"> 빼기</label></li><?php endforeach; ?></ul><?php else: ?><p class="admin-help">아직 사진이 없습니다.</p><?php endif; ?>
        <div class="admin-grid2"><div><label for="new_photos">사진 더하기</label><input class="admin-input" type="file" id="new_photos" name="new_photos[]" accept="image/jpeg,image/png,image/webp" multiple><p class="admin-help">JPG, PNG, WebP. 한 장에 30MB까지. 긴 변 2400픽셀로 줄여 저장합니다.</p></div>
        <div><label for="new_alt">더하는 사진의 설명</label><input class="admin-input" id="new_alt" name="new_alt" maxlength="200" placeholder="화면 낭독기가 읽는 사진 설명"></div></div>
        <div><label for="cover_position">대표 사진 초점</label><input class="admin-input admin-input--short" id="cover_position" name="cover_position" value="<?= e($story['coverPosition']) ?>"><p class="admin-help">가로 퍼센트와 세로 퍼센트입니다. 얼굴이 잘리면 값을 바꿉니다.</p></div>
    </fieldset>
    <fieldset class="admin-panel"><legend>영상</legend>
        <?php if ($story['video']): ?><video class="admin-video" src="<?= e($story['video']) ?>" controls preload="metadata"></video><label class="admin-radio"><input type="checkbox" name="remove_video" value="1"> 영상 빼기</label><?php else: ?><p class="admin-help">아직 영상이 없습니다.</p><?php endif; ?>
        <label for="video"><?= $story['video'] ? '영상 바꾸기' : '영상 올리기' ?></label><input class="admin-input" type="file" id="video" name="video" accept="video/mp4,video/webm"><p class="admin-help">MP4나 WebM. 500MB까지. 서버 업로드 한도가 더 작으면 그 한도를 따릅니다(지금 <?= e(ini_get('upload_max_filesize')) ?>).</p>
    </fieldset>
    <fieldset class="admin-panel"><legend>글</legend>
        <label for="body">이야기 원고</label><textarea class="admin-input admin-textarea" id="body" name="body" rows="12"><?= e($story['body']) ?></textarea><p class="admin-help">빈 줄로 문단을 나눕니다. 받은 원고를 그대로 옮깁니다.</p>
        <label for="commentary">해설</label><textarea class="admin-input admin-textarea" id="commentary" name="commentary" rows="8"><?= e($story['commentary']) ?></textarea>
    </fieldset>
    <fieldset class="admin-panel"><legend>지도 위치</legend>
        <p class="admin-help">지도를 누르면 그 자리에 표시가 놓입니다. 집 위치를 그대로 공개할지 마을 단위로만 표시할지는 고객사가 정한 대로 놓아 주세요. 위치를 비우면 지도에 나오지 않습니다.</p>
        <label for="place">장소 이름</label><input class="admin-input" id="place" name="place" maxlength="120" value="<?= e($story['place']) ?>" placeholder="예: 신촌리 마을 안">
        <div class="story-map admin-picker" data-location-picker data-lat="lat" data-lng="lng" data-number="<?= $number ?>" data-center="<?= e(json_encode(VILLAGE_CENTER)) ?>"><div class="story-map-canvas" role="region" aria-label="위치 고르기 지도"></div></div>
        <div class="admin-grid2"><div><label for="lat">위도</label><input class="admin-input" id="lat" name="lat" inputmode="decimal" value="<?= e($story['lat'] ?? '') ?>"></div><div><label for="lng">경도</label><input class="admin-input" id="lng" name="lng" inputmode="decimal" value="<?= e($story['lng'] ?? '') ?>"></div></div>
        <button class="button button--outline" type="button" data-clear-location>위치 지우기</button>
    </fieldset>
    <div class="admin-submit"><button class="button button--primary" type="submit">저장하기</button></div>
</form>
<link rel="stylesheet" href="/assets/vendor/leaflet/leaflet.css"><script defer src="/assets/vendor/leaflet/leaflet.js"></script><script defer src="/assets/map.js"></script>
<?php adminFoot(); ?>
