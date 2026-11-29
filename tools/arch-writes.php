<?php

declare(strict_types=1);

$packageRoot = dirname(__DIR__);

$phpstanCandidates = [
    $packageRoot . '/vendor/bin/phpstan',
    dirname($packageRoot, 2) . '/vendor/bin/phpstan',
];

$phpstan = null;

foreach ($phpstanCandidates as $candidate) {
    if (is_file($candidate)) {
        $phpstan = $candidate;

        break;
    }
}

if ($phpstan === null) {
    fwrite(STDERR, "Run composer install (including dev dependencies) first.\n");
    exit(2);
}

$command = [
    PHP_BINARY,
    $phpstan,
    'analyse',
    '-c',
    $packageRoot . '/tools/package-phpstan.neon',
    '--autoload-file',
    $packageRoot . '/tools/Architecture/PackageOwnedWriteRule.php',
    '--no-progress',
];

$workingDirectory = dirname($phpstan, 3);

$process = proc_open($command, [0 => STDIN, 1 => STDOUT, 2 => STDERR], $pipes, $workingDirectory);

if (! is_resource($process)) {
    fwrite(STDERR, "Unable to start PHPStan.\n");
    exit(2);
}

exit(proc_close($process));
