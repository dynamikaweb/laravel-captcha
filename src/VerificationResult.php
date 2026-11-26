<?php

namespace DynamikaSolucoesWeb\LaravelCaptcha;

final class VerificationResult
{
    /**
     * @param  array<string>  $errorCodes  códigos devolvidos pelo serviço
     */
    public function __construct(
        public readonly bool $success,
        public readonly bool $unavailable = false,
        public readonly array $errorCodes = [],
        public readonly ?string $hostname = null,
        public readonly ?float $score = null,
        public readonly bool $lowScore = false,
    ) {}

    public static function unavailable(): self
    {
        return new self(false, unavailable: true);
    }

    public function passed(): bool
    {
        return $this->success && ! $this->lowScore;
    }

    public function hasError(string ...$codes): bool
    {
        return (bool) array_intersect($codes, $this->errorCodes);
    }
}
