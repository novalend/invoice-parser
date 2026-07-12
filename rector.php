<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/src',
        __DIR__.'/tests',
    ])
    ->withPhpSets(php84: true)
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        typeDeclarations: true,
        privatization: true,
        earlyReturn: true,
    )
    // Keep FQCN for global symbols (matches the codebase + PHP-CS-Fixer config);
    // only strip imports that genuinely became unused.
    ->withImportNames(importNames: false, removeUnusedImports: true);
