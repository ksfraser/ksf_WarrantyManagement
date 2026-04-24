<?php

namespace Ksfraser\WarrantyManagement\Entity;

class WarrantyLiability
{
    private ?int $id;
    private int $saleId;
    private int $saleItemId;
    private ?string $productSerial;
    private int $warrantyProductId;
    private \DateTime $activationDate;
    private ?\DateTime $expirationDate;
    private float $liabilityAmount;
    private float $currentValue;
    private string $status;
    private ?string $accountId;
    private ?int $contactId;
    private \DateTime $createdAt;
    private \DateTime $updatedAt;

    public const STATUS_ACTIVE = 'Active';
    public const STATUS_EXPIRED = 'Expired';
    public const STATUS_USED = 'Used';
    public const STATUS_TRANSFERRED = 'Transferred';

    public function __construct(array $data = [])
    {
        $this->id = $data['id'] ?? null;
        $this->saleId = $data['sale_id'] ?? 0;
        $this->saleItemId = $data['sale_item_id'] ?? 0;
        $this->productSerial = $data['product_serial'] ?? null;
        $this->warrantyProductId = $data['warranty_product_id'] ?? 0;
        $this->activationDate = new \DateTime($data['activation_date'] ?? 'now');
        
        $months = $data['term_months'] ?? 12;
        $this->expirationDate = (new \DateTime())->modify("+{$months} months");
        
        $this->liabilityAmount = $data['liability_amount'] ?? 0;
        $this->currentValue = $data['current_value'] ?? $this->liabilityAmount;
        $this->status = $data['status'] ?? self::STATUS_ACTIVE;
        $this->accountId = $data['account_id'] ?? null;
        $this->contactId = $data['contact_id'] ?? null;
        $this->createdAt = new \DateTime($data['created_at'] ?? 'now');
        $this->updatedAt = new \DateTime($data['updated_at'] ?? 'now');
    }

    public function getId(): ?int { return $this->id; }
    public function getSaleId(): int { return $this->saleId; }
    public function getSaleItemId(): int { return $this->saleItemId; }
    public function getProductSerial(): ?string { return $this->productSerial; }
    public function getWarrantyProductId(): int { return $this->warrantyProductId; }
    public function getActivationDate(): \DateTime { return $this->activationDate; }
    public function getExpirationDate(): ?\DateTime { return $this->expirationDate; }
    public function getLiabilityAmount(): float { return $this->liabilityAmount; }
    public function getCurrentValue(): float { return $this->currentValue; }
    public function getStatus(): string { return $this->status; }
    public function getAccountId(): ?string { return $this->accountId; }
    public function getContactId(): ?int { return $this->contactId; }

    public function isActive(): bool { return $this->status === self::STATUS_ACTIVE; }
    public function isExpired(): bool { return $this->status === self::STATUS_EXPIRED; }

    public function calculateAmortizedValue(): float
    {
        if (!$this->expirationDate || $this->liabilityAmount == 0) {
            return $this->currentValue;
        }
        
        $now = new \DateTime();
        $totalDays = $this->expirationDate->getTimestamp() - $this->activationDate->getTimestamp();
        $elapsedDays = $now->getTimestamp() - $this->activationDate->getTimestamp();
        
        if ($totalDays <= 0 || $elapsedDays <= 0) {
            return $this->liabilityAmount;
        }
        
        $remaining = 1 - ($elapsedDays / $totalDays);
        return max(0, $this->liabilityAmount * $remaining);
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'sale_id' => $this->saleId,
            'sale_item_id' => $this->saleItemId,
            'product_serial' => $this->productSerial,
            'warranty_product_id' => $this->warrantyProductId,
            'activation_date' => $this->activationDate->format('Y-m-d'),
            'expiration_date' => $this->expirationDate?->format('Y-m-d'),
            'liability_amount' => $this->liabilityAmount,
            'current_value' => $this->currentValue,
            'status' => $this->status,
            'account_id' => $this->accountId,
            'contact_id' => $this->contactId,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
        ];
    }
}