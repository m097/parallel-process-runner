<?php

namespace App\Utils\Process;

use Symfony\Component\Console\Exception\InvalidArgumentException;

class ProcessInput implements \Stringable
{
    private const CONSOLE = 'bin/console';
    private const REGEX_UNQUOTED_STRING = '([^\s\\\\]+?)';
    private const REGEX_QUOTED_STRING = '(?:"([^"\\\\]*(?:\\\\.[^"\\\\]*)*)"|\'([^\'\\\\]*(?:\\\\.[^\'\\\\]*)*)\')';
    private ?string $executor = null;

    public function __construct(private string $command, private array $arguments = [], private array $options = [])
    {
    }

    public static function createFromString(string $commandString): self
    {
        $tokens = self::tokenize($commandString);

        $executor = null;
        $executorDetected = false;
        $executorArray = [];
        foreach ($tokens as $token) {
            $executorArray[] = $token;
            if (str_contains((string) $token, self::CONSOLE)) {
                $executorDetected = true;
                break;
            }
        }
        if ($executorDetected) {
            $countExecutorItems = \count($executorArray);
            for ($i = 1; $i <= $countExecutorItems; $i++) {
                array_shift($tokens);
            }
            $executor = implode(' ', $executorArray);
        }

        $command = array_shift($tokens);
        $arguments = [];
        $options = [];

        self::parseCommandInputTokens($tokens, $arguments, $options);

        $input =  new self($command, $arguments, $options);
        $input->setExecutor($executor);

        return $input;
    }

    public static function parseCommandInputTokens(array $tokens, array &$arguments, array &$options): void
    {
        foreach ($tokens as $token) {
            if (str_contains((string) $token, '--')) {
                $exploded = explode('=', (string) $token);
                if (count($exploded) > 1) {
                    $options[$exploded[0]] = $exploded[1];
                } else {
                    $options[$exploded[0]] = null;
                }

                continue;
            }

            $arguments[] = $token;
        }
    }

    public function getCommand(): string
    {
        return $this->command;
    }

    public function setCommand(string $command): self
    {
        $this->command = $command;

        return $this;
    }

    public function getArguments(): array
    {
        return $this->arguments;
    }

    public function setArgument($key, $value): self
    {
        $this->arguments[$key] = $value;

        return $this;
    }

    public function getOptions(): array
    {
        return $this->options;
    }

    public function hasOption($key): bool
    {
        return array_key_exists($key, $this->options);
    }

    public function getOption($key)
    {
        return $this->options[$key] ?? null;
    }

    public function setOption($key, $value): self
    {
        $this->options[$key] = $value;

        return $this;
    }

    public function removeOption($key): void
    {
        if (array_key_exists($key, $this->options)) {
            unset($this->options[$key]);
        }
    }

    public function getExecutor(): ?string
    {
        return $this->executor;
    }

    public function setExecutor(?string $executor): self
    {
        $this->executor = $executor;

        return $this;
    }

    public function getTokens(): array
    {
        if ($this->executor) {
            $tokens = self::tokenize($this->executor);
            $tokens[] = $this->command;
        } else {
            $tokens = self::tokenize($this->command);
        }

        foreach ($this->arguments as $argument) {
            $tokens[] = $argument;
        }
        foreach ($this->options as $key => $value) {
            if ($value !== null) {
                $tokens[] = implode('=', [$key, $value]);
            } else {
                $tokens[] = $key;
            }

        }

        return $tokens;
    }

    private static function tokenize(string $input): array
    {
        $tokens = [];
        $length = \strlen($input);
        $cursor = 0;
        $token = null;
        while ($cursor < $length) {
            if ('\\' === $input[$cursor]) {
                $token .= $input[++$cursor] ?? '';
                ++$cursor;
                continue;
            }

            if (preg_match('/\s+/A', $input, $match, 0, $cursor)) {
                if (null !== $token) {
                    $tokens[] = $token;
                    $token = null;
                }
            } elseif (preg_match('/([^="\'\s]+?)(=?)('.self::REGEX_QUOTED_STRING.'+)/A', $input, $match, 0, $cursor)) {
                $token .= $match[1].$match[2].stripcslashes(str_replace(['"\'', '\'"', '\'\'', '""'], '', substr($match[3], 1, -1)));
            } elseif (preg_match('/'.self::REGEX_QUOTED_STRING.'/A', $input, $match, 0, $cursor)) {
                $token .= stripcslashes(substr($match[0], 1, -1));
            } elseif (preg_match('/'.self::REGEX_UNQUOTED_STRING.'/A', $input, $match, 0, $cursor)) {
                $token .= $match[1];
            } else {
                // should never happen
                throw new InvalidArgumentException(sprintf('Unable to parse input near "... %s ...".', substr($input, $cursor, 10)));
            }

            $cursor += \strlen($match[0]);
        }

        if (null !== $token) {
            $tokens[] = $token;
        }

        return $tokens;
    }

    public function __toString(): string
    {
        return implode(' ', $this->getTokens());
    }
}