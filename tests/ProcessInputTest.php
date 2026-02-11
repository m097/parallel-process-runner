<?php

namespace ParallelProcess\Tests;

use ParallelProcess\ProcessInput;
use PHPUnit\Framework\TestCase;

class ProcessInputTest extends TestCase
{
    public function testCreateFromStringParsesExecutorCommandArgumentsAndOptions(): void
    {
        $input = ProcessInput::createFromString(
            'php -dzend_extension=xdebug.so bin/console app:sync-products 42 --force --limit=10'
        );

        self::assertSame('php -dzend_extension=xdebug.so bin/console', $input->getExecutor());
        self::assertSame('app:sync-products', $input->getCommand());
        self::assertSame(['42'], $input->getArguments());
        self::assertSame(['--force' => null, '--limit' => '10'], $input->getOptions());
    }

    public function testGetTokensIncludesOptionsWithAndWithoutValue(): void
    {
        $input = new ProcessInput('app:refresh', ['tenant-1'], ['--force' => null, '--limit' => '50']);
        $input->setExecutor('php bin/console');

        self::assertSame(
            ['php', 'bin/console', 'app:refresh', 'tenant-1', '--force', '--limit=50'],
            $input->getTokens()
        );
    }

    public function testCreateFromStringThrowsOnInvalidInput(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        ProcessInput::createFromString('app:sync "unterminated');
    }
}
