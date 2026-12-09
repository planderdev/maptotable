# MAP TO TABLE · PHP 리뉴얼

PHP가 공통 콘텐츠와 컴포넌트를 렌더링하는 지도형 온라인 전시입니다. 메인과 지도, 이야기 6건의 상세와 준비 상태, 저장되는 5단계 참여 입력, 운영자 화면, 실제 소스를 공유하는 디자인시스템을 포함합니다. 기존 운영 사이트는 교체하지 않았습니다.

로컬 PHP 서버로 실행하며, https://maptotable.vercel.app 에 배포되어 있습니다(아래 「Vercel 배포」). 이전 클라우드 미리보기 이력은 `docs/qa-report.md`에 기록했습니다.

## 실행

PHP 8.2 이상과 `pdo_sqlite`, `gd`, `fileinfo` 확장으로 프로젝트 루트에서 실행합니다. 데이터베이스 서버나 Composer는 필요하지 않습니다. 참여 기록과 이야기 콘텐츠는 처음 열 때 만들어지는 SQLite 파일(`storage/maptotable.sqlite`)에 저장됩니다.

```powershell
npm start
# 같은 명령: php -d upload_max_filesize=512M -d post_max_size=520M -S 127.0.0.1:8080 -t public router.php
```

- 전시: http://127.0.0.1:8080/
- 이야기: http://127.0.0.1:8080/story.html?id=1
- 참여: http://127.0.0.1:8080/join.html
- 디자인시스템: http://127.0.0.1:8080/design-system.php
- 운영자 화면: http://127.0.0.1:8080/admin/

CSS·JS·폰트·미디어가 포함되어 있어 PHP만으로 실행할 수 있습니다. 개발 의존성을 다시 설치할 때는 Node.js 20.11 이상을 사용합니다.

```powershell
npm ci
npm run build
```

빌드는 로컬 GSAP, Swiper, AOS, Leaflet, QR 생성기, Lucide와 원본 미디어를 준비하고 모든 PHP 문법, 콘텐츠 매핑, 브랜드 값, 필수 에셋, 저장 규칙(`tools/check-store.php`)을 검사합니다.

## PHP 호스팅

