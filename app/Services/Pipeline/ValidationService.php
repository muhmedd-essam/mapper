<?php

namespace App\Services\Pipeline;

use Illuminate\Support\Facades\Log;

class ValidationService
{
    private float $highConfidenceThreshold = 0.80;
    private float $mediumConfidenceThreshold = 0.60;

    /**
     * Validate AI results and produce final output
     *
     * @param array|null $aiResult
     * @param array|null $osmData
     * @param array $clientAreas
     * @return array
     */
    public function validate(?array $aiResult, ?array $osmData, array $clientAreas): array
    {
        Log::info('=== LAYER 4: VALIDATION START ===');
        
        $areaNames = array_column($clientAreas, 'name');
        Log::info('[VALIDATE] Client areas: ' . implode(', ', $areaNames));

        // No AI result - return unmapped
        if (!$aiResult || empty($aiResult['ranked_matches'])) {
            Log::warning('[VALIDATE] No AI matches available');
            Log::info('=== LAYER 4: VALIDATION END (UNMAPPED) ===');
            return $this->unmappedResponse(
                'AI could not determine a match',
                $osmData
            );
        }

        $topMatch = $aiResult['ranked_matches'][0];
        $matchedArea = $topMatch['area'];
        $reason = $topMatch['reason'];
        
        Log::info('[VALIDATE] Top AI match: ' . $matchedArea);
        Log::info('[VALIDATE] AI reason: ' . $reason);

        // CRITICAL: Verify area exists in client list
        if (!in_array($matchedArea, $areaNames)) {
            Log::error('[VALIDATE] HALLUCINATION DETECTED! "' . $matchedArea . '" not in client list');
            Log::info('=== LAYER 4: VALIDATION END (HALLUCINATION) ===');
            return $this->unmappedResponse(
                'AI suggested area not in client list',
                $osmData
            );
        }
        
        Log::info('[VALIDATE] Area exists in client list ✓');

        // Calculate confidence based on multiple factors
        $confidence = $this->calculateConfidence($aiResult, $osmData);
        Log::info('[VALIDATE] Calculated confidence: ' . round($confidence, 2));

        // Reject low confidence matches
        if ($confidence < $this->mediumConfidenceThreshold) {
            Log::warning('[VALIDATE] Confidence ' . round($confidence, 2) . ' < threshold ' . $this->mediumConfidenceThreshold);
            Log::info('=== LAYER 4: VALIDATION END (LOW CONFIDENCE) ===');
            return $this->unmappedResponse(
                'Confidence too low for safe mapping',
                $osmData,
                $confidence
            );
        }

        // Build explanation
        $explanation = $this->buildExplanation($osmData, $reason);

        Log::info('[VALIDATE] ✅ MATCHED: ' . $matchedArea . ' with confidence ' . round($confidence, 2));
        Log::info('=== LAYER 4: VALIDATION END (SUCCESS) ===');

        return [
            'status' => 'matched',
            'area' => $matchedArea,
            'confidence' => round($confidence, 2),
            'explanation' => $explanation
        ];
    }

    /**
     * Calculate confidence score
     */
    private function calculateConfidence(?array $aiResult, ?array $osmData): float
    {
        $score = 0.5; // Base score

        // OSM confidence bonus
        if ($osmData) {
            switch ($osmData['confidence'] ?? 'city') {
                case 'street':
                    $score += 0.3;
                    break;
                case 'district':
                    $score += 0.2;
                    break;
                case 'city':
                    $score += 0.1;
                    break;
            }
        } else {
            // No OSM data - reduce confidence
            $score -= 0.2;
        }

        // Multiple AI matches reduce confidence (ambiguity)
        if ($aiResult && isset($aiResult['ranked_matches'])) {
            $matchCount = count($aiResult['ranked_matches']);
            if ($matchCount === 1) {
                $score += 0.15; // Single confident match
            } elseif ($matchCount > 3) {
                $score -= 0.1; // Too many possibilities
            }
        }

        return max(0, min(1, $score));
    }

    /**
     * Build human-readable explanation
     */
    private function buildExplanation(?array $osmData, string $aiReason): string
    {
        $parts = [];

        if ($osmData && $osmData['district']) {
            $parts[] = "OSM located address in {$osmData['district']}";
            if ($osmData['city']) {
                $parts[] = "{$osmData['city']}";
            }
        }

        $parts[] = "AI reasoning: {$aiReason}";

        return implode('. ', $parts);
    }

    /**
     * Create unmapped response
     */
    private function unmappedResponse(string $reason, ?array $osmData, float $confidence = 0): array
    {
        $response = [
            'status' => 'unmapped',
            'reason' => $reason
        ];

        if ($osmData) {
            if ($osmData['district']) {
                $response['osm_district'] = $osmData['district'];
            }
            if ($osmData['city']) {
                $response['osm_city'] = $osmData['city'];
            }
        }

        if ($confidence > 0) {
            $response['confidence'] = round($confidence, 2);
        }

        return $response;
    }
}
