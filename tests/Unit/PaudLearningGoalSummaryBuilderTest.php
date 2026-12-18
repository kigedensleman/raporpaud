<?php

namespace Tests\Unit;

use App\Services\PaudLearningGoalSummaryBuilder;
use PHPUnit\Framework\TestCase;

class PaudLearningGoalSummaryBuilderTest extends TestCase
{
    public function test_it_groups_atp_marks_by_learning_goal_and_ignores_unmarked_indicators(): void
    {
        $objectives = [
            (object) ['id' => 1, 'sub_element' => 'Identitas diri', 'learning_goal' => 'Mengenali identitas diri'],
            (object) ['id' => 2, 'sub_element' => 'Identitas diri', 'learning_goal' => 'Mengenali identitas diri'],
            (object) ['id' => 3, 'sub_element' => 'Identitas diri', 'learning_goal' => 'Mengenal minat'],
            (object) ['id' => 4, 'sub_element' => 'Identitas diri', 'learning_goal' => 'Mengenal minat'],
        ];

        $summaries = (new PaudLearningGoalSummaryBuilder())->summarize($objectives, [
            1 => 'SM',
            2 => 'BM',
            3 => 'SM',
        ]);

        $this->assertCount(2, $summaries);
        $this->assertSame('Mengenali identitas diri', $summaries[0]['title']);
        $this->assertSame(1, $summaries[0]['sm']);
        $this->assertSame(1, $summaries[0]['bm']);
        $this->assertSame(2, $summaries[0]['assessed']);
        $this->assertSame(2, $summaries[0]['total']);
        $this->assertSame(1, $summaries[1]['sm']);
        $this->assertSame(2, $summaries[1]['total']);
    }

    public function test_it_falls_back_to_subelement_when_learning_goal_is_missing(): void
    {
        $objectives = [
            (object) ['id' => 8, 'sub_element' => 'Kebiasaan sehat', 'learning_goal' => null],
        ];

        $summaries = (new PaudLearningGoalSummaryBuilder())->summarize($objectives, [8 => 'BM']);

        $this->assertCount(1, $summaries);
        $this->assertSame('Kebiasaan sehat', $summaries[0]['title']);
        $this->assertSame('Subelemen', $summaries[0]['basis']);
        $this->assertSame(1, $summaries[0]['bm']);
    }
}
