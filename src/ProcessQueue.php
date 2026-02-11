<?php

namespace App\Utils\Process;

use Symfony\Component\Process\Process;

class ProcessQueue
{
    /** @var Process[]|\SplQueue */
    private readonly \SplQueue $queue;

    public function __construct()
    {
        $this->queue = new \SplQueue();
        $this->queue->setIteratorMode(\SplDoublyLinkedList::IT_MODE_DELETE);
    }

    public function addProcess(Process $process): void
    {
        $this->queue->enqueue($process);
    }

    public function dequeue(): ?Process
    {
        return $this->queue->dequeue();
    }

    public function isEmpty(): bool
    {
        return $this->queue->isEmpty();
    }
}