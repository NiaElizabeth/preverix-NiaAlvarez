<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/services/GeminiApiClient.php';

try {
    $client = GeminiApiClient::fromEnvFile(dirname(__DIR__) . '/.env');
    $client->smokeTest();
    fwrite(STDOUT, 'Gemini OK; modelo=' . $client->model() . PHP_EOL);
} catch (GeminiApiException $exception) {
    fwrite(
        STDERR,
        'Gemini error [' . $exception->category() . ']'
        . ($exception->httpStatus() > 0 ? ' HTTP ' . $exception->httpStatus() : '')
        . ': ' . $exception->getMessage() . PHP_EOL
    );
    exit(1);
} catch (Throwable $exception) {
    fwrite(STDERR, 'Gemini check error: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
