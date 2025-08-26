# LLM Router 외부 클라이언트 통합 가이드 (로그인 관리 · 채팅 사용)

본 가이드는 외부 클라이언트(웹, 서버, 모바일)가 LLM Router Server API와 안전하게 통합하여 로그인(JWT)과 채팅 기능을 사용하는 방법을 단계별로 설명합니다. 모든 예시는 실제 엔드포인트와 실제 데이터 흐름을 기준으로 작성되었습니다.

- Base URL: `http://localhost:8080`
- API 버전: v1
- 인증: Bearer JWT Token
- Content-Type: `application/json`

---

## 1) 사전 준비

- 필수 도구
  - curl: HTTP 요청 테스트용
  - jq: JSON 파싱용 (토큰 추출 등)
- 권장 사항
  - 운영 환경에서는 반드시 HTTPS 사용
  - 브라우저 클라이언트는 CORS 정책을 고려하여 서버의 `CORS_ORIGINS` 설정 필요

참고 문서
- OpenRouter 문서: https://openrouter.ai/docs
- curl 매뉴얼: https://curl.se/docs/manpage.html
- jq 매뉴얼: https://jqlang.github.io/jq/manual/

---

## 2) 인증 흐름 요약

1. 회원가입(`POST /api/v1/register`) 또는 기존 계정 사용
2. 로그인(`POST /api/v1/login`) → JWT 토큰 발급
3. 보호된 API 호출 시 `Authorization: Bearer <JWT>` 헤더 추가
4. 토큰 만료 시 재로그인하여 신규 토큰 발급

---

## 3) 회원가입 (User Registration)

- Endpoint: `POST /api/v1/register`

요청 예시
```json
{
  "email": "user@example.com",
  "username": "testuser",
  "password": "password123"
}
```

성공 응답 (201 Created)
```json
{
  "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
  "user": {
    "id": 5,
    "email": "user@example.com",
    "username": "testuser",
    "daily_limit": 100,
    "minute_limit": 10,
    "created_at": "2025-08-26T20:58:07.302895833+09:00",
    "updated_at": "2025-08-26T20:58:07.302895833+09:00"
  }
}
```

오류 응답 (400 Bad Request)
```json
{
  "error": "Invalid email format",
  "message": "Please provide a valid email address",
  "code": 400
}
```

curl 예시
```bash
curl -X POST http://localhost:8080/api/v1/register \
  -H "Content-Type: application/json" \
  -d '{
    "email": "user@example.com",
    "username": "testuser",
    "password": "password123"
  }'
```

---

## 4) 로그인 (User Login)

- Endpoint: `POST /api/v1/login`

요청 예시
```json
{
  "username": "testuser",
  "password": "password123"
}
```

성공 응답 (200 OK)
```json
{
  "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
  "user": {
    "id": 5,
    "email": "user@example.com",
    "username": "testuser",
    "daily_limit": 100,
    "minute_limit": 10,
    "created_at": "2025-08-26T20:58:07.302895833+09:00",
    "updated_at": "2025-08-26T20:58:07.302895833+09:00"
  }
}
```

오류 응답 (401 Unauthorized)
```json
{
  "error": "Invalid credentials",
  "message": "Username or password is incorrect",
  "code": 401
}
```

curl 예시
```bash
curl -X POST http://localhost:8080/api/v1/login \
  -H "Content-Type: application/json" \
  -d '{
    "username": "testuser",
    "password": "password123"
  }'
```

토큰 보관 및 갱신 전략
- 클라이언트는 로그인 시 받은 JWT를 안전하게 저장합니다.
- JWT 만료 시(401 발생) 즉시 재로그인하여 새로운 토큰을 발급받습니다.
- 브라우저: 메모리 저장 또는 안전한 저장소 사용(로컬스토리지 사용 시 XSS에 유의)
- 서버/모바일: 보안 저장소(환경 변수/OS 키체인 등) 사용 권장

---

## 5) 프로필 조회로 토큰 검증

- Endpoint: `GET /api/v1/profile`
- 인증 필요: Bearer 토큰

성공 응답 (200 OK)
```json
{
  "user": {
    "id": 5,
    "email": "user@example.com", 
    "username": "testuser",
    "daily_limit": 100,
    "minute_limit": 10,
    "created_at": "2025-08-26T20:58:07.302895833+09:00",
    "updated_at": "2025-08-26T20:58:07.302895833+09:00"
  }
}
```

오류 응답 (401 Unauthorized)
```json
{
  "error": "Invalid or expired JWT",
  "message": "Please login again to get a new token",
  "code": 401
}
```

curl 예시
```bash
curl -X GET http://localhost:8080/api/v1/profile \
  -H "Authorization: Bearer $TOKEN"
```

---

## 6) 채팅 사용 (Chat Completion)

- Endpoint: `POST /api/v1/chat`
- 인증 필요: Bearer 토큰

요청 예시
```json
{
  "model": "google/gemma-3-12b-it:free",
  "messages": [
    {
      "role": "user",
      "content": "Hello! How are you?"
    }
  ],
  "max_tokens": 150,
  "temperature": 0.7
}
```

성공 응답 (200 OK)
```json
{
  "id": "gen-1756209702-pvCseThtqkic36TkwqOR",
  "provider": "Chutes",
  "model": "google/gemma-3-12b-it:free",
  "object": "chat.completion",
  "created": 1756209702,
  "choices": [
    {
      "logprobs": null,
      "finish_reason": "stop",
      "native_finish_reason": "stop",
      "index": 0,
      "message": {
        "role": "assistant",
        "content": "Hello! 👋 Yes, I'm here and ready to process your message. Just let me know what you need!",
        "refusal": null,
        "reasoning": null
      }
    }
  ],
  "usage": {
    "prompt_tokens": 34,
    "completion_tokens": 26,
    "total_tokens": 60
  }
}
```

