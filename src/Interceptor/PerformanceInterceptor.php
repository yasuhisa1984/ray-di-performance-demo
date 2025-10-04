<?php

declare(strict_types=1);

namespace App\Interceptor;

use Ray\Aop\MethodInterceptor;
use Ray\Aop\MethodInvocation;

/**
 * メソッド実行時間を計測するインターセプター
 *
 * このインターセプターはAOP（アスペクト指向プログラミング）の実例です。
 * 元のメソッドを変更せずに、横断的関心事（処理時間計測）を追加できます。
 */
final class PerformanceInterceptor implements MethodInterceptor
{
    private array $measurements = [];

    /**
     * メソッド呼び出しをインターセプトして処理時間を計測
     */
    public function invoke(MethodInvocation $invocation): mixed
    {
        $className = $invocation->getMethod()->getDeclaringClass()->getName();
        $methodName = $invocation->getMethod()->getName();
        $fullMethodName = "{$className}::{$methodName}";

        // 引数の情報も取得（デバッグに有用）
        $arguments = $invocation->getArguments();
        $argCount = count($arguments);

        // 処理開始時刻を記録
        $startTime = microtime(true);
        $startMemory = memory_get_usage();

        try {
            // 実際のメソッドを実行
            $result = $invocation->proceed();

            // 処理終了時刻を記録
            $endTime = microtime(true);
            $endMemory = memory_get_usage();

            // 計測結果を保存
            $executionTime = ($endTime - $startTime) * 1000; // ミリ秒
            $memoryUsage = $endMemory - $startMemory;

            $this->measurements[] = [
                'method' => $fullMethodName,
                'time_ms' => round($executionTime, 4),
                'memory_bytes' => $memoryUsage,
                'memory_kb' => round($memoryUsage / 1024, 2),
                'args_count' => $argCount,
                'status' => 'success',
            ];

            // リアルタイムで結果を表示
            $this->logMeasurement($fullMethodName, $executionTime, $memoryUsage, $argCount);

            return $result;

        } catch (\Throwable $e) {
            $endTime = microtime(true);
            $executionTime = ($endTime - $startTime) * 1000;

            $this->measurements[] = [
                'method' => $fullMethodName,
                'time_ms' => round($executionTime, 4),
                'args_count' => $argCount,
                'status' => 'error',
                'error' => $e->getMessage(),
            ];

            echo "❌ {$fullMethodName}() - Error: {$e->getMessage()} ({$executionTime}ms)\n";

            throw $e;
        }
    }

    /**
     * 計測結果をコンソールに出力
     */
    private function logMeasurement(
        string $method,
        float $timeMs,
        int $memoryBytes,
        int $argCount
    ): void {
        $timeColor = $this->getTimeColor($timeMs);
        $memoryKb = round($memoryBytes / 1024, 2);

        printf(
            "%s ⏱️  %s() - %s%.4fms%s | 💾 %s KB | 📥 %d args\n",
            $timeColor,
            $method,
            $timeColor,
            $timeMs,
            "\033[0m", // リセット
            $memoryKb > 0 ? "+{$memoryKb}" : $memoryKb,
            $argCount
        );
    }

    /**
     * 処理時間に応じて色分け（速い=緑、遅い=赤）
     */
    private function getTimeColor(float $timeMs): string
    {
        if ($timeMs < 10) {
            return "\033[32m"; // 緑（高速）
        } elseif ($timeMs < 100) {
            return "\033[33m"; // 黄（中速）
        } else {
            return "\033[31m"; // 赤（低速）
        }
    }

    /**
     * 全計測結果のサマリーを表示
     */
    public function printSummary(): void
    {
        if (empty($this->measurements)) {
            echo "\n📊 計測データがありません\n";
            return;
        }

        echo "\n" . str_repeat("=", 70) . "\n";
        echo "📊 パフォーマンスサマリー\n";
        echo str_repeat("=", 70) . "\n\n";

        $totalTime = array_sum(array_column($this->measurements, 'time_ms'));
        $avgTime = $totalTime / count($this->measurements);
        $maxMeasurement = $this->getMaxTimeMeasurement();
        $minMeasurement = $this->getMinTimeMeasurement();

        echo "🔢 総呼び出し回数: " . count($this->measurements) . "\n";
        echo "⏱️  総実行時間: " . round($totalTime, 4) . " ms\n";
        echo "📈 平均実行時間: " . round($avgTime, 4) . " ms\n";
        echo "🐌 最遅メソッド: {$maxMeasurement['method']} ({$maxMeasurement['time_ms']} ms)\n";
        echo "🚀 最速メソッド: {$minMeasurement['method']} ({$minMeasurement['time_ms']} ms)\n";

        // メソッド別の集計
        $this->printMethodBreakdown();
    }

    /**
     * メソッド別の実行回数と合計時間を表示
     */
    private function printMethodBreakdown(): void
    {
        $byMethod = [];

        foreach ($this->measurements as $m) {
            $method = $m['method'];
            if (!isset($byMethod[$method])) {
                $byMethod[$method] = ['count' => 0, 'total_time' => 0];
            }
            $byMethod[$method]['count']++;
            $byMethod[$method]['total_time'] += $m['time_ms'];
        }

        // 合計時間でソート
        uasort($byMethod, fn($a, $b) => $b['total_time'] <=> $a['total_time']);

        echo "\n📋 メソッド別内訳:\n";
        echo str_repeat("-", 70) . "\n";

        foreach ($byMethod as $method => $data) {
            $avgTime = $data['total_time'] / $data['count'];
            printf(
                "  %s\n    └─ %d回呼び出し | 合計: %.4fms | 平均: %.4fms\n",
                $method,
                $data['count'],
                $data['total_time'],
                $avgTime
            );
        }

        echo str_repeat("=", 70) . "\n";
    }

    private function getMaxTimeMeasurement(): array
    {
        return array_reduce(
            $this->measurements,
            fn($carry, $item) => ($carry === null || $item['time_ms'] > $carry['time_ms']) ? $item : $carry
        );
    }

    private function getMinTimeMeasurement(): array
    {
        return array_reduce(
            $this->measurements,
            fn($carry, $item) => ($carry === null || $item['time_ms'] < $carry['time_ms']) ? $item : $carry
        );
    }

    /**
     * 生データを取得（外部ツールでの分析用）
     */
    public function getMeasurements(): array
    {
        return $this->measurements;
    }
}
