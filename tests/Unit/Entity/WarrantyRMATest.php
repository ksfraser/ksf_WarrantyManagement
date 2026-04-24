<?php

namespace Tests\Unit\Entity;

use PHPUnit\Framework\TestCase;
use Ksfraser\WarrantyManagement\Entity\WarrantyRMA;

class WarrantyRMATest extends TestCase
{
    public function testCreateRMA(): void
    {
        $rma = new WarrantyRMA([
            'ticket_id' => 1,
            'warranty_liability_id' => 1,
            'return_type' => 'Replace',
        ]);
        
        $this->assertEquals(1, $rma->getTicketId());
        $this->assertEquals(1, $rma->getWarrantyLiabilityId());
        $this->assertEquals('Replace', $rma->getReturnType());
        $this->assertEquals('Pending', $rma->getAuthorizationStatus());
    }

    public function testIsPending(): void
    {
        $rma = new WarrantyRMA(['authorization_status' => 'Pending']);
        $this->assertTrue($rma->isPending());
        $this->assertFalse($rma->isApproved());
        $this->assertFalse($rma->isRejected());
    }

    public function testApprove(): void
    {
        $rma = new WarrantyRMA(['ticket_id' => 1]);
        $rma->approve('admin');
        
        $this->assertTrue($rma->isApproved());
        $this->assertNotNull($rma->getAuthorizationDate());
    }

    public function testReject(): void
    {
        $rma = new WarrantyRMA(['ticket_id' => 1]);
        $rma->reject('admin', 'Out of warranty period');
        
        $this->assertTrue($rma->isRejected());
        $this->assertEquals('Out of warranty period', $rma->getResolution());
    }

    public function testRmaNumberFormat(): void
    {
        $rma = new WarrantyRMA(['ticket_id' => 1]);
        
        $this->assertStringStartsWith('RMA-', $rma->getRmaNumber());
    }
}