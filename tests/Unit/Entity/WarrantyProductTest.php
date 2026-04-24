<?php

namespace Tests\Unit\Entity;

use PHPUnit\Framework\TestCase;
use Ksfraser\WarrantyManagement\Entity\WarrantyProduct;

class WarrantyProductTest extends TestCase
{
    public function testCreateProduct(): void
    {
        $product = new WarrantyProduct([
            'sku_id' => 'SKU-001',
            'provider_type' => 'Manufacturer',
            'provider_name' => 'Acme Corp',
            'term_type' => 'Fixed',
            'term_months' => 24,
        ]);
        
        $this->assertEquals('SKU-001', $product->getSkuId());
        $this->assertEquals('Manufacturer', $product->getProviderType());
        $this->assertEquals('Fixed', $product->getTermType());
        $this->assertEquals(24, $product->getTermMonths());
    }

    public function testFixedTerm(): void
    {
        $product = new WarrantyProduct(['term_type' => 'Fixed']);
        $this->assertTrue($product->isFixed());
        $this->assertFalse($product->isAmortized());
    }

    public function testAmortizedTerm(): void
    {
        $product = new WarrantyProduct(['term_type' => 'Amortized']);
        $this->assertFalse($product->isFixed());
        $this->assertTrue($product->isAmortized());
    }

    public function testToArray(): void
    {
        $product = new WarrantyProduct([
            'sku_id' => 'SKU-001',
            'term_months' => 12,
        ]);
        
        $arr = $product->toArray();
        
        $this->assertIsArray($arr);
        $this->assertEquals('SKU-001', $arr['sku_id']);
    }
}