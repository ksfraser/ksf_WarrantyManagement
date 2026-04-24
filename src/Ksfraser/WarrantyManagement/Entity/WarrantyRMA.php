<?php

namespace Ksfraser\WarrantyManagement\Entity;

class WarrantyRMA
{
    private ?int $id;
    private string $rmaNumber;
    private int $ticketId;
    private int $warrantyLiabilityId;
    private string $returnType;
    private string $authorizationStatus;
    private ?\DateTime $authorizationDate;
    private ?string $authorizedBy;
    private ?string $resolution;
    private ?int $creditNoteId;
    private ?string $returnShippingInfo;
    private ?string $debitGl;
    private ?string $accountId;
    private ?int $contactId;
    private \DateTime $createdAt;
    private \DateTime $updatedAt;

    public const TYPE_REPAIR = 'Repair';
    public const TYPE_REPLACE = 'Replace';
    public const TYPE_REFUND = 'Refund';

    public const STATUS_PENDING = 'Pending';
    public const STATUS_APPROVED = 'Approved';
    public const STATUS_REJECTED = 'Rejected';

    public function __construct(array $data = [])
    {
        $this->id = $data['id'] ?? null;
        $this->rmaNumber = $data['rma_number'] ?? $this->generateRmaNumber();
        $this->ticketId = $data['ticket_id'] ?? 0;
        $this->warrantyLiabilityId = $data['warranty_liability_id'] ?? 0;
        $this->returnType = $data['return_type'] ?? self::TYPE_REPAIR;
        $this->authorizationStatus = $data['authorization_status'] ?? self::STATUS_PENDING;
        $this->authorizationDate = !empty($data['authorization_date']) ? new \DateTime($data['authorization_date']) : null;
        $this->authorizedBy = $data['authorized_by'] ?? null;
        $this->resolution = $data['resolution'] ?? null;
        $this->creditNoteId = $data['credit_note_id'] ?? null;
        $this->returnShippingInfo = $data['return_shipping_info'] ?? null;
        $this->debitGl = $data['debit_gl'] ?? null;
        $this->accountId = $data['account_id'] ?? null;
        $this->contactId = $data['contact_id'] ?? null;
        $this->createdAt = new \DateTime($data['created_at'] ?? 'now');
        $this->updatedAt = new \DateTime($data['updated_at'] ?? 'now');
    }

    private function generateRmaNumber(): string
    {
        return 'RMA-' . date('Ymd') . '-' . substr(md5(uniqid()), 0, 6);
    }

    public function getId(): ?int { return $this->id; }
    public function getRmaNumber(): string { return $this->rmaNumber; }
    public function getTicketId(): int { return $this->ticketId; }
    public function getWarrantyLiabilityId(): int { return $this->warrantyLiabilityId; }
    public function getReturnType(): string { return $this->returnType; }
    public function getAuthorizationStatus(): string { return $this->authorizationStatus; }
    public function getAuthorizationDate(): ?\DateTime { return $this->authorizationDate; }
    public function getAuthorizedBy(): ?string { return $this->authorizedBy; }
    public function getResolution(): ?string { return $this->resolution; }
    public function getCreditNoteId(): ?int { return $this->creditNoteId; }
    public function getReturnShippingInfo(): ?string { return $this->returnShippingInfo; }
    public function getDebitGl(): ?string { return $this->debitGl; }
    public function getAccountId(): ?string { return $this->accountId; }
    public function getContactId(): ?int { return $this->contactId; }

    public function isPending(): bool { return $this->authorizationStatus === self::STATUS_PENDING; }
    public function isApproved(): bool { return $this->authorizationStatus === self::STATUS_APPROVED; }
    public function isRejected(): bool { return $this->authorizationStatus === self::STATUS_REJECTED; }

    public function approve(string $authorizedBy): void
    {
        $this->authorizationStatus = self::STATUS_APPROVED;
        $this->authorizationDate = new \DateTime();
        $this->authorizedBy = $authorizedBy;
    }

    public function reject(string $authorizedBy, ?string $reason = null): void
    {
        $this->authorizationStatus = self::STATUS_REJECTED;
        $this->authorizationDate = new \DateTime();
        $this->authorizedBy = $authorizedBy;
        $this->resolution = $reason;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'rma_number' => $this->rmaNumber,
            'ticket_id' => $this->ticketId,
            'warranty_liability_id' => $this->warrantyLiabilityId,
            'return_type' => $this->returnType,
            'authorization_status' => $this->authorizationStatus,
            'authorization_date' => $this->authorizationDate?->format('Y-m-d H:i:s'),
            'authorized_by' => $this->authorizedBy,
            'resolution' => $this->resolution,
            'credit_note_id' => $this->creditNoteId,
            'return_shipping_info' => $this->returnShippingInfo,
            'debit_gl' => $this->debitGl,
            'account_id' => $this->accountId,
            'contact_id' => $this->contactId,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
        ];
    }
}