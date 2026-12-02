<?php

declare(strict_types=1);
/**
 * This file is part of Hyperf.
 *
 * @link     https://www.hyperf.io
 * @document https://hyperf.wiki
 * @contact  group@hyperf.io
 * @license  https://github.com/hyperf/hyperf/blob/master/LICENSE
 */

namespace Business\Hyperf\Database\Events;

use Hyperf\Di\Aop\ProceedingJoinPoint;
use Throwable;

class QueryExceptionEvent
{
    /**
     * Create a new event instance.
     * @param ProceedingJoinPoint $proceedingJoinPoint ProceedingJoinPoint
     * @param null|Throwable $throwable 异常
     * @param null|array $context 上下文
     */
    public function __construct(public ProceedingJoinPoint $proceedingJoinPoint, public ?Throwable $throwable = null, public ?array $context = null)
    {
    }
}
