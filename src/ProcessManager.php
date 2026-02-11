<?php

namespace ParallelProcess;

use Symfony\Component\Process\Process;

class ProcessManager
{
    public function __construct(
        private readonly ProcessFactory $processFactory,
        private readonly ProcessRunnerInterface $processRunner,
        private readonly ParallelProcessRunner $parallelProcessRunner
    ) {
    }

    public function createProcess(ProcessInput $processInput, $client = null, ?int $timeout = null): Process
    {
        return $this->processFactory->create($processInput, $client, $timeout);
    }

    public function runProcess(Process $process, ProcessOptions $options): void
    {
        $this->processRunner->run($process, $options);
    }

    public function runParallelProcesses(ProcessQueue $processQueue, int $threadsCount, ProcessOptions $options): void
    {
        $this->parallelProcessRunner->run($processQueue, $threadsCount, $options);
    }

    public function executeCommand(string $command, array $arguments, array $options, $clientId, ?int $timeout = null): void
    {
        $process = $this->createProcess(new ProcessInput($command, $arguments, $options), $clientId, $timeout);
        $this->runProcess($process, new ProcessOptions());
    }
}