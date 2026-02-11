<?php

namespace App\Utils\Process;

use Psr\Log\LoggerInterface;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

class ProcessRunner implements ProcessRunnerInterface
{
    private array $activeProcessesStartTime = [];

    public function __construct(private readonly LoggerInterface $logger, private readonly bool $successLogEnabled = false)
    {
    }

    public function start(Process $process, ProcessOptions $options): void
    {
        $commandLine = $process->getCommandLine();
        if (array_key_exists(spl_object_id($process), $this->activeProcessesStartTime)) {
            throw new \LogicException('The same command is already running: ' . $commandLine);
        }
        $this->activeProcessesStartTime[spl_object_id($process)] =  microtime(true);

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
        $commandLine = $process->getCommandLine();
        $startTime = $this->activeProcessesStartTime[spl_object_id($process)] ?? null;
        if (!$startTime) {
            throw new \InvalidArgumentException(sprintf('Process %s is not managed', $commandLine));
        }
        unset($this->activeProcessesStartTime[spl_object_id($process)]);

        $executionTime = microtime(true) - $startTime;
        $logMessage = sprintf('[%s] Run %s', $options->getLogPrefix(), $commandLine);
        $logContext = [
            'executionTime' => $executionTime,
//                'args' => $args,
            'output' => $process->isSuccessful() ? $process->getOutput() : $process->getErrorOutput(),
        ];
        if (!$process->isSuccessful() && $options->isExceptionOnFailed()) {
            $this->logger->error($logMessage, $logContext);

            throw new ProcessFailedException($process);
        }

        if ($this->successLogEnabled) {
            $this->logger->info($logMessage, $logContext);
        }
    }

    /**
     * Check if a process is still running.
     *
     * @param mixed $process The process object or PID.
     * @return bool True if the process is running, false otherwise.
     */
    public function isProcessRunning(Process $process): bool
    {
        // Check if the process is running by sending a signal 0.
        // posix_kill returns true if the process exists, false otherwise.
        return posix_kill($process->getPid(), 0);
    }

    public function shutdownProcess(int $pid): bool
    {
        // Use POSIX signals to terminate the process. SIGTERM is a termination signal.
        return posix_kill($pid, SIGTERM);
    }
}