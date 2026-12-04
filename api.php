<?php
declare(strict_types=1);

@ini_set('display_errors', '0');
require_once __DIR__ . '/vendor/autoload.php';

use CNeuron\Db;
use CNeuron\NeuronRunner;

if (session_status() === PHP_SESSION_NONE) {
    session_name('cneuron_session');
    session_set_cookie_params([
        'lifetime' => 86400 * 7,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function out(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function isAuthed(): bool
{
    return !empty($_SESSION['cn_authed']) && $_SESSION['cn_authed'] === true;
}

function isWidgetAuthed(): bool
{
    $hdr = trim((string)($_SERVER['HTTP_X_CNEURON_KEY'] ?? ''));
    if ($hdr === '') {
        return false;
    }
    $expected = Db::getSetting('widget_api_key');
    return $expected !== '' && hash_equals($expected, $hdr);
}

$pdo = Db::conn();
$action = $_GET['action'] ?? '';
$raw = file_get_contents('php://input');
$input = $raw ? (json_decode($raw, true) ?: []) : $_POST;

// CORS for external widget.js
if ($action === 'widget_chat') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Headers: Content-Type, X-CNeuron-Key');
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        exit;
    }
}

if ($action === 'status') {
    out([
        'success' => true,
        'authed' => isAuthed(),
        'composer_ready' => class_exists(\NeuronAI\Agent\Agent::class),
    ]);
}

if ($action === 'login') {
    $pw = (string)($input['password'] ?? '');
    if ($pw !== '' && password_verify($pw, Db::getSetting('admin_pw_hash'))) {
        $_SESSION['cn_authed'] = true;
        out(['success' => true]);
    }
    out(['success' => false, 'error' => 'Invalid password.'], 401);
}

if ($action === 'logout') {
    $_SESSION = [];
    session_destroy();
    out(['success' => true]);
}

// Public Widget Endpoint (Protected by X-CNeuron-Key or same-origin demo)
if ($action === 'widget_chat') {
    if (!isAuthed() && !isWidgetAuthed()) {
        out(['success' => false, 'error' => 'Invalid X-CNeuron-Key'], 401);
    }
    $agentId = (int)($input['agent_id'] ?? 1);
    $prompt = trim((string)($input['prompt'] ?? ''));
    if ($prompt === '') {
        out(['success' => false, 'error' => 'Prompt is required.'], 400);
    }
    try {
        $res = NeuronRunner::run($agentId, $prompt);
        out(['success' => true, 'data' => $res]);
    } catch (\Throwable $e) {
        out(['success' => false, 'error' => $e->getMessage()], 500);
    }
}

if (!isAuthed()) {
    out(['success' => false, 'error' => 'Authentication required.'], 401);
}

if ($action === 'overview') {
    $stats = $pdo->query("
        SELECT
            COUNT(*) as total_runs,
            COALESCE(SUM(input_tokens + output_tokens), 0) as total_tokens,
            COALESCE(SUM(cost_usd), 0) as total_cost,
            COALESCE(AVG(latency_ms), 0) as avg_latency
        FROM traces
    ")->fetch();
    $pendingApprovals = (int)$pdo->query("SELECT COUNT(*) FROM approvals WHERE status = 'pending'")->fetchColumn();
    $docCount = (int)$pdo->query("SELECT COUNT(*) FROM rag_docs")->fetchColumn();
    $toolCount = (int)$pdo->query("SELECT COUNT(*) FROM tools")->fetchColumn();

    out([
        'success' => true,
        'stats' => $stats,
        'pending_approvals' => $pendingApprovals,
        'doc_count' => $docCount,
        'tool_count' => $toolCount,
        'widget_api_key' => Db::getSetting('widget_api_key'),
    ]);
}

// Agents CRUD
if ($action === 'agents_list') {
    $rows = $pdo->query("SELECT id, name, provider, model, base_url, instructions, temperature, CASE WHEN api_key != '' THEN 1 ELSE 0 END as has_key, created_at FROM agents ORDER BY id ASC")->fetchAll();
    out(['success' => true, 'agents' => $rows]);
}

if ($action === 'agent_save') {
    $id = (int)($input['id'] ?? 0);
    $name = trim((string)($input['name'] ?? ''));
    $provider = trim((string)($input['provider'] ?? 'openai'));
    $model = trim((string)($input['model'] ?? 'gpt-4o-mini'));
    $apiKey = trim((string)($input['api_key'] ?? ''));
    $baseUrl = trim((string)($input['base_url'] ?? ''));
    $instructions = trim((string)($input['instructions'] ?? ''));
    $temp = (float)($input['temperature'] ?? 0.4);

    if ($name === '' || $model === '') {
        out(['success' => false, 'error' => 'Agent name and model are required.'], 400);
    }

    if ($id > 0) {
        if ($apiKey !== '') {
            $st = $pdo->prepare("UPDATE agents SET name=?, provider=?, model=?, api_key=?, base_url=?, instructions=?, temperature=? WHERE id=?");
            $st->execute([$name, $provider, $model, $apiKey, $baseUrl, $instructions, $temp, $id]);
        } else {
            $st = $pdo->prepare("UPDATE agents SET name=?, provider=?, model=?, base_url=?, instructions=?, temperature=? WHERE id=?");
            $st->execute([$name, $provider, $model, $baseUrl, $instructions, $temp, $id]);
        }
    } else {
        $st = $pdo->prepare("INSERT INTO agents (name, provider, model, api_key, base_url, instructions, temperature) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $st->execute([$name, $provider, $model, $apiKey, $baseUrl, $instructions, $temp]);
        $id = (int)$pdo->lastInsertId();
    }
    out(['success' => true, 'id' => $id]);
}

if ($action === 'agent_delete') {
    $id = (int)($input['id'] ?? 0);
    $pdo->prepare("DELETE FROM agents WHERE id = ?")->execute([$id]);
    out(['success' => true]);
}

// Playground Run
if ($action === 'chat') {
    $agentId = (int)($input['agent_id'] ?? 1);
    $prompt = trim((string)($input['prompt'] ?? ''));
    if ($prompt === '') {
        out(['success' => false, 'error' => 'Prompt is required.'], 400);
    }
    try {
        $res = NeuronRunner::run($agentId, $prompt);
        out(['success' => true, 'data' => $res]);
    } catch (\Throwable $e) {
        out(['success' => false, 'error' => $e->getMessage()], 500);
    }
}

// Traces
if ($action === 'traces_list') {
    $rows = $pdo->query("SELECT * FROM traces ORDER BY id DESC LIMIT 100")->fetchAll();
    out(['success' => true, 'traces' => $rows]);
}

// Approvals (Human-in-the-loop)
if ($action === 'approvals_list') {
    $rows = $pdo->query("SELECT * FROM approvals ORDER BY CASE WHEN status='pending' THEN 0 ELSE 1 END, id DESC LIMIT 100")->fetchAll();
    out(['success' => true, 'approvals' => $rows]);
}

if ($action === 'approval_decide') {
    $id = (int)($input['id'] ?? 0);
    $decision = ($input['decision'] ?? '') === 'rejected' ? 'rejected' : 'approved';
    $editedPayload = isset($input['payload_json']) ? (string)$input['payload_json'] : null;

    $st = $pdo->prepare("SELECT * FROM approvals WHERE id = ?");
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        out(['success' => false, 'error' => 'Approval item not found.'], 404);
    }

    if ($decision === 'rejected') {
        $pdo->prepare("UPDATE approvals SET status='rejected', decided_at=CURRENT_TIMESTAMP WHERE id=?")->execute([$id]);
        out(['success' => true, 'status' => 'rejected']);
    }

    $payloadToUse = $editedPayload !== null ? $editedPayload : (string)$row['payload_json'];
    $exec = NeuronRunner::executeHttpTool((string)$row['method'], (string)$row['url'], (string)$row['headers_json'], $payloadToUse);
    $respBody = $exec['error'] ? ('Error: ' . $exec['error']) : $exec['body'];

    $up = $pdo->prepare("UPDATE approvals SET status='approved', payload_json=?, exec_status_code=?, exec_response=?, decided_at=CURRENT_TIMESTAMP WHERE id=?");
    $up->execute([$payloadToUse, $exec['code'], $respBody, $id]);

    out(['success' => true, 'status' => 'approved', 'exec' => $exec]);
}

// RAG Docs & Debugger
if ($action === 'rag_list') {
    $docs = $pdo->query("SELECT * FROM rag_docs ORDER BY id DESC")->fetchAll();
    out(['success' => true, 'docs' => $docs]);
}

if ($action === 'rag_upload') {
    $title = trim((string)($input['title'] ?? 'Untitled Document'));
    $content = trim((string)($input['content'] ?? ''));
    $chunkSize = max(150, min(2000, (int)($input['chunk_size'] ?? 600)));
    if ($content === '') {
        out(['success' => false, 'error' => 'Document text content is required.'], 400);
    }

    $chunks = [];
    $len = strlen($content);
    // Split cleanly by paragraphs/sentences up to chunkSize
    $paras = preg_split("/\r?\n\r?\n+/", $content) ?: [$content];
    $buf = '';
    foreach ($paras as $p) {
        $p = trim($p);
        if ($p === '') continue;
        if (strlen($buf) + strlen($p) + 2 <= $chunkSize) {
            $buf = $buf === '' ? $p : ($buf . "\n\n" . $p);
        } else {
            if ($buf !== '') $chunks[] = $buf;
            if (strlen($p) > $chunkSize) {
                for ($i = 0; $i < strlen($p); $i += $chunkSize) {
                    $chunks[] = substr($p, $i, $chunkSize);
                }
                $buf = '';
            } else {
                $buf = $p;
            }
        }
    }
    if ($buf !== '') $chunks[] = $buf;

    $pdo->beginTransaction();
    $st = $pdo->prepare("INSERT INTO rag_docs (title, chunk_size, chunk_count) VALUES (?, ?, ?)");
    $st->execute([$title, $chunkSize, count($chunks)]);
    $docId = (int)$pdo->lastInsertId();

    $cst = $pdo->prepare("INSERT INTO rag_chunks (doc_id, chunk_index, content) VALUES (?, ?, ?)");
    foreach ($chunks as $idx => $c) {
        $cst->execute([$docId, $idx + 1, $c]);
    }
    $pdo->commit();

    out(['success' => true, 'id' => $docId, 'chunk_count' => count($chunks)]);
}

if ($action === 'rag_delete') {
    $id = (int)($input['id'] ?? 0);
    $pdo->prepare("DELETE FROM rag_docs WHERE id = ?")->execute([$id]);
    out(['success' => true]);
}

if ($action === 'rag_search') {
    $q = trim((string)($input['query'] ?? $_GET['query'] ?? ''));
    if ($q === '') {
        out(['success' => true, 'hits' => []]);
    }
    $hits = NeuronRunner::searchRag($q, 5);
    out(['success' => true, 'hits' => $hits]);
}

// Webhook Tools CRUD
if ($action === 'tools_list') {
    $rows = $pdo->query("SELECT * FROM tools ORDER BY id ASC")->fetchAll();
    out(['success' => true, 'tools' => $rows]);
}

if ($action === 'tool_save') {
    $name = trim((string)($input['name'] ?? ''));
    $desc = trim((string)($input['description'] ?? ''));
    $method = strtoupper(trim((string)($input['method'] ?? 'POST')));
    $url = trim((string)($input['url'] ?? ''));
    $headers = trim((string)($input['headers_json'] ?? '{}')) ?: '{}';
    $reqApp = !empty($input['require_approval']) ? 1 : 0;

    if ($name === '' || $url === '') {
        out(['success' => false, 'error' => 'Tool name and endpoint URL are required.'], 400);
    }

    $st = $pdo->prepare("INSERT INTO tools (name, description, method, url, headers_json, require_approval) VALUES (?, ?, ?, ?, ?, ?)");
    $st->execute([$name, $desc ?: $name, $method, $url, $headers, $reqApp]);
    out(['success' => true, 'id' => (int)$pdo->lastInsertId()]);
}

if ($action === 'tool_delete') {
    $id = (int)($input['id'] ?? 0);
    $pdo->prepare("DELETE FROM tools WHERE id = ?")->execute([$id]);
    out(['success' => true]);
}

if ($action === 'change_pw') {
    $cur = (string)($input['current_pw'] ?? '');
    $new = (string)($input['new_pw'] ?? '');
    if (strlen($new) < 4) {
        out(['success' => false, 'error' => 'New password must be at least 4 characters.'], 400);
    }
    if (!password_verify($cur, Db::getSetting('admin_pw_hash'))) {
        out(['success' => false, 'error' => 'Current password is incorrect.'], 403);
    }
    Db::setSetting('admin_pw_hash', password_hash($new, PASSWORD_BCRYPT));
    out(['success' => true]);
}

out(['success' => false, 'error' => 'Unknown action.'], 404);
