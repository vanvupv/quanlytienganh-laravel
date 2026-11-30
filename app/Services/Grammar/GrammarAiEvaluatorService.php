<?php

namespace App\Services\Grammar;

use App\Models\Grammar\GrammarReview;
use Illuminate\Support\Facades\Http;

/**
 * AI Evaluator supporting both Google Gemini and OpenAI ChatGPT
 * to deeply evaluate a student's grammar review against the reference lesson.
 */
class GrammarAiEvaluatorService
{
    public function __construct(private GrammarEvaluationService $localEvaluator)
    {
    }

    /**
     * Evaluate a GrammarReview using 'gemini' or 'openai'.
     */
    public function evaluate(GrammarReview $review, string $provider, ?string $overrideApiKey = null): array
    {
        $provider = strtolower(trim($provider));
        if (!in_array($provider, ['gemini', 'openai'], true)) {
            throw new \InvalidArgumentException('Nhà cung cấp AI không hợp lệ. Chỉ hỗ trợ Gemini hoặc ChatGPT (OpenAI).');
        }

        $pairs = $this->localEvaluator->extractComparisonPairs($review);
        $lessonTitle = $review->lesson->title ?? 'Bài học ngữ pháp';

        $referenceBlock = '';
        $studentBlock = '';
        foreach ($pairs as $i => $p) {
            $referenceBlock .= "### Phần " . ($i + 1) . ": " . $p['title'] . "\n" . $p['reference'] . "\n\n";
            $studentBlock .= "### Phần " . ($i + 1) . ": " . $p['title'] . "\n" . ($p['student'] !== '' ? $p['student'] : '(Học viên để trống)') . "\n\n";
        }

        $prompt = $this->buildEvaluationPrompt($lessonTitle, trim($referenceBlock), trim($studentBlock));

        if ($provider === 'gemini') {
            $apiKey = trim((string) ($overrideApiKey ?: config('services.gemini.api_key')));
            $model = config('services.gemini.model', 'gemini-2.5-flash');
            if ($apiKey === '') {
                throw new \RuntimeException('Chưa cấu hình GEMINI_API_KEY trong file .env (hoặc bạn có thể nhập tạm API Key ở ô bên cạnh để thử ngay).');
            }
            $rawJson = $this->callGemini($apiKey, $model, $prompt);
            $engineLabel = "AI Google Gemini ({$model})";
        } else {
            $apiKey = trim((string) ($overrideApiKey ?: config('services.openai.api_key')));
            $model = config('services.openai.model', 'gpt-4o-mini');
            if ($apiKey === '') {
                throw new \RuntimeException('Chưa cấu hình OPENAI_API_KEY trong file .env (hoặc bạn có thể nhập tạm API Key ở ô bên cạnh để thử ngay).');
            }
            $rawJson = $this->callOpenAi($apiKey, $model, $prompt);
            $engineLabel = "AI OpenAI ChatGPT ({$model})";
        }

        $parsed = $this->parseJsonResponse($rawJson);

        return [
            'engine' => $provider,
            'engine_label' => $engineLabel,
            'evaluated_at' => now()->format('H:i · d/m/Y'),
            'overall_score' => max(0, min(100, (int) ($parsed['overall_score'] ?? $review->score))),
            'grade' => (string) ($parsed['grade'] ?? 'Đánh giá AI'),
            'summary' => (string) ($parsed['summary'] ?? 'AI đã hoàn tất phân tích bài ôn tập của bạn.'),
            'criteria' => $this->normalizeCriteria($parsed['criteria'] ?? []),
            'strengths' => array_values(array_filter(array_map('strval', $parsed['strengths'] ?? []))),
            'mistakes_and_gaps' => array_values(array_filter(array_map('strval', $parsed['mistakes_and_gaps'] ?? []))),
            'study_advice' => (string) ($parsed['study_advice'] ?? ''),
        ];
    }

