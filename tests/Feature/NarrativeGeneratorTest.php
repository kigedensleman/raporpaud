<?php

namespace Tests\Feature;

use App\Services\PaudNarrativeGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NarrativeGeneratorTest extends TestCase
{
    use RefreshDatabase;

    protected PaudNarrativeGeneratorService $service;

    protected function setUp(): void
    {
        parent::setUp();

        // Bootstrap the service without needing real API keys
        $this->service = new PaudNarrativeGeneratorService();
    }

    /** @test */
    public function it_generates_narrative_from_template_when_no_ai()
    {
        $result = $this->service->generate(
            studentNickname: 'Raka',
            aspectLabel: 'Agama & Budi Pekerti',
            achievedPhrases: ['mengenal rukun islam'],
            developingPhrases: [],
            evidence: null,
            useAi: false
        );

        $this->assertNotEmpty($result['text']);
        $this->assertEquals('Templat Otomatis', $result['source']);
    }

    /** @test */
    public function it_returns_empty_when_no_data_and_ai_disabled()
    {
        $result = $this->service->generate(
            studentNickname: '',
            aspectLabel: '',
            achievedPhrases: [],
            developingPhrases: [],
            evidence: null,
            useAi: false
        );

        $this->assertEmpty($result['text']);
        $this->assertEquals('empty', $result['source']);
    }

    /** @test */
    public function it_generates_narrative_with_ai_disabled_falls_back_to_template()
    {
        $result = $this->service->generate(
            studentNickname: 'Siti',
            aspectLabel: 'Literasi & STEAM',
            achievedPhrases: ['mengenal huruf'],
            developingPhrases: [],
            evidence: ' membaca buku harian',
            useAi: false
        );

        $this->assertStringContainsString('Siti', $result['text']);
        $this->assertEquals('Templat Otomatis', $result['source']);
    }
}