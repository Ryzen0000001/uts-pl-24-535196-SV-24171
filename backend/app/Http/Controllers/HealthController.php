<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class HealthController extends Controller
{
    /**
     * Pemeriksaan kesehatan yang benar-benar menyentuh dependensi.
     * Bukan sekadar membalas teks: database di-query dan cache ditulis lalu
     * dibaca kembali. Komponen yang gagal disebutkan pada balasan.
     */
    public function __invoke()
    {
        $database = $this->periksa('database', fn () => $this->cekDatabase());

        // Cache store "database" ikut mati ketika basis data mati. Jangan
        // memanggilnya pada keadaan itu karena koneksi PDO ke host yang hilang
        // dapat menggantung sampai batas eksekusi PHP dan mengubah 503 menjadi
        // 500. Komponen tetap disebut gagal beserta sebabnya.
        $cacheDriver = config('cache.default');
        $cacheStore = config("cache.stores.{$cacheDriver}.driver");

        if ($database['status'] !== 'ok' && $cacheStore === 'database') {
            $checks['cache'] = [
                'status' => 'fail',
                'error' => 'DatabaseUnavailable',
                'sebab' => 'cache memakai store database yang sedang tidak tersedia',
            ];
            Log::error('health.komponen_gagal', [
                'aksi' => 'health check',
                'komponen' => 'cache',
                'sebab' => 'cache memakai store database yang sedang tidak tersedia',
                'exception' => 'DatabaseUnavailable',
            ]);
        } else {
            $checks['cache'] = $this->periksa('cache', fn () => $this->cekCache());
        }

        $checks['database'] = $database;
        $sehat = collect($checks)->every(fn ($c) => $c['status'] === 'ok');

        return response()->json([
            'status' => $sehat ? 'healthy' : 'unhealthy',
            'checks' => $checks,
        ], $sehat ? 200 : 503);
    }

    private function cekDatabase(): void
    {
        $koneksi = config('database.connections.'.config('database.default'));
        $driver = $koneksi['driver'] ?? '';

        if (in_array($driver, ['mysql', 'mariadb', 'pgsql'], true)) {
            $host = $koneksi['host'] ?? '127.0.0.1';
            $port = (int) ($koneksi['port'] ?? 3306);

            // Cek TCP lebih dulu dengan batas 2 detik. Tanpa ini, koneksi PDO
            // ke host yang tidak merespons dapat menggantung sampai
            // max_execution_time dan menghasilkan fatal 500, bukan 503.
            $socket = @fsockopen($host, $port, $errno, $errstr, 2);

            if ($socket === false) {
                throw new RuntimeException("tidak dapat terhubung ke {$host}:{$port} ({$errstr})");
            }

            fclose($socket);
        }

        DB::select('select 1');
    }

    private function cekCache(): void
    {
        $nilai = bin2hex(random_bytes(4));
        Cache::put('health:probe', $nilai, 10);

        if (Cache::get('health:probe') !== $nilai) {
            throw new RuntimeException('nilai cache tidak terbaca kembali');
        }
    }

    private function periksa(string $komponen, callable $fn): array
    {
        try {
            $fn();

            return ['status' => 'ok'];
        } catch (Throwable $e) {
            // Pesan exception tidak memuat kata sandi. Nilai rahasia tidak
            // pernah dimasukkan ke konteks log.
            Log::error('health.komponen_gagal', [
                'aksi' => 'health check',
                'komponen' => $komponen,
                'sebab' => $e->getMessage(),
                'exception' => $e::class,
            ]);

            return ['status' => 'fail', 'error' => $e::class, 'sebab' => $e->getMessage()];
        }
    }
}
