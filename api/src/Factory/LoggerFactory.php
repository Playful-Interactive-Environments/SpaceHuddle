<?php

namespace App\Factory;

use Monolog\Formatter\LineFormatter;
use Monolog\Handler\HandlerInterface;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Psr\Log\LoggerInterface;

/**
 * Factory.
 */
final class LoggerFactory
{
    private string $path;

    private Level $level;

    /** @var array<HandlerInterface> */
    private array $handler = [];

    private ?LoggerInterface $testLogger = null;

    /**
     * The constructor.
     *
     * @param array<mixed> $settings The settings
     */
    public function __construct(array $settings = [])
    {
        $this->path = (string)($settings["path"] ?? "");
        $level = $settings["level"] ?? Level::Debug;
        // Level 0 (or any value below DEBUG) means: log everything
        $this->level = is_int($level) && $level < Level::Debug->value
            ? Level::Debug
            : Logger::toMonologLevel($level);

        // This can be used for testing to make the Factory testable
        if (isset($settings["test"])) {
            $this->testLogger = $settings["test"];
        }
    }

    /**
     * Build the logger.
     *
     * @param string|null $name The logging channel
     *
     * @return LoggerInterface The logger
     */
    public function createLogger(?string $name = null): LoggerInterface
    {
        if (isset($this->testLogger)) {
            return $this->testLogger;
        }

        $logger = new Logger($name ?: uuid_create());

        foreach ($this->handler as $handler) {
            $logger->pushHandler($handler);
        }

        $this->handler = [];

        return $logger;
    }

    /**
     * Add a handler.
     *
     * @param HandlerInterface $handler The handler
     *
     * @return self The logger factory
     */
    public function addHandler(HandlerInterface $handler): self
    {
        $this->handler[] = $handler;

        return $this;
    }

    /**
     * Add rotating file logger handler.
     *
     * @param string $filename The filename
     * @param int|string|Level|null $level The level (optional)
     *
     * @return self The logger factory
     */
    public function addFileHandler(string $filename, int|string|Level|null $level = null): self
    {
        $filename = "$this->path/$filename";
        $rotatingFileHandler = new RotatingFileHandler($filename, 0, $level ?? $this->level, true, 0777);

        // The last "true" here tells monolog to remove empty []'s
        $rotatingFileHandler->setFormatter(new LineFormatter(null, null, false, true));

        $this->addHandler($rotatingFileHandler);

        return $this;
    }

    /**
     * Add a console logger.
     *
     * @param int|string|Level|null $level The level (optional)
     *
     * @return self The logger factory
     */
    public function addConsoleHandler(int|string|Level|null $level = null): self
    {
        $streamHandler = new StreamHandler("php://output", $level ?? $this->level);
        $streamHandler->setFormatter(new LineFormatter(null, null, false, true));

        $this->addHandler($streamHandler);

        return $this;
    }
}
