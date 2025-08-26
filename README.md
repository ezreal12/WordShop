# WordShop2 - WordPress Local Development Project

## 프로젝트 개요

WordShop2는 "local site wordpress"로 구현된 로컬 WordPress 개발 환경입니다. 이 프로젝트는 nginx + PHP + MySQL 스택을 사용하여 `wordshop.local` 도메인으로 실행됩니다.

## 📁 프로젝트 구조

```
WordShop2/
├── .windsurf/                      # Windsurf IDE 설정
│   └── rules/                      # 개발 규칙
│       ├── dev-rule.md            # 개발 규칙 정의
│       └── project-rule.md        # 프로젝트 규칙
├── app/                           # 애플리케이션 파일들
│   └── public/                    # WordPress 루트 디렉토리
│       ├── wp-admin/              # WordPress 관리자 (2511개 파일)
│       ├── wp-content/            # WordPress 콘텐츠
│       │   ├── plugins/           # 플러그인 디렉토리
│       │   │   ├── simple-http-api/  # 커스텀 HTTP API 플러그인
│       │   │   └── index.php
│       │   ├── themes/            # 테마 디렉토리
│       │   ├── uploads/           # 업로드 파일들
│       │   └── languages/         # 언어 파일들
│       ├── wp-includes/           # WordPress 코어 라이브러리
│       ├── wp-config.php          # WordPress 설정 파일
│       ├── index.php              # WordPress 메인 파일
│       └── .htaccess              # Apache/Nginx 리라이트 규칙
├── conf/                          # 서버 설정 파일들
│   ├── nginx/                     # Nginx 설정
│   │   ├── nginx.conf.hbs         # 메인 설정
│   │   ├── site.conf.hbs          # 사이트 설정
│   │   └── includes/              # 포함 설정들
│   ├── php/                       # PHP 설정
│   │   ├── php.ini.hbs            # PHP 설정
│   │   ├── php-fpm.conf.hbs       # PHP-FPM 설정
│   │   └── php-fpm.d/             # PHP-FPM 풀 설정
│   └── mysql/                     # MySQL 설정
│       └── my.cnf.hbs             # MySQL 설정 파일
├── logs/                          # 로그 파일들
├── .gitignore                     # Git 무시 파일 목록
└── README.md                      # 이 파일
```

## 🚀 개발 환경 설정

### 시스템 요구사항
- Linux 환경
- Nginx 1.26.1+
- PHP 8.0+ with PHP-FPM
- MySQL/MariaDB 8.0+
- Local by Flywheel (또는 유사한 로컬 개발 도구)

### 사이트 접속
- **도메인**: `wordshop.local`
- **관리자**: `http://wordshop.local/wp-admin/`
- **프론트엔드**: `http://wordshop.local/`

### WordPress 설정
```php
// wp-config.php 주요 설정
define( 'DB_NAME', 'local' );
define( 'DB_USER', 'root' );
define( 'DB_PASSWORD', 'root' );
define( 'DB_HOST', 'localhost' );
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'WP_DEBUG', false );
```

## 📦 Simple HTTP API 플러그인

### 플러그인 개요
외부 API와의 HTTP 통신을 시연하는 WordPress 플러그인입니다. GET/POST 요청을 통해 실제 외부 API와 통신하며, 관리자 페이지와 프론트엔드 숏코드를 제공합니다.

### 플러그인 구조
```
simple-http-api/
├── simple-http-api.php            # 메인 플러그인 파일 (295줄)
├── js/                            # JavaScript 파일들
│   ├── admin.js                   # 관리자 페이지용 (105줄)
│   └── frontend.js                # 프론트엔드용 (89줄)
├── css/                           # 스타일시트
│   └── style.css                  # 플러그인 스타일 (91줄)
├── test-api.php                   # API 테스트 스크립트
└── README.md                      # 플러그인 문서
```

### 핵심 기능

