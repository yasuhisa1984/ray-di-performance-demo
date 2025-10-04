# Ray.Di + AOP 学習ガイド

## 📖 はじめに

このドキュメントは、作成したサンプルコードを通じてRay.DiとAOPを深く理解するための学習ガイドです。

## 🎯 学習目標

1. **AOP（アスペクト指向プログラミング）の理解**
   - 横断的関心事の分離
   - インターセプターパターン
   - プロキシの仕組み

2. **DI（依存性注入）の理解**
   - 依存関係の自動解決
   - バインディングの種類
   - スコープ管理

3. **実践的なパターン**
   - テスタビリティの向上
   - 保守性の高い設計
   - パフォーマンス最適化

---

## 1. AOPの基礎

### 問題：コードの重複と混在

従来のアプローチ：

```php
// ❌ すべてのメソッドに同じコードが散在
public function fetchUser(int $userId): array
{
    $start = microtime(true);

    $user = $this->db->query("...");

    echo "実行時間: " . (microtime(true) - $start) . "秒\n";
    return $user;
}

public function saveUser(array $data): void
{
    $start = microtime(true);

    $this->db->insert("...", $data);

    echo "実行時間: " . (microtime(true) - $start) . "秒\n";
}
```

**問題点：**
- 計測コードがビジネスロジックと混在
- 変更時に全メソッド修正が必要
- テストが困難

### 解決：AOPによる分離

```php
// ✅ ビジネスロジックだけに集中
#[Measurable]
public function fetchUser(int $userId): array
{
    return $this->db->query("...");
}

#[Measurable]
public function saveUser(array $data): void
{
    $this->db->insert("...", $data);
}
```

計測ロジックは`PerformanceInterceptor`に完全分離！

### インターセプターの仕組み

**ファイル:** `src/Interceptor/PerformanceInterceptor.php`

```php
public function invoke(MethodInvocation $invocation): mixed
{
    // 【前処理】開始時刻を記録
    $startTime = microtime(true);

    // 【実行】元のメソッドを実行
    $result = $invocation->proceed();

    // 【後処理】実行時間を計算・保存
    $executionTime = (microtime(true) - $startTime) * 1000;
    $this->measurements[] = [...];

    return $result;
}
```

**実行フロー：**

```
ユーザーコード
    ↓
$service->fetchUser(123)
    ↓
[Ray.Diのプロキシクラス]
    ↓
PerformanceInterceptor::invoke()
    ├─ 開始時刻記録
    ├─ $invocation->proceed() ← 元のメソッド実行
    ├─ 終了時刻記録
    └─ 計測データ保存
    ↓
結果を返す
```

### プロキシパターン

Ray.Diは自動的に「プロキシクラス」を生成します：

```php
// 元のクラス
class UserService {
    public function fetchUser(int $id): array { ... }
}

// Ray.Diが自動生成するプロキシ（イメージ）
class UserService_Proxy extends UserService {
    public function fetchUser(int $id): array {
        // インターセプター呼び出し
        return $this->interceptor->invoke(
            new MethodInvocation(parent::fetchUser(...), [$id])
        );
    }
}
```

**重要：**
- DIコンテナから取得したインスタンスのみプロキシ化
- `new UserService()`では適用されない

---

## 2. DIコンテナの仕組み

### 問題：手動での依存管理

```php
// ❌ 依存が増えるたびに全箇所修正
$cache = new CacheService();
$db = new DatabaseService();
$api = new ApiService($cache);
$userService = new UserService($db, $api, $cache);

// テスト時
$mockCache = new MockCache();
$mockDb = new MockDb();
$mockApi = new MockApi($mockCache);
$userService = new UserService($mockDb, $mockApi, $mockCache);
```

### 解決：DIによる自動解決

**ファイル:** `src/Service/UserService.php`

```php
class UserService
{
    public function __construct(
        private readonly DatabaseService $db,
        private readonly ApiService $api,
        private readonly CacheService $cache
    ) {}
}
```

