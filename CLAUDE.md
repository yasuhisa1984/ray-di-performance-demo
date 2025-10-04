# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

Ray.Diを使ったAOP（アスペクト指向プログラミング）とDI（依存性注入）のデモプロジェクトです。
処理時間計測インターセプターを実装し、パフォーマンス可視化の実例を示しています。

## Commands

### Setup
```bash
composer install
```

### Run Demo
```bash
php demo.php
```

### Export Performance Data
```bash
php demo.php --export-json
```

## Architecture

### Core Concepts

1. **Dependency Injection (DI)**
   - Ray.Diを使用してサービスクラスの依存関係を自動解決
   - `src/Module/AppModule.php`で全てのバインディングを定義
   - コンストラクタインジェクションパターンを採用

2. **Aspect-Oriented Programming (AOP)**
   - `#[Measurable]`アトリビュートで計測対象メソッドをマーク
   - `PerformanceInterceptor`がメソッド実行を自動的にインターセプト
   - ビジネスロジックと計測ロジックを完全分離

3. **Interceptor Pattern**
   - `MethodInterceptor`を実装して横断的関心事を処理
   - `invoke()`メソッド内で元のメソッドを`$invocation->proceed()`で実行
   - 前後処理で時間計測・メモリ計測・エラーハンドリングを実施

### Key Files

- **src/Interceptor/PerformanceInterceptor.php**
  - メソッド実行時間とメモリ使用量を自動計測
  - シングルトンで全計測データを集約
  - `printSummary()`でパフォーマンスレポートを出力

- **src/Module/AppModule.php**
  - DIコンテナの設定を一元管理
  - `bindInterceptor()`でAOPの適用範囲を指定
  - スコープ（Singleton等）の設定

- **src/Service/UserService.php**
  - 複数のサービスに依存するビジネスロジック層
  - DIでDatabaseService、ApiService、CacheServiceを注入
  - 処理の流れを追跡しやすい構造

### Service Layer Pattern

- **DatabaseService**: DB操作シミュレーション（50-200ms）
- **ApiService**: 外部API呼び出し（200-500ms）+ キャッシュ機能
- **CacheService**: インメモリキャッシュ（1-8ms）
- **UserService**: 上記サービスを組み合わせたビジネスロジック

各サービスはusleep()で遅延を再現し、パフォーマンス計測の効果を体感できます。

## Development Guidelines

### Adding New Services

1. `src/Service/`配下に新しいサービスクラスを作成
2. コンストラクタで依存関係を宣言（自動注入される）
3. 計測したいメソッドに`#[Measurable]`を付与

### Adding New Interceptors

1. `src/Interceptor/`配下に`MethodInterceptor`を実装
2. `AppModule::configure()`で`bindInterceptor()`を使って登録
3. 必要に応じて専用のアトリビュートを作成

### Testing Approach

本デモはテストコード未実装ですが、DIを活用すれば容易にテスト可能：

```php
// テスト用モジュールで依存をモックに差し替え
class TestModule extends AppModule {
    protected function configure(): void {
        parent::configure();
        $this->bind(DatabaseService::class)->to(MockDatabaseService::class);
    }
}
```

## Performance Monitoring

- 各メソッドの実行時間がリアルタイムで色分け表示（緑=速い、黄=中速、赤=遅い）
- `printSummary()`で総呼び出し回数、平均時間、最遅/最速メソッドを表示
- `--export-json`オプションで生データをJSON出力（外部ツールでの分析用）

## Important Notes

- インターセプターは**動的に生成されたプロキシクラス**経由で動作
- DIコンテナから取得したインスタンスのみインターセプトされる（直接new不可）
- `#[Measurable]`はメソッドレベルのアトリビュート（クラスレベルでは無効）
- PerformanceInterceptorをSingletonにすることで全計測データを一箇所に集約
