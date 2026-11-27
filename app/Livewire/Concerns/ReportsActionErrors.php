<?php

namespace App\Livewire\Concerns;

use Closure;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

trait ReportsActionErrors
{
    /**
     * 执行 Livewire 动作：授权错误（HTTP 异常）原样抛出；其他异常记录日志并显示 Toast，页面状态保持不变。
     */
    protected function runAction(Closure $action): void
    {
        try {
            $action();
        } catch (HttpExceptionInterface $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            $this->dispatch('toast', message: 'Something went wrong. Please try again.', type: 'error');
        }
    }
}
