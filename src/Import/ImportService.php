<?php

namespace App\Import;

use App\Exception\ImportException;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

readonly class ImportService
{

    public function __construct(
        #[AutowireIterator('app.parser', indexAttribute: 'key')] private iterable $parsers,
        private array $providers = [],
        private ?LoggerInterface $logger = null
    ) {

    }

    /**
     * Lazy loading of providers mapping to their parser
     * Providers can be loaded from database or anything else
     * For simplicity, it's loaded here as "static", meaning it's loaded only once in memory.
     */
    private function loadProviders(): array
    {
        static $providers = [
            'provider1' => 'default-json-v3',
            'provider2' => 'default-csv'
        ];

        return $providers;
    }

    /**
     * @throws ImportException
     */
    public function import(string $provider, string $filepath): void
    {
        $providers = $this->loadProviders();

        $key = $providers[$provider] ?? null;
        if ($key === null) {
            throw new \RuntimeException("Provider {$provider} not found");
        }

        $found = false;
        foreach ($this->parsers as $parserKey => $parserObj) {
            if ($parserKey === $key) {
                $found = true;
                $this->logInfo("{$provider} : Importing {$filepath}");
                try {
                    $parserObj->parse($filepath);
                } catch (\Throwable $exception) {
                    $this->logError($exception->getMessage());

                    throw new ImportException($exception->getMessage(), $exception->getCode(), $exception);
                }

                $this->logInfo("{$provider} : Imported from {$filepath}");
            }
        }

        if (!$found) {
            throw new ImportException("Parser {$key} not found for provider {$provider}");
        }
    }

    private function logInfo(string $message, array $context = []): void
    {
        if (null === $this->logger) {
            return;
        }

        $this->logger->info($message, $context);
    }

    private function logError(string $message, array $context = []): void
    {
        if (null === $this->logger) {
            return;
        }

        $this->logger->error($message, $context);
    }
}