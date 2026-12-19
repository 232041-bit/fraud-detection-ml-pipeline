<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\FeatureValidator;
use PHPUnit\Framework\TestCase;

final class FeatureValidatorTest extends TestCase
{
    private FeatureValidator $validator;
    /** @var array<string, mixed> */
    private array $payload;

    protected function setUp(): void
    {
        $this->validator = FeatureValidator::fromFile(__DIR__ . '/../../config/feature_schema.json');
        $this->payload = json_decode((string) file_get_contents(__DIR__ . '/../fixtures_payload.json'), true);
    }

    public function testValidPayloadHasNoErrors(): void
    {
        self::assertSame([], $this->validator->validate($this->payload));
        self::assertCount(31, $this->validator->schema()['features']);
    }

    public function testMissingAndUnknownFeaturesAreReported(): void
    {
        $bad = $this->payload;
        unset($bad['income']);
        $bad['shoe_size'] = 7;

        $errors = $this->validator->validate($bad);

        self::assertContains('missing feature: income', $errors);
        self::assertContains('unknown feature: shoe_size', $errors);
    }

    public function testInvalidCategoryAndNonNumericValues(): void
    {
        $bad = $this->payload;
        $bad['payment_type'] = 'ZZ';
        $bad['customer_age'] = 'old';

        $errors = $this->validator->validate($bad);

        self::assertCount(2, $errors);
        self::assertStringContainsString('payment_type', $errors[0] . $errors[1]);
    }
}
