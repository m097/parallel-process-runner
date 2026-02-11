# Parallel Process Runner

`m097/parallel-process-runner` is a lightweight PHP library for creating and running console processes, including parallel execution orchestration, using Symfony Process.

## Installation

```bash
composer require m097/parallel-process-runner
```

## Namespace

All classes are exposed under the `ParallelProcess` namespace.

## Basic usage

```php
use ParallelProcess\ProcessInput;
use ParallelProcess\ProcessOptions;
use ParallelProcess\ProcessQueue;
use ParallelProcess\ProcessFactory;
use ParallelProcess\ProcessRunner;
use ParallelProcess\ParallelProcessRunner;
use ParallelProcess\ProcessManager;
```

Create a `ProcessInput`, build a process with `ProcessFactory`, and run it through `ProcessManager` or `ProcessRunner`.

## Parallel execution

Build a `ProcessQueue`, enqueue Symfony `Process` instances, then run:

```php
$parallelRunner->run($queue, 4, $options);
```

Where:
- `4` is max concurrent processes
- `$options` controls callbacks, logging prefix, and failure behavior
