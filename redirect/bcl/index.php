<?php
declare(strict_types=1);

/**
 * SecureRedirectHandler Class
 *
 * Handles secure, percentage-based URL redirection with Redis caching,
 * UTM parameter addition, and Histats server-side tracking.
 */
class SecureRedirectHandler {
    private const CACHE_TTL = 300; // 5 menit cache untuk distribusi link
    private const MAX_PERCENT = 10000; // Presisi 2 desimal untuk persentase (100.00%)
    private const HISTATS_TIMEOUT_MS = 600; // Timeout untuk request ke Histats (milidetik)

    private Redis $redis;
    private array $config;

    public function __construct(array $config) {
        $this->config = $config;
        $this->validateConfig();
        $this->initRedis();
    }

    private function validateConfig(): void {
        if (empty($this->config['secret_key']) || !is_string($this->config['secret_key'])) {
            throw new InvalidArgumentException('Configuration: secret_key is missing or invalid.');
        }
        if (empty($this->config['links']) || !is_array($this->config['links'])) {
            throw new InvalidArgumentException('Configuration: links are missing or invalid.');
        }
        if (empty($this->config['allowed_domains']) || !is_array($this->config['allowed_domains'])) {
            throw new InvalidArgumentException('Configuration: allowed_domains are missing or invalid.');
        }
        // Validasi untuk Histats (opsional, jika ada)
        if (isset($this->config['histats_id']) && !is_string($this->config['histats_id'])) {
            throw new InvalidArgumentException('Configuration: histats_id must be a string.');
        }
    }

    private function initRedis(): void {
        $this->redis = new Redis();
        try {
            $redisHost = $this->config['redis_host'] ?? '127.0.0.1';
            $redisPort = $this->config['redis_port'] ?? 6379;
            $redisTimeout = $this->config['redis_timeout'] ?? 0.5; // Detik

            $this->redis->pconnect($redisHost, (int)$redisPort, (float)$redisTimeout);

            $redisPassword = $this->config['redis_password'] ?? null;
            if (!empty($redisPassword)) {
                $this->redis->auth($redisPassword);
            }
            $this->redis->ping();
        } catch (RedisException $e) {
            error_log("Redis connection error: " . $e->getMessage());
            // Melempar RuntimeException agar bisa ditangkap oleh handler utama
            throw new RuntimeException("Service unavailable due to Redis issue.", 503, $e);
        }
    }

