<?php

namespace App\Utils\Process;

class ProcessOptions
{
    /** @var callable */
    private $outputCallback;
    /** @var callable */
    private $finishedCallback;

    private bool $exceptionOnFailed = true;

    /**
     * @param string|null $logPrefix
     */
    public function __construct(private ?string $logPrefix = null)
    {
    }

    public function getLogPrefix(): ?string
    {
        return $this->logPrefix;
    }

    public function setLogPrefix(?string $logPrefix): self
    {
        $this->logPrefix = $logPrefix;

        return $this;
    }

    public function getOutputCallback(): ?callable
    {
        return $this->outputCallback;
    }

    public function setOutputCallback(?callable $outputCallback): self
    {
        $this->outputCallback = $outputCallback;

        return $this;
    }

    public function getFinishedCallback(): ?callable
    {
        return $this->finishedCallback;
    }

    public function setFinishedCallback(?callable $finishedCallback): self
    {
        $this->finishedCallback = $finishedCallback;

        return $this;
    }

    public function isExceptionOnFailed(): bool
    {
        return $this->exceptionOnFailed;
    }

    public function setExceptionOnFailed(bool $exceptionOnFailed): void
    {
        $this->exceptionOnFailed = $exceptionOnFailed;
    }
}