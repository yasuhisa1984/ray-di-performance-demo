<?php

declare(strict_types=1);

namespace App\Service;

use App\Interceptor\Measurable;

/**
 * ビジネスロジックを実装するサービス
 *
 * 複数のサービスに依存し、DIで注入される例
 */
final class UserService
{
    public function __construct(
        private readonly DatabaseService $db,
        private readonly ApiService $api,
        private readonly CacheService $cache
    ) {
    }

    /**
     * ユーザーの詳細情報を取得（複数サービスを組み合わせ）
     *
     * このメソッドは複数の依存サービスを呼び出すため、
     * パフォーマンス計測で各処理の時間がわかります。
     */
    #[Measurable(description: "ユーザー詳細情報の取得")]
    public function getUserProfile(int $userId): array
    {
        // DBからユーザー基本情報を取得
        $user = $this->db->fetchUser($userId);

        // APIから推奨商品を取得
        $recommendations = $this->api->fetchRecommendations($userId);

        // 何らかのビジネスロジック処理
        usleep(random_int(10000, 30000));

        return [
            'user' => $user,
            'recommendations' => $recommendations,
            'profile_complete' => true,
        ];
    }

    /**
     * 複数ユーザーの一括処理（パフォーマンス比較用）
     */
    #[Measurable(description: "複数ユーザーの一括処理")]
    public function processMultipleUsers(array $userIds): array
    {
        $results = [];

        foreach ($userIds as $userId) {
            // 個別にプロファイル取得
            // 各getUserProfile()の処理時間も個別に計測される
            $results[] = $this->getUserProfile($userId);
        }

        return $results;
    }

    /**
     * ユーザーデータを更新
     */
    #[Measurable(description: "ユーザーデータ更新")]
    public function updateUser(int $userId, array $data): bool
    {
        // キャッシュをクリア
        $this->cache->clear();

        // DBに保存
        $success = $this->db->saveData([
            'user_id' => $userId,
            'data' => $data,
        ]);

        return $success;
    }
}