#### 1. HTTP GET 요청
- **대상 API**: JSONPlaceholder (`https://jsonplaceholder.typicode.com/posts/1`)
- **WordPress 함수**: `wp_remote_get()`
- **응답 처리**: JSON 데이터 파싱 및 표시
- **에러 처리**: 네트워크 오류 및 HTTP 에러 코드 처리

#### 2. HTTP POST 요청
- **대상 API**: HTTPBin (`https://httpbin.org/post`)
- **WordPress 함수**: `wp_remote_post()`
- **데이터 전송**: JSON 형태의 사용자 입력 데이터
- **보안**: 데이터 sanitization 및 nonce 검증

#### 3. 관리자 인터페이스
- **위치**: `설정 > HTTP API`
- **기능**: 실시간 API 테스트 및 응답 확인
- **AJAX**: 페이지 새로고침 없이 API 호출

#### 4. 프론트엔드 숏코드
- **사용법**: `[simple_http_api]`
- **옵션**: `show_form="false"` (양식 숨김)
- **스타일**: 반응형 CSS 디자인

#### 5. 보안 기능
- WordPress nonce 검증
- 입력 데이터 sanitization
- CSRF 공격 방지
- 직접 파일 접근 차단

## 🛠 플러그인 개발 프로세스

### 1. 개발 환경 준비
```bash
# 플러그인 디렉토리 생성
mkdir /home/siusiu/WordShop2/app/public/wp-content/plugins/simple-http-api

# 필요한 디렉토리 구조 생성
cd /home/siusiu/WordShop2/app/public/wp-content/plugins/simple-http-api
mkdir js css
```

### 2. WordPress 플러그인 표준 준수
```php
<?php
/**
 * Plugin Name: Simple HTTP API
 * Description: WordPress plugin demonstrating HTTP API communication
 * Version: 1.0.0
 * Author: WordShop2 Developer
 * License: GPL v2 or later
 * Text Domain: simple-http-api
 */

// 직접 접근 방지
if (!defined('ABSPATH')) {
    exit;
}
```

### 3. 클래스 기반 아키텍처
```php
class SimpleHttpApiPlugin {
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('wp_ajax_fetch_api_data', array($this, 'fetch_api_data'));
        // ... 추가 훅들
    }
}
```

### 4. WordPress HTTP API 활용
```php
// GET 요청 예제
$response = wp_remote_get('https://api.example.com/data', array(
    'timeout' => 15,
    'headers' => array('Content-Type' => 'application/json')
));

// POST 요청 예제
$response = wp_remote_post('https://api.example.com/endpoint', array(
    'timeout' => 15,
    'headers' => array('Content-Type' => 'application/json'),
    'body' => json_encode($data)
));
```

### 5. 에러 처리 및 로깅
```php
if (is_wp_error($response)) {
    error_log('Simple HTTP API Error: ' . $response->get_error_message());
    wp_send_json_error('API request failed');
}
```

## 📋 플러그인 설치 방법

### 방법 1: 직접 파일 복사 (현재 상태)
플러그인이 이미 설치되어 있습니다:
```bash
ls -la /home/siusiu/WordShop2/app/public/wp-content/plugins/simple-http-api/
```

### 방법 2: WordPress 관리자를 통한 설치
1. WordPress 관리자 (`http://wordshop.local/wp-admin/`)에 로그인
2. `플러그인 > 새로 추가` 메뉴 선택
3. `플러그인 업로드` 클릭
4. ZIP 파일 업로드 및 설치
5. 플러그인 활성화

### 방법 3: FTP/SFTP를 통한 설치
```bash
# 플러그인 파일을 플러그인 디렉토리로 복사
cp -r simple-http-api/ /path/to/wordpress/wp-content/plugins/
```

## 🎮 플러그인 실행 방법

### 1. WordPress 관리자에서 테스트

#### 단계별 실행:
1. **관리자 로그인**
   ```
   URL: http://wordshop.local/wp-admin/
   ```

2. **플러그인 활성화**
   - `플러그인` 메뉴 선택
   - `Simple HTTP API` 찾기
   - `활성화` 버튼 클릭

