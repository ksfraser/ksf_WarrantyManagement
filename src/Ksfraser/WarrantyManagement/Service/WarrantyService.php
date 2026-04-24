<?php

namespace Ksfraser\WarrantyManagement\Service;

use Ksfraser\WarrantyManagement\Entity\WarrantyProduct;
use Ksfraser\WarrantyManagement\Entity\WarrantyLiability;
use Ksfraser\WarrantyManagement\Entity\WarrantyRMA;
use Psr\EventDispatcher\EventDispatcherInterface;

class WarrantyService
{
    private ?EventDispatcherInterface $eventDispatcher;
    private array $productRepository = [];
    private array $liabilityRepository = [];
    private array $rmaRepository = [];

    public function __construct(?EventDispatcherInterface $dispatcher = null)
    {
        $this->eventDispatcher = $dispatcher;
    }

    public function createProduct(array $data): WarrantyProduct
    {
        $product = new WarrantyProduct($data);
        $this->productRepository[$product->getId() ?? $product->getSkuId()] = $product;
        $this->dispatchEvent('warranty.product.created', ['product' => $product]);
        return $product;
    }

    public function createLiability(array $data): WarrantyLiability
    {
        $warrantyProduct = $this->getProduct($data['warranty_product_id'] ?? 0);
        
        $liabilityData = $data;
        if ($warrantyProduct) {
            $liabilityData['term_months'] = $warrantyProduct->getTermMonths();
            $liabilityData['liability_amount'] = $warrantyProduct->getCostToProvide();
        }
        
        $liability = new WarrantyLiability($liabilityData);
        $this->liabilityRepository[$liability->getId() ?? $liability->getSaleId()] = $liability;
        
        $this->dispatchEvent('warranty.created', [
            'liability' => $liability,
            'product' => $warrantyProduct,
        ]);
        
        return $liability;
    }

    public function validateClaim(int $liabilityId, float $claimAmount): array
    {
        $liability = $this->getLiability($liabilityId);
        
        if (!$liability || !$liability->isActive()) {
            return ['valid' => false, 'reason' => 'Warranty not active'];
        }
        
        $warranty = $this->getProduct($liability->getWarrantyProductId());
        if (!$warranty) {
            return ['valid' => false, 'reason' => 'Product not found'];
        }
        
        if ($claimAmount > $warranty->getMaxValuePerClaim()) {
            return ['valid' => false, 'reason' => 'Claim exceeds maximum value'];
        }
        
        return ['valid' => true, 'product' => $warranty, 'liability' => $liability];
    }

    public function createRMA(array $data): WarrantyRMA
    {
        $rma = new WarrantyRMA($data);
        $this->rmaRepository[$rma->getId() ?? $rma->getRmaNumber()] = $rma;
        
        $this->dispatchEvent('rma.created', ['rma' => $rma]);
        
        return $rma;
    }

    public function approveRMA(int $rmaId, string $authorizedBy): ?WarrantyRMA
    {
        $rma = $this->getRMA($rmaId);
        if (!$rma) return null;
        
        $rma->approve($authorizedBy);
        $this->rmaRepository[$rmaId] = $rma;
        
        $this->dispatchEvent('rma.approved', [
            'rma' => $rma,
            'authorized_by' => $authorizedBy,
        ]);
        
        $this->dispatchEvent('warranty.claim_approved', [
            'rma' => $rma,
            'authorized_by' => $authorizedBy,
        ]);
        
        return $rma;
    }

    public function rejectRMA(int $rmaId, string $authorizedBy, ?string $reason = null): ?WarrantyRMA
    {
        $rma = $this->getRMA($rmaId);
        if (!$rma) return null;
        
        $rma->reject($authorizedBy, $reason);
        $this->rmaRepository[$rmaId] = $rma;
        
        $this->dispatchEvent('rma.rejected', [
            'rma' => $rma,
            'authorized_by' => $authorizedBy,
            'reason' => $reason,
        ]);
        
        return $rma;
    }

    public function getProduct(int $id): ?WarrantyProduct
    {
        return $this->productRepository[$id] ?? null;
    }

    public function getLiability(int $id): ?WarrantyLiability
    {
        return $this->liabilityRepository[$id] ?? null;
    }

    public function getRMA(int $id): ?WarrantyRMA
    {
        return $this->rmaRepository[$id] ?? null;
    }

    public function getLiabilitiesByAccount(?string $accountId): array
    {
        return array_filter($this->liabilityRepository, fn($l) => $l->getAccountId() === $accountId);
    }

    public function getRMAsByTicket(int $ticketId): array
    {
        return array_filter($this->rmaRepository, fn($r) => $r->getTicketId() === $ticketId);
    }

    public function getAllProducts(): array { return array_values($this->productRepository); }
    public function getAllLiabilities(): array { return array_values($this->liabilityRepository); }
    public function getAllRMAs(): array { return array_values($this->rmaRepository); }

    private function dispatchEvent(string $name, $data): void
    {
        if ($this->eventDispatcher) {
            $this->eventDispatcher->dispatch(new \Ksfraser\WarrantyManagement\Events\WarrantyEvent($name, $data));
        }
    }
}