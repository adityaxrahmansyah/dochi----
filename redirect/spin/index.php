<?php
declare(strict_types=1);

/**
 * SecureRedirectHandler Class
 *
 * Menangani pengalihan URL berbasis persentase yang aman dengan caching Redis,
 * penambahan parameter UTM, dan pelacakan server-side Histats.
 * Jika terjadi error, skrip akan mengalihkan ke URL fallback.
 */
class SecureRedirectHandler
{
    private const CACHE_TTL = 300; // 5 menit cache untuk distribusi link
    private const MAX_PERCENT = 10000; // Presisi 2 desimal (100.00%)
    private const HISTATS_TIMEOUT_MS = 600; // Timeout untuk request ke Histats

    private Redis $redis;
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
        $this->validateConfig();
        $this->initRedis();
    }

    /**
     * Memvalidasi konfigurasi utama.
     */
    private function validateConfig(): void
    {
        $requiredKeys = ['secret_key', 'links', 'allowed_domains'];
        foreach ($requiredKeys as $key) {
            if (empty($this->config[$key])) {
                throw new InvalidArgumentException("Configuration error: '$key' is missing or empty.");
            }
        }
    }

    /**
     * Menginisialisasi koneksi ke Redis.
     */
    private function initRedis(): void
    {
        $this->redis = new Redis();
        try {
            $redisHost = $this->config['redis_host'] ?? '127.0.0.1';
            $redisPort = $this->config['redis_port'] ?? 6379;
            $redisTimeout = $this->config['redis_timeout'] ?? 0.5;

            $this->redis->pconnect($redisHost, (int)$redisPort, (float)$redisTimeout);

            if (!empty($this->config['redis_password'])) {
                $this->redis->auth($this->config['redis_password']);
            }
            $this->redis->ping();
        } catch (RedisException $e) {
            error_log("Redis connection error: " . $e->getMessage());
            throw new RuntimeException("Service unavailable due to Redis issue.", 503, $e);
        }
    }

    /**
     * Menangani seluruh permintaan redirect.
     */
    public function handleRequest(): void
    {
        try {
            $this->setSecurityHeaders();

            if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
                http_response_code(405);
                exit('Method Not Allowed');
            }

            $this->trackHistats();
            $distribution = $this->getDistribution();
            $this->performRedirect($distribution);

        } catch (Throwable $e) {
            // Semua jenis error akan ditangkap di sini dan ditangani oleh handleError.
            $this->handleError($e);
        }
    }

    /**
     * Mengatur header keamanan HTTP.
     */
    private function setSecurityHeaders(): void
    {
        if (headers_sent()) return;
        header_remove('X-Powered-By');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: no-referrer-when-downgrade');
        header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none';");
    }

    /**
     * Melakukan pelacakan server-side ke Histats (jika dikonfigurasi).
     */
    private function trackHistats(): void
    {
        if (empty($this->config['histats_id'])) return;

        $histatsId = rawurlencode($this->config['histats_id']);
        $histatsParams = rawurlencode($this->config['histats_params'] ?? '101');
        $histatsPixelUrl = sprintf(
            "https://sstatic1.histats.com/0.gif?%s&%s&ran=%d",
            $histatsId,
            $histatsParams,
            random_int(100000, 999999)
        );

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $histatsPixelUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT_MS => self::HISTATS_TIMEOUT_MS,
            CURLOPT_NOSIGNAL => 1,
            CURLOPT_USERAGENT => $_SERVER['HTTP_USER_AGENT'] ?? 'SecureRedirectHandler/1.0'
        ]);
        curl_exec($ch);
        if (curl_errno($ch)) {
            error_log("Histats cURL error: " . curl_error($ch));
        }
        curl_close($ch);
    }

    /**
     * Mendapatkan distribusi link dari cache atau menghitungnya jika belum ada.
     */
    private function getDistribution(): array
    {
        $cacheKey = $this->generateCacheKey('distribution');
        $cachedData = $this->redis->get($cacheKey);

        if ($cachedData) {
            try {
                return json_decode($cachedData, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                error_log("Failed to decode cached JSON: " . $e->getMessage());
            }
        }

        $distribution = $this->calculateDistribution();
        try {
            $this->redis->setex(
                $cacheKey,
                self::CACHE_TTL,
                json_encode($distribution, JSON_THROW_ON_ERROR)
            );
        } catch (JsonException $e) {
            error_log("JSON encode error for caching: " . $e->getMessage());
        }
        return $distribution;
    }

    /**
     * Menghitung dan menormalkan persentase distribusi link.
     */
    private function calculateDistribution(): array
    {
        $links = $this->config['links'];
        $totalPercent = array_sum(array_column($links, 'percent'));
        if ($totalPercent <= 0) {
            throw new RuntimeException('Total percentage for links must be greater than 0.');
        }

        $scaleFactor = self::MAX_PERCENT / $totalPercent;
        $cumulative = 0;
        $distribution = ['cumulative' => [], 'links' => []];

        foreach ($links as $index => $link) {
            $this->validateLink($link, $index);
            $scaledValue = (int)round((float)$link['percent'] * $scaleFactor);
            if ($link['percent'] > 0 && $scaledValue === 0) $scaledValue = 1;
            
            $distribution['links'][$index] = [
                'url' => $link['url'],
                'value' => $scaledValue
            ];
        }
        
        // Koreksi pembulatan untuk memastikan totalnya tepat MAX_PERCENT
        $currentTotal = array_sum(array_column($distribution['links'], 'value'));
        $diff = self::MAX_PERCENT - $currentTotal;
        if ($diff !== 0 && !empty($distribution['links'])) {
            $distribution['links'][array_key_last($distribution['links'])]['value'] += $diff;
        }

        // Buat array kumulatif
        foreach($distribution['links'] as $link) {
            $cumulative += $link['value'];
            $distribution['cumulative'][] = $cumulative;
        }

        return $distribution;
    }

    /**
     * Memvalidasi setiap link dalam konfigurasi.
     */
    private function validateLink(array $linkConfig, int $index): void
    {
        if (empty($linkConfig['url']) || !filter_var($linkConfig['url'], FILTER_VALIDATE_URL)) {
            throw new RuntimeException("Invalid URL at index $index.");
        }
        if (!isset($linkConfig['percent']) || !is_numeric($linkConfig['percent']) || $linkConfig['percent'] < 0) {
            throw new RuntimeException("Invalid percentage for URL '{$linkConfig['url']}'.");
        }
        $domain = preg_replace('/^www\./i', '', strtolower(parse_url($linkConfig['url'], PHP_URL_HOST)));
        if (!in_array($domain, $this->config['allowed_domains'], true)) {
            throw new RuntimeException("Domain '$domain' is not in the allowed list.");
        }
    }

    /**
     * Menghasilkan kunci cache yang unik berdasarkan konfigurasi link.
     */
    private function generateCacheKey(string $prefix): string
    {
        $configHash = hash_hmac(
            'sha256',
            json_encode($this->config['links']),
            $this->config['secret_key']
        );
        return $prefix . ':' . $configHash;
    }

    /**
     * Memilih URL berdasarkan distribusi dan melakukan redirect.
     */
    private function performRedirect(array $distribution): void
    {
        if (empty($distribution['links'])) {
            throw new RuntimeException('Redirect distribution is empty.');
        }

        $rand = random_int(1, self::MAX_PERCENT);
        $finalUrl = $distribution['links'][0]['url']; // Fallback ke URL pertama

        foreach ($distribution['cumulative'] as $index => $threshold) {
            if ($rand <= $threshold) {
                $finalUrl = $distribution['links'][$index]['url'];
                break;
            }
        }

        // Tambahkan parameter UTM jika ada
        if (!empty($this->config['utm_parameters'])) {
            $queryString = http_build_query($this->config['utm_parameters']);
            $separator = strpos($finalUrl, '?') === false ? '?' : '&';
            $finalUrl .= $separator . $queryString;
        }

        if (headers_sent()) {
            throw new RuntimeException("Cannot redirect, headers already sent.");
        }

        header("Location: " . $finalUrl, true, 302);
        exit;
    }

    /**
     * Menangani semua jenis error, mencatat, dan mengalihkan ke URL fallback.
     */
    private function handleError(Throwable $e): void
    {
        error_log(sprintf(
            "Redirect Script Error: %s in %s:%d",
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        ));

        if (!headers_sent()) {
            $fallbackUrl = $this->config['fallback_url'] ?? null;

            if (!empty($fallbackUrl) && filter_var($fallbackUrl, FILTER_VALIDATE_URL)) {
                // Jika ada URL fallback yang valid, lakukan redirect.
                header("Location: " . $fallbackUrl, true, 302);
            } else {
                // Jika tidak ada, tampilkan pesan error generik.
                http_response_code(503); // Service Unavailable
                echo "A critical error occurred. Service is temporarily unavailable.";
            }
        }
        exit;
    }
}

