<?php
declare(strict_types=1);

final class GeminiApiException extends RuntimeException
{
    public function __construct(
        private string $category,
        string $message,
        private int $httpStatus = 0
    ) {
        parent::__construct($message);
    }

    public function category(): string
    {
        return $this->category;
    }

    public function httpStatus(): int
    {
        return $this->httpStatus;
    }
}

final class GeminiApiClient
{
    private Closure $transport;

    public function __construct(
        private string $apiKey,
        private string $model,
        ?callable $transport = null
    ) {
        if (trim($this->apiKey) === '') {
            throw new InvalidArgumentException('GEMINI_API_KEY no está configurada.');
        }
        if (!preg_match('/^[A-Za-z0-9._-]+$/', $this->model)) {
            throw new InvalidArgumentException('GEMINI_MODEL está vacío o tiene un formato no permitido.');
        }
        $this->transport = $transport === null
            ? Closure::fromCallable([$this, 'curlTransport'])
            : Closure::fromCallable($transport);
    }

    public static function fromEnvFile(string $envPath): self
    {
        $values = self::readEnvFile($envPath);
        $apiKey = trim($values['GEMINI_API_KEY'] ?? '');
        $model = trim($values['GEMINI_MODEL'] ?? '');

        if ($apiKey === '') {
            throw new RuntimeException('Falta GEMINI_API_KEY en el archivo .env.');
        }
        if ($model === '') {
            throw new RuntimeException('Falta GEMINI_MODEL en el archivo .env.');
        }

        return new self($apiKey, $model);
    }

    public function model(): string
    {
        return $this->model;
    }