    public function handleRequest(): void {
        try {
            $this->setSecurityHeaders();

            if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
                http_response_code(405);
                exit('Method Not Allowed');
            }

            // Lakukan pelacakan Histats (jika dikonfigurasi)
            $this->trackHistats();

            $distribution = $this->getDistribution();
            $this->performRedirect($distribution);

        } catch (RuntimeException $e) {
            $this->handleError($e);
        } catch (Throwable $e) { // Menangkap error tak terduga lainnya
            $this->handleError(new RuntimeException("An unexpected error occurred.", 500, $e));
        }
    }

    private function setSecurityHeaders(): void {
        if (headers_sent()) {
            return; // Tidak bisa set header jika sudah terkirim
        }
        header_remove('X-Powered-By');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: no-referrer-when-downgrade'); // Kebijakan referrer yang baik
        // CSP bisa lebih ketat jika tidak ada inline script/style yang dibutuhkan (tidak relevan untuk redirect murni)
        header('Content-Security-Policy: default-src \'self\'; frame-ancestors \'none\';');
    }

    private function trackHistats(): void {
        $histatsId = $this->config['histats_id'] ?? null;
        if (empty($histatsId)) {
            return; // Tidak ada ID Histats, lewati pelacakan
        }

        $histatsParams = $this->config['histats_params'] ?? '101'; // Default parameter jika tidak diset
        $histatsPixelUrl = sprintf(
            "https://sstatic1.histats.com/0.gif?%s&%s&ran=%d",
            rawurlencode($histatsId), // Pastikan ID diencode jika mengandung karakter khusus
            rawurlencode($histatsParams),
            random_int(100000, 999999) // Cache buster
        );

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $histatsPixelUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); // Kita tidak butuh output gambar
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, self::HISTATS_TIMEOUT_MS);
        curl_setopt($ch, CURLOPT_NOSIGNAL, 1); // Penting untuk timeout < 1 detik

        if (isset($_SERVER['HTTP_USER_AGENT'])) {
            curl_setopt($ch, CURLOPT_USERAGENT, $_SERVER['HTTP_USER_AGENT']);
        }
        // Catatan: Meneruskan IP pengguna (misalnya via X-Forwarded-For) lebih kompleks
        // dan tergantung bagaimana Histats memprosesnya. Umumnya, Histats akan
        // mengambil IP dari koneksi server Anda atau dari header proxy standar.

        curl_exec($ch);
        $curlErrorNo = curl_errno($ch);
        if ($curlErrorNo) {
            error_log("Histats cURL error ($curlErrorNo): " . curl_error($ch) . " for URL: " . $histatsPixelUrl);
        }
        curl_close($ch);
    }

    private function getDistribution(): array {
        $cacheKey = $this->generateCacheKey('distribution');

        $cachedData = $this->redis->get($cacheKey);
        if ($cachedData) {
            try {
                $distribution = json_decode($cachedData, true, 512, JSON_THROW_ON_ERROR);
                // Validasi sederhana apakah struktur data sesuai
                if (isset($distribution['cumulative'], $distribution['links'])) {
                     return $distribution;
                }
                error_log("Invalid structure in cached distribution data for key: " . $cacheKey);
            } catch (JsonException $e) {
                error_log("Failed to decode cached JSON for key '$cacheKey': " . $e->getMessage());
            }
        }

        $this->validateAndNormalizeLinks(); // Validasi link dari config
        $distribution = $this->calculateDistribution();

        try {
            $this->redis->setex(
                $cacheKey,
                self::CACHE_TTL,
                json_encode($distribution, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)
            );
        } catch (JsonException $e) {
            error_log("JSON encode error for caching distribution: " . $e->getMessage());
            // Lanjutkan tanpa caching jika ada error encoding, tapi log errornya.
        }
        return $distribution;
    }

    private function validateAndNormalizeLinks(): void {
        // Validasi sudah dilakukan sebagian di constructor config.
        // Fokus di sini pada normalisasi dan validasi URL lebih dalam.
        $links = $this->config['links']; // Bekerja dengan copy untuk modifikasi
        $totalPercent = 0;

        foreach ($links as $key => &$linkConfig) { // Gunakan referensi untuk modifikasi
            if (!isset($linkConfig['url']) || !is_string($linkConfig['url']) || empty($linkConfig['url'])) {
                throw new RuntimeException("Link URL missing or empty at index $key.");
            }
            if (!isset($linkConfig['percent']) || !is_numeric($linkConfig['percent']) || $linkConfig['percent'] < 0) {
                throw new RuntimeException("Invalid percentage for URL '{$linkConfig['url']}'.");
            }

            $parsedUrl = parse_url($linkConfig['url']);
            if ($parsedUrl === false || !isset($parsedUrl['scheme'], $parsedUrl['host'])) {
                throw new RuntimeException("Invalid URL structure: '{$linkConfig['url']}'. Must include scheme and host.");
            }
            if (!in_array(strtolower($parsedUrl['scheme']), ['http', 'https'], true)) {
                throw new RuntimeException("URL scheme must be http or https for '{$linkConfig['url']}'.");
            }

            $domain = $this->normalizeDomain($parsedUrl['host']);
            if (!in_array($domain, $this->config['allowed_domains'], true)) {
                throw new RuntimeException("Domain '$domain' from URL '{$linkConfig['url']}' is not allowed.");
            }

            // Validasi query string yang ada di URL konfigurasi (jika ada)
            if (isset($parsedUrl['query']) && !preg_match('/^[\w%\-.=&[\]~+]*$/', $parsedUrl['query'])) {
                throw new RuntimeException("Invalid characters in query parameters of configured URL: '{$parsedUrl['query']}'.");
            }

            // Rekonstruksi URL untuk memastikan format konsisten dan aman
            $linkConfig['url'] = sprintf(
                '%s://%s%s%s',
                $parsedUrl['scheme'],
                $parsedUrl['host'],
                $parsedUrl['path'] ?? '',
                isset($parsedUrl['query']) ? '?' . $parsedUrl['query'] : ''
            );
            $totalPercent += (float)$linkConfig['percent'];
        }
        unset($linkConfig); // Hapus referensi terakhir

        if ($totalPercent <= 0) {
            throw new RuntimeException('Total percentage for links must be greater than 0.');
        }
        // Update config dengan link yang sudah dinormalisasi jika perlu disimpan kembali
        $this->config['links'] = $links;
    }

    private function normalizeDomain(string $host): string {
        return preg_replace('/^www\./i', '', strtolower(trim($host)));
    }

    private function calculateDistribution(): array {
        $linksConfig = $this->config['links'];
        $totalConfigPercent = array_sum(array_column($linksConfig, 'percent'));
        // Skala untuk menyesuaikan total persentase menjadi self::MAX_PERCENT (misal 10000)
        $scaleFactor = ($totalConfigPercent > 0) ? (self::MAX_PERCENT / $totalConfigPercent) : 0;

        $adjustedLinks = [];
        $currentCumulative = 0;
        $cumulativeDistribution = [];

        foreach ($linksConfig as $index => $link) {
            // Kalikan persentase dari config dengan scaleFactor, lalu bulatkan
            $scaledValue = (int)round((float)$link['percent'] * $scaleFactor);
            // Pastikan ada setidaknya 1 jika persentase > 0 dan hasil pembulatan 0
            if ($link['percent'] > 0 && $scaledValue == 0) {
                 $scaledValue = 1;
            }
            $adjustedLinks[$index] = ['url' => $link['url'], 'value' => $scaledValue];
        }

        // Koreksi pembulatan: pastikan total $scaledValue sama dengan MAX_PERCENT
        $currentTotalScaled = array_sum(array_column($adjustedLinks, 'value'));
        $diff = self::MAX_PERCENT - $currentTotalScaled;

        if ($diff != 0 && !empty($adjustedLinks)) {
            // Distribusikan perbedaan ke link dengan persentase terbesar atau link terakhir
            // Ini adalah strategi sederhana; bisa lebih kompleks jika diperlukan
            $targetIndex = 0;
            if (count($adjustedLinks) > 1) { // cari index dengan persentase terbesar
                $maxPercent = -1;
                foreach($adjustedLinks as $idx => $adjLink) {
                    // Cari berdasarkan nilai 'value' yang sudah di-scale
                    if($adjLink['value'] > $maxPercent) {
                        $maxPercent = $adjLink['value'];
                        $targetIndex = $idx;
                    }
                }
            }
            $adjustedLinks[$targetIndex]['value'] += $diff;
        }
        
        // Pastikan tidak ada nilai negatif setelah koreksi (sangat jarang terjadi dengan logika di atas)
        foreach($adjustedLinks as &$adjLink) {
            if($adjLink['value'] < 0) $adjLink['value'] = 0;
        }
        unset($adjLink);


        // Bangun array kumulatif final
        foreach ($adjustedLinks as $link) {
            $currentCumulative += $link['value'];
            $cumulativeDistribution[] = $currentCumulative;
        }

        return [
            'cumulative' => $cumulativeDistribution,
            'links' => $adjustedLinks // Berisi URL dan nilai persentase yang sudah di-scale
        ];
    }


    private function generateCacheKey(string $prefix): string {
        // Menggunakan hash dari konfigurasi link untuk cache key distribusi
        // Ini memastikan cache di-refresh jika konfigurasi link berubah
        try {
            $configLinksJson = json_encode($this->config['links'], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            // Fallback jika encoding gagal, meskipun seharusnya tidak terjadi dengan validasi sebelumnya
            error_log("JSON encode error for cache key generation (links): " . $e->getMessage());
            $configLinksJson = serialize($this->config['links']); // Fallback ke serialize
        }

        $configHash = hash_hmac(
            'sha256',
            $configLinksJson,
            $this->config['secret_key'] // Kunci rahasia untuk HMAC
        );
        return $prefix . ':' . $configHash;
    }

    private function performRedirect(array $distribution): void {
        if (empty($distribution['links']) || empty($distribution['cumulative'])) {
            throw new RuntimeException('Redirect distribution is empty or invalid.');
        }

        $rand = random_int(1, self::MAX_PERCENT); // Nomor acak antara 1 dan MAX_PERCENT

        $redirectUrl = null;
        foreach ($distribution['cumulative'] as $index => $threshold) {
            if ($rand <= $threshold) {
                // Pastikan index ada di $distribution['links']
                if (isset($distribution['links'][$index]['url'])) {
                    $redirectUrl = $distribution['links'][$index]['url'];
                    break;
                } else {
                    // Seharusnya tidak terjadi jika calculateDistribution benar
                    throw new RuntimeException("Mismatch in distribution structure at index $index.");
                }
            }
        }

        if ($redirectUrl === null) {
            // Fallback jika tidak ada URL terpilih (seharusnya tidak terjadi dengan logika kumulatif yang benar)
            // Ambil URL pertama sebagai default jika terjadi kesalahan logika
            if (!empty($distribution['links'][0]['url'])) {
                $redirectUrl = $distribution['links'][0]['url'];
                error_log("Redirect fallback: No URL chosen by random distribution, using first link.");
            } else {
                throw new RuntimeException('No redirect target found and no fallback available.');
            }
        }


        // Tambahkan Parameter UTM (jika dikonfigurasi)
        $utmConfig = $this->config['utm_parameters'] ?? [];
        $utmParams = [];
        if (!empty($utmConfig['source'])) $utmParams['utm_source'] = $utmConfig['source'];
        if (!empty($utmConfig['medium'])) $utmParams['utm_medium'] = $utmConfig['medium'];
        if (!empty($utmConfig['campaign'])) $utmParams['utm_campaign'] = $utmConfig['campaign'];

        if (!empty($utmParams)) {
            $queryString = http_build_query($utmParams);
            $separator = (strpos($redirectUrl, '?') === false) ? '?' : '&';
            $redirectUrl .= $separator . $queryString;
        }

        // Validasi akhir URL (setelah UTM ditambahkan)
        if (!filter_var($redirectUrl, FILTER_VALIDATE_URL)) {
            throw new RuntimeException("Generated redirect URL is invalid: '$redirectUrl'");
        }

        if (headers_sent($file, $line)) {
             error_log("Headers already sent in $file on line $line before redirecting to $redirectUrl");
             // Jika header sudah terkirim, tidak bisa redirect via header(), bisa coba via JS atau HTML meta
             // Untuk skrip ini, kita anggap ini error fatal untuk redirect server-side.
             throw new RuntimeException("Cannot redirect, headers already sent.");
        }

        header("Location: " . $redirectUrl, true, 302); // 302: Found (Temporary Redirect)
        exit;
    }

    private function handleError(Throwable $e): void {
        $statusCode = ($e instanceof RuntimeException && $e->getCode() >= 400 && $e->getCode() < 600)
                      ? $e->getCode()
                      : 500; // Default ke 500 jika bukan RuntimeException dengan kode valid

        // Jangan kirim header status code jika header sudah terkirim
        if (!headers_sent()) {
            http_response_code($statusCode);
        }

        // Log error detail untuk admin/developer
        error_log(sprintf(
            "Redirect Script Error [%d]: %s in %s:%d. Trace: %s",
            $statusCode,
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $e->getTraceAsString()
        ));

        // Tampilkan pesan error generik ke pengguna (hindari detail teknis di produksi)
        // Pastikan tidak ada output sebelum ini jika ingin menampilkan pesan error custom.
        // Jika header sudah terkirim, exit() mungkin sudah cukup.
        if (!headers_sent()) {
             // Anda bisa membuat halaman error HTML yang lebih baik di sini
             echo "Service temporarily unavailable. Please try again later.";
        }
        exit; // Hentikan eksekusi
    }
}


