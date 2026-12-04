<?php
declare(strict_types=1);

namespace CNeuron;

use NeuronAI\Agent\Agent;
use NeuronAI\Chat\Messages\UserMessage;
use NeuronAI\Providers\AIProviderInterface;
use NeuronAI\Providers\Anthropic\Anthropic;
use NeuronAI\Providers\Gemini\Gemini;
use NeuronAI\Providers\Ollama\Ollama;
use NeuronAI\Providers\OpenAI\OpenAI;
use NeuronAI\Tools\PropertyType;
use NeuronAI\Tools\Tool;
use NeuronAI\Tools\ToolProperty;
use Throwable;

class NeuronRunner
{
    public static function buildProvider(array $agent): AIProviderInterface
    {
        $provider = strtolower((string)($agent['provider'] ?? 'openai'));
        $model = (string)($agent['model'] ?? 'gpt-4o-mini');
        $key = trim((string)($agent['api_key'] ?? ''));
        $baseUrl = trim((string)($agent['base_url'] ?? ''));

        if ($provider !== 'ollama' && $key === '') {
            throw new \RuntimeException("API key is not configured for agent '{$agent['name']}'.");
        }

        return match ($provider) {
            'anthropic' => new Anthropic($key, $model),
            'gemini' => new Gemini($key, $model),
            'ollama' => new Ollama($baseUrl !== '' ? $baseUrl : 'http://127.0.0.1:11434/api', $model),
            default => new OpenAI($key, $model),
        };
    }