    public function generateContent(
        string $systemInstruction,
        string $userContent,
        array $responseSchema
    ): array {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
            . rawurlencode($this->model)
            . ':generateContent';

        $payload = [
            'systemInstruction' => [
                'parts' => [
                    ['text' => $systemInstruction],
                ],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => $userContent],
                    ],
                ],
            ],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'responseSchema' => $responseSchema,
                'temperature' => 0,
            ],
        ];

        try {
            $requestBody = json_encode(
                $payload,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        } catch (JsonException $exception) {
            throw new RuntimeException('No se pudo serializar la solicitud Gemini.', 0, $exception);
        }

        $headers = [
            'Content-Type: application/json',
            'x-goog-api-key: ' . $this->apiKey,
        ];

        [$status, $responseBody] = $this->send($url, $headers, $requestBody);
        if (!is_int($status) || !is_string($responseBody)) {
            throw new GeminiApiException('transport', 'El transporte Gemini devolvió una respuesta inválida.');
        }
        if ($status < 200 || $status >= 300) {
            throw $this->httpException($status, $responseBody);
        }

        try {
            $response = json_decode($responseBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new GeminiApiException(
                'response',
                'Gemini devolvió una respuesta HTTP exitosa que no es JSON.',
                $status
            );
        }
        if (!is_array($response)) {
            throw new GeminiApiException(
                'response',
                'Gemini devolvió una respuesta JSON con formato inesperado.',
                $status
            );
        }

        return $response;
    }

    public function generateWithTools(
        array $contents,
        array $declarations,
        string $instruction
    ): array {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
            . rawurlencode($this->model).':generateContent';

        $payload = [
            'systemInstruction'=>[
                'parts'=>[['text'=>$instruction]]
            ],
            'contents'=>$contents,
            'tools'=>[
                ['functionDeclarations'=>$declarations]
            ],
            'generationConfig'=>['temperature'=>0]
        ];

        [$status,$body] = $this->send(
            $url,
            [
                'Content-Type: application/json',
                'x-goog-api-key: '.$this->apiKey
            ],
            json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)
        );

        if ($status < 200 || $status >= 300) {
            throw $this->httpException($status, $body);
        }

        return json_decode($body,true,512,JSON_THROW_ON_ERROR);
    }

    public function smokeTest(): void
    {
        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'ok' => ['type' => 'BOOLEAN'],
            ],
            'required' => ['ok'],
        ];
        $response = $this->generateContent(
            'Devuelve únicamente el objeto JSON solicitado.',
            'Devuelve {"ok":true}.',
            $schema
        );
        $text = self::candidateText($response);

        try {
            $result = json_decode($text, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new GeminiApiException('response', 'La respuesta del smoke test no fue JSON válido.', 200);
        }
        if (!is_array($result) || ($result['ok'] ?? null) !== true || count($result) !== 1) {
            throw new GeminiApiException('response', 'Gemini respondió, pero no cumplió el esquema mínimo.', 200);
        }
    }

    public static function candidateText(array $response): string
    {
        $parts = $response['candidates'][0]['content']['parts'] ?? null;
        if (!is_array($parts)) {
            throw new UnexpectedValueException('Gemini no devolvió partes de texto en la respuesta.');
        }

        $text = '';
        foreach ($parts as $part) {
            if (is_array($part) && isset($part['text']) && is_string($part['text'])) {
                $text .= $part['text'];
            }
        }
        if ($text === '') {
            throw new UnexpectedValueException('Gemini devolvió una respuesta sin texto JSON.');
        }

        return $text;
    }

    public static function readEnvFile(string $envPath): array
    {
        $envPath = getenv('PREVERIX_ENV_FILE') ?: $envPath;
        if (!is_file($envPath) || !is_readable($envPath)) {
            throw new RuntimeException('No se puede leer el archivo .env configurado.');
        }

        $lines = file($envPath, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            throw new RuntimeException('No se pudo cargar el archivo .env.');
        }

        $values = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (!preg_match('/^(?:export\s+)?([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*)$/', $line, $matches)) {
                continue;
            }

            $value = trim($matches[2]);
            if (strlen($value) >= 2) {
                $first = $value[0];
                $last = $value[strlen($value) - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                    if ($first === '"') {
                        $value = stripcslashes($value);
                    }
                }
            }
            $values[$matches[1]] = $value;
        }

        return $values;
    }

    private function send(string $url, array $headers, string $body): array
    {
        $result = ($this->transport)($url, $headers, $body);
        if (($result[0] ?? null) === 503) {
            usleep(500_000);
            return ($this->transport)($url, $headers, $body);
        }
        return $result;
    }

    private function curlTransport(string $url, array $headers, string $requestBody): array
    {
        if (!function_exists('curl_init')) {
            throw new GeminiApiException('transport', 'La extensión cURL de PHP no está disponible.');
        }

        $handle = curl_init($url);
        if ($handle === false) {
            throw new GeminiApiException('transport', 'No se pudo inicializar cURL para Gemini.');
        }

        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $requestBody,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 45,
        ]);
        $body = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $curlError = curl_error($handle);
        curl_close($handle);

        if ($body === false) {
            throw new GeminiApiException(
                'connection',
                'No se pudo conectar con Gemini: ' . ($curlError !== '' ? $curlError : 'error de red')
            );
        }

        return [$status, $body];
    }

    private function httpException(int $status, string $responseBody): GeminiApiException
    {
        $errorStatus = '';
        $errorMessage = '';
        $errorBody = json_decode($responseBody, true);
        if (is_array($errorBody) && isset($errorBody['error']) && is_array($errorBody['error'])) {
            $errorStatus = strtoupper((string) ($errorBody['error']['status'] ?? ''));
            $errorMessage = strtolower((string) ($errorBody['error']['message'] ?? ''));
        }

        if ($status === 429
            || in_array($errorStatus, ['RESOURCE_EXHAUSTED', 'QUOTA_EXCEEDED'], true)
            || str_contains($errorMessage, 'quota')
            || str_contains($errorMessage, 'rate limit')) {
            return new GeminiApiException(
                'quota',
                'Gemini rechazó la solicitud por cuota o límite de frecuencia.',
                $status
            );
        }
        if ($status === 401 || $status === 403) {
            return new GeminiApiException(
                'authentication',
                'Gemini rechazó la autenticación o los permisos de la API Key.',
                $status
            );
        }
        if ($status >= 500) {
            return new GeminiApiException(
                'service',
                'Gemini reportó un error de servicio.',
                $status
            );
        }

        return new GeminiApiException(
            'request',
            'Gemini rechazó la solicitud; revise el modelo y el formato de la petición.',
            $status
        );
    }
}
