<?php

namespace Xetreon\LaravelLog\Logging;

use Monolog\Handler\AbstractProcessingHandler;
use Monolog\LogRecord;
use Throwable;
use Xetreon\LaravelLog\Core\CoreHandler;
use Xetreon\LaravelLog\Formatter\LogtrailFormatter;
use Xetreon\LaravelLog\Reporting\LogtrailClient;
use Xetreon\LaravelLog\Support\RequestContext;
use Xetreon\LaravelLog\Support\Scrubber;

class LogtrailHandler extends AbstractProcessingHandler
{
    protected array $config;
    protected LogtrailClient $client;

    public function __construct(array $channelConfig = [])
    {
        $this->config = config('logtrail', []);
        $this->client = new LogtrailClient();

        $level = $channelConfig['level']
            ?? $this->config['min_level']
            ?? 'debug';

        parent::__construct($this->toLevel($level));
    }

    public function handle(LogRecord $record): bool
    {
        try {
            if (!$this->client->enabled()) {
                return false;
            }

            if (
                isset($this->config['ignore_channels']) &&
                in_array($record->channel, $this->config['ignore_channels'], true)
            ) {
                return false;
            }

            if (!$this->isHandling($record)) {
                return false;
            }

            return parent::handle($record);
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
            return false;
        }
    }

    protected function write(LogRecord $record): void
    {
        try {
            $context = Scrubber::scrub($record->context);

            $payload = (new LogtrailFormatter())->format(
                level: $record->level->getName(),
                message: $record->message,
                context: $context,
                requestHeader: RequestContext::headers(),
                requestBody: RequestContext::body()
            );

            $this->client->send($payload);
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
        }
    }
}
