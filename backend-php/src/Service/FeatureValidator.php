<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Validates one loan-application record against the 31-feature BAF schema before it is sent to the model.
 */
final class FeatureValidator
{
    /**
     * @param list<string>                       $features
     * @param array<string, list<string>>        $categories
     * @param array<string, array{0: float|int, 1: float|int}> $ranges
     */
    public function __construct(
        private readonly array $features,
        private readonly array $categories,
        private readonly array $ranges,
    ) {
    }

    public static function fromFile(string $path): self
    {
        $json = file_get_contents($path);
        if ($json === false) {
            throw new \RuntimeException("Cannot read feature schema {$path}");
        }
        /** @var array{features: list<string>, categories: array<string, list<string>>, ranges: array<string, array{0: float|int, 1: float|int}>} $schema */
        $schema = json_decode($json, true, 16, JSON_THROW_ON_ERROR);

        return new self($schema['features'], $schema['categories'], $schema['ranges']);
    }

    /**
     * @param array<mixed> $input
     * @return list<string> validation errors (empty when valid)
     */
    public function validate(array $input): array
    {
        $errors = [];
        foreach ($this->features as $feature) {
            if (!array_key_exists($feature, $input)) {
                $errors[] = "missing feature: {$feature}";
            }
        }
        foreach (array_keys($input) as $key) {
            if (!in_array($key, $this->features, true)) {
                $errors[] = "unknown feature: {$key}";
            }
        }
        foreach ($this->features as $feature) {
            if (!array_key_exists($feature, $input)) {
                continue;
            }
            $value = $input[$feature];
            if (isset($this->categories[$feature])) {
                if (!is_string($value) || !in_array($value, $this->categories[$feature], true)) {
                    $errors[] = "invalid value for {$feature}; allowed: " . implode(', ', $this->categories[$feature]);
                }
                continue;
            }
            if (!is_int($value) && !is_float($value)) {
                $errors[] = "{$feature} must be numeric";
            }
        }

        return $errors;
    }

    /**
     * @return array{features: list<string>, categories: array<string, list<string>>, ranges: array<string, array{0: float|int, 1: float|int}>}
     */
    public function schema(): array
    {
        return ['features' => $this->features, 'categories' => $this->categories, 'ranges' => $this->ranges];
    }
}
