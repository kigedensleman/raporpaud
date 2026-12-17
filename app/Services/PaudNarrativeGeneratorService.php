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
        array $achievedPhrases,
        array $developingPhrases = [],
        ?string $evidence = null,
        bool $useAi = true
    ): array {
        if (empty($achievedPhrases) && empty($developingPhrases) && empty($evidence)) {
            return [
                'text' => '',
                'source' => 'empty',
            ];
        }

        if ($useAi && $this->isAiGloballyEnabled()) {
            $prompt = $this->buildPrompt($studentNickname, $aspectLabel, $achievedPhrases, $developingPhrases, $evidence);
            $providers = $this->getOrderedProviders();

            foreach ($providers as $provider) {
                if (! $this->hasApiKey($provider)) {
                    continue;
                }

                try {
                    $aiResult = $this->callProvider($provider, $prompt);
                    if (! empty($aiResult)) {
                        return [
                            'text' => trim($aiResult),
                            'source' => strtoupper($provider),
                        ];
                    }
                } catch (\Throwable $e) {
                    Log::warning("AI Provider [{$provider}] gagal/limit: " . $e->getMessage());
                    continue;
                }
            }
        }

        return [
            'text' => $this->generateFromTemplate($studentNickname, $achievedPhrases, $developingPhrases, $evidence),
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
        array $achieved,
        array $developing,
        ?string $evidence
    ): string {
        $achievedText = ! empty($achieved) ? implode('; ', $achieved) : '-';
        $developingText = ! empty($developing) ? implode('; ', $developing) : '-';
        $evidenceText = ! empty($evidence) ? $evidence : '-';

        return "Anda adalah guru PAUD profesional di Indonesia yang menyusun narasi rapor Kurikulum Merdeka.
Susunlah 1 paragraf narasi rapor yang hangat, positif, empatik, dan alami untuk orang tua murid berdasarkan data berikut:
- Nama Panggilan Anak: Ananda {$nickname}
- Elemen Capaian: {$aspectLabel}
- Kemampuan yang Sudah Berkembang Baik: {$achievedText}
- Bukti Perilaku/Kegiatan Nyata di Kelas: {$evidenceText}
- Kemampuan yang Masih Perlu Stimulasi/Bimbingan: {$developingText}

Aturan Wajib:
1. Sapa anak dengan sebutan 'Ananda {$nickname}'.
2. Jangan mengarang fakta atau kegiatan baru di luar data di atas.
3. Gabungkan apresiasi kemampuan yang sudah muncul, bukti nyata (jika ada), dan saran dukungan positif di rumah untuk kemampuan yang masih perlu stimulasi.
4. Panjang tulisan maksimal 110 kata dalam bahasa Indonesia baku yang mengalir lembut (tanpa poin/bullet, langsung paragraf utuh).";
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
protected function generateFromTemplate(
string $nickname,
array $achieved,
array $developing,
?string $evidence
): string {
$sentences = [];
if (! empty($achieved)) {
$joined = $this->joinIndonesianList($achieved);
$sentences[] = "Pada semester ini, Ananda {$nickname} menunjukkan perkembangan yang baik dalam {$joined}.";
}
if (! empty($evidence)) {
$cleanEvidence = rtrim(trim($evidence), '.');
$sentences[] = "Hal ini tampak nyata ketika Ananda {$cleanEvidence}.";
}
if (! empty($developing)) {
$joinedDev = $this->joinIndonesianList($developing);
$sentences[] = "Di semester mendatang, orang tua dan guru dapat terus mendampingi serta memberi stimulasi agar Ananda {$nickname} semakin percaya diri dalam {$joinedDev}.";
}
return implode(' ', $sentences);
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