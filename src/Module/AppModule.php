<?php

declare(strict_types=1);

namespace App\Module;

use App\Interceptor\Measurable;
use App\Interceptor\PerformanceInterceptor;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;

/**
 * DIコンテナの設定モジュール
 *
 * Ray.Diでは、Moduleクラスでバインディング（依存関係の紐付け）を定義します。
 * ここでインターセプターの適用範囲も設定します。
 */
final class AppModule extends AbstractModule
{
    protected function configure(): void
    {
        // PerformanceInterceptorをシングルトンとして登録
        // これにより全メソッドで同じインスタンスが使われ、計測データが集約される
        $this->bind(PerformanceInterceptor::class)
            ->to(PerformanceInterceptor::class)
            ->in(Scope::SINGLETON);

        // #[Measurable]アトリビュートが付いたメソッドに
        // PerformanceInterceptorを適用
        $this->bindInterceptor(
            $this->matcher->any(),                    // すべてのクラスに対して
            $this->matcher->annotatedWith(Measurable::class), // #[Measurable]があるメソッドに
            [PerformanceInterceptor::class]           // このインターセプターを適用
        );

        // サービスクラスのバインディング
        // シンプルなケースでは明示的なバインディング不要だが、
        // インターフェイスを使う場合はここで実装クラスを指定する

        /*
         * 応用例: インターフェイスベースのバインディング
         *
         * $this->bind(CacheInterface::class)
         *     ->to(RedisCacheService::class)
         *     ->in(Scope::SINGLETON);
         *
         * これにより、コンストラクタで CacheInterface を要求すると
         * RedisCacheService が注入される
         */
    }
}
