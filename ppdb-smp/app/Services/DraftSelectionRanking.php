<?php

namespace App\Services;

use App\Models\Registration;
use App\Models\SelectionPathway;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DraftSelectionRanking
{
    public function calculate(SelectionPathway $pathway): int
    {
        $weights = $pathway->rules['weights'] ?? null;
        if (! is_array($weights) || $weights === []) {
            throw ValidationException::withMessages([
                'rules' => 'Aturan ranking harus berisi bobot komponen yang disahkan sekolah.',
            ]);
        }

        $allowedSources = ['test_score', 'report_card_average'];
        $totalWeight = 0.0;
        foreach ($weights as $source => $weight) {
            if (! in_array($source, $allowedSources, true) || ! is_numeric($weight) || $weight < 0 || $weight > 100) {
                throw ValidationException::withMessages([
                    'rules' => 'Bobot hanya boleh memakai test_score dan report_card_average dengan nilai 0–100.',
                ]);
            }
            $totalWeight += (float) $weight;
        }

        if (abs($totalWeight - 100.0) > 0.01 || ! collect($weights)->contains(fn ($weight): bool => (float) $weight > 0)) {
            throw ValidationException::withMessages([
                'rules' => 'Total bobot komponen ranking harus tepat 100 dan minimal satu komponen berbobot lebih dari 0.',
            ]);
        }

        return DB::transaction(function () use ($pathway, $weights): int {
            Registration::query()
                ->where('selection_pathway_id', $pathway->id)
                ->where('academic_year', now()->year)
                ->update(['final_score' => null, 'rank' => null]);

            $registrations = Registration::query()
                ->where('selection_pathway_id', $pathway->id)
                ->where('academic_year', now()->year)
                ->where('verification_status', 'verified')
                ->with('scores')
                ->get();

            $ranked = [];
            foreach ($registrations as $registration) {
                $reportCardAverage = $registration->report_card_average ?? $registration->scores->avg('average_score');
                $components = [
                    'test_score' => $registration->test_score,
                    'report_card_average' => $reportCardAverage,
                ];
                $score = 0.0;
                $complete = true;

                foreach ($weights as $source => $weight) {
                    if ((float) $weight === 0.0) {
                        continue;
                    }
                    if (! isset($components[$source])) {
                        $complete = false;
                        break;
                    }
                    $score += (float) $components[$source] * ((float) $weight / 100);
                }

                if ($complete) {
                    $ranked[] = ['registration' => $registration, 'score' => round($score, 2)];
                }
            }

            usort($ranked, function (array $left, array $right): int {
                $scoreOrder = $right['score'] <=> $left['score'];
                if ($scoreOrder !== 0) {
                    return $scoreOrder;
                }

                $dateOrder = $left['registration']->created_at <=> $right['registration']->created_at;

                return $dateOrder !== 0
                    ? $dateOrder
                    : ($left['registration']->id <=> $right['registration']->id);
            });

            foreach ($ranked as $index => $candidate) {
                $candidate['registration']->update([
                    'final_score' => $candidate['score'],
                    'rank' => $index + 1,
                ]);
            }

            return count($ranked);
        });
    }
}
