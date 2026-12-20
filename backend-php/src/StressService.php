<?php
declare(strict_types=1);

namespace App;

class StressService
{
    private string $mlServiceUrl;

    public function __construct(?string $mlServiceUrl = null)
    {
        $this->mlServiceUrl = rtrim($mlServiceUrl ?? (getenv('ML_SERVICE_URL') ?: 'http://ml-service:5000'), '/');
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function validateInput(array $payload): array
    {
        $required = ['MEAN_RR', 'SDRR', 'RMSSD'];
        $clean = [];

        foreach ($required as $field) {
            if (!isset($payload[$field]) || !is_numeric($payload[$field])) {
                return ['valid' => false, 'error' => "Missing or invalid numeric field: {$field}"];
            }
            $value = (float) $payload[$field];
            if ($value <= 0) {
                return ['valid' => false, 'error' => "{$field} must be greater than 0"];
            }
            $clean[$field] = $value;
        }

        return ['valid' => true, 'data' => $clean];
    }

    /**
     * @param array<string, float> $features
     * @return array<string, mixed>
     */
    public function predict(array $features): array
    {
        $ch = curl_init($this->mlServiceUrl . '/predict');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($features),
            CURLOPT_TIMEOUT => 10,
        ]);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            return [
                'status' => 502,
                'body' => ['error' => 'Failed to reach ML service', 'details' => $error]
            ];
        }

        $decoded = json_decode($response, true);
        if (!is_array($decoded)) {
            return [
                'status' => 502,
                'body' => ['error' => 'Invalid JSON returned from ML service']
            ];
        }

        $decoded['served_by'] = 'backend-php';
        return ['status' => $httpCode > 0 ? $httpCode : 200, 'body' => $decoded];
    }
}