오류 응답 (429 Too Many Requests)
```json
{
  "error": "Rate limit exceeded",
  "message": "Daily limit of 100 requests exceeded. Try again tomorrow.",
  "code": 429
}
```

curl 예시 (로그인 → 토큰 추출 → 채팅 요청)
```bash
# 로그인하여 토큰을 얻습니다
TOKEN=$(curl -s -X POST http://localhost:8080/api/v1/login \
  -H "Content-Type: application/json" \
  -d '{"username": "testuser", "password": "password123"}' | jq -r '.token')

# LLM 채팅 API 호출
curl -X POST http://localhost:8080/api/v1/chat \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "model": "google/gemma-3-12b-it:free",
    "messages": [
      {
        "role": "user",
        "content": "Hello! How are you?"
      }
    ]
  }'
```

클라이언트 코드 예시
- JavaScript (fetch)
```js
async function loginAndChat() {
  const base = 'http://localhost:8080';

  // 1) 로그인
  const loginRes = await fetch(`${base}/api/v1/login`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ username: 'testuser', password: 'password123' })
  });
  if (!loginRes.ok) throw new Error('login failed');
  const { token } = await loginRes.json();

  // 2) 채팅
  const chatRes = await fetch(`${base}/api/v1/chat`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Authorization': `Bearer ${token}`
    },
    body: JSON.stringify({
      model: 'google/gemma-3-12b-it:free',
      messages: [{ role: 'user', content: 'Hello! How are you?' }]
    })
  });
  if (!chatRes.ok) throw new Error('chat failed');
  const chat = await chatRes.json();
  console.log(chat.choices?.[0]?.message?.content);
}
```

- Python (requests)
```python
import requests

base = 'http://localhost:8080'

# 1) 로그인
login = requests.post(
    f'{base}/api/v1/login',
    json={'username': 'testuser', 'password': 'password123'}
)
login.raise_for_status()
TOKEN = login.json()['token']

# 2) 채팅
chat = requests.post(
    f'{base}/api/v1/chat',
    headers={'Authorization': f'Bearer {TOKEN}'},
    json={
        'model': 'google/gemma-3-12b-it:free',
        'messages': [{ 'role': 'user', 'content': 'Hello! How are you?' }]
    }
)
chat.raise_for_status()
print(chat.json()['choices'][0]['message']['content'])
```

---

## 7) 속도 제한 (Rate Limiting)과 재시도 가이드

- 기본 제한 값
  - 일일: 100회 (관리자 1000회)
  - 분당: 10회 (관리자 100회)
  - 알고리즘: SQLite 기반 토큰 버킷

오류 응답 예시 (분당 제한)
```json
{
  "error": "Rate limit exceeded",
  "message": "Minute limit of 10 requests exceeded. Try again in 60 seconds.",
  "code": 429
}
```

클라이언트 처리 권장
- 429 수신 시 메시지 확인 후 대기 및 재시도
- 불필요한 반복 호출을 피하기 위해 요청 간 간격 조절 및 큐잉 설계 권장

---

## 8) 연결/상태 확인 (Health Check)

- Endpoint: `GET /health`
- 인증: 불필요

성공 응답 (200 OK)
```json
{
  "status": "healthy",
  "database": "connected",
  "version": "1.0.0",
  "timestamp": 1756209442,
  "stats": {
    "users": 5,
    "rate_limit_records": 5,
    "idle": 1,
    "in_use": 0,
    "open_connections": 1
  }
}
```

curl 예시
```bash
curl -X GET http://localhost:8080/health
```

---

## 9) 보안 모범 사례

- 운영 환경에서는 HTTPS 필수, 토큰/자격정보 전송 시 중간자 공격 방지
- 토큰은 최소 권한 원칙에 따라 보관하며, 필요 시 즉시 폐기/갱신
- 브라우저 클라이언트는 XSS/CSRF 방어(콘텐츠 보안 정책, SameSite 쿠키 등) 고려
- 서버측 로깅에는 민감정보(비밀번호, 전체 토큰 값) 포함 금지

---

## 10) 문제 해결과 로그 기반 디버깅

- 서버 로그 파일: `server.log`
- 클라이언트에서 오류 발생 시
  - HTTP 상태 코드와 본문(JSON의 `error`, `message`, `code`)을 그대로 기록
  - 401: 토큰 만료/유효하지 않음 → 재로그인
  - 429: 속도 제한 초과 → 대기 후 재시도
  - 400: 유효성 오류 → 요청 페이로드 재검토
- 재현 가능한 최소 요청(curl)과 응답 로그를 첨부하면 원인 파악이 빨라집니다.

---

## 11) 빠른 통합 체크리스트

- [ ] 서버 실행 및 `/health` 정상
- [ ] 회원가입 또는 기존 계정 로그인 성공, 토큰 확보
- [ ] `Authorization: Bearer <token>`로 `/api/v1/profile` 호출 성공
- [ ] `/api/v1/chat` 요청 성공 및 응답의 `choices[0].message.content` 확인
- [ ] 401/429 처리 로직 적용 완료

---

문서 버전: v1.0 (API_SPECIFICATION.md 기반)
최근 업데이트: 2025-08-26