**使用：**

```php
// ✅ 依存を自動解決
$injector = new Injector(new AppModule());
$userService = $injector->getInstance(UserService::class);
// → DatabaseService、ApiService、CacheServiceが自動注入される
```

### DIコンテナの動作

```
1. getInstance(UserService::class)要求

2. コンストラクタを解析
   - DatabaseService必要
   - ApiService必要 → さらにCacheService必要
   - CacheService必要

3. 依存を再帰的に生成
   CacheService → new CacheService()
   DatabaseService → new DatabaseService()
   ApiService → new ApiService($cache)

4. UserServiceを生成
   new UserService($db, $api, $cache)

5. インターセプター適用
   #[Measurable]メソッドをプロキシで包む

6. 完成したインスタンスを返す
```

### バインディングの種類

**ファイル:** `src/Module/AppModule.php`

```php
protected function configure(): void
{
    // 1. シングルトン
    $this->bind(PerformanceInterceptor::class)
        ->to(PerformanceInterceptor::class)
        ->in(Scope::SINGLETON);

    // 2. インターフェイス → 実装
    $this->bind(CacheInterface::class)
        ->to(RedisCacheService::class);

    // 3. インターセプター適用
    $this->bindInterceptor(
        $this->matcher->any(),
        $this->matcher->annotatedWith(Measurable::class),
        [PerformanceInterceptor::class]
    );
}
```

---

## 3. 実践パターン

### パターン1：テストでのモック差し替え

```php
// 本番用モジュール
class AppModule extends AbstractModule {
    protected function configure(): void {
        $this->bind(ApiService::class)
            ->to(ApiService::class);
    }
}

// テスト用モジュール
class TestModule extends AbstractModule {
    protected function configure(): void {
        $this->bind(ApiService::class)
            ->to(MockApiService::class);  // モックに差し替え
    }
}

// テストコード
$injector = new Injector(new TestModule());
$userService = $injector->getInstance(UserService::class);
// → MockApiServiceが注入される！
```

### パターン2：複数インターセプターの組み合わせ

```php
$this->bindInterceptor(
    $this->matcher->any(),
    $this->matcher->annotatedWith(Measurable::class),
    [
        PerformanceInterceptor::class,  // 処理時間計測
        LoggingInterceptor::class,      // ログ記録
        CacheInterceptor::class,        // キャッシュ
    ]
);

// 実行順序
// CacheInterceptor
//   → LoggingInterceptor
//     → PerformanceInterceptor
//       → 元のメソッド
```

### パターン3：条件付き適用

```php
// 特定のクラスだけに適用
$this->bindInterceptor(
    $this->matcher->subclassesOf(UserService::class),
    $this->matcher->annotatedWith(Measurable::class),
    [PerformanceInterceptor::class]
);

// 特定のメソッド名に適用
$this->bindInterceptor(
    $this->matcher->any(),
    $this->matcher->startsWith('get'),
    [CacheInterceptor::class]
);
```

---

## 4. 応用例集

### トランザクション管理

```php
#[Attribute]
class Transactional {}

class TransactionalInterceptor implements MethodInterceptor
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    public function invoke(MethodInvocation $invocation): mixed
    {
        $this->pdo->beginTransaction();

        try {
            $result = $invocation->proceed();
            $this->pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}

// 使用例
#[Transactional]
public function transferMoney(int $from, int $to, float $amount): void
{
    $this->withdraw($from, $amount);
    $this->deposit($to, $amount);
    // エラー時は自動ロールバック
}
```

### 権限チェック

```php
#[Attribute]
class RequiresRole {
    public function __construct(public string $role) {}
}

class AuthInterceptor implements MethodInterceptor
{
    public function invoke(MethodInvocation $invocation): mixed
    {
        $attr = $invocation->getMethod()
            ->getAttributes(RequiresRole::class)[0];

        $role = $attr->newInstance()->role;

        if (!$this->auth->hasRole($role)) {
            throw new UnauthorizedException();
        }

        return $invocation->proceed();
    }
}

// 使用例
#[RequiresRole('ADMIN')]
public function deleteUser(int $userId): void
{
    // ADMIN権限がない場合は実行前に例外
}
```

