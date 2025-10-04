<?php

declare(strict_types=1);

namespace App\Service;

use App\Interceptor\Measurable;

/**
 * キャッシュサービス（インメモリ実装）
 */
final class CacheService
{
    private array $storage = [];

    /**
     * キャッシュから値を取得
     */
    #[Measurable(description: "キャッシュ取得")]
    public function get(string $key): mixed
    {
        // Redis/Memcachedアクセスのシミュレート（1-5ms の高速アクセス）
        usleep(random_int(1000, 5000));

        return $this->storage[$key] ?? null;
    }

    /**
     * キャッシュに値を設定
     */
    #[Measurable(description: "キャッシュ設定")]
    public function set(string $key, mixed $value, int $ttl = 3600): bool
    {
        // 書き込み処理（2-8ms）
        usleep(random_int(2000, 8000));

        $this->storage[$key] = $value;

        return true;
    }

    /**
     * キャッシュをクリア
     */
    #[Measurable(description: "キャッシュクリア")]
    public function clear(): void
    {
        usleep(random_int(5000, 15000));
        $this->storage = [];
    }

    /**
     * キャッシュヒット率を計算（統計用）
     */
    public function getStats(): array
    {
        return [
            'keys' => count($this->storage),
            'memory_kb' => round(strlen(serialize($this->storage)) / 1024, 2),
        ];
    }
}