3. **설정 페이지 접속**
   - `설정 > HTTP API` 메뉴 선택

4. **GET 요청 테스트**
   - `Fetch Sample Data` 버튼 클릭
   - API 응답 확인
   - JSON 데이터 및 HTTP 상태 코드 확인

5. **POST 요청 테스트**
   - 양식에 테스트 데이터 입력:
     - Name: 테스트 이름
     - Email: 유효한 이메일 주소
     - Message: 테스트 메시지
   - `Send Test Data` 버튼 클릭
   - 전송 결과 및 API 응답 확인

### 2. 프론트엔드 숏코드 사용

#### 기본 사용법:
```php
// 페이지나 포스트에 추가
[simple_http_api]

// 양식 없이 사용 (GET 요청만)
[simple_http_api show_form="false"]
```

#### 실행 단계:
1. WordPress 관리자에서 페이지 또는 포스트 편집
2. 콘텐츠에 숏코드 `[simple_http_api]` 추가
3. 페이지 저장 및 발행
4. 프론트엔드에서 페이지 방문
5. `Fetch Sample Data` 버튼으로 GET 요청 테스트
6. 양식으로 POST 요청 테스트

### 3. 개발자 도구를 통한 디버깅

#### 브라우저 개발자 도구:
```javascript
// 콘솔에서 AJAX 요청 모니터링
console.log('Simple HTTP API loaded');

// 네트워크 탭에서 API 호출 확인
// - admin-ajax.php 요청들
// - 외부 API 호출들
```

#### WordPress 디버그 로그:
```php
// wp-config.php에서 디버그 모드 활성화
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);

// 로그 파일 확인
tail -f /path/to/wordpress/wp-content/debug.log
```

## 🧪 플러그인 테스트 방법

### 1. 자동 테스트 스크립트 실행
```bash
# 플러그인 디렉토리에서 테스트 실행
cd /home/siusiu/WordShop2/app/public/wp-content/plugins/simple-http-api
php test-api.php
```

**예상 출력:**
```
Simple HTTP API Plugin - Functionality Test
==========================================

=== Checking Plugin Structure ===
✅ simple-http-api.php exists
✅ js/admin.js exists
✅ js/frontend.js exists
✅ css/style.css exists
✅ README.md exists

=== Testing GET Request ===
✅ GET Request Success (HTTP 200)
Title: sunt aut facere repellat provident occaecati excepturi optio reprehenderit
User ID: 1

=== Testing POST Request ===
✅ POST Request Success (HTTP 200)
Sent Name: Test User
Sent Email: test@example.com

=== Test Summary ===
Plugin Structure: ✅ OK
GET Request: ✅ OK
POST Request: ✅ OK

🎉 All tests passed! Plugin is ready to use.
```

### 2. 수동 테스트 체크리스트

#### WordPress 관리자 테스트:
- [ ] 플러그인 활성화/비활성화 정상 작동
- [ ] 관리자 메뉴에 `설정 > HTTP API` 항목 표시
- [ ] GET 요청 버튼 클릭 시 정상 응답
- [ ] POST 요청 양식 제출 시 정상 응답
- [ ] 에러 상황에서 적절한 메시지 표시
- [ ] AJAX 요청이 페이지 새로고침 없이 작동

#### 프론트엔드 테스트:
- [ ] 숏코드 `[simple_http_api]` 정상 렌더링
- [ ] GET 요청 버튼 작동
- [ ] POST 양식 정상 작동
- [ ] 반응형 디자인 (모바일/데스크톱)
- [ ] CSS 스타일 정상 적용

#### 보안 테스트:
- [ ] Nonce 검증 작동
- [ ] 직접 파일 접근 차단
- [ ] 입력 데이터 sanitization
- [ ] CSRF 공격 방지

### 3. 성능 테스트

#### API 응답 시간 측정:
```bash
# GET 요청 응답 시간 테스트
time curl -s "https://jsonplaceholder.typicode.com/posts/1"

# POST 요청 응답 시간 테스트
time curl -s -X POST -H "Content-Type: application/json" \
  -d '{"test":"data"}' "https://httpbin.org/post"
```