// --- KONFIGURASI UTAMA ---
$config = [
    'secret_key'      => '##2jandamuda!!@@', // Untuk HMAC cache key
    'redis_host'      => '127.0.0.1',
    'redis_port'      => 6379,
    'redis_password'  => null, // Isi jika Redis Anda menggunakan password
    'redis_timeout'   => 0.5,  // Detik

    'allowed_domains' => [ // Domain yang diizinkan untuk di-redirect (tanpa www, huruf kecil)
        'profitableratecpm.com',
        'google.com',
        'googleusercontent.com', // Normalisasi dari youtube.com
        'x.com',
        't.co',
        'videy.my',
        'gangconditionssidewalk.com', // Tambahkan domain lain yang valid
    ],

    'links' => [ // Daftar URL tujuan dan persentase distribusinya
        [
            'url' => 'https://gangconditionssidewalk.com/nyekprw8?key=118517884745b6012c6e1f38f5cbe668', // sesuaikan dengan directlink yang digunakan
            'percent' => 50 // Persentase (misal 60%)
        ],
        [
            'url' => 'https://gangconditionssidewalk.com/nyekprw8?key=118517884745b6012c6e1f38f5cbe668', // sesuaikan dengan directlink yang digunakan
            'percent' => 50 // Persentase (misal 30%)
        ],
    ],

    'utm_parameters'  => [ // Parameter UTM yang akan ditambahkan ke semua URL redirect
        'source'   => 'facebook.com', // Ganti dengan sumber Anda
        'medium'   => 'social',
        'campaign' => 'redirect_campaign_videyxdochixbcl' // Ganti 'abc' sesuai kebutuhan
    ],

    'histats_id'      => '4253683', // ID Histats Anda (misal '1234567')
    'histats_params'  => '101', // Parameter tambahan untuk Histats (biasanya '101')
];
// --- AKHIR KONFIGURASI ---


// Inisialisasi dan jalankan handler
try {
    // Pastikan output buffering aktif jika ada kemungkinan output sebelum header
    // ob_start(); // uncomment jika perlu
    
    $redirectHandler = new SecureRedirectHandler($config);
    $redirectHandler->handleRequest();

    // ob_end_flush(); // uncomment jika ob_start() digunakan
} catch (InvalidArgumentException $e) {
    // Error konfigurasi kritis, tidak bisa melanjutkan
    error_log("Configuration Error: " . $e->getMessage());
    if (!headers_sent()) {
        http_response_code(500);
        echo "Internal Server Configuration Error. Please contact administrator.";
    }
    exit;
} catch (Throwable $e) {
    // Menangkap semua error/exception lain yang mungkin tidak tertangani di dalam kelas
    error_log("Critical Unhandled Error: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
    if (!headers_sent()) {
        http_response_code(503); // Service Unavailable
        echo "A critical error occurred. Service is temporarily unavailable.";
    }
    exit;
}