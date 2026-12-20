<?php
declare(strict_types=1);

use App\StressService;
use PHPUnit\Framework\TestCase;

final class StressServiceTest extends TestCase
{
    public function testValidHrvInputPasses(): void
    {
        $service = new StressService('http://localhost:5000');
        $result = $service->validateInput([
            'MEAN_RR' => 850,
            'SDRR' => 65,
            'RMSSD' => 42
        ]);

        $this->assertTrue($result['valid']);
        $this->assertSame(850.0, $result['data']['MEAN_RR']);
    }

    public function testMissingFieldFailsValidation(): void
    {
        $service = new StressService('http://localhost:5000');
        $result = $service->validateInput(['MEAN_RR' => 850]);

        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('SDRR', $result['error']);
    }

    public function testNegativeValueFailsValidation(): void
    {
        $service = new StressService('http://localhost:5000');
        $result = $service->validateInput([
            'MEAN_RR' => -10,
            'SDRR' => 65,
            'RMSSD' => 42
        ]);

        $this->assertFalse($result['valid']);
    }
}