#### WordPress 성능 영향 확인:
```php
// 플러그인 로드 시간 측정
add_action('init', function() {
    error_log('Simple HTTP API Plugin loaded in: ' . 
              (microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']) . 's');
});
```

### 4. 에러 시나리오 테스트

#### 네트워크 에러 시뮬레이션:
```php
// 존재하지 않는 API 엔드포인트 테스트
$response = wp_remote_get('https://invalid-api.example.com/data');

// 타임아웃 테스트 (짧은 timeout 설정)
$response = wp_remote_get('https://httpbin.org/delay/10', array(
    'timeout' => 1
));
```

## 📊 로그 및 모니터링

### WordPress 에러 로그
```bash
# 로그 파일 실시간 모니터링
tail -f /path/to/wordpress/wp-content/debug.log | grep "Simple HTTP API"

# 성공적인 API 호출
[26-Aug-2024 20:34:15 UTC] Simple HTTP API Success: Fetched data from external API

# 실패한 API 호출
[26-Aug-2024 20:34:15 UTC] Simple HTTP API Error: cURL error 28: Timeout
```

### 서버 로그
```bash
# Nginx 접근 로그
tail -f /path/to/nginx/access.log | grep "simple-http-api"

# PHP-FPM 로그
tail -f /path/to/php-fpm/error.log
```

## 🔧 트러블슈팅

### 자주 발생하는 문제들

#### 1. 플러그인이 관리자 목록에 표시되지 않음
```bash
# 파일 권한 확인
chmod 644 simple-http-api.php
chown www-data:www-data simple-http-api.php

# 문법 오류 확인
php -l simple-http-api.php
```

#### 2. AJAX 요청이 작동하지 않음
```javascript
// 브라우저 콘솔에서 확인
console.log(simple_http_api.ajax_url);
console.log(simple_http_api.nonce);

// 네트워크 탭에서 admin-ajax.php 요청 상태 확인
```

#### 3. 외부 API 호출 실패
```php
// wp-config.php에서 cURL 설정 확인
define('WP_HTTP_BLOCK_EXTERNAL', false);

// SSL 인증서 문제 해결 (개발환경에서만)
add_filter('https_ssl_verify', '__return_false');
```

## 📚 참고 자료

### WordPress 개발 문서
- [Plugin Handbook](https://developer.wordpress.org/plugins/)
- [HTTP API](https://developer.wordpress.org/plugins/http-api/)
- [AJAX in Plugins](https://developer.wordpress.org/plugins/javascript/ajax/)

### 외부 API 문서
- [JSONPlaceholder](https://jsonplaceholder.typicode.com/)
- [HTTPBin](https://httpbin.org/)

### 개발 도구
- [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/)
- [Plugin Security Best Practices](https://developer.wordpress.org/plugins/security/)

## 🤝 기여 가이드

### 개발 규칙 (dev-rule.md 준수)
1. 소스 코드는 300라인 이하로 유지
2. 수정 후 API 테스트 또는 유닛 테스트 실행
3. 가상 코드, 모의 코드, 가짜 데이터 사용 금지
4. 모든 결과는 로그 기반으로 보고
5. 단계별 개발 및 웹 검색을 통한 도구 정보 수집
6. 상세한 프로젝트 로그 작성
7. 에러 발생 시 웹 검색을 통한 해결책 모색
8. 점진적 개발 및 사용자 승인 후 다음 단계 진행

### 프로젝트 규칙 (project-rule.md 준수)
- 간단한 구조의 프로젝트 우선
- 명확한 구조 유지
- 핵심 기능 충족하는 빠른 개발
- "local site wordpress" 환경 활용

---

**프로젝트 상태**: ✅ 완료 (2024-08-26)  
**마지막 테스트**: ✅ 통과  
**플러그인 버전**: 1.0.0  
**WordPress 호환성**: 6.8.2+  
**PHP 호환성**: 8.0+
