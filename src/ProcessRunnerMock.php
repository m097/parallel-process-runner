<?php

namespace App\Utils\Process;

use Symfony\Component\Process\Process;

class ProcessRunnerMock implements ProcessRunnerInterface
{
    private array $runs = [];

    public function start(Process $process, ProcessOptions $options): void
    {
        $this->runs[] = $process->getCommandLine();
    }

    public function run(Process $process, ProcessOptions $options): void
    {
        $this->runs[] = $process->getCommandLine();
    }

    public function processFinished(Process $process, ProcessOptions $options): void
    {

    }

    public function getRuns(): array
    {
        return $this->runs;
    }

    public function resetRuns(): void
    {
        $this->runs = [];
    }

    public function getLastRun(): string
    {
        if (count($this->runs) === 0) {
            throw new \LogicException('There is no commands executed');
        }

        return $this->runs[count($this->runs) - 1];
    }

    public function getLastCommand(): string
    {
        return ProcessInput::createFromString($this->getLastRun())->getCommand();
    }
}