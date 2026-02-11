<?php

namespace ParallelProcess;

use Symfony\Component\Process\Process;

class ParallelProcessRunner
{
    private int $pollIntervalMicroseconds;

    public function __construct(
        private readonly ProcessRunnerInterface $processRunner,
        int $pollIntervalMicroseconds = 500000
    ) {
        $this->pollIntervalMicroseconds = $pollIntervalMicroseconds;
    }

    public function run(ProcessQueue $processQueue, int $threadsCount, ProcessOptions $options): void
    {
        if ($threadsCount < 1) {
            throw new \InvalidArgumentException(
                "The number of threads cannot be less than 1. Got '{$threadsCount}'"
            );
        }

        /** @var array<int, Process> $activeProcesses */
        $activeProcesses = [];

        while ($activeProcesses !== [] || !$processQueue->isEmpty()) {
            foreach ($activeProcesses as $processId => $process) {
                if ($process->isRunning()) {
                    continue;
                }

                $this->processRunner->processFinished($process, $options);
                $finishedCallback = $options->getFinishedCallback();
                if (is_callable($finishedCallback)) {
                    $finishedCallback($process);
                }

                unset($activeProcesses[$processId]);
            }

            while (!$processQueue->isEmpty() && count($activeProcesses) < $threadsCount) {
                /** @var Process $processToStart */
                $processToStart = $processQueue->dequeue();

                $this->processRunner->start($processToStart, $options);

                $activeProcesses[spl_object_id($processToStart)] = $processToStart;
            }

            usleep($this->pollIntervalMicroseconds);
        }
    }
}