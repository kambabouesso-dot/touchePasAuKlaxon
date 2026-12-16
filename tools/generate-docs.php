<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__);
$pharPath = $projectRoot . DIRECTORY_SEPARATOR . 'phpDocumentor.phar';

if (!is_file($pharPath)) {
    throw new RuntimeException('Téléchargez phpDocumentor.phar à la racine avant de générer la documentation.');
}

$mappedDrive = null;

if (PHP_OS_FAMILY === 'Windows') {
    foreach (range('Z', 'D') as $letter) {
        if (!file_exists($letter . ':\\')) {
            $mappedDrive = $letter . ':';
            break;
        }
    }

    if ($mappedDrive === null) {
        throw new RuntimeException('Aucune lettre de lecteur disponible pour lancer phpDocumentor.');
    }

    exec('subst ' . $mappedDrive . ' ' . escapeshellarg($projectRoot), $output, $exitCode);

    if ($exitCode !== 0) {
        throw new RuntimeException('Impossible de créer un lecteur temporaire pour phpDocumentor.');
    }

    chdir($mappedDrive . '\\');
    $pharPath = 'phpDocumentor.phar';
}

$command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($pharPath)
    . ' run -d app -t docs/api';

passthru($command, $exitCode);

if ($mappedDrive !== null) {
    chdir($projectRoot);
    exec('subst ' . $mappedDrive . ' /d', $output, $cleanupExitCode);

    if ($cleanupExitCode !== 0) {
        throw new RuntimeException('Impossible de supprimer le lecteur temporaire phpDocumentor.');
    }
}

exit($exitCode);
