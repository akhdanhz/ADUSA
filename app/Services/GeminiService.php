<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class GeminiService
{
    protected $apiKey;
    protected $baseUrl = 'https://generativelanguage.googleapis.com/v1beta/models/';
    protected $model;

    public function __construct()
    {
        $this->apiKey = config('services.gemini.api_key');
        // Menggunakan model dari config jika ada, jika tidak gunakan 3.8-flash
        $this->model = config('services.gemini.model', 'gemini-3.8-flash');
    }

    /**
     * Generate text berdasarkan prompt yang diberikan
     * 
     * @param string $prompt
     * @return string|null
     * @throws Exception
     */
    public function generateText($prompt)
    {
        if (!$this->apiKey) {
            throw new Exception('Gemini API Key belum diatur di .env');
        }

        $modelsToTry = array_unique(array_filter([$this->model, 'gemini-3.8-flash', 'gemini-3.6-flash', 'gemini-3.5-flash', 'gemini-3.1-flash-lite']));

        foreach ($modelsToTry as $model) {
            try {
                $url = $this->baseUrl . $model . ':generateContent?key=' . $this->apiKey;

                $response = Http::timeout(25)->connectTimeout(10)->withOptions(['force_ip_resolve' => 'v4'])->withHeaders([
                    'Content-Type' => 'application/json',
                ])->post($url, [
                    'contents' => [
                        [   
                            'parts' => [
                                ['text' => $prompt]
                            ]
                        ]
                    ],
                    'generationConfig' => [
                        'maxOutputTokens' => 2048,
                    ]
                ]);

                if ($response->successful()) {
                    $data = $response->json();
                    return $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
                }
            } catch (\Throwable $e) {
                Log::warning("GeminiService generateText model {$model} error: " . $e->getMessage());
            }
        }

        throw new Exception('Gagal menghubungi Gemini API pada semua model yang dicoba.');
    }

    /**
     * Analisis aduan pengaduan untuk mendapatkan sentimen, kategori, urgensi, dan analisis AI.
     * 
     * @param string $title
     * @param string $description
     * @param string|null $reportedAt  Waktu aduan dikirim (format: Y-m-d H:i), default sekarang
     * @return array|null
     */
    public function analyzeReport($title, $description, $reportedAt = null): ?array
    {
        if (!$this->apiKey) {
            Log::warning('Gemini API Key belum diatur di .env');
            return null;
        }

        // Gunakan timestamp saat aduan dikirim; fallback ke waktu sekarang
        $waktuLaporan = $reportedAt ?? now()->setTimezone('Asia/Jakarta')->format('l, d F Y pukul H:i:s T');

        $prompt = "Sebagai seorang analis ahli untuk Sistem Informasi Pengaduan dan Aspirasi Mahasiswa (ADUSA), tolong analisis aduan berikut:\n\n"
                . "WAKTU ADUAN DIKIRIM: $waktuLaporan\n"
                . "(Gunakan waktu ini sebagai acuan kejadian apabila pelapor tidak mencantumkan keterangan waktu dalam isi aduan.)\n\n"
                . "JUDUL ADUAN:\n$title\n\n"
                . "ISI ADUAN (KRONOLOGI/KEJADIAN):\n$description\n\n"
                . "Berikan analisis komprehensif dalam format JSON murni dengan key dan value string berikut:\n"
                . "{\n"
                . '  "sentimen": "Pilih salah satu persis: positif, netral, atau negatif",'."\n"
                . '  "kategori": "Pilih SALAH SATU kata persis berikut huruf kecil semua: fasilitas, akademik, sosial, keamanan, administrasi, atau aspirasi",'."\n"
                . '  "urgensi": "Pilih salah satu persis: normal, high, atau critical. Aturan: \'normal\' untuk keluhan umum/kerusakan ringan/masalah sehari-hari (contoh: air keruh, kran bocor, lampu mati, AC kurang dingin, kursi patah, wifi lambat, sampah berserakan, keluhan kantin, parkir penuh, suara bising), \'high\' untuk mendesak/mengganggu aktivitas secara luas/risiko sedang (contoh: bullying verbal, pelecehan ringan, fasilitas utama rusak parah, mati listrik satu gedung, server down, perkelahian tanpa senjata, kecurian barang, atap bocor parah), \'critical\' HANYA untuk darurat mengancam nyawa/bencana/kriminal berat (contoh: kebakaran besar, kecelakaan parah berdarah, ada senjata tajam, pelecehan seksual berat, percobaan bunuh diri, ledakan, k   eracunan massal)",'."\n"
                . '  "analisis": "Hasil analisis kronologi kejadian secara ringkas dan jelas. Sertakan waktu kejadian berdasarkan keterangan aduan atau waktu pengiriman apabila tidak ada keterangan waktu."'."\n"
                . "}";

        // Coba model yang dikonfigurasi (misal gemini-3.8-flash), dengan fallback ke versi stabil lain jika terjadi 503 spike
        $modelsToTry = array_unique(array_filter([$this->model, 'gemini-3.8-flash', 'gemini-3.6-flash', 'gemini-3.5-flash', 'gemini-3.1-flash-lite']));

        foreach ($modelsToTry as $m) {
            try {
                $url = $this->baseUrl . $m . ':generateContent?key=' . $this->apiKey;

                $response = Http::timeout(30)->connectTimeout(10)->withOptions(['force_ip_resolve' => 'v4'])->withHeaders([
                    'Content-Type' => 'application/json',
                ])->post($url, [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt]
                            ]
                        ]
                    ],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                        'maxOutputTokens' => 2048,
                    ]
                ]);

                if ($response->successful()) {
                    $data = $response->json();
                    $textResult = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
                    
                    if ($textResult) {
                        $textResult = preg_replace('/```json\s*/', '', $textResult);
                        $textResult = preg_replace('/```\s*/', '', $textResult);
                        $textResult = trim($textResult);

                        $parsed = json_decode($textResult, true);
                        if (is_array($parsed) && isset($parsed['sentimen'])) {
                            Log::info("Gemini Analysis Successful using model: {$m}");
                            return $parsed;
                        }
                    }
                } else {
                    Log::warning("Gemini model {$m} returned {$response->status()}: " . substr($response->body(), 0, 150));
                }
            } catch (\Throwable $e) {
                Log::warning("Gemini model {$m} call failed: " . $e->getMessage());
            }
        }

        Log::error('All Gemini models failed to analyze report.');
        return null;
    }
}