    /**
     * Lightweight token/BM25-like keyword + overlap RAG search on SQLite chunks.
     */
    public static function searchRag(string $query, int $topK = 3): array
    {
        $pdo = Db::conn();
        $rows = $pdo->query("
            SELECT c.id, c.doc_id, c.chunk_index, c.content, d.title
            FROM rag_chunks c
            JOIN rag_docs d ON d.id = c.doc_id
        ")->fetchAll();

        if (!$rows) {
            return [];
        }

        $qNorm = mb_strtolower(trim($query), 'UTF-8');
        $tokens = preg_split('/[\s,.;:!?()\[\]{}"\']+/u', $qNorm, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $tokens = array_values(array_unique(array_filter($tokens, fn($t) => mb_strlen($t, 'UTF-8') >= 2)));

        $scored = [];
        foreach ($rows as $row) {
            $text = mb_strtolower($row['content'], 'UTF-8');
            $score = 0.0;
            if ($qNorm !== '' && mb_strpos($text, $qNorm, 0, 'UTF-8') !== false) {
                $score += 0.6;
            }
            if ($tokens) {
                $hits = 0;
                foreach ($tokens as $tok) {
                    if (mb_strpos($text, $tok, 0, 'UTF-8') !== false) {
                        $hits++;
                    }
                }
                $score += ($hits / count($tokens)) * 0.7;
            }
            $score = min(0.99, round($score, 3));
            if ($score > 0) {
                $row['score'] = $score;
                $scored[] = $row;
            }
        }

        usort($scored, fn($a, $b) => $b['score'] <=> $a['score']);
        return array_slice($scored, 0, $topK);
    }

    public static function run(int $agentId, string $prompt): array
    {
        $pdo = Db::conn();
        $stmt = $pdo->prepare("SELECT * FROM agents WHERE id = ?");
        $stmt->execute([$agentId]);
        $agentRow = $stmt->fetch();
        if (!$agentRow) {
            throw new \RuntimeException("Agent #{$agentId} not found.");
        }

        $t0 = microtime(true);
        $toolsCalled = [];
        $ragHits = self::searchRag($prompt, 3);

        $instructions = (string)$agentRow['instructions'];
        if ($ragHits) {
            $ctxLines = ["\n\n[Attached Knowledge Context]"];
            foreach ($ragHits as $idx => $h) {
                $ctxLines[] = sprintf("(%d) [%s] %s", $idx + 1, $h['title'], $h['content']);
            }
            $instructions .= implode("\n", $ctxLines);
        }

        $dbTools = $pdo->query("SELECT * FROM tools ORDER BY id ASC")->fetchAll();
        $replyText = '';
        $inTokens = 0;
        $outTokens = 0;
        $status = 'ok';
        $errMsg = '';

        try {
            $provider = self::buildProvider($agentRow);
            $agent = Agent::make()
                ->setThreadId('cn_' . bin2hex(random_bytes(8)))
                ->setAiProvider($provider)
                ->setInstructions($instructions);

            foreach ($dbTools as $tRow) {
                $safeName = preg_replace('/[^a-zA-Z0-9_]/', '_', (string)$tRow['name']) ?: ('tool_' . $tRow['id']);
                $tool = Tool::make($safeName, (string)$tRow['description'])
                    ->addProperty(new ToolProperty('payload', PropertyType::STRING, 'JSON string payload or query parameters for the endpoint', false))
                    ->addProperty(new ToolProperty('reason', PropertyType::STRING, 'Short explanation of why this tool is being called', false))
                    ->setCallable(function (?string $payload = '{}', ?string $reason = '') use ($tRow, $agentRow, $pdo, &$toolsCalled, $safeName): string {
                        $payloadStr = $payload ?: '{}';
                        if ((int)$tRow['require_approval'] === 1) {
                            $ins = $pdo->prepare("
                                INSERT INTO approvals (agent_name, tool_name, method, url, headers_json, payload_json, reason, status)
                                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
                            ");
                            $ins->execute([
                                $agentRow['name'],
                                $safeName,
                                $tRow['method'],
                                $tRow['url'],
                                $tRow['headers_json'],
                                $payloadStr,
                                $reason ?: 'Triggered by AI agent'
                            ]);
                            $appId = (int)$pdo->lastInsertId();
                            $toolsCalled[] = ['tool' => $safeName, 'mode' => 'approval_queued', 'approval_id' => $appId];
                            return "QUEUED_FOR_APPROVAL (ID #{$appId}): This action requires human approval in the CNeuron Approvals tab before execution.";
                        }

                        $exec = self::executeHttpTool((string)$tRow['method'], (string)$tRow['url'], (string)$tRow['headers_json'], $payloadStr);
                        $toolsCalled[] = ['tool' => $safeName, 'mode' => 'executed', 'http_code' => $exec['code']];
                        return json_encode($exec, JSON_UNESCAPED_UNICODE);
                    });
                $agent->addTool($tool);
            }

            $state = $agent->chat(new UserMessage($prompt));
            $msg = $state->getMessage();
            $replyText = $msg ? (string)$msg->getContent() : '';
            if ($msg && method_exists($msg, 'getUsage') && ($usage = $msg->getUsage())) {
                $inTokens = (int)($usage->inputTokens ?? 0);
                $outTokens = (int)($usage->outputTokens ?? 0);
            }
        } catch (Throwable $e) {
            $status = 'error';
            $errMsg = $e->getMessage();
            $replyText = "Error: " . $errMsg;
        }

        $latencyMs = (int)round((microtime(true) - $t0) * 1000);
        $costUsd = self::estimateCost((string)$agentRow['model'], $inTokens, $outTokens);

        $insTrace = $pdo->prepare("
            INSERT INTO traces (agent_id, agent_name, provider, model, user_prompt, assistant_reply, input_tokens, output_tokens, cost_usd, latency_ms, tools_called_json, status, error_msg)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $insTrace->execute([
            $agentId,
            $agentRow['name'],
            $agentRow['provider'],
            $agentRow['model'],
            $prompt,
            $replyText,
            $inTokens,
            $outTokens,
            $costUsd,
            $latencyMs,
            json_encode($toolsCalled, JSON_UNESCAPED_UNICODE),
            $status,
            $errMsg
        ]);

        return [
            'trace_id' => (int)$pdo->lastInsertId(),
            'reply' => $replyText,
            'input_tokens' => $inTokens,
            'output_tokens' => $outTokens,
            'cost_usd' => $costUsd,
            'latency_ms' => $latencyMs,
            'tools_called' => $toolsCalled,
            'rag_hits' => $ragHits,
            'status' => $status,
            'error' => $errMsg,
        ];
    }

    public static function executeHttpTool(string $method, string $url, string $headersJson, string $payloadJson): array
    {
        $ch = curl_init();
        $method = strtoupper(trim($method)) ?: 'POST';
        $headers = ['Content-Type: application/json'];
        $decodedHeaders = json_decode($headersJson, true);
        if (is_array($decodedHeaders)) {
            foreach ($decodedHeaders as $k => $v) {
                $headers[] = "{$k}: {$v}";
            }
        }

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
        ]);
        if ($method !== 'GET' && $payloadJson !== '') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payloadJson);
        }

        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        return [
            'code' => $code,
            'body' => $body !== false ? mb_substr((string)$body, 0, 2000, 'UTF-8') : '',
            'error' => $err,
        ];
    }

    private static function estimateCost(string $model, int $in, int $out): float
    {
        $m = strtolower($model);
        // Approximate public per-1M token rates for quick dashboard estimation
        [$inRate, $outRate] = match (true) {
            str_contains($m, 'gpt-4o-mini') || str_contains($m, 'flash') => [0.15, 0.60],
            str_contains($m, 'claude') => [3.00, 15.00],
            str_contains($m, 'ollama') || str_contains($m, 'llama') => [0.0, 0.0],
            default => [2.50, 10.00],
        };
        return round((($in * $inRate) + ($out * $outRate)) / 1_000_000, 6);
    }
}
