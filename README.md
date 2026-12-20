# WordShop

로컬 WordPress 개발 환경(nginx + PHP-FPM + MySQL 설정 템플릿)과 커스텀 WordPress 플러그인 `simple-http-api`를 담은 저장소입니다.

Last updated: 2026-12-20

## 주요 용도

- **로컬 WordPress 개발 환경 설정**: `conf/` 아래의 nginx·PHP·MySQL 설정 템플릿(`.hbs`)으로 로컬 사이트를 구성합니다.
- **`simple-http-api` 플러그인**: WordPress HTTP API(`wp_remote_get`, `wp_remote_post`)로 외부 API와 통신하는 예제 플러그인입니다.
  - JSONPlaceholder GET 요청, HTTPBin POST 요청 데모
  - 관리자 페이지(`설정 > HTTP API`)에서 테스트 실행
  - 숏코드 `[simple_http_api]`로 프론트엔드에 GET/POST 데모 표시
  - LLM Router API(localhost:8080) 연동 테스트: 상태 확인 → 회원가입 → 로그인 → 채팅
  - WordPress nonce 검증, 입력값 sanitization, ABSPATH 직접 접근 차단

## 저장소 구조

```
WordShop/
├── .windsurf/rules/                 # 개발 규칙 (dev-rule.md, project-rule.md)
├── app/public/wp-content/
│   ├── plugins/simple-http-api/     # 커스텀 플러그인
│   │   ├── simple-http-api.php      # 메인 플러그인 파일 (버전 1.0.0)
│   │   ├── includes/
│   │   │   └── class-llm-api-handler.php  # LLM Router API 연동 핸들러
│   │   ├── js/                      # admin.js, frontend.js
│   │   ├── css/style.css
│   │   ├── test-api.php             # 외부 API 테스트 스크립트
│   │   ├── README.md
│   │   └── LLM_INTEGRATION_TEST_RESULTS.md
│   └── themes/                      # twentytwentythree ~ twentytwentyfive, twentytwentytwo
├── conf/
│   ├── nginx/                       # nginx.conf.hbs, site.conf.hbs, includes/
│   ├── php/                         # php.ini.hbs, php-fpm.conf.hbs, php-fpm.d/www.conf.hbs
│   └── mysql/my.cnf.hbs
├── docs/
│   └── CLIENT_INTEGRATION_GUIDE.md  # LLM Router API 클라이언트 통합 가이드
├── .gitignore
└── README.md
```

WordPress 코어 파일(`wp-admin/`, `wp-includes/`, `wp-*.php`, `wp-config.php` 등)과 `uploads/`, `logs/`는 `.gitignore`에 의해 저장소에서 제외됩니다. `conf/`의 설정 파일은 Local 계열 로컬 개발 도구가 렌더링하는 Handlebars 템플릿(`{{root}}`, `{{port}}` 등)입니다.

## 사용법

### 1. 플러그인 활성화 및 관리자 테스트

1. WordPress 관리자에 로그인합니다.
2. `플러그인` 메뉴에서 `Simple HTTP API`를 활성화합니다.
3. `설정 > HTTP API` 페이지에서 테스트합니다.
   - `Fetch Sample Data`: `https://jsonplaceholder.typicode.com/posts/1`로 GET 요청
   - `Send Test Data`: 입력한 Name/Email/Message를 `https://httpbin.org/post`로 POST 요청
   - LLM Router API 테스트: Step 1~4 순서(Health Check → Register User → Login → Send Chat Message)

### 2. 프론트엔드 숏코드

페이지나 포스트에 숏코드를 추가합니다.

```
[simple_http_api]
[simple_http_api show_form="false"]
```

`show_form="false"`는 POST 양식을 숨기고 GET 데모만 표시합니다.

### 3. LLM Router API 연동

`includes/class-llm-api-handler.php`는 다음 엔드포인트를 `http://localhost:8080` 기준으로 호출합니다.

| 단계 | 요청 | 엔드포인트 |
|---|---|---|
| Health Check | GET | `/health` |
| 회원가입 | POST | `/api/v1/register` |
| 로그인 | POST | `/api/v1/login` |
| 채팅 | POST | `/api/v1/chat` |

- 로그인/회원가입 응답의 JWT는 WordPress transient `simple_http_api_llm_token`에 5분간 저장되며, 채팅 요청 시 `Authorization: Bearer <token>` 헤더로 사용됩니다.
- 채팅 요청은 `google/gemma-3-12b-it:free` 모델, `max_tokens` 150, `temperature` 0.7로 고정되어 있습니다.
- 관리자 AJAX 액션: `fetch_api_data`, `send_api_data`, `llm_health_check`, `llm_register`, `llm_login`, `llm_chat` (모두 `simple_http_api_nonce` 검증)

LLM Router API의 요청/응답 형식은 `docs/CLIENT_INTEGRATION_GUIDE.md`를 참고하세요.

### 4. API 테스트 스크립트

```bash
cd app/public/wp-content/plugins/simple-http-api
php test-api.php
```

`test-api.php`는 플러그인 파일 존재 여부와 JSONPlaceholder GET, HTTPBin POST 요청을 확인합니다.

## 요구사항 / 주의사항

- 로컬 실행에는 nginx, PHP-FPM(PHP 8.0+), MySQL/MariaDB, 그리고 `.hbs` 설정 템플릿을 렌더링하는 로컬 개발 도구(Local by Flywheel 등)가 필요합니다.
- WordPress 코어와 `wp-config.php`는 저장소에 포함되어 있지 않으므로 로컬 환경에 별도로 존재해야 합니다.
- LLM 연동 기능은 `http://localhost:8080`에서 LLM Router 서버가 실행 중일 때만 동작합니다. 서버가 없으면 Health Check부터 실패합니다.
- 외부 API 데모(GET/POST)는 인터넷 연결이 필요합니다.
- 플러그인 보안은 WordPress nonce 검증과 입력값 sanitization에 의존합니다.
- 개발 규칙은 `.windsurf/rules/dev-rule.md`(소스 파일 300라인 이하 유지, 실제 API 테스트, mock/가짜 데이터 금지 등)와 `.windsurf/rules/project-rule.md`를 따릅니다.
- 플러그인 라이선스: GPL v2 or later (플러그인 헤더 기준).

## 참고 문서

- `app/public/wp-content/plugins/simple-http-api/README.md` — 플러그인 개요
- `app/public/wp-content/plugins/simple-http-api/LLM_INTEGRATION_TEST_RESULTS.md` — LLM 연동 테스트 기록 (2025-08-26)
- `docs/CLIENT_INTEGRATION_GUIDE.md` — LLM Router API 클라이언트 통합 가이드
