<?php

namespace Tests\Unit;

use App\Services\PaudNarrativeGeneratorService;
use Tests\TestCase;

class PaudNarrativeGeneratorServiceTest extends TestCase
{
    public function test_template_narrative_uses_learning_goal_summaries_and_stays_concise(): void
    {
        $service = new PaudNarrativeGeneratorService();

        $result = $service->generate(
            studentNickname: 'Naya',
            aspectLabel: 'Jati Diri',
            learningGoals: [
                [
                    'title' => 'Mengenali dan mengelola emosi diri',
                    'sub_element' => 'Emosi dan hubungan sosial',
                    'basis' => 'Tujuan Pembelajaran',
                    'sm' => 2,
                    'bm' => 1,
                    'assessed' => 3,
                    'total' => 4,
                ],
                [
                    'title' => 'Membangun hubungan sosial sehat',
                    'sub_element' => 'Emosi dan hubungan sosial',
                    'basis' => 'Tujuan Pembelajaran',
                    'sm' => 0,
                    'bm' => 2,
                    'assessed' => 2,
                    'total' => 3,
                ],
            ],
            evidence: 'mengajak teman merapikan alat bermain',
            useAi: false,
        );

        $this->assertSame('Templat Otomatis', $result['source']);
        $this->assertStringContainsString('emosi diri', $result['text']);
        $this->assertStringContainsString('beberapa indikator masih perlu distimulasi', $result['text']);
        $this->assertLessThanOrEqual(110, count(preg_split('/\s+/u', trim($result['text']))));
    }

    public function test_ai_response_over_110_words_uses_the_bounded_template_fallback(): void
    {
        $service = new class extends PaudNarrativeGeneratorService {
            protected function isAiGloballyEnabled(): bool
            {
                return true;
            }

            protected function getOrderedProviders(): array
            {
                return ['stub'];
            }

            protected function hasApiKey(string $provider): bool
            {
                return true;
            }

            protected function callProvider(string $provider, string $prompt): ?string
            {
                return str_repeat('kata ', 111);
            }
        };

        $result = $service->generate(
            studentNickname: 'Naya',
            aspectLabel: 'Jati Diri',
            learningGoals: [[
                'title' => 'Mengenali identitas diri',
                'sub_element' => 'Identitas diri',
                'basis' => 'Tujuan Pembelajaran',
                'sm' => 1,
                'bm' => 0,
                'assessed' => 1,
                'total' => 3,
            ]],
            evidence: null,
            useAi: true,
        );

        $this->assertSame('Templat Otomatis', $result['source']);
        $this->assertLessThanOrEqual(110, count(preg_split('/\s+/u', trim($result['text']))));
    }
}
