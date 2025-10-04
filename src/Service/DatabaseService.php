<?php

declare(strict_types=1);

namespace App\Service;

use App\Interceptor\Measurable;

/**
 * データベース操作をシミュレートするサービス
 */
final class DatabaseService
{
    /**
     * ユーザー情報を取得（シミュレーション）
     */
    #[Measurable(description: "ユーザー情報の取得")]
    public function fetchUser(int $userId): array
    {
        // DB接続のシミュレーション（50-150ms）
        usleep(random_int(50000, 150000));

        return [
            'id' => $userId,
            'name' => "User_{$userId}",
            'email' => "user{$userId}@example.com",
            'created_at' => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * 複数ユーザーをバッチ取得
     */
    #[Measurable(description: "複数ユーザーの一括取得")]
    public function fetchUsers(array $userIds): array
    {
        $users = [];
        foreach ($userIds as $id) {
            // ループ内での計測は親メソッドに含まれる
            usleep(random_int(20000, 50000));
            $users[] = [
                'id' => $id,
                'name' => "User_{$id}",
            ];
        }

        return $users;
    }

    /**
     * データ保存（トランザクション処理のシミュレート）
     */
    #[Measurable(description: "データベースへの保存")]
    public function saveData(array $data): bool
    {
        // トランザクション開始
        usleep(10000);

        // データ検証
        usleep(20000);

        // 保存処理
        usleep(random_int(100000, 200000));

        // コミット
        usleep(15000);

        return true;
    }
}
