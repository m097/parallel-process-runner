<?php

namespace App\Utils\Process;

use Symfony\Component\Process\Process;

interface ProcessRunnerInterface
{
    public function start(Process $process, ProcessOptions $options): void;

    public function run(Process $process, ProcessOptions $options): void;

    public function processFinished(Process $process, ProcessOptions $options): void;
}