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
    protected string $thinkingLevel;

    private const KATEGORI = ['fasilitas', 'akademik', 'sosial', 'keamanan', 'administrasi', 'aspirasi'];
    private const URGENSI  = ['normal', 'high', 'critical'];
    private const SENTIMEN = ['positif', 'netral', 'negatif'];
    private const THINKING_LEVELS = ['low', 'medium', 'high', 'xhigh'];

    /**
     * Templat prompt Smart Triage. Tetap selama evaluasi.
     * Penanda [[CONTOH]] dan [[ADUAN]] diganti saat prompt disusun.
     */
    private const TEMPLATE_PROMPT = <<<'PROMPT'
Anda adalah pengklasifikasi aduan mahasiswa pada sistem pengaduan perguruan tinggi (ADUSA). Tentukan kategori, urgensi, dan sentimen aduan, lalu tulis ringkasan singkat. Dasarkan penilaian hanya pada isi aduan.

DEFINISI KELAS

Kategori (pilih satu):
- fasilitas: sarana dan prasarana kampus, seperti gedung, ruang, peralatan, jaringan, dan kebersihan.
- akademik: perkuliahan, jadwal, nilai, dosen, dan kurikulum.
- sosial: hubungan dan perilaku antarindividu di kampus, seperti perundungan, konflik, dan diskriminasi.
- keamanan: keselamatan dan keamanan di lingkungan kampus, seperti kehilangan, pencurian, dan kekerasan.
- administrasi: layanan administrasi, seperti pembayaran, surat, pendaftaran, dan pengisian rencana studi.
- aspirasi: saran, usulan, atau harapan tanpa keluhan terhadap suatu masalah.

Urgensi (pilih satu):
- normal: keluhan umum, kerusakan ringan, atau masalah sehari-hari yang tidak mengganggu aktivitas secara luas.
- high: masalah mendesak, mengganggu aktivitas secara luas, atau berisiko sedang.
- critical: hanya untuk keadaan darurat yang mengancam nyawa atau keselamatan, bencana, atau tindak kriminal berat.

Sentimen (pilih satu):
- positif: aduan mengandung apresiasi atau kepuasan.
- netral: aduan bersifat informatif atau tidak menunjukkan emosi yang jelas.
- negatif: aduan mengandung ketidakpuasan, keluhan, atau kekhawatiran.

CONTOH
[[CONTOH]]

ATURAN KELUARAN
- Keluarkan hanya satu objek JSON tanpa teks lain.
- Kunci: "kategori", "urgensi", "sentimen", "ringkasan".
- Nilai kategori, urgensi, dan sentimen harus persis salah satu pilihan di atas, huruf kecil semua.
- "ringkasan" berisi uraian kronologi aduan secara jelas dan terstruktur dalam 2 sampai 4 kalimat yang mencakup pokok permasalahan, lokasi atau objek yang terdampak, kondisi atau dampak yang dialami pelapor, serta kebutuhan penanganan berdasarkan isi aduan tanpa mengarang fakta di luar teks. Sertakan keterangan waktu kejadian dari isi aduan, atau gunakan waktu aduan dikirim yang tercantum apabila pelapor tidak menyebutkan waktu.

