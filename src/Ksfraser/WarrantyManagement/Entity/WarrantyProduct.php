<?php

namespace Ksfraser\WarrantyManagement\Entity;

class WarrantyProduct
{
    private ?int $id;
    private string $skuId;
    private string $providerType;
    private string $providerName;
    private string $termType;
    private int $termMonths;
    private array $coverageDetails;
    private float $costToProvide;
    private int $maxClaims;
    private float $maxValuePerClaim;
    private \DateTime $createdAt;
    private \DateTime $updatedAt;

    public const PROVIDER_MANUFACTURER = 'Manufacturer';
    public const PROVIDER_WHOLESALER = 'Wholesaler';
    public const PROVIDER_RETAILER = 'Retailer';

    public const TERM_FIXED = 'Fixed';
    public const TERM_AMORTIZED = 'Amortized';

    public function __construct(array $data = [])
    {
        $this->id = $data['id'] ?? null;
        $this->skuId = $data['sku_id'] ?? '';
        $this->providerType = $data['provider_type'] ?? self::PROVIDER_MANUFACTURER;
        $this->providerName = $data['provider_name'] ?? '';
        $this->termType = $data['term_type'] ?? self::TERM_FIXED;
        $this->termMonths = $data['term_months'] ?? 12;
        $this->coverageDetails = $data['coverage_details'] ?? [];
        $this->costToProvide = $data['cost_to_provide'] ?? 0;
        $this->maxClaims = $data['max_claims'] ?? 1;
        $this->maxValuePerClaim = $data['max_value_per_claim'] ?? 0;
        $this->createdAt = new \DateTime($data['created_at'] ?? 'now');
        $this->updatedAt = new \DateTime($data['updated_at'] ?? 'now');
    }

    public function getId(): ?int { return $this->id; }
    public function getSkuId(): string { return $this->skuId; }
    public function getProviderType(): string { return $this->providerType; }
    public function getProviderName(): string { return $this->providerName; }
    public function getTermType(): string { return $this->termType; }
    public function getTermMonths(): int { return $this->termMonths; }
    public function getCoverageDetails(): array { return $this->coverageDetails; }
    public function getCostToProvide(): float { return $this->costToProvide; }
    public function getMaxClaims(): int { return $this->maxClaims; }
    public function getMaxValuePerClaim(): float { return $this->maxValuePerClaim; }

    public function isFixed(): bool { return $this->termType === self::TERM_FIXED; }
    public function isAmortized(): bool { return $this->termType === self::TERM_AMORTIZED; }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'sku_id' => $this->skuId,
            'provider_type' => $this->providerType,
            'provider_name' => $this->providerName,
            'term_type' => $this->termType,
            'term_months' => $this->termMonths,
            'coverage_details' => $this->coverageDetails,
            'cost_to_provide' => $this->costToProvide,
            'max_claims' => $this->maxClaims,
            'max_value_per_claim' => $this->maxValuePerClaim,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt->format('Y-m-d H:i:s'),
        ];
    }
}