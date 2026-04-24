<?php

namespace Tests\Unit\Entity;

use PHPUnit\Framework\TestCase;
use Ksfraser\WarrantyManagement\Entity\WarrantyLiability;

class WarrantyLiabilityTest extends TestCase
{
    public function testCreateLiability(): void
    {
        $liability = new WarrantyLiability([
            'sale_id' => 1,
            'warranty_product_id' => 1,
            'liability_amount' => 100,
            'account_id' => 'D001',
        ]);
        
        $this->assertEquals(1, $liability->getSaleId());
        $this->assertEquals(100, $liability->getLiabilityAmount());
        $this->assertEquals('Active', $liability->getStatus());
    }

    public function testIsActive(): void
    {
        $liability = new WarrantyLiability(['status' => 'Active']);
        $this->assertTrue($liability->isActive());
        $this->assertFalse($liability->isExpired());
    }

    public function testIsExpired(): void
    {
        $liability = new WarrantyLiability(['status' => 'Expired']);
        $this->assertFalse($liability->isActive());
        $this->assertTrue($liability->isExpired());
    }

    public function testToArray(): void
    {
        $liability = new WarrantyLiability([
            'sale_id' => 1,
            'liability_amount' => 50,
        ]);
        
        $arr = $liability->toArray();
        
        $this->assertIsArray($arr);
        $this->assertEquals(1, $arr['sale_id']);
    }
}