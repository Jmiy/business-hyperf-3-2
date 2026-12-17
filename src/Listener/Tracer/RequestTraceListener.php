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

namespace Business\Hyperf\Listener\Tracer;

use Hyperf\Event\Annotation\Listener;
use Hyperf\Event\Contract\ListenerInterface;
use Hyperf\HttpServer\Event\RequestHandled;
use Hyperf\HttpServer\Event\RequestReceived;
use Hyperf\HttpServer\Event\RequestTerminated;
use Hyperf\Logger\LoggerFactory;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

use function Hyperf\Coroutine\go;

#[Listener]
class RequestTraceListener implements ListenerInterface
{
    /**
     * @var LoggerInterface
     */
    private $logger;

    public function __construct(protected ContainerInterface $container)
    {
//        $this->logger = $container->get(LoggerFactory::class)->get('sys', 'sys');
    }

    public function listen(): array
    {
        return [
            RequestReceived::class,
            RequestHandled::class,
            RequestTerminated::class,
        ];
    }

    public function process(object $event): void
    {
        match ($event::class) {
            RequestReceived::class => $this->handleRequestReceived($event),
            RequestHandled::class => $this->handleRequestHandled($event),
            RequestTerminated::class => $this->handleRequestTerminated($event),
            default => '', // fix phpstan error
        };
    }

    protected function handleRequestReceived(RequestReceived $event): void
    {
    }

    protected function handleRequestHandled(RequestHandled $event): void
    {
    }

    protected function handleRequestTerminated(RequestTerminated $event): void
    {
        $exception = $event->exception;

        if (! $exception) {
            return;
        }

        go(function () use ($exception) {
            throw $exception;
        });
    }
}
