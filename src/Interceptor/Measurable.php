<?php

declare(strict_types=1);

namespace App\Interceptor;

use Attribute;

/**
 * 処理時間を計測するメソッドにマーク
 *
 * このアトリビュートをメソッドに付与すると、
 * PerformanceInterceptorが自動的に処理時間を計測します。
 *
 * PHP 8以降のアトリビュート構文を使用した例です。
 */
#[Attribute(Attribute::TARGET_METHOD)]
final class Measurable
{
    public function __construct(
        public readonly ?string $description = null
    ) {
    }
}