### リトライロジック

```php
class RetryInterceptor implements MethodInterceptor
{
    public function invoke(MethodInvocation $invocation): mixed
    {
        $maxRetries = 3;
        $attempt = 0;

        while ($attempt < $maxRetries) {
            try {
                return $invocation->proceed();
            } catch (NetworkException $e) {
                $attempt++;
                if ($attempt >= $maxRetries) throw $e;

                // Exponential backoff
                usleep(1000 * pow(2, $attempt));
            }
        }
    }
}
```

---

## 5. ベストプラクティス

### ✅ DO

1. **単一責任の原則**
   - インターセプターは1つの関心事のみ扱う
   - 複数の機能が必要なら複数のインターセプターを組み合わせる

2. **インターフェイスベースの設計**
   ```php
   $this->bind(CacheInterface::class)
       ->to(RedisCacheService::class);
   ```

3. **不変性の活用**
   ```php
   public function __construct(
       private readonly DatabaseService $db
   ) {}
   ```

4. **アトリビュートで宣言的に**
   ```php
   #[Measurable]
   #[Cacheable(ttl: 3600)]
   #[Transactional]
   public function complexOperation(): void { ... }
   ```

### ❌ DON'T

1. **DIコンテナを直接newしない**
   ```php
   // ❌ インターセプターが適用されない
   $service = new UserService($db, $api, $cache);

   // ✅ DIコンテナから取得
   $service = $injector->getInstance(UserService::class);
   ```

2. **インターセプター内で重い処理**
   ```php
   // ❌ 全メソッド呼び出しで実行される
   public function invoke(MethodInvocation $invocation): mixed
   {
       $this->doHeavyComputation();  // 遅い！
       return $invocation->proceed();
   }
   ```

3. **グローバル状態への依存**
   ```php
   // ❌ テストが困難
   public function invoke(MethodInvocation $invocation): mixed
   {
       global $logger;
       $logger->info("...");
   }

   // ✅ DIで注入
   public function __construct(
       private readonly LoggerInterface $logger
   ) {}
   ```

---

## 6. デバッグ Tips

### プロキシクラスの確認

```php
$userService = $injector->getInstance(UserService::class);
echo get_class($userService);
// → UserService_1234567890_Proxy のような名前
```

### インターセプター呼び出しの追跡

```php
public function invoke(MethodInvocation $invocation): mixed
{
    $class = $invocation->getMethod()->getDeclaringClass()->getName();
    $method = $invocation->getMethod()->getName();
    $args = $invocation->getArguments();

    var_dump([
        'class' => $class,
        'method' => $method,
        'args' => $args,
    ]);

    return $invocation->proceed();
}
```

### バインディングの確認

```php
// DIコンテナの内部状態を見る（デバッグ用）
$container = $injector->getInstance(ContainerInterface::class);
print_r($container->getBindings());
```

---

## 7. 次のステップ

1. **実際にコードを動かす**
   - PHP環境をセットアップして`php demo.php`を実行
   - 処理時間の変化を観察

2. **独自のインターセプターを作る**
   - ログ記録
   - キャッシュ
   - エラーハンドリング

3. **テストを書く**
   - モックを使ったユニットテスト
   - インターセプターのテスト

4. **実プロジェクトに適用**
   - パフォーマンス監視
   - セキュリティチェック
   - トランザクション管理

---

## 参考資料

- [Ray.Di公式ドキュメント](https://github.com/ray-di/Ray.Di)
- [AOP Alliance仕様](http://aopalliance.sourceforge.net/)
- このプロジェクトの`README.md`と`CLAUDE.md`