    private function buildEvaluationPrompt(string $lessonTitle, string $referenceText, string $studentText): string
    {
        return <<<PROMPT
Bạn là giáo viên Tiếng Anh chuyên sâu về Ngữ pháp. Hãy đánh giá bài ôn tập của học viên so với Bài mẫu chuẩn cho chủ đề: "{$lessonTitle}".

--- BÀI MẪU CHUẨN ---
{$referenceText}

--- BÀI ÔN CỦA HỌC VIÊN ---
{$studentText}

Hãy trả về DUY NHẤT một đối tượng JSON hợp lệ (không thêm markdown code fence, không thêm lời giải thích ngoài JSON) theo đúng cấu trúc sau (bằng tiếng Việt rõ ràng, súc tích, thực tế):
{
  "overall_score": 85,
  "grade": "A (Giỏi)",
  "summary": "Nhận xét tổng quan 2-3 câu về mức độ nắm bài của học viên.",
  "criteria": [
    {"label": "Độ đầy đủ kiến thức", "score": 85, "weight": "35%"},
    {"label": "Chính xác công thức & cấu trúc", "score": 90, "weight": "25%"},
    {"label": "Hiểu bản chất & cách dùng", "score": 80, "weight": "25%"},
    {"label": "Trình bày & chính tả", "score": 85, "weight": "15%"}
  ],
  "strengths": ["Điểm làm tốt 1", "Điểm làm tốt 2"],
  "mistakes_and_gaps": ["Lỗi sai hoặc ý còn thiếu 1 (kèm cách sửa)", "Ý còn thiếu 2"],
  "study_advice": "Lời khuyên cụ thể 2-3 câu cho lần ôn tiếp theo."
}
PROMPT;
    }

    private function callGemini(string $apiKey, string $model, string $prompt): string
    {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

        $response = Http::timeout(45)
            ->withHeaders(['Content-Type' => 'application/json'])
            ->post($url, [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 0.3,
                    'responseMimeType' => 'application/json',
                ],
            ]);

        if (!$response->successful()) {
            $errMsg = $response->json('error.message') ?: ('HTTP ' . $response->status());
            throw new \RuntimeException('Lỗi gọi API Gemini: ' . $errMsg);
        }

        $text = (string) ($response->json('candidates.0.content.parts.0.text') ?? '');
        if (trim($text) === '') {
            throw new \RuntimeException('Gemini không trả về nội dung đánh giá.');
        }

        return $text;
    }

    private function callOpenAi(string $apiKey, string $model, string $prompt): string
    {
        $response = Http::timeout(45)
            ->withToken($apiKey)
            ->withHeaders(['Content-Type' => 'application/json'])
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => $model,
                'temperature' => 0.3,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => 'Bạn là giáo viên ngữ pháp Tiếng Anh, luôn trả lời bằng JSON hợp lệ theo đúng schema yêu cầu.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
            ]);

        if (!$response->successful()) {
            $errMsg = $response->json('error.message') ?: ('HTTP ' . $response->status());
            throw new \RuntimeException('Lỗi gọi API OpenAI ChatGPT: ' . $errMsg);
        }

        $text = (string) ($response->json('choices.0.message.content') ?? '');
        if (trim($text) === '') {
            throw new \RuntimeException('OpenAI không trả về nội dung đánh giá.');
        }

        return $text;
    }

    private function parseJsonResponse(string $raw): array
    {
        $clean = trim($raw);
        // Strip markdown fences if model included them
        $clean = preg_replace('/^```(?:json)?\s*/i', '', $clean);
        $clean = preg_replace('/\s*```$/', '', $clean);

        $decoded = json_decode($clean, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        // Try extracting first {...} block
        if (preg_match('/\{[\s\S]*\}/', $clean, $m)) {
            $decoded = json_decode($m[0], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        throw new \RuntimeException('Không thể đọc định dạng JSON từ phản hồi AI.');
    }

    private function normalizeCriteria(array $criteria): array
    {
        $out = [];
        foreach ($criteria as $c) {
            if (!is_array($c) || empty($c['label'])) {
                continue;
            }
            $out[] = [
                'label' => (string) $c['label'],
                'score' => max(0, min(100, (int) ($c['score'] ?? 0))),
                'weight' => (string) ($c['weight'] ?? ''),
            ];
        }
        return $out;
    }
}
