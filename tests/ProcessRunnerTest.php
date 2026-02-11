<?php

namespace ParallelProcess\Tests;

use ParallelProcess\ProcessOptions;
use ParallelProcess\ProcessRunner;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

class ProcessRunnerTest extends TestCase
{
    public function testStartThrowsWhenTheSameProcessIsStartedTwice(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $runner = new ProcessRunner($logger);
        $process = new Process([PHP_BINARY, '-r', 'usleep(200000);']);
        $options = new ProcessOptions();

        $runner->start($process, $options);
        try {
            $this->expectException(\LogicException::class);
            $runner->start($process, $options);
        } finally {
            if ($process->isRunning()) {
                $process->stop(0);
            }
        }
    }

    public function testProcessFinishedThrowsForUnmanagedProcess(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $runner = new ProcessRunner($logger);

        $this->expectException(\InvalidArgumentException::class);
        $runner->processFinished(new Process([PHP_BINARY, '-r', 'exit(0);']), new ProcessOptions());
    }

    public function testRunThrowsProcessFailedExceptionWhenEnabled(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');

        $runner = new ProcessRunner($logger);
        $process = new Process([PHP_BINARY, '-r', 'fwrite(STDERR, "boom"); exit(1);']);
        $options = new ProcessOptions();

        $this->expectException(ProcessFailedException::class);
        $runner->run($process, $options);
    }

    public function testRunDoesNotThrowWhenExceptionOnFailedDisabled(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->never())->method('error');

        $runner = new ProcessRunner($logger);
        $process = new Process([PHP_BINARY, '-r', 'exit(1);']);
        $options = new ProcessOptions();
        $options->setExceptionOnFailed(false);

        $runner->run($process, $options);

        self::assertTrue(true);
    }
}
