<?php
declare(strict_types=1);

require_once __DIR__ . '/GeminiApiClient.php';
require_once __DIR__ . '/ExtractionSchema.php';

final class GeminiExtractor
{
    public function __construct(
        private GeminiApiClient $client,
        private string $promptPath
    ) {
    }

    public static function fromProjectRoot(?string $projectRoot = null): self
    {
        $root = $projectRoot ?? dirname(__DIR__, 2);
        return new self(
            GeminiApiClient::fromEnvFile($root . DIRECTORY_SEPARATOR . '.env'),
            $root . DIRECTORY_SEPARATOR . 'prompts'
                . DIRECTORY_SEPARATOR . 'extractor_v4.md'
        );
    }

    public function extract(string $sourceText): array
    {
        if (trim($sourceText) === '') {
            throw new InvalidArgumentException('El texto fuente no puede estar vacío.');
        }
        if (!is_file($this->promptPath) || !is_readable($this->promptPath)) {
            throw new RuntimeException('Falta el prompt del equipo: prompts/extractor_v4.md.');
        }
        $instructions = file_get_contents($this->promptPath);
        if ($instructions === false || trim($instructions) === '') {
            throw new RuntimeException('El prompt del equipo está vacío o no se pudo leer.');
        }

        $lastSchemaError = null;
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $response = $this->client->generateContent(
                $instructions,
                $sourceText,
                ExtractionSchema::googleResponseSchema()
            );

            try {
                $json = GeminiApiClient::candidateText($response);
                return ExtractionSchema::validateJson($json);
            } catch (InvalidArgumentException | UnexpectedValueException $exception) {
                $lastSchemaError = $exception;
            }
        }

        throw new RuntimeException(
            'Gemini devolvió una respuesta que no cumple el esquema después de un reintento.',
            0,
            $lastSchemaError
        );
    }
}
