<?php

namespace App\Utils\Process;

use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Process\Process;

class ParallelProcessRunner
{
    public function __construct(private readonly ProcessRunnerInterface $processRunner)
    {
    }

    public function run(ProcessQueue $processQueue, int $threadsCount, ProcessOptions $options): void
    {
        if ($threadsCount < 1) {
            throw new \InvalidArgumentException(
                "The number of threads cannot be less than 1. Got '{$threadsCount}'"
            );
        }

        // todo: Do not depend on doctrine array collection
        $activeProcesses = new ArrayCollection();

        while (!$activeProcesses->isEmpty() || !$processQueue->isEmpty()) {
            /** @var Process $process */
            foreach ($activeProcesses as $process) {
                if ($process->isRunning()) {
                    continue;
                }

                $this->processRunner->processFinished($process, $options);
                $finishedCallback = $options->getFinishedCallback();
                if (is_callable($finishedCallback)) {
                    $finishedCallback($process);
                }

                $activeProcesses->removeElement($process);
            }

            while (!$processQueue->isEmpty() && $activeProcesses->count() < $threadsCount) {
                /** @var Process $processToStart */
                $processToStart = $processQueue->dequeue();

                $this->processRunner->start($processToStart, $options);

                $activeProcesses->add($processToStart);
            }

            usleep(500000); // 0.5 sec
        }
    }
}