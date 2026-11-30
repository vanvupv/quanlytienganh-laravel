<?php

namespace App\Http\Controllers\Grammar;

use App\Http\Controllers\Controller;
use App\Models\Grammar\GrammarCustomReviewMethod;
use App\Models\Grammar\GrammarLesson;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GrammarCustomReviewMethodController extends Controller
{
    public function store(Request $request, $id)
    {
        $lesson = GrammarLesson::findOrFail($id);
        $data = $this->validatePayload($request);
        $user = Auth::user() ?: User::first();

        $method = GrammarCustomReviewMethod::create([
            'lesson_id' => $lesson->id,
            'user_id' => $user?->id,
            'name' => $data['name'],
            'description' => $data['description'],
            'passing_score' => $data['passing_score'],
            'items' => $data['items'],
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã tạo phương pháp ôn tập tùy chỉnh!',
                'method' => $method,
            ]);
        }

        return redirect()->route('grammar.lessons.review', ['id' => $lesson->id, 'mode' => 'custom', 'method' => $method->id])
            ->with('success', 'Đã tạo phương pháp ôn tập tùy chỉnh "' . $method->name . '"!');
    }

    public function update(Request $request, $id, $methodId)
    {
        $lesson = GrammarLesson::findOrFail($id);
        $method = GrammarCustomReviewMethod::where('lesson_id', $lesson->id)->findOrFail($methodId);
        $data = $this->validatePayload($request);

        $method->update([
            'name' => $data['name'],
            'description' => $data['description'],
            'passing_score' => $data['passing_score'],
            'items' => $data['items'],
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã cập nhật phương pháp ôn tập tùy chỉnh!',
                'method' => $method,
            ]);
        }

        return redirect()->route('grammar.lessons.review', ['id' => $lesson->id, 'mode' => 'custom', 'method' => $method->id])
            ->with('success', 'Đã cập nhật phương pháp ôn tập "' . $method->name . '"!');
    }

    public function destroy(Request $request, $id, $methodId)
    {
        $lesson = GrammarLesson::findOrFail($id);
        $method = GrammarCustomReviewMethod::where('lesson_id', $lesson->id)->findOrFail($methodId);
        $name = $method->name;
        $method->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã xóa phương pháp ôn tập "' . $name . '".',
            ]);
        }

        return redirect()->route('grammar.lessons.review', ['id' => $lesson->id, 'mode' => 'custom'])
            ->with('success', 'Đã xóa phương pháp ôn tập "' . $name . '".');
    }

    private function validatePayload(Request $request): array
    {
        $request->validate([
            'name' => 'required|string|max:180',
            'description' => 'nullable|string|max:1000',
            'passing_score' => 'nullable|integer|min:10|max:100',
            'items' => 'required|array|min:1',
            'items.*.type' => 'required|in:short_answer,essay,translation,checklist',
            'items.*.prompt' => 'required|string|max:2000',
            'items.*.expected_answer' => 'nullable|string|max:5000',
            'items.*.hint' => 'nullable|string|max:500',
            'items.*.weight' => 'nullable|integer|min:1|max:100',
        ]);

        $normalizedItems = [];
        foreach (array_values($request->input('items', [])) as $idx => $item) {
            $prompt = trim((string) ($item['prompt'] ?? ''));
            if ($prompt === '') {
                continue;
            }
            $normalizedItems[] = [
                'id' => !empty($item['id']) ? (string) $item['id'] : ('q_' . ($idx + 1) . '_' . substr(md5($prompt . $idx), 0, 6)),
                'type' => in_array($item['type'] ?? '', ['short_answer', 'essay', 'translation', 'checklist'], true) ? $item['type'] : 'short_answer',
                'prompt' => $prompt,
                'expected_answer' => trim((string) ($item['expected_answer'] ?? '')),
                'hint' => trim((string) ($item['hint'] ?? '')),
                'weight' => max(1, min(100, (int) ($item['weight'] ?? 10))),
            ];
        }

        return [
            'name' => trim((string) $request->input('name')),
            'description' => trim((string) $request->input('description', '')),
            'passing_score' => max(10, min(100, (int) $request->input('passing_score', 80))),
            'items' => $normalizedItems,
        ];
    }
}
