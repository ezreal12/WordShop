# Simple HTTP API Plugin

간단한 WordPress 플러그인으로 외부 API와의 HTTP 통신을 시연합니다.

## 기능

- **GET 요청**: 외부 API에서 데이터 가져오기 (JSONPlaceholder 사용)
- **POST 요청**: 외부 API로 데이터 전송 (HTTPBin 사용)
- **관리자 페이지**: WordPress 관리자에서 직접 테스트
- **숏코드 지원**: 프론트엔드에서 `[simple_http_api]` 숏코드 사용
- **AJAX 통신**: 페이지 새로고침 없이 실시간 API 통신
- **보안**: WordPress nonce를 사용한 CSRF 보호
- **로깅**: 모든 API 요청과 응답을 WordPress 로그에 기록

## 설치 방법

1. 플러그인 파일을 `/wp-content/plugins/simple-http-api/` 디렉토리에 복사
2. WordPress 관리자에서 플러그인 활성화
3. `설정 > HTTP API`에서 테스트 실행

## 사용법

### 관리자 페이지에서 테스트

1. WordPress 관리자 → 설정 → HTTP API
2. "Fetch Sample Data" 버튼으로 GET 요청 테스트
3. 양식에 데이터 입력 후 "Send Test Data" 버튼으로 POST 요청 테스트

### 프론트엔드에서 숏코드 사용

```php
// 기본 사용법
[simple_http_api]

// 양식 없이 사용 (GET만 테스트)
[simple_http_api show_form="false"]
```

### 개발자용 API

플러그인의 HTTP API 메서드를 직접 호출할 수 있습니다:

```php
// GET 요청 예제
$plugin = new SimpleHttpApiPlugin();
// wp_ajax_fetch_api_data 액션을 통해 호출

// POST 요청 예제
// wp_ajax_send_api_data 액션을 통해 호출
```

## 파일 구조

```
simple-http-api/
├── simple-http-api.php    # 메인 플러그인 파일
├── js/
│   ├── admin.js          # 관리자 페이지 JavaScript
│   └── frontend.js       # 프론트엔드 JavaScript
├── css/
│   └── style.css         # 스타일시트
└── README.md             # 이 파일
```

## API 엔드포인트

### 테스트용 외부 API

- **GET**: `https://jsonplaceholder.typicode.com/posts/1` - 샘플 JSON 데이터
- **POST**: `https://httpbin.org/post` - HTTP POST 요청 테스트

### WordPress AJAX 액션

- `wp_ajax_fetch_api_data` - GET 요청 처리
- `wp_ajax_send_api_data` - POST 요청 처리

## 보안 기능

- WordPress nonce 검증
- 입력 데이터 sanitization
- ABSPATH 직접 접근 차단
- 에러 로깅 및 모니터링

## 로깅

모든 API 요청과 응답이 WordPress 에러 로그에 기록됩니다:
- 성공적인 요청: "Simple HTTP API Success"
- 실패한 요청: "Simple HTTP API Error"

## 개발자 참고사항

이 플러그인은 WordPress HTTP API의 다음 함수들을 사용합니다:
- `wp_remote_get()` - GET 요청
- `wp_remote_post()` - POST 요청
- `wp_remote_retrieve_response_code()` - 응답 코드 확인
- `wp_remote_retrieve_body()` - 응답 본문 추출

## 라이센스

GPL v2 or later

## 버전

1.0.0 - 초기 릴리즈
