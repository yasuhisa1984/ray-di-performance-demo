#!/usr/bin/env php
<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use App\Interceptor\PerformanceInterceptor;
use App\Module\AppModule;
use App\Service\UserService;
use App\Service\ApiService;
use Ray\Di\Injector;

echo "\n";
echo "╔════════════════════════════════════════════════════════════════╗\n";
echo "║   Ray.Di + パフォーマンスインターセプター デモ               ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n";
echo "\n";

// DIコンテナを初期化
echo "🔧 DIコンテナを初期化中...\n\n";
$injector = new Injector(new AppModule());

// サービスをDIコンテナから取得
// この時点でインターセプターが自動的に適用される
$userService = $injector->getInstance(UserService::class);
$apiService = $injector->getInstance(ApiService::class);

// パフォーマンスインターセプターのインスタンスを取得（サマリー表示用）
$perfInterceptor = $injector->getInstance(PerformanceInterceptor::class);

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "📍 デモ1: 単一ユーザーのプロファイル取得\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

$profile = $userService->getUserProfile(123);
echo "\n✅ 取得完了: {$profile['user']['name']}\n";
echo "   推奨商品: " . count($profile['recommendations']['items']) . "件\n\n";

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "📍 デモ2: 天気情報の取得（キャッシュ機能のテスト）\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

echo "🌤️  初回呼び出し（キャッシュなし）:\n";
$weather1 = $apiService->fetchWeather('東京');

echo "\n🌤️  2回目呼び出し（キャッシュあり - 高速）:\n";
$weather2 = $apiService->fetchWeather('東京');

echo "\n✅ 天気: {$weather2['condition']}, 気温: {$weather2['temperature']}°C\n\n";

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "📍 デモ3: 複数ユーザーの一括処理\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

$results = $userService->processMultipleUsers([1, 2, 3]);
echo "\n✅ {count($results)}人のユーザーを処理完了\n\n";

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "📍 デモ4: データ更新処理\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

$updated = $userService->updateUser(123, [
    'name' => 'Updated User',
    'email' => 'updated@example.com'
]);
echo "\n✅ 更新" . ($updated ? '成功' : '失敗') . "\n";

// 全体のパフォーマンスサマリーを表示
$perfInterceptor->printSummary();

echo "\n";
echo "╔════════════════════════════════════════════════════════════════╗\n";
echo "║   学習ポイント                                                 ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n";
echo "\n";
echo "1️⃣  AOPによる横断的関心事の分離\n";
echo "   - ビジネスロジックとパフォーマンス計測を完全に分離\n";
echo "   - #[Measurable]アトリビュートで計測対象を宣言的に指定\n";
echo "\n";
echo "2️⃣  依存性注入（DI）の活用\n";
echo "   - コンストラクタでの自動注入\n";
echo "   - テスト時のモック差し替えが容易\n";
echo "\n";
echo "3️⃣  パフォーマンス可視化\n";
echo "   - 各メソッドの実行時間を自動計測\n";
echo "   - メモリ使用量も追跡\n";
echo "   - ボトルネック特定が容易\n";
echo "\n";
echo "4️⃣  キャッシュ戦略\n";
echo "   - 1回目と2回目の速度差に注目\n";
echo "   - パフォーマンス改善の効果が数値で確認可能\n";
echo "\n";

// 生データのエクスポート（オプション）
if (isset($argv[1]) && $argv[1] === '--export-json') {
    $jsonData = json_encode($perfInterceptor->getMeasurements(), JSON_PRETTY_PRINT);
    file_put_contents('performance_data.json', $jsonData);
    echo "📁 計測データを performance_data.json に保存しました\n\n";
}
