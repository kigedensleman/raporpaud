<?php

namespace App\Services;

class PaudLearningGoalSummaryBuilder
{
    /**
     * Summarize detailed ATP marks into their parent learning-goal (TP) groups.
     * Unmarked ATP rows are counted for transparency but never treated as assessed.
     *
     * @param iterable<object> $objectives
     * @param array<int|string, string|null> $statuses ATP id => SM|BM|null
     * @return array<int, array{title: string, sub_element: string, basis: string, sm: int, bm: int, assessed: int, total: int}>
     */
    public function summarize(iterable $objectives, array $statuses): array
    {
        $groups = [];

        foreach ($objectives as $objective) {
            $subElement = trim((string) ($objective->sub_element ?? ''));
            $learningGoal = trim((string) ($objective->learning_goal ?? ''));
            $basis = $learningGoal !== '' ? 'Tujuan Pembelajaran' : 'Subelemen';
            $title = $learningGoal !== '' ? $learningGoal : ($subElement !== '' ? $subElement : 'Capaian pembelajaran');
            $key = mb_strtolower($subElement . '|' . $title);

            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'title' => $title,
                    'sub_element' => $subElement,
                    'basis' => $basis,
                    'sm' => 0,
                    'bm' => 0,
                    'assessed' => 0,
                    'total' => 0,
                ];
            }

            $groups[$key]['total']++;

            $status = $statuses[$objective->id] ?? null;
            if (! in_array($status, ['SM', 'BM'], true)) {
                continue;
            }

            $groups[$key]['assessed']++;
            $groups[$key][strtolower($status)]++;
        }

        return array_values(array_filter(
            $groups,
            fn (array $group): bool => $group['assessed'] > 0,
        ));
    }
}
