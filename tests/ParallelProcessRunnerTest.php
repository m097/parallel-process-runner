<?php

namespace ParallelProcess\Tests;

use ParallelProcess\ParallelProcessRunner;
use ParallelProcess\ProcessOptions;
use ParallelProcess\ProcessQueue;
use ParallelProcess\ProcessRunnerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class ParallelProcessRunnerTest extends TestCase
{
    public function testRunThrowsOnInvalidThreadCount(): void
    {
        $runner = new ParallelProcessRunner(new class implements ProcessRunnerInterface {
            public function start(Process $process, ProcessOptions $options): void
            {
            }

            public function run(Process $process, ProcessOptions $options): void
            {
            }

            public function processFinished(Process $process, ProcessOptions $options): void
            {
            }
        }, 0);

        $this->expectException(\InvalidArgumentException::class);
        $runner->run(new ProcessQueue(), 0, new ProcessOptions());
    }

    public function testRunStartsUpToThreadLimitAndDrainsQueue(): void
    {
        $processQueue = new ProcessQueue();
        $processQueue->addProcess(new Process([PHP_BINARY, '-r', 'usleep(120000);']));
        $processQueue->addProcess(new Process([PHP_BINARY, '-r', 'usleep(120000);']));
        $processQueue->addProcess(new Process([PHP_BINARY, '-r', 'usleep(120000);']));

        $state = new class {
            public int $started = 0;
            public int $finished = 0;
            public int $active = 0;
            public int $maxActive = 0;
        };

        $processRunner = new class($state) implements ProcessRunnerInterface {
            public function __construct(private object $state)
            {
            }

            public function start(Process $process, ProcessOptions $options): void
            {
                $this->state->started++;
                $this->state->active++;
                $this->state->maxActive = max($this->state->maxActive, $this->state->active);
                $process->start($options->getOutputCallback());
            }

            public function run(Process $process, ProcessOptions $options): void
            {
                $this->start($process, $options);
                $process->wait();
                $this->processFinished($process, $options);
            }

            public function processFinished(Process $process, ProcessOptions $options): void
            {
                $this->state->finished++;
                $this->state->active--;
            }
        };

        $finishedCallbackCount = 0;
        $options = (new ProcessOptions())->setFinishedCallback(
            static function () use (&$finishedCallbackCount): void {
                $finishedCallbackCount++;
            }
        );

        $runner = new ParallelProcessRunner($processRunner, 1000);
        $runner->run($processQueue, 2, $options);

        self::assertSame(3, $state->started);
        self::assertSame(3, $state->finished);
        self::assertSame(2, $state->maxActive);
        self::assertSame(3, $finishedCallbackCount);
        self::assertTrue($processQueue->isEmpty());
    }
}
