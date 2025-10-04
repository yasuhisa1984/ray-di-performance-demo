# Ray.Di パフォーマンス計測デモ

Ray.Diの**AOP（アスペクト指向プログラミング）**と**DI（依存性注入）**を使った処理時間計測のサンプルプロジェクトです。

## 🎯 学習目的

このプロジェクトで学べること：

1. **AOPによる横断的関心事の分離**
   - ビジネスロジックとパフォーマンス計測を完全分離
   - アトリビュート（`#[Measurable]`）による宣言的な計測設定

2. **依存性注入（DI）の実践**
   - コンストラクタインジェクション
   - インターフェイスと実装の分離
   - テスタビリティの向上

3. **インターセプターの実装**
   - メソッド実行の前後処理
   - 処理時間・メモリ使用量の自動計測
   - エラーハンドリング

4. **パフォーマンス最適化**
   - ボトルネック特定
   - キャッシュ効果の可視化

## 📁 プロジェクト構造

```
dltest/
├── src/
│   ├── Interceptor/
│   │   ├── PerformanceInterceptor.php  # 処理時間計測インターセプター
│   │   └── Measurable.php              # 計測対象をマークするアトリビュート
│   ├── Service/
│   │   ├── UserService.php             # ユーザー関連のビジネスロジック
│   │   ├── DatabaseService.php         # DB操作シミュレーション
│   │   ├── ApiService.php              # 外部API呼び出しシミュレーション
│   │   └── CacheService.php            # キャッシュサービス
│   └── Module/
│       └── AppModule.php               # DIコンテナの設定
├── demo.php                            # 実行デモスクリプト
└── composer.json
```

## 🚀 セットアップ

### 必要環境

- PHP 8.1以上
- Composer

### インストール

```bash
# 依存パッケージをインストール
composer install

# デモを実行
php demo.php

# JSON形式で計測データをエクスポート
php demo.php --export-json
```

## 💡 コードの仕組み

### 1. インターセプターの登録

`src/Module/AppModule.php`でインターセプターをバインド：

```php
$this->bindInterceptor(
    $this->matcher->any(),                           // すべてのクラス
    $this->matcher->annotatedWith(Measurable::class), // #[Measurable]があるメソッド
    [PerformanceInterceptor::class]                  // このインターセプターを適用
);
```

### 2. 計測対象メソッドのマーク

計測したいメソッドに`#[Measurable]`アトリビュートを付与：

```php
#[Measurable(description: "ユーザー情報の取得")]
public function fetchUser(int $userId): array
{
    // ...
}
```

### 3. DIコンテナからインスタンスを取得

```php
$injector = new Injector(new AppModule());
$userService = $injector->getInstance(UserService::class);

// この時点でインターセプターが自動適用されている
$profile = $userService->getUserProfile(123);
```

## 🔍 デモの内容

### デモ1: 単一ユーザーのプロファイル取得
複数のサービス（DB、API）を呼び出し、それぞれの処理時間を計測

### デモ2: キャッシュ機能のテスト
- 1回目：APIを実際に呼び出し（遅い）
- 2回目：キャッシュから取得（速い）

→ パフォーマンス改善の効果が数値で確認できる

### デモ3: 複数ユーザーの一括処理
ループ内での各呼び出しも個別に計測され、ボトルネック特定に役立つ

### デモ4: データ更新処理
トランザクション処理のような複数ステップの処理時間を可視化

## 📊 出力例

```
⏱️  App\Service\DatabaseService::fetchUser() - 127.4523ms | 💾 +2.34 KB | 📥 1 args
⏱️  App\Service\ApiService::fetchRecommendations() - 342.1234ms | 💾 +1.56 KB | 📥 1 args
⏱️  App\Service\UserService::getUserProfile() - 489.7890ms | 💾 +3.90 KB | 📥 1 args

======================================================================
📊 パフォーマンスサマリー
======================================================================

🔢 総呼び出し回数: 15
⏱️  総実行時間: 2347.5678 ms
📈 平均実行時間: 156.5045 ms
🐌 最遅メソッド: App\Service\ApiService::fetchWeather (456.7890 ms)
🚀 最速メソッド: App\Service\CacheService::get (2.3456 ms)

📋 メソッド別内訳:
----------------------------------------------------------------------
  App\Service\UserService::getUserProfile
    └─ 4回呼び出し | 合計: 1234.5678ms | 平均: 308.6420ms
  ...
```

## 🎓 応用例

### テスト環境での利用

```php
// テスト用のモジュールを作成
class TestModule extends AbstractModule
{
    protected function configure(): void
    {
        // 本番ではAPIを呼ぶが、テストではモックを使う
        $this->bind(ApiService::class)
            ->to(MockApiService::class);
    }
}
```

### 本番環境での計測

```php
// 本番では詳細ログを無効化し、集計データのみ保存
$measurements = $perfInterceptor->getMeasurements();

// 遅いメソッドだけアラート
foreach ($measurements as $m) {
    if ($m['time_ms'] > 1000) {
        logger()->warning("Slow method detected", $m);
    }
}
```

## 📝 カスタマイズ

### 独自のインターセプターを追加

```php
class LoggingInterceptor implements MethodInterceptor
{
    public function invoke(MethodInvocation $invocation): mixed
    {
        $method = $invocation->getMethod()->getName();
        echo "Calling: {$method}\n";

        $result = $invocation->proceed();

        echo "Finished: {$method}\n";
        return $result;
    }
}
```

### 条件付き計測

```php
// 特定のクラスだけに適用
$this->bindInterceptor(
    $this->matcher->subclassesOf(UserService::class),  // UserServiceのみ
    $this->matcher->annotatedWith(Measurable::class),
    [PerformanceInterceptor::class]
);
```

## 🔗 参考リンク

- [Ray.Di公式ドキュメント](https://github.com/ray-di/Ray.Di)
- [AOP（アスペクト指向プログラミング）とは](https://en.wikipedia.org/wiki/Aspect-oriented_programming)
- [依存性注入（DI）パターン](https://en.wikipedia.org/wiki/Dependency_injection)