// --- KONFIGURASI UTAMA ---
$config = [
    'secret_key'      => '##2jandamuda!!@@',
    'redis_host'      => '127.0.0.1',
    'redis_port'      => 6379,
    'redis_password'  => null,
    'redis_timeout'   => 0.5,

    'allowed_domains' => [
        'profitableratecpm.com', 'google.com', 'googleusercontent.com', 'x.com',
        't.co', 'videy.video', 'viidey.link', 'example.com', 'gangconditionssidewalk.com',
        'dochi.co'
    ],

    'links' => [
        ['url' => 'https://gangconditionssidewalk.com/wmrus3mgn7?key=4f3d002f85ef81854040b1c5b837dd89', 'percent' => 80],
        ['url' => 'https://gangconditionssidewalk.com/wmrus3mgn7?key=4f3d002f85ef81854040b1c5b837dd89', 'percent' => 20],
    ],

    'utm_parameters'  => [
        'source'   => 'facebook.com',
        'medium'   => 'social',
        'campaign' => 'redirect_campaign_videyxdochixspin'
    ],

    'histats_id'      => '4253683',
    'histats_params'  => '101',

    // URL tujuan jika terjadi error apapun dalam skrip
    'fallback_url'    => 'https://t.me/LendirMafiaOffical'
];
// --- AKHIR KONFIGURASI ---


// Inisialisasi dan jalankan handler
try {
    $redirectHandler = new SecureRedirectHandler($config);
    $redirectHandler->handleRequest();
} catch (Throwable $e) {
    // Penangkap error terakhir jika terjadi masalah fatal saat inisialisasi kelas
    error_log("Critical Unhandled Error: " . $e->getMessage());
    if (!headers_sent()) {
        $fallbackUrl = $config['fallback_url'] ?? null;
        if (!empty($fallbackUrl) && filter_var($fallbackUrl, FILTER_VALIDATE_URL)) {
            header("Location: " . $fallbackUrl, true, 302);
        } else {
            http_response_code(503);
            echo "A critical error occurred. Please contact the administrator.";
        }
    }
    exit;
}