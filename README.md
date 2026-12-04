[English](#english) · [한국어](#한국어)

---

<a id="english"></a>
# 🧠 CNeuron — Self-Hosted Control Dashboard for Neuron AI (PHP)

**CNeuron** is a lightweight, zero-bloat self-hosted admin dashboard, execution trace/cost monitor, RAG debugger, and Human-in-the-loop approval console built for **[Neuron AI](https://github.com/neuron-core/neuron-ai)** (`neuron-core/neuron-ai` v4+).

Instead of wiring up heavy SaaS APMs or rebuilding admin UIs for every PHP AI project, deploy **CNeuron** in seconds as an independent AI control hub and connect any website (PHP, WordPress, Laravel, Next.js, Python) via **REST API / Webhook Tools** and a **1-line chat widget**.

## ✨ Key Features
1. **📊 Execution Traces & Token Cost Monitor**: Logs every agent run (`input/output tokens`, estimated USD cost, latency in ms, and tool calls) into SQLite.
2. **⏳ Human-in-the-Loop Approval Queue**: Mark sensitive external Webhook tools as *Require Approval*. The agent pauses before calling the endpoint so an admin can inspect, edit the JSON payload, and click **Approve & Execute** or **Reject**.
3. **🤖 Agent & LLM Switcher + Playground**: Switch between **OpenAI, Anthropic (Claude), Google Gemini, and Ollama**, edit system prompts, and test live without code deploys.
4. **📚 RAG Knowledge Uploader & Score Debugger**: Chunk and index text/Markdown policies in SQLite and inspect exact retrieval scores (`Top-K`) before going live.
5. **🔗 External Webhook Tools & 1-Line Widget**: Register any external REST API / Webhook endpoint as a Neuron AI tool, and embed `<script src=".../widget.js">` on any site.

## ⚡ 10-Second 1-Click Deploy with CHost
Want PHP 8.3, SQLite, Nginx/Apache, and automatic Let's Encrypt SSL configured in one click?
Use **[CHost](https://github.com/1clickmake/CHost)** (`https://chost.cmake.work`), clone `1clickmake/CNeuron`, and launch your dashboard immediately.

## 🚀 Manual Installation
```bash
git clone https://github.com/1clickmake/CNeuron.git
cd CNeuron
composer install --no-dev
```
Point your web server document root to the project folder (PHP 8.2+ with `pdo_sqlite`, `curl`, `openssl`).
- Default admin password: `admin1234` (change it after first sign-in or via SQLite `settings` table).

---

<a id="한국어"></a>
# 🧠 CNeuron — Neuron AI 전용 셀프호스팅 관제 대시보드 (PHP)

**CNeuron**은 PHP 대표 AI 에이전트 프레임워크 **[Neuron AI](https://github.com/neuron-core/neuron-ai)** (`neuron-core/neuron-ai` v4+)를 위한 초경량 셀프호스팅 관리자 대시보드입니다.

유료 외부 APM이나 무거운 프레임워크 없이 SQLite 기반으로 10초 만에 띄울 수 있으며, 기존 쇼핑몰·워드프레스·라라벨·Next.js 등 어떤 웹사이트와도 **REST API / Webhook 툴** 및 **1줄 채팅 위젯**으로 즉시 연동할 수 있습니다.

## ✨ 핵심 기능
1. **📊 실행 트레이스 & 토큰/비용 모니터**: 에이전트 호출마다 입출력 토큰, 예상 비용(USD), 응답 지연시간(ms)을 SQLite에 자동 기록합니다.
2. **⏳ Human-in-the-Loop 승인 대기열**: 환불·메일 발송·DB 변경 등 민감한 외부 Webhook 툴은 실행 전 대기열에 멈춰 두었다가, 관리자가 Payload를 검토/수정 후 **`[Approve & Execute]`**를 눌러 실행합니다.
3. **🤖 에이전트 & LLM 스위처 + 플레이그라운드**: **OpenAI, Claude, Gemini, Ollama** 모델 전환 및 시스템 프롬프트 수정을 코드 배포 없이 실시간 테스트할 수 있습니다.
4. **📚 RAG 문서 청킹 & 검색 점수 디버거**: 약관·매뉴얼 문서를 청킹해 인덱싱하고, 질문 시 어떤 문단이 몇 점으로 검색되는지 눈으로 확인합니다.
5. **🔗 외부 Webhook 툴 & 1줄 위젯**: 외부 서비스 API를 AI 툴로 등록하고, `<script src=".../widget.js">` 한 줄로 어느 사이트에나 AI 챗봇을 붙입니다.

## ⚡ CHost 패널로 10초 원클릭 배포
PHP 8.3, 웹서버, 무료 SSL까지 한 번에 세팅하려면 **[CHost](https://github.com/1clickmake/CHost)** (`https://chost.cmake.work`)를 이용해 보세요.

## 🚀 수동 설치
```bash
git clone https://github.com/1clickmake/CNeuron.git
cd CNeuron
composer install --no-dev
```
- 요구 사항: PHP 8.2+ (`pdo_sqlite`, `curl`, `openssl`)
- 초기 관리자 비밀번호: `admin1234`
