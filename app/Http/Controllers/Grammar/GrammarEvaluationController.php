<?php

namespace App\Http\Controllers\Grammar;

use App\Http\Controllers\Controller;
use App\Models\Grammar\GrammarReview;
use App\Services\Grammar\GrammarAiEvaluatorService;
use App\Services\Grammar\GrammarEvaluationService;
use Illuminate\Http\Request;

class GrammarEvaluationController extends Controller
{
    public function __construct(
        private GrammarEvaluationService $localEvaluator,
        private GrammarAiEvaluatorService $aiEvaluator
    ) {
    }

    /**
     * Evaluate a grammar review against the sample lesson using:
     *  - 'local'  (Laravel multi-criteria algorithm)
     *  - 'gemini' (Google Gemini API)
     *  - 'openai' (OpenAI ChatGPT API)
     */
    public function evaluate(Request $request, $id)
    {
        $request->validate([
            'engine' => 'required|in:local,gemini,openai',
            'api_key' => 'nullable|string|max:300',
        ]);

        $review = GrammarReview::with(['lesson', 'customMethod'])->findOrFail($id);
        $engine = (string) $request->input('engine');
        $overrideKey = trim((string) $request->input('api_key', ''));

        try {
            if ($engine === 'local') {
                $result = $this->localEvaluator->evaluateLocal($review);
            } else {
                $result = $this->aiEvaluator->evaluate($review, $engine, $overrideKey !== '' ? $overrideKey : null);
            }

            // Persist evaluation inside review->answers['evaluations'][$engine]
            $answers = is_array($review->answers) ? $review->answers : [];
            $evaluations = is_array($answers['evaluations'] ?? null) ? $answers['evaluations'] : [];
            $evaluations[$engine] = $result;
            $answers['evaluations'] = $evaluations;
            $review->answers = $answers;
            $review->save();

            return response()->json([
                'success' => true,
                'engine' => $engine,
                'evaluation' => $result,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
