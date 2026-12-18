<?php

namespace App\Services;

use App\Models\Core\SystemSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaudNarrativeGeneratorService
{
    public function generate(
        string $studentNickname,
        string $aspectLabel,
        array $learningGoals,
        ?string $evidence = null,
        bool $useAi = true
    ): array {
        $learningGoals = array_values(array_filter(
            $learningGoals,
            fn (array $goal): bool => (int) ($goal['sm'] ?? 0) > 0 || (int) ($goal['bm'] ?? 0) > 0,
        ));
        $evidence = $this->limitWords(trim((string) $evidence), 24);

        if (empty($learningGoals) && $evidence === '') {
            return [
                'text' => '',
                'source' => 'empty',
            ];
        }

        if ($useAi && $this->isAiGloballyEnabled()) {
            $prompt = $this->buildPrompt($studentNickname, $aspectLabel, $learningGoals, $evidence);
            $providers = $this->getOrderedProviders();

            foreach ($providers as $provider) {
                if (! $this->hasApiKey($provider)) {
                    continue;
                }

                try {
                    $aiResult = trim((string) $this->callProvider($provider, $prompt));
                    if ($aiResult === '') {
                        continue;
                    }

                    if ($this->wordCount($aiResult) > 110) {
                        Log::warning("AI Provider [{$provider}] menghasilkan narasi lebih dari 110 kata; mencoba sumber berikutnya.");
                        continue;
                    }

                    return [
                        'text' => $aiResult,
                        'source' => strtoupper($provider),
                    ];
                } catch (\Throwable $e) {
                    Log::warning("AI Provider [{$provider}] gagal/limit: " . $e->getMessage());
                    continue;
                }
            }
        }

        return [
            'text' => $this->generateFromTemplate($studentNickname, $learningGoals, $evidence),
            'source' => 'Templat Otomatis',
        ];
    }

    public function generateLearningObjectives(
        string $aspectLabel,
        ?string $level = null,
        ?string $topic = null,
        int $count = 5
    ): array {
        if (! $this->isAiGloballyEnabled()) {
            return [];
        }

        $levelText = $level ? "kelompok usia {$level}" : "semua jenjang PAUD (KB/TK)";
        $topicText = $topic ? "dengan fokus tema/konteks: {$topic}" : "sesuai Capaian Pembelajaran Fase Fondasi Kurikulum Merdeka";

        $prompt = "Anda adalah pakar kurikulum PAUD di Indonesia.
Buatkan {$count} buah frasa indikator perilaku/tujuan pembelajaran untuk elemen '{$aspectLabel}' pada {$levelText} {$topicText}.

Aturan Wajib:
1. Setiap indikator harus ditulis sebagai FRASA kata kerja aktif yang diawali huruf kecil (bukan kalimat lengkap dan tanpa titik di akhir), agar menyatu alami jika didahului kalimat 'Ananda menunjukkan perkembangan baik dalam ...'.
2. Berikan hasil HANYA dalam format JSON array of strings murni tanpa teks pengantar atau markdown backticks.
   Contoh output: [\"frasa pertama\", \"frasa kedua\"]";

        $providers = $this->getOrderedProviders();

        foreach ($providers as $provider) {
            if (! $this->hasApiKey($provider)) {
                continue;
            }

            try {
                $rawResult = $this->callProvider($provider, $prompt);
                if (! empty($rawResult)) {
                    $cleanJson = trim(preg_replace('/^```(?:json)?|```$/m', '', $rawResult));
                    $decoded = json_decode($cleanJson, true);

                    if (is_array($decoded) && ! empty($decoded)) {
                        return array_values(array_filter(array_map('trim', $decoded)));
                    }
                }
            } catch (\Throwable $e) {
                Log::warning("AI Generate Indikator [{$provider}] gagal: " . $e->getMessage());
                continue;
            }
        }

        return [];
    }

    public function testProviderConnection(string $provider, ?string $customApiKey = null, ?string $customModel = null): array
    {
        if (empty($customApiKey)) {
            return [
                'success' => false,
                'message' => 'Kolom API Key masih kosong.',
            ];
        }

        $testPrompt = 'Balas hanya dengan kata: TERHUBUNG';

        try {
            $reply = match ($provider) {
                'gemini' => $this->testGemini($customApiKey, $customModel ?: 'gemini-3.5-flash-lite', $testPrompt),
                'groq' => $this->testGroq($customApiKey, $customModel ?: 'meta-llama/llama-4-scout-17b-16e-instruct', $testPrompt),
                'openrouter' => $this->testOpenRouter($customApiKey, $customModel ?: 'meta-llama/llama-4-scout:free', $testPrompt),
                default => null,
            };

            if (! empty($reply)) {
                return [
                    'success' => true,
                    'message' => 'Koneksi berhasil! Respons AI: ' . trim($reply),
                ];
            }

            return [
                'success' => false,
                'message' => 'AI merespons kosong. Periksa kembali konfigurasi model.',
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Gagal terhubung: ' . $e->getMessage(),
            ];
        }
    }

    protected function isAiGloballyEnabled(): bool
    {
        return SystemSetting::getValue('ai_enabled', '1') === '1';
    }

    protected function getOrderedProviders(): array
    {
        $primary = SystemSetting::getValue('ai_primary_provider', 'gemini');
        $all = ['gemini', 'groq', 'openrouter'];

        return array_unique(array_merge([$primary], $all));
    }

    protected function getApiKey(string $provider): ?string
    {
        return match ($provider) {
            'gemini' => SystemSetting::getValue('gemini_api_key', env('GEMINI_API_KEY'), true),
            'groq' => SystemSetting::getValue('groq_api_key', env('GROQ_API_KEY'), true),
            'openrouter' => SystemSetting::getValue('openrouter_api_key', env('OPENROUTER_API_KEY'), true),
            default => null,
        };
    }

    protected function hasApiKey(string $provider): bool
    {
        return ! empty($this->getApiKey($provider));
    }

    protected function buildPrompt(
        string $nickname,
        string $aspectLabel,
        array $learningGoals,
        ?string $evidence
    ): string {
        $goalLines = [];
        foreach ($learningGoals as $goal) {
            $title = trim((string) ($goal['title'] ?? 'Tujuan Pembelajaran'));
            $basis = trim((string) ($goal['basis'] ?? 'Tujuan Pembelajaran'));
            $subElement = trim((string) ($goal['sub_element'] ?? ''));
            $context = $subElement !== '' ? " (Subelemen: {$subElement})" : '';
            $sm = (int) ($goal['sm'] ?? 0);
            $bm = (int) ($goal['bm'] ?? 0);
            $assessed = (int) ($goal['assessed'] ?? ($sm + $bm));
            $total = (int) ($goal['total'] ?? $assessed);
            $unassessed = max(0, $total - $assessed);

            $goalLines[] = "- {$basis}: {$title}{$context}; SM {$sm}, BM {$bm}, belum dinilai {$unassessed}";
        }

        $goalsText = $goalLines !== [] ? implode("\n", $goalLines) : '- Belum ada ceklis TP';
        $evidenceText = filled($evidence) ? $evidence : '-';

        return "Anda adalah guru PAUD profesional di Indonesia yang menyusun narasi rapor Kurikulum Merdeka.\n"
            . "Susun satu paragraf yang hangat, jelas, dan mudah dipahami orang tua berdasarkan ringkasan berikut.\n"
            . "Nama panggilan: Ananda {$nickname}.\n"
            . "Elemen: {$aspectLabel}.\n"
            . "Ringkasan per Tujuan Pembelajaran (TP):\n{$goalsText}\n"
            . "Bukti kegiatan nyata: {$evidenceText}\n\n"
            . "Aturan: maksimal 110 kata; jangan menyalin atau menyebut satu per satu indikator ATP; gabungkan capaian SM dan hal yang masih perlu stimulasi BM pada tingkat TP; jangan menganggap indikator yang belum dinilai sebagai sudah tercapai; jangan mengarang fakta; gunakan bahasa Indonesia baku, empatik, satu paragraf tanpa bullet.";
    }

    protected function callProvider(string $provider, string $prompt): ?string
    {
        return match ($provider) {
            'gemini' => $this->callGemini($prompt),
            'groq' => $this->callGroq($prompt),
            'openrouter' => $this->callOpenRouter($prompt),
            default => null,
        };
    }

    protected function callGemini(string $prompt): ?string
    {
        $model = SystemSetting::getValue('gemini_model', 'gemini-3.5-flash-lite');
        return $this->testGemini((string) $this->getApiKey('gemini'), $model, $prompt);
    }

    protected function callGroq(string $prompt): ?string
    {
        $model = SystemSetting::getValue('groq_model', 'meta-llama/llama-4-scout-17b-16e-instruct');
        return $this->testGroq((string) $this->getApiKey('groq'), $model, $prompt);
    }

    protected function callOpenRouter(string $prompt): ?string
    {
        $model = SystemSetting::getValue('openrouter_model', 'meta-llama/llama-4-scout:free');
        return $this->testOpenRouter((string) $this->getApiKey('openrouter'), $model, $prompt);
    }

    protected function testGemini(string $apiKey, string $model, string $prompt): ?string
    {
        $base = 'https://' . 'generativelanguage.' . 'googleapis.com';
        $path = '/v1beta/models/' . trim($model) . ':generateContent?key=' . trim($apiKey);

        $response = Http::withOptions(['force_ip_resolve' => 'v4'])
            ->connectTimeout(4)
            ->timeout(6)
            ->post($base . $path, [
                'contents' => [['parts' => [['text' => $prompt]]]],
            ]);

        if (! $response->successful()) {
            throw new \Exception('HTTP ' . $response->status() . ' - ' . ($response->json('error.message') ?? 'API Key tidak valid / limit'));
        }

        return $response->json('candidates.0.content.parts.0.text');
    }

    protected function testGroq(string $apiKey, string $model, string $prompt): ?string
    {
        $base = 'https://' . 'api.' . 'groq.com';
        $path = '/openai/v1/chat/completions';

        $response = Http::withOptions(['force_ip_resolve' => 'v4'])
            ->connectTimeout(4)
            ->timeout(6)
            ->withToken(trim($apiKey))
            ->post($base . $path, [
                'model' => trim($model),
                'messages' => [['role' => 'user', 'content' => $prompt]],
            ]);

        if (! $response->successful()) {
            throw new \Exception('HTTP ' . $response->status() . ' - ' . ($response->json('error.message') ?? 'API Key tidak valid / limit'));
}
return $response->json('choices.0.message.content');
}
protected function testOpenRouter(string $apiKey, string $model, string $prompt): ?string
{
$base = 'https://' . 'openrouter.ai';
$path = '/api/v1/chat/completions';
$response = Http::withOptions(['force_ip_resolve' => 'v4'])
->connectTimeout(4)
->timeout(6)
->withToken(trim($apiKey))
->post($base . $path, [
'model' => trim($model),
'messages' => [['role' => 'user', 'content' => $prompt]],
]);
if (! $response->successful()) {
throw new \Exception('HTTP ' . $response->status() . ' - ' . ($response->json('error.message') ?? 'API Key tidak valid / limit'));
}
return $response->json('choices.0.message.content');
}
protected function generateFromTemplate(string $nickname, array $learningGoals, ?string $evidence): string
{
    $mixed = [];
    $achieved = [];
    $developing = [];

    foreach ($learningGoals as $goal) {
        $title = $this->shortenLabel((string) ($goal['title'] ?? 'Tujuan Pembelajaran'), 7);
        $sm = (int) ($goal['sm'] ?? 0);
        $bm = (int) ($goal['bm'] ?? 0);

        if ($sm > 0 && $bm > 0) {
            $mixed[] = $title;
        } elseif ($sm > 0) {
            $achieved[] = $title;
        } elseif ($bm > 0) {
            $developing[] = $title;
        }
    }

    // Keep fallback narratives short enough for printed report sections.
    $mixed = array_slice(array_unique($mixed), 0, 2);
    $achieved = array_slice(array_unique($achieved), 0, 2);
    $developing = array_slice(array_unique($developing), 0, 2);
    $sentences = [];

    if ($mixed !== []) {
        $sentences[] = "Ananda {$nickname} mulai menunjukkan perkembangan dalam {$this->joinIndonesianList($mixed)}, sementara beberapa indikator masih perlu distimulasi.";
    }
    if ($achieved !== []) {
        $sentences[] = "Ananda {$nickname} menunjukkan perkembangan pada tujuan pembelajaran tentang {$this->joinIndonesianList($achieved)}.";
    }
    if ($developing !== []) {
        $sentences[] = "Ananda {$nickname} masih perlu didampingi dalam tujuan pembelajaran tentang {$this->joinIndonesianList($developing)}.";
    }
    if (filled($evidence)) {
        $sentences[] = "Hal ini tampak saat {$this->limitWords($evidence, 24)}.";
    }

    return $this->limitWords(implode(' ', $sentences), 110);
}

protected function shortenLabel(string $label, int $maxWords): string
{
    return $this->limitWords(trim($label), $maxWords);
}

protected function wordCount(string $text): int
{
    preg_match_all('/\S+/u', trim($text), $matches);

    return count($matches[0]);
}

protected function limitWords(string $text, int $limit): string
{
    $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];

    if (count($words) <= $limit) {
        return trim($text);
    }

    return rtrim(implode(' ', array_slice($words, 0, $limit)), ' ,;:-') . '…';
}

protected function joinIndonesianList(array $items): string
{
$items = array_values(array_filter($items));
$count = count($items);
if ($count === 0) {
return '';
}
if ($count === 1) {
return $items[0];
}
if ($count === 2) {
return "{$items[0]} serta {$items[1]}";
}
$last = array_pop($items);
return implode(', ', $items) . ", serta {$last}";
}
}