<?php

declare(strict_types=1);

namespace App\Service;

use App\Interceptor\Measurable;

/**
 * 外部APIコールをシミュレートするサービス
 */
final class ApiService
{
    public function __construct(
        private readonly CacheService $cache
    ) {
    }

    /**
     * 外部APIから天気情報を取得
     */
    #[Measurable(description: "天気API呼び出し")]
    public function fetchWeather(string $city): array
    {
        // キャッシュチェック
        $cacheKey = "weather_{$city}";
        $cached = $this->cache->get($cacheKey);

        if ($cached !== null) {
            return $cached;
        }

        // API呼び出しシミュレート（300-500ms の遅延）
        usleep(random_int(300000, 500000));

        $weatherData = [
            'city' => $city,
            'temperature' => random_int(15, 35),
            'condition' => ['晴れ', '曇り', '雨'][random_int(0, 2)],
            'humidity' => random_int(40, 80),
            'timestamp' => time(),
        ];

        // キャッシュに保存
        $this->cache->set($cacheKey, $weatherData);

        return $weatherData;
    }

    /**
     * ユーザーの推奨商品を取得
     */
    #[Measurable(description: "推奨API呼び出し")]
    public function fetchRecommendations(int $userId): array
    {
        // レコメンデーションエンジン呼び出し（200-400ms）
        usleep(random_int(200000, 400000));

        return [
            'user_id' => $userId,
            'items' => [
                ['id' => 101, 'name' => '商品A', 'score' => 0.95],
                ['id' => 102, 'name' => '商品B', 'score' => 0.87],
                ['id' => 103, 'name' => '商品C', 'score' => 0.76],
            ],
        ];
    }
}
