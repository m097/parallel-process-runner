<?php

namespace App\Utils\Process;

use Symfony\Component\Process\Process;
use Symfony\Component\Process\PhpExecutableFinder;

class ProcessFactory
{
    private readonly string $phpBinary;

    public function __construct(
        private string $kernelProjectDir,
        private string $kernelConsole,
        private readonly string $appClientId,
        private readonly bool $xdebugEnabled = false
    ) {
        $this->phpBinary = (new PhpExecutableFinder())->find();
    }

    public function create(ProcessInput $input, $client = null, ?int $timeout = null): Process
    {
        $input->setOption('--client-id', $client ?: $this->appClientId);

        $executor = [$this->phpBinary];
        if ($this->xdebugEnabled) {
            $executor[] = '-dzend_extension=xdebug.so';
        }
        $executor[] = $this->kernelConsole;
        $input->setExecutor(implode(' ', $executor));

        $process = new Process($input->getTokens());
        $process->setTimeout($timeout);
        $process->setIdleTimeout($timeout);
        $process->setWorkingDirectory($this->kernelProjectDir);

        return $process;
    }

}