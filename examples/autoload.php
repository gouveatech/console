<?php

declare(strict_types=1);

// Support both execution from this repository and execution from a Composer-installed package.
$autoloadCandidates = [
    dirname(__DIR__, 3) . '/autoload.php',
    dirname(__DIR__) . '/vendor/autoload.php',
];

$autoloadPath = null;
foreach ($autoloadCandidates as $candidate) {
    if (is_file($candidate)) {
        $autoloadPath = $candidate;
        break;
    }
}

if ($autoloadPath === null) {
    throw new RuntimeException('Composer autoload.php was not found for this example.');
}

require_once $autoloadPath;