ADUAN YANG HARUS DIANALISIS
[[ADUAN]]
PROMPT;

    /**
     * Contoh few-shot buatan peneliti (fiktif, bukan dari aduan responden).
     * Ditetapkan sebelum evaluasi dan tidak diubah selama evaluasi.
     */
    private const CONTOH = [
        [
            'aduan' => 'Sudah hampir tiga minggu AC di ruang kelas lantai tiga gedung kuliah tidak berfungsi dan proyektornya menampilkan gambar yang buram dan kekuningan. Saat kuliah siang ruangan terasa pengap dan sebagian teman kesulitan membaca materi di layar. Dosen sudah beberapa kali menyampaikan kendala ini ke bagian sarana, tetapi belum ada perbaikan. Mohon segera diperiksa agar kegiatan belajar lebih nyaman.',
            'kategori' => 'fasilitas', 'urgensi' => 'normal', 'sentimen' => 'negatif',
            'ringkasan' => 'AC dan proyektor di ruang kelas lantai tiga rusak hampir tiga minggu dan belum diperbaiki meski sudah dilaporkan.',
        ],
        [
            'aduan' => 'Saat hujan deras kemarin sore, atap laboratorium komputer bocor cukup parah dan air menetes tepat di atas beberapa unit komputer dan kabel listrik. Praktikum terpaksa dihentikan dan mahasiswa dipindahkan ke ruangan lain yang kapasitasnya tidak cukup. Kebocoran serupa pernah terjadi bulan lalu dan belum diperbaiki tuntas. Perlu penanganan segera sebelum perangkat rusak.',
            'kategori' => 'fasilitas', 'urgensi' => 'high', 'sentimen' => 'negatif',
            'ringkasan' => 'Atap laboratorium komputer bocor parah di atas perangkat sehingga praktikum dihentikan, dan kebocoran serupa belum tuntas diperbaiki.',
        ],
        [
            'aduan' => 'Nilai ujian akhir mata kuliah Basis Data sudah dua minggu belum muncul di sistem informasi akademik, sementara dosen pengampu sulit dihubungi lewat surel maupun grup kelas. Banyak teman sekelas menunggu kepastian nilai untuk menentukan mata kuliah semester depan. Kami berharap ada kejelasan kapan nilai akan diumumkan.',
            'kategori' => 'akademik', 'urgensi' => 'normal', 'sentimen' => 'negatif',
            'ringkasan' => 'Nilai ujian akhir Basis Data belum keluar selama dua minggu dan dosen sulit dihubungi sehingga mahasiswa tidak dapat merencanakan semester depan.',
        ],
        [
            'aduan' => 'Jadwal ujian tengah semester mata kuliah Jaringan Komputer dan Pemrograman Web ternyata bentrok pada besok pagi pukul 08.00. Informasi ini baru kami ketahui sore ini dan sampai sekarang belum ada keputusan dari program studi mengenai ujian susulan atau pemindahan jadwal. Mahasiswa dari dua kelas terdampak dan membutuhkan kepastian hari ini.',
            'kategori' => 'akademik', 'urgensi' => 'high', 'sentimen' => 'negatif',
            'ringkasan' => 'Jadwal ujian dua mata kuliah bentrok besok pagi dan belum ada keputusan program studi, sehingga mahasiswa dua kelas butuh kepastian hari ini.',
        ],
        [
            'aduan' => 'Saya mahasiswa semester lima dan berencana mendaftar beasiswa yang mensyaratkan surat keterangan aktif kuliah. Mohon informasi mengenai prosedur pengajuannya, dokumen yang perlu disiapkan, loket atau layanan daring yang dituju, dan perkiraan lama prosesnya.',
            'kategori' => 'administrasi', 'urgensi' => 'normal', 'sentimen' => 'netral',
            'ringkasan' => 'Mahasiswa menanyakan prosedur, dokumen, layanan, dan lama proses pengajuan surat keterangan aktif kuliah untuk beasiswa.',
        ],
        [
            'aduan' => 'Ketika membayar biaya kuliah lewat kanal pembayaran kampus, status tagihan saya tetap belum lunas padahal saldo sudah terpotong sejak tiga hari lalu. Saya sudah mengirim bukti transfer ke bagian keuangan, tetapi balasannya lambat dan antrean di loket sangat panjang. Saya khawatir tidak bisa mengisi rencana studi karena status pembayaran.',
            'kategori' => 'administrasi', 'urgensi' => 'normal', 'sentimen' => 'negatif',
            'ringkasan' => 'Pembayaran biaya kuliah belum tercatat lunas setelah tiga hari dan respons bagian keuangan lambat, sehingga pengisian rencana studi terancam.',
        ],
        [
            'aduan' => 'Pelayanan perpustakaan semester ini sangat membantu, petugasnya ramah dan koleksi jurnal daring mudah diakses. Saran saya, jam buka perpustakaan ditambah sampai malam pada masa ujian dan disediakan lebih banyak colokan di ruang baca supaya mahasiswa bisa belajar lebih lama.',
            'kategori' => 'aspirasi', 'urgensi' => 'normal', 'sentimen' => 'positif',
            'ringkasan' => 'Mahasiswa mengapresiasi layanan perpustakaan dan mengusulkan perpanjangan jam buka saat ujian serta penambahan colokan di ruang baca.',
        ],
        [
            'aduan' => 'Dalam tugas kelompok mata kuliah Interaksi Manusia dan Komputer, dua anggota tidak mengerjakan bagiannya dan justru saling menyalahkan di grup percakapan. Akibatnya pekerjaan menumpuk pada tiga anggota lain dan kami hampir terlambat mengumpulkan. Kami sudah mencoba membicarakannya baik-baik, tetapi tidak ada perubahan.',
            'kategori' => 'sosial', 'urgensi' => 'normal', 'sentimen' => 'negatif',
            'ringkasan' => 'Dua anggota kelompok tidak mengerjakan bagiannya dan saling menyalahkan sehingga beban menumpuk pada anggota lain.',
        ],
        [
            'aduan' => 'Dalam satu minggu terakhir dua sepeda motor mahasiswa hilang dari area parkir belakang gedung kuliah pada siang hari. Petugas parkir sering tidak berada di pos dan kamera pengawas di area itu ternyata tidak menyala. Kami khawatir kejadian serupa terulang dan meminta pihak kampus meningkatkan penjagaan.',
            'kategori' => 'keamanan', 'urgensi' => 'high', 'sentimen' => 'negatif',
            'ringkasan' => 'Dua sepeda motor hilang dari area parkir dalam seminggu, penjagaan longgar dan kamera pengawas mati.',
        ],
        [
            'aduan' => 'Sekitar pukul empat sore terjadi perkelahian antara dua kelompok orang di area parkir dan salah satunya membawa senjata tajam. Seorang mahasiswa terluka cukup parah dan banyak darah di lokasi. Mohon petugas keamanan dan tenaga medis segera datang ke area parkir.',
            'kategori' => 'keamanan', 'urgensi' => 'critical', 'sentimen' => 'negatif',
            'ringkasan' => 'Perkelahian dengan senjata tajam di area parkir melukai parah seorang mahasiswa dan membutuhkan petugas keamanan serta tenaga medis segera.',
        ],
    ];

    public function __construct()
    {
        $this->apiKey = config('services.gemini.api_key');
        $this->model = config('services.gemini.model', 'gemini-3-flash-preview');
        $level = strtolower((string) config('services.gemini.thinking_level', 'low'));
        $this->thinkingLevel = in_array($level, self::THINKING_LEVELS, true) ? $level : 'low';
    }

    public function withModel(string $model): self
    {
        $clone = clone $this;
        $clone->model = $model;
        return $clone;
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

        $modelsToTry = array_unique([$this->model, 'gemini-3-flash-preview']);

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
                        'thinkingConfig' => [
                            'thinkingLevel' => $this->thinkingLevel,
                        ],
                        'maxOutputTokens' => 32768,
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
     * Pembungkus untuk pemanggil lama. Memakai Smart Triage yang sama dengan evaluasi.
     * Parameter $reportedAt tidak dipakai lagi pada prompt.
     *
     * @return array|null  null bila triase gagal (penyebab dicatat di log)
     */
    public function analyzeReport($title, $description, $reportedAt = null): ?array
    {
        $judul = trim((string) $title);
        $isi   = ($judul !== '' ? rtrim($judul, '.') . '. ' : '') . trim((string) $description);
        $waktu = $reportedAt ?: (now()->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y pukul H:i') . ' WIB');

        $hasil = $this->triageAduan($isi, null, $waktu);
        if ($hasil['status'] !== 'ok') {
            return null;
        }

        $h = $hasil['hasil'];
        return [
            'sentimen'  => $h['sentimen'],
            'kategori'  => $h['kategori'],
            'urgensi'   => $h['urgensi'],
            'ringkasan' => $h['ringkasan'],
            'analisis'  => $h['ringkasan'], // kompatibilitas dengan kolom lama
        ];
    }

    /**
     * Smart Triage untuk satu aduan: satu panggilan, satu model, tanpa fallback dan tanpa pengulangan.
     *
     * @param string      $isiAduan   Teks aduan
     * @param array|null  $contoh     Contoh few-shot; default CONTOH (tetap)
     * @param string|null $waktuAduan Waktu aduan dikirim (opsional, dipakai bila pelapor tidak menyebut waktu)
     * @return array ['status'=>'ok','hasil'=>[...],'model'=>...]
     *            atau ['status'=>'gagal','penyebab'=>'tidak_ada_respons'|'bukan_json'|'kelas_di_luar_daftar','detail'=>...]
     */
    public function triageAduan(string $isiAduan, ?array $contoh = null, ?string $waktuAduan = null): array
    {
        if (!$this->apiKey) {
            return $this->gagal('tidak_ada_respons', 'API key belum diatur');
        }

        $prompt = $this->susunPromptTriage($isiAduan, $contoh, $waktuAduan);

        try {
            $response = Http::timeout(90)->connectTimeout(15)->withOptions(['force_ip_resolve' => 'v4'])->withHeaders([
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . $this->model . ':generateContent?key=' . $this->apiKey, [
                'contents' => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => [
                    'thinkingConfig'   => ['thinkingLevel' => $this->thinkingLevel],
                    'responseMimeType' => 'application/json',
                    'maxOutputTokens'  => 32768,
                ],
            ]);
        } catch (\Throwable $e) {
            return $this->gagal('tidak_ada_respons', $e->getMessage());
        }

        if (!$response->successful()) {
            return $this->gagal('tidak_ada_respons', 'HTTP ' . $response->status());
        }

        $data = $response->json();
        $teks = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
        if ($teks === null || trim($teks) === '') {
            $alasan = $data['promptFeedback']['blockReason']
                ?? ($data['candidates'][0]['finishReason'] ?? 'kosong');
            return $this->gagal('tidak_ada_respons', (string) $alasan);
        }

        $teks  = trim(preg_replace('/```(?:json)?/i', '', $teks));
        $hasil = json_decode($teks, true);
        if (!is_array($hasil)) {
            return $this->gagal('bukan_json', mb_substr($teks, 0, 150));
        }
        foreach (['kategori', 'urgensi', 'sentimen', 'ringkasan'] as $kunci) {
            if (!isset($hasil[$kunci]) || !is_string($hasil[$kunci])) {
                return $this->gagal('bukan_json', "kunci {$kunci} tidak ada atau bukan teks");
            }
        }
        if (!in_array($hasil['kategori'], self::KATEGORI, true)
            || !in_array($hasil['urgensi'], self::URGENSI, true)
            || !in_array($hasil['sentimen'], self::SENTIMEN, true)) {
            return $this->gagal('kelas_di_luar_daftar', json_encode($hasil, JSON_UNESCAPED_UNICODE));
        }

        return ['status' => 'ok', 'hasil' => $hasil, 'model' => $this->model];
    }

    /**
     * Menyusun prompt lengkap. Dibuat publik agar teks prompt dapat dicetak untuk Lampiran.
     */
    public function susunPromptTriage(string $isiAduan, ?array $contoh = null, ?string $waktuAduan = null): string
    {
        $contoh = $contoh ?? self::CONTOH;

        $blok = '';
        foreach ($contoh as $i => $c) {
            $blok .= 'Contoh ' . ($i + 1) . ":\nAduan: " . $c['aduan'] . "\nKeluaran: "
                . json_encode([
                    'kategori'  => $c['kategori'],
                    'urgensi'   => $c['urgensi'],
                    'sentimen'  => $c['sentimen'],
                    'ringkasan' => $c['ringkasan'],
                ], JSON_UNESCAPED_UNICODE) . "\n\n";
        }

        $teksAduan = $waktuAduan ? "Waktu aduan dikirim: {$waktuAduan}\n{$isiAduan}" : $isiAduan;

        return str_replace(['[[CONTOH]]', '[[ADUAN]]'], [trim($blok), $teksAduan], self::TEMPLATE_PROMPT);
    }

    private function gagal(string $penyebab, string $detail): array
    {
        Log::warning("Smart Triage gagal ({$penyebab}): {$detail}");
        return ['status' => 'gagal', 'penyebab' => $penyebab, 'detail' => $detail];
    }
}