웹 서버의 DocumentRoot를 **public/**으로 지정합니다. 프로젝트 전체를 웹 루트로 공개하지 않습니다. Apache는 `mod_rewrite`, `AllowOverride All`과 포함된 `public/.htaccess`를 사용합니다. 가능하면 `mod_deflate`로 텍스트 리소스를 압축합니다. Nginx는 PHP-FPM 설정과 함께 다음 호환 규칙을 추가합니다.

```nginx
index index.php;
rewrite ^/index\.html$ /index.php last;
rewrite ^/story\.html$ /story.php last;
rewrite ^/join\.html$ /join.php last;
rewrite ^/design-system/?$ /design-system.php last;
```

기존 `.html` 주소, 쿼리 ID와 `#top`, `#say`, `#list`, `#join`, `#program`을 유지합니다. 배포 루트(`/`)를 기준으로 작성했습니다. 하위 폴더 호스팅에는 base-path 조정이 필요합니다.

## Vercel 배포

- 주소: https://maptotable.vercel.app
- Vercel 팀 `planderdevs-projects`의 프로젝트 `maptotable`이고, 이 저장소(`planderdev/maptotable`)에 연결되어 있습니다.

**`main`에 푸시하면 운영 주소에 자동으로 배포됩니다.** 다른 브랜치와 PR은 미리보기 주소가 따로 만들어지며, 미리보기는 Vercel 로그인이 필요합니다. 별도의 빌드 과정은 없습니다.

푸시 없이 지금 폴더의 상태를 올리려면 Vercel CLI를 사용합니다. 처음 한 번 프로젝트를 연결합니다.

```bash
vercel link --scope planderdevs-projects --project maptotable
```

미리보기로 올립니다.

```bash
vercel deploy
```

운영 주소에 올립니다.

```bash
vercel deploy --prod
```

Vercel은 PHP를 기본 지원하지 않아 커뮤니티 런타임 `vercel-php`로 실행합니다. 관련 파일은 세 개입니다.

| 파일 | 하는 일 |
| --- | --- |
| `vercel.json` | 런타임 버전, 주소 규칙, 검색 차단 헤더(`X-Robots-Tag: noindex`)를 정합니다. |
| `api/index.php` | 모든 PHP 요청을 받는 진입점입니다. `router.php`, `public/.htaccess`와 같은 주소 규칙으로 `public/*.php`를 실행합니다. |
| `.vercelignore` | 배포에서 제외할 것을 정합니다. Git 배포와 CLI 배포에 모두 적용됩니다. |

고칠 때 지켜야 할 것입니다.

- 주소 규칙을 바꾸면 `router.php`, `public/.htaccess`, `api/index.php` 세 곳을 함께 고칩니다. `/admin/`처럼 폴더의 `index.php`로 가는 주소는 `vercel.json`에도 넣습니다. 빠지면 Vercel이 그 `index.php` 원본을 파일로 내려보냅니다.
- `public/`의 CSS·JS·사진·영상은 Vercel이 직접 전송하고, 그 밖의 요청만 PHP로 갑니다. `/`와 `*.php` 주소는 `vercel.json`에서 먼저 PHP로 보냅니다. 이 규칙을 지우면 PHP 원본이 파일로 내려갑니다.
- `.vercelignore`에서 줄 앞의 `/`는 루트만 가리킵니다. `/media`는 원본 보관본이고 `public/media`는 배포에 필요합니다. `/`를 빼면 사진이 모두 404가 됩니다.
- `package.json`은 배포에서 제외합니다. 올라가면 Vercel이 `npm run build`의 PHP 검사를 실행하려다 실패합니다. `public/assets/vendor`와 `public/media`는 커밋된 것을 그대로 사용하므로, 의존성이나 사진을 바꾸면 로컬에서 `npm run build`를 실행하고 결과를 커밋합니다.
- 페이지 응답은 CDN에 1시간 보관되고 새 배포가 나가면 비워집니다.
- Vercel 함수에는 오래 남는 저장 공간이 없습니다. 그래서 Vercel 주소는 화면을 미리 보는 곳으로만 씁니다. `VERCEL` 환경 변수가 있고 `MAPTOTABLE_DB`가 없으면 데이터베이스를 열지 않습니다. 참여 입력은 "지금은 보낸 내용을 저장하지 않습니다"라고 안내하고, `/admin/`은 운영자 화면을 쓸 수 없다는 안내만 보여 주며, 이야기는 `app/content.php` 내용으로 보여 줍니다. 참여 기록 저장과 운영자 화면은 아래 「참여 기록과 운영자 화면」처럼 PHP 호스팅이나 로컬 서버에서 씁니다.

Vercel과 같은 진입점으로 로컬에서 확인하려면 아래 명령을 사용합니다.

```bash
php -S 127.0.0.1:8080 -t public api/index.php
```

## 수정 위치

| 대상 | 소스 |
| --- | --- |
| 원문, 공개 상태, 질문, 프로그램, 사진 초점 | `app/content.php` |
| primitive → semantic → component 토큰 | `app/design-tokens.php` |
| 버튼, 사진, 카드, 캐러셀, 입력, 빈 상태, 배경 영상 | `app/components.php` |
| Header, MobileMenu, Footer, HTML 공통부 | `app/bootstrap.php` |
| 메인·상세·참여·DS 조합 | `public/*.php` |
| 공통 스타일과 반응형 구도 | `public/assets/site.css` |
| 풀블리드 100vh 히어로와 아이콘 사용 기준 | `public/assets/hero.css` |
| 핀, 레일, 참여 단계, 검색·복사·데모 | `public/assets/site.js` |
| 저장소, 참여 기록, 설정 | `app/store.php` |
| 운영자 로그인, 업로드, 화면 틀 | `app/admin.php`, `public/admin/*.php`, `public/assets/admin.css`, `public/assets/admin.js` |
| 참여 기록 받기 | `public/api/records.php` |
| 지도와 위치 고르기 | `public/assets/map.js`, `public/assets/records.css` |
| AOS 등장 효과와 읽기 대안 | `public/assets/aos-overrides.css` |
| 모바일 메뉴의 세 줄 회전·헤더 정렬 | `public/assets/menu.css` |
| DS 문서 스타일 | `public/assets/design-system.css` |

`public/assets/styles.php`는 실제 토큰, 폰트 선언, Swiper·AOS CSS와 공통 CSS를 한 응답으로 제공합니다. 개별 토큰 CSS는 `/assets/tokens.php`에서도 확인할 수 있습니다. DS에 별도의 복제 컴포넌트를 만들지 않았습니다.

## LIKING 메인과 푸드텔러

`/`(index.php)는 라이킹 메인입니다. 푸드텔러 5명이 한 화면에 고정된 채 스크롤할 때마다 한 사람씩 바뀌고, 사진이나 "스토리 읽기"를 누르면 그 사람의 푸드텔링 스토리가 열립니다. 기존 신촌 전시는 `/sinchon.html`(sinchon.php, 신촌 아카이빙)로 옮겼습니다.

| 대상 | 소스 |
| --- | --- |
| 푸드텔러 글 | `app/tellers.php`. 고객사 파일 「홈페이지 넣을 텍스트.docx」(2026-12-07)의 글을 그대로 옮겼습니다. 영어 음식명은 docx에 있는 것만 넣었습니다. |
| 사진과 로고 | `public/media/liking/`. `teller-N`은 「푸드텔러 프로필 사진」 원본(28, 16, 32, 11, 25번)을 줄인 것이고, `food-N`은 docx에 들어 있던 음식 사진입니다. 로고는 「V7_라이킹토크콘서트.pptx」의 로고 PNG입니다. |
| 화면 | `public/index.php`, `public/foodteller.php`(스토리 단독 주소), `app/components.php`의 `tellerStory()` |
| 동작과 스타일 | `public/assets/liking.js`, `public/assets/liking.css` |

- 키컬러는 `liking-purple`(`#4A4E96`)입니다. 앞치마 사진의 로고에서 뽑은 값이라, 로고 원본의 색 값을 받으면 `app/design-tokens.php`에서 바꿉니다.
- 보라색은 라이킹 메인과 스토리 화면에만 씁니다. 신촌 아카이빙과 참여, 운영자 화면은 기존 주황색 그대로입니다.
- 영상은 `public/media/liking/video/`에 둡니다.
  - 메인 영상 `liking-film.mp4`는 푸드텔러 구간과 신촌 아카이빙 사이에 나옵니다. 화면에 들어오면 소리 없이 자동 재생되고, 화면을 벗어나면 멈춥니다. 원본은 드라이브의 「라이킹_261018.mp4」(2560×1440, 3분 33초, 808MB)이고, 아래 명령으로 1280×720, 약 21MB로 줄였습니다. 같은 이름의 `.jpg`는 첫 화면용 정지 화면입니다.
  - 푸드텔러 스토리 영상은 `teller-번호.mp4`(정지 화면은 `teller-번호.jpg`)로 넣으면 스토리 맨 위 영상 칸에 나옵니다. 스토리를 열면 소리 없이 자동 재생되고, 닫으면 멈춥니다. 파일이 없으면 "영상을 준비하고 있습니다" 칸이 보입니다.
  - 동작 줄이기 설정을 켠 기기에서는 자동 재생하지 않고, 재생 단추로 봅니다.
  - 새 영상도 같은 방식으로 줄입니다. 파일 하나는 GitHub 한도(100MB)보다 훨씬 작게 유지합니다.

```bash
ffmpeg -i 원본.mp4 -vf "scale=1280:-2" -c:v libx264 -preset slow -crf 27 -maxrate 1600k -bufsize 3200k -pix_fmt yuv420p -c:a aac -b:a 96k -movflags +faststart 결과.mp4
```

- JavaScript가 없으면 푸드텔러 5명이 차례로 나오고, 링크는 `/foodteller.html?id=번호`로 갑니다. 스토리 창은 주소 끝의 `#teller-번호`로 바로 열 수 있습니다.

## 사진·원고·공개 상태

원본 사진은 루트 `media/`에 보존했습니다. `media/s/`는 800px 변형, `media/cut/`는 기존 마스크입니다. 새 사진을 추가하면 `app/content.php`의 `photos`에 방향, 데스크톱 초점, 모바일 초점, 대체 텍스트를 등록하고 해당 이야기의 `photos` 배열에 연결합니다.

```powershell
npm run prepare
npm run optimize:images
npm run build
```

WebP는 원본을 바꾸지 않는 전송용 변형입니다. 주민 사진과 이야기 연결을 변경하지 않습니다. `sequence`의 오프닝 사진 6장은 각 소유 이야기의 ID에서 목적지를 계산합니다. 주민 6인, 공개 이야기 3개, 오프닝 사진 6장은 별개입니다.

이름, 음식 이름, 원고, 해설, 주민 영상은 운영자 화면의 이야기 콘텐츠에서 넣습니다. 비어 있는 항목은 이야기 화면에서 준비 상태로 보입니다.

공개 상태는 이야기의 `status`이고 운영자 화면에서 바꿉니다. 처음 값의 `published` ID는 1, 2, 3입니다. 준비 중인 이야기는 링크가 없고 직접 진입하면 준비 상태와 HTTP 404를 표시합니다. 실제 콘텐츠를 확인한 뒤에만 공개로 바꿉니다.

## 참여 기록과 운영자 화면

사업계획서의 산출물 요건(참여 기록 저장, 운영자 검토와 등록, 공개 기록 열람, 지도 탐색, 콘텐츠 등록 화면, QR, 정정과 삭제 창구)을 구현했습니다.

| 기능 | 화면과 소스 |
| --- | --- |
| 참여 기록 저장 | 참여 입력 마지막 단계에서 `POST /api/records.php`로 보냅니다. 답변 네 개, 공개 여부, 들어온 이야기 번호, 시각을 저장하고 기록 번호(MT-0001)를 돌려줍니다. JavaScript가 꺼져 있으면 일반 폼으로 보내고 같은 화면으로 돌아옵니다. 이름과 연락처는 받지 않고 공개 여부 기본값은 공개하지 않음입니다. |
| 운영자 검토와 등록 | `/admin/records.php`. 새 기록, 전시 중, 내림 탭과 기록 번호 찾기가 있습니다. 공개에 동의한 기록만 등록할 수 있고 서버에서도 막습니다. |
| 공개 기록 열람 | 이야기 화면의 참여 기록 구역과 메인의 함께 남긴 기억 구역에 등록된 기록만 나옵니다. |
| 지도 탐색 | 메인의 `#map` 구역. Leaflet과 OpenStreetMap 타일을 씁니다. 운영자가 위치를 넣은 공개 이야기만 표시하고 추정 위치는 넣지 않습니다. |
| 콘텐츠 등록 | `/admin/stories.php`, `/admin/story.php?id=번호`. 이름, 대표 음식, 사진, 영상, 원고, 해설, 장소, 지도 위치, 공개 상태를 고칩니다. 대표 사진이 없으면 공개되지 않습니다. |
| QR | `/admin/qr.php`. 전시 첫 화면과 이야기 6건의 참여 주소 QR을 PNG와 SVG로 내려받습니다. 주소는 설정의 전시 주소를 씁니다. |
| 공개 동의 자료 | `/admin/export.php`. 참여 기록 화면의 내려받기 단추로 모든 기록의 번호, 들어온 이야기, 공개 여부, 전시 상태, 작성과 검토 시각, 답을 CSV 한 파일로 받습니다. 엑셀에서 한글이 깨지지 않게 BOM을 붙이고, 수식으로 읽힐 수 있는 칸은 앞에 작은따옴표를 붙입니다. |
| 정정과 삭제 창구 | `/admin/settings.php`의 연락 방법이 푸터, 공개 여부 단계, 보낸 뒤 화면에 나옵니다. 요청이 오면 기록 번호로 찾아 내리거나 지웁니다. |

### 운영자 비밀번호

비밀번호는 저장소에 두지 않습니다. 아래 명령으로 해시를 만들고, 나온 한 줄을 서버 환경 변수나 저장소 루트의 `.env.local`(커밋하지 않음)에 넣습니다. 형식은 `.env.example`에 있습니다.

```powershell
php tools/admin-password.php
```

비밀번호가 10번 틀리면 15분 동안 들어올 수 없습니다. 세션은 8시간 동안 움직임이 없으면 끝납니다.

### 저장 위치와 배포

- `storage/`에 SQLite 파일이, `public/uploads/`에 올린 사진과 영상이 생깁니다. 두 폴더는 웹 서버가 쓸 수 있어야 하고 커밋하지 않습니다. 백업은 이 두 폴더를 함께 복사합니다.
- `storage/`는 `public/` 밖에 있어 웹에서 열리지 않습니다. `public/uploads/.htaccess`는 업로드 폴더에서 스크립트 실행을 막습니다.
- 사진은 긴 변 2400픽셀과 800픽셀 JPEG로 줄여 저장합니다. 영상은 MP4나 WebM만 받습니다. 큰 영상을 올리려면 `public/.user.ini`(PHP-FPM, CGI)나 서버 설정에서 `upload_max_filesize`와 `post_max_size`를 늘립니다.
- 다른 위치의 데이터베이스를 쓰려면 `MAPTOTABLE_DB`에 경로를 넣습니다.
- 지도 타일은 OpenStreetMap 서버에서 받습니다. 방문자가 많아지면 타일 사용 정책에 맞는 다른 타일 서비스로 바꿉니다.

### 처음 실행

데이터베이스가 비어 있으면 `app/content.php`의 이야기 6건을 그대로 넣습니다. 그 뒤로는 운영자 화면에서 고친 내용이 기준이고 `content.php`는 처음 값입니다. 데이터베이스를 열 수 없으면 `content.php` 내용으로 전시만 보여 줍니다. Vercel 배포가 이 경우입니다.

## 폰트와 모션

Unbounded 400-900과 Pretendard Variable 100-900을 로컬로 제공합니다. 초기 UI는 약 105KB Pretendard 서브셋을 사용하고, 다른 입력 글자는 전체 폰트를 추가로 불러옵니다. 라이선스와 출처는 `public/assets/fonts/` 및 `docs/font-sources.json`에 있습니다. 새 UI 문구를 추가하면 서브셋을 갱신할 수 있습니다. 일반 실행·빌드에는 Python이 필요하지 않습니다.

```powershell
python -m venv .runtime/font-tools
.runtime/font-tools/Scripts/python.exe -m pip install fonttools==4.65.0 brotli==1.2.1
.runtime/font-tools/Scripts/python.exe tools/optimize-fonts.py
```

히어로는 핀 없이 100svh 한 화면을 차지하는 Swiper 슬라이드입니다. 5초마다 자동으로 다음 사진을 재생하고 여섯 번째 뒤에는 첫 사진으로 돌아옵니다. Lucide 일시정지·재생 버튼을 제공하며 마우스 호버·키보드 초점·화면 밖·숨겨진 탭·열린 모바일 메뉴·모션 감소 설정에서는 자동재생을 멈춥니다. 수동 일시정지 상태는 스크롤 재진입에도 유지합니다. `site.js`의 `opening()`에서 드래그·터치·좌우 버튼·키보드 전환과 우측 하단 1 / 6 숫자, 진행 막대를 함께 갱신합니다. 라이브러리를 불러오지 못하면 CSS 스크롤 스냅과 기본 버튼을 사용합니다. 히어로에는 최대 120px 타이틀과 하단 서브카피, 진행 막대를 표시합니다. PC 헤더 로고는 20px이며 세 메뉴는 헤더의 정확한 가운데에 배치합니다. 모바일의 한 줄 로고를 유지합니다. `narrative.css`와 `narrative()`는 사진 없이 제목의 마스크와 opacity가 순서대로 열리는 소개 제목 핀을 구성합니다. ‘삶·계절·기억’에는 프라이머리 오렌지 배경과 진한 글자의 하이라이트를 적용해 마스크와 함께 드러나도록 합니다. `reading()`은 소개 문장과 4:3 사진 마퀴를 한 화면의 sticky 무대에 함께 배치하고 문장만 가로로 교체합니다. PC 본문은 최대 34px이며, 문장 사이에 읽기 시간을 둡니다. 하단 사진 마퀴는 최대 너비 300px·4:3 비율·16px 라운드를 공유하며 왼쪽으로 연속 이동하고 호버·키보드 초점·화면 밖·모션 감소 설정에서 정지합니다. 모션 감소 시 히어로 전환 시간을 0으로 바꾸고 소개 제목·소개 본문의 핀과 스크럽을 제거하고 공개 이야기 링크를 그대로 제공합니다. 음식 이야기에서는 `stories.css`의 중앙 sticky 제목과 좌우 사진을 사용하고, `risingStories()`가 각 카드에 작은 스크롤 이동을 더합니다. 별도의 핀 스페이서나 강제 스크롤을 추가하지 않습니다. 이야기 영역은 흰색 배경과 음식 / 삶 / 기억 세 줄 제목을 사용합니다. 모바일은 제목을 화면 중앙에 고정하고 폭 절반 정도의 4:5 사진 카드를 우·좌·우로 배치합니다. PC·모바일의 카드 정보는 사진 하단에 겹쳐 표시합니다. 호버 시 카드 외곽과 텍스트를 고정하고 사진만 확대하며 밑줄은 표시하지 않습니다. 준비 중 4·5·6은 목록에 렌더링하지 않습니다. 내부 데이터와 404 경로는 보존합니다. 모션 감소 시 제목과 카드 모두 일반 목록으로 돌아옵니다. 그 외 본문은 일반 세로 스크롤입니다. 본문 사진·프로그램 레일은 420ms이며 자동 재생·무한 반복은 없습니다. 프로그램 레일은 `program.css`의 풀브리드 사진 카드입니다. Swiper `spaceBetween`은 모바일 16px, 768px 이상 24px, 1200px 이상 40px이며 `freeMode` 관성 스와이프와 양 끝의 반응형 여백을 사용합니다. 모션 감소 시 전환 시간과 관성을 제거합니다. 선택적 모션 라이브러리는 첫 사진과 폰트가 준비된 뒤 불러옵니다.

AOS 2.3.4는 CDN 없이 `public/assets/vendor/`에서 제공합니다. 참여 안내·질문 목록, 프로그램 제목·카드, 영상 오버레이, 이야기 상세의 읽기 구간, 참여 페이지 소개와 푸터가 한 번씩 등장합니다. 기본 650ms, 시작 여유 64px, 카드별 지연 50ms이며 상승 거리는 데스크톱 16px·모바일 12px입니다. 히어로·소개 핀·스크럽 요소·Swiper 이동 래퍼·참여 입력 단계는 기존 모션과 겹치지 않게 적용 대상에서 제외했습니다. 키보드 초점은 즉시 표시하고, 모션 감소·JS 미사용·AOS 로드 실패에서도 내용을 바로 읽을 수 있습니다. 스크롤 구간 높이가 바뀌면 ScrollTrigger 갱신 후 AOS 위치도 갱신합니다.

모바일 메뉴는 같은 Lucide 세 줄 SVG가 320ms 동안 회전해 X가 되며, 닫을 때 역방향 전환이 끝난 뒤 대화상자를 닫습니다. 메뉴 항목 이동도 전환 뒤 실행합니다. 로고와 44px 닫기 버튼은 헤더의 높이·여백·글자 크기를 공유하고 실제 헤더 폭에 맞춥니다. ESC·정방향/역방향 Tab·초점 복귀·데스크톱 리사이즈·모션 감소 설정을 처리합니다.

소개 본문 핀의 첫 읽기 구간에서 섹션 배경이 흰색에서 프라이머리 컬러 `#F0823A`로 스크롤에 맞춰 바뀝니다. 역방향으로 시작점까지 돌아가거나 모션 감소 설정을 켜면 흰 배경을 복원합니다. 문장 전환 시간과 문장·마퀴의 한 화면 배치를 유지하며 하단 CTA는 표시하지 않습니다.

참여 안내의 질문 목록은 숫자 대신 Lucide `utensils`·`map-pin`·`history`·`notebook-pen`을 사용합니다. 각 아이콘은 음식·지역·기억·기록의 뜻을 보조하며, 제목이 있으므로 장식 요소로 처리합니다.

## 추가 에셋

- 생성 정물: `public/assets/images/food-memory.png` 원본과 `.webp` 전송본. 내장 ImageGen을 사용했습니다. 사용자의 후속 요청에 따라 화면의 설명·출처 문구는 생략하고 대체 텍스트를 유지합니다. 프롬프트는 `docs/generated-image-prompt.txt`입니다.
- 배경 영상: `public/assets/video/sea-waves-pixabay.mp4`, Pixabay의 Artvan93 영상. 메인의 풀브리드 100svh 영역에 기존 소개문을 겹쳐 배치합니다. 화면 진입 시 무음·인라인 자동 반복 재생, 화면 밖·백그라운드 일시정지, 버튼 없이 영상 클릭·스페이스/엔터 키로 재생 전환, 수동 정지 유지, 모션 감소 시 포스터와 수동 재생, 장면 설명 트랙을 제공합니다. 화면의 설명·출처 링크는 생략하고 내부 출처 기록은 보존합니다. 주민 기록 영상이나 제주 촬영 영상으로 표시하지 않습니다. 원본 주소는 `docs/video-source.json`입니다.

- 프로그램 카드: `media/generated/programs/`에 내장 ImageGen의 PNG 원본 네 장, `public/assets/images/programs/`에 480/960px WebP를 저장했습니다. 실제 프로그램 현장 사진으로 주장하지 않는 분위기 이미지입니다. 프롬프트와 파일 매핑은 `docs/program-image-prompts.json`에 있습니다.

## 검수와 재현

서버를 실행한 뒤:

```powershell
npm run build
npm test
npm run test:mobile
npm run test:menu
```

Chrome이 필요합니다. WebKit 검증은 `npx playwright install webkit`으로 엔진을 준비합니다. Windows WebKit과 Pixel 터치 에뮬레이션을 실제 iOS Safari·Android Chrome 기기 결과로 간주하지 않습니다.

범위와 성능 실측은 `docs/qa-report.md`, 콘텐츠 대조표는 `docs/content-preservation.md`, 캡처는 `docs/screenshots/`에 있습니다. 성능 상세는 `docs/lighthouse-mobile.report.html`입니다.

슬라이드·핀 재현: 첫 화면에서 스와이프·좌우 버튼으로 사진 1-6과 이야기 ID `1,1,2,2,3,3`, 숫자와 진행 막대를 확인합니다. 세로 스크롤은 히어로를 그대로 지나갑니다. 이후 소개 제목 마스크·고정된 문장의 좌우 교체·사진 마퀴의 왼쪽 이동, `/index.html#list` 직접 진입을 확인합니다. 히어로는 여백 없이 100svh를 채웁니다. 아이콘은 메뉴·닫기·캐러셀·코드 복사처럼 기능 식별에 필요한 경우에만 남겼습니다. CTA·카드·프로그램·푸터의 장식 화살표는 제거했습니다.
