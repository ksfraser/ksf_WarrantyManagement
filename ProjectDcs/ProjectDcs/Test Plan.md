# Warranty Management Module - Test Plan

## Document Information

| Field | Value |
|-------|-------|
| Document Title | Test Plan |
| Module | ksf_WarrantyManagement |
| Version | 1.0.0 |
| Author | KSF Development Team |
| Last Updated | May 2026 |

---

## 1. Test Overview

### 1.1 Test Objectives

The test plan establishes the verification approach for the Warranty Management module, ensuring all functional requirements are met and the system operates correctly under various conditions.

### 1.2 Test Scope

**In Scope:**
- Entity classes (WarrantyProduct, WarrantyLiability, WarrantyRMA)
- WarrantyService operations
- Event dispatching
- Amortized value calculations
- Validation logic

**Out of Scope:**
- FrontAccounting database integration (platform adapter)
- UI components (separate module)
- Integration with external systems (future)

---

## 2. Test Strategy

### 2.1 Test Levels

| Level | Description | Target Coverage |
|-------|-------------|----------------|
| Unit Testing | Individual classes and methods | 100% |
| Integration Testing | Service layer and event handling | 90% |
| System Testing | End-to-end workflows | Key scenarios |

### 2.2 Test Approach

- **TDD Workflow**: Red-Green-Refactor
- **Assertion-based testing**: Clear pass/fail criteria
- **Mocking**: External dependencies mocked in unit tests

---

## 3. Unit Test Cases

### 3.1 WarrantyProduct Entity Tests

#### TC-WP-001: Create WarrantyProduct with valid data

**Test ID:** TC-WP-001  
**Requirement:** FR-WP-001  
**Priority:** High

**Test Data:**
```php
$data = [
    'sku_id' => 'WARR-PRO-001',
    'provider_type' => 'Manufacturer',
    'provider_name' => 'Acme Corp',
    'term_type' => 'Fixed',
    'term_months' => 12,
    'coverage_details' => ['labor', 'parts'],
    'cost_to_provide' => 50.00,
    'max_claims' => 3,
    'max_value_per_claim' => 500.00,
];
```

**Steps:**
1. Create WarrantyProduct with data
2. Assert all fields match input
3. Assert id is null (not persisted)
4. Assert createdAt/updatedAt are set

**Expected Result:** Product created with all fields correctly set

**Pass Criteria:** All assertions pass

---

#### TC-WP-002: WarrantyProduct defaults

**Test ID:** TC-WP-002  
**Priority:** Medium

**Test Data:**
```php
$data = ['sku_id' => 'WARR-DEFAULT'];
```

**Steps:**
1. Create WarrantyProduct with minimal data
2. Assert defaults applied:
   - provider_type = 'Manufacturer'
   - term_type = 'Fixed'
   - term_months = 12
   - max_claims = 1
   - cost_to_provide = 0
   - max_value_per_claim = 0

**Expected Result:** Default values correctly applied

**Pass Criteria:** All defaults match constants

---

#### TC-WP-003: WarrantyProduct toArray

**Test ID:** TC-WP-003  
**Priority:** Medium

**Steps:**
1. Create WarrantyProduct
2. Call toArray()
3. Assert returned array has all fields
4. Assert dates formatted as 'Y-m-d H:i:s'

**Expected Result:** Complete array representation

---

#### TC-WP-004: Term type checks

**Test ID:** TC-WP-004  
**Priority:** Low

**Test Data:**
```php
$data1 = ['sku_id' => 'FIXED', 'term_type' => 'Fixed'];
$data2 = ['sku_id' => 'AMORT', 'term_type' => 'Amortized'];
```

**Steps:**
1. Create fixed term product
2. Assert isFixed() = true, isAmortized() = false
3. Create amortized term product
4. Assert isFixed() = false, isAmortized() = true

**Expected Result:** Correct term type detection

---

### 3.2 WarrantyLiability Entity Tests

#### TC-WL-001: Create WarrantyLiability with auto-expiration

**Test ID:** TC-WL-001  
**Requirement:** FR-WL-001  
**Priority:** High

**Test Data:**
```php
$data = [
    'sale_id' => 1001,
    'sale_item_id' => 2001,
    'warranty_product_id' => 1,
    'activation_date' => '2026-05-01',
    'term_months' => 12,
];
```

**Steps:**
1. Create WarrantyLiability with data
2. Assert activation_date = '2026-05-01'
3. Assert expiration_date = '2027-05-01' (12 months later)
4. Assert status = 'Active'

**Expected Result:** Expiration calculated correctly from term_months

**Pass Criteria:** Date arithmetic correct

---

#### TC-WL-002: Calculate amortized value - full term

**Test ID:** TC-WL-002  
**Requirement:** FR-WL-004  
**Priority:** High

**Test Data:**
```php
$data = [
    'activation_date' => '2025-05-01',
    'expiration_date' => '2026-05-01', // 365 days total
    'liability_amount' => 365.00,
    'status' => 'Active',
];
```

**Assumption:** Current date is '2025-05-01' (day 0)

**Steps:**
1. Create WarrantyLiability
2. Call calculateAmortizedValue()
3. Assert value = 365.00 (100% remaining)

**Expected Result:** Full value returned at start

---

#### TC-WL-003: Calculate amortized value - half term

**Test ID:** TC-WL-003  
**Requirement:** FR-WL-004  
**Priority:** High

**Test Data:**
```php
$activation = '2025-05-01';
$expiration = '2025-11-01'; // 184 days total
```

**Assumption:** Current date is '2025-08-01' (92 days elapsed)

**Steps:**
1. Create WarrantyLiability
2. Call calculateAmortizedValue()
3. Calculate expected: 365 × (1 - 92/184) ≈ 182.50

**Expected Result:** Approximately 50% value remaining

**Pass Criteria:** Value within 0.01 of expected

---

#### TC-WL-004: Calculate amortized value - expired

**Test ID:** TC-WL-004  
**Priority:** High

**Assumption:** Current date is '2026-05-02' (after expiration)

**Steps:**
1. Create WarrantyLiability
2. Call calculateAmortizedValue()
3. Assert value = 0 (minimum floor)

**Expected Result:** Zero returned for expired warranty

---

#### TC-WL-005: Status checks

**Test ID:** TC-WL-005  
**Priority:** Medium

**Test Data:**
```php
$data1 = ['sale_id' => 1, 'warranty_product_id' => 1, 'status' => 'Active'];
$data2 = ['sale_id' => 2, 'warranty_product_id' => 1, 'status' => 'Expired'];
```

**Steps:**
1. Create active liability, assert isActive() = true, isExpired() = false
2. Create expired liability, assert isActive() = false, isExpired() = true

**Expected Result:** Status methods work correctly

---

#### TC-WL-006: Liability toArray

**Test ID:** TC-WL-006  
**Priority:** Low

**Steps:**
1. Create WarrantyLiability
2. Call toArray()
3. Assert all fields present
4. Assert dates properly formatted

**Expected Result:** Complete serializable array

---

### 3.3 WarrantyRMA Entity Tests

#### TC-RMA-001: Create RMA with auto-number generation

**Test ID:** TC-RMA-001  
**Requirement:** FR-RMA-001  
**Priority:** High

**Test Data:**
```php
$data = [
    'ticket_id' => 5001,
    'warranty_liability_id' => 1,
    'return_type' => 'Repair',
];
```

**Steps:**
1. Create WarrantyRMA with data
2. Assert rmaNumber matches pattern: RMA-YYYYMMDD-XXXXXX
3. Assert status = 'Pending'
4. Assert return_type = 'Repair'

**Expected Result:** Unique RMA number generated

**Pass Criteria:** Regex match RMA-\d{8}-[a-f0-9]{6}

---

#### TC-RMA-002: Approve RMA

**Test ID:** TC-RMA-002  
**Requirement:** FR-RMA-002  
**Priority:** High

**Steps:**
1. Create WarrantyRMA
2. Call approve('manager@company.com')
3. Assert status = 'Approved'
4. Assert authorizationDate is set
5. Assert authorizedBy = 'manager@company.com'

**Expected Result:** RMA approved with audit trail

---

#### TC-RMA-003: Reject RMA

**Test ID:** TC-RMA-003  
**Requirement:** FR-RMA-003  
**Priority:** High

**Steps:**
1. Create WarrantyRMA
2. Call reject('manager@company.com', 'Customer damage not covered')
3. Assert status = 'Rejected'
4. Assert resolution = 'Customer damage not covered'
5. Assert authorizedBy = 'manager@company.com'

**Expected Result:** RMA rejected with reason recorded

---

#### TC-RMA-004: Status check methods

**Test ID:** TC-RMA-004  
**Priority:** Medium

**Test Data:**
```php
$data1 = ['warranty_liability_id' => 1, 'authorization_status' => 'Pending'];
$data2 = ['warranty_liability_id' => 2, 'authorization_status' => 'Approved'];
$data3 = ['warranty_liability_id' => 3, 'authorization_status' => 'Rejected'];
```

**Steps:**
1. Create pending RMA, assert isPending() = true
2. Create approved RMA, assert isApproved() = true
3. Create rejected RMA, assert isRejected() = true

**Expected Result:** Status methods correctly identify state

---

### 3.4 WarrantyService Tests

#### TC-SV-001: Create product and retrieve

**Test ID:** TC-SV-001  
**Requirement:** FR-WP-001, FR-WP-002  
**Priority:** High

**Steps:**
1. Create WarrantyService
2. Call createProduct with data
3. Assert returned product has ID
4. Call getProduct with ID
5. Assert retrieved product matches created

**Expected Result:** Product round-trip successful

---

#### TC-SV-002: Create liability from product

**Test ID:** TC-SV-002  
**Requirement:** FR-WL-001  
**Priority:** High

**Steps:**
1. Create product first
2. Call createLiability with sale_id and warranty_product_id
3. Assert liability created with:
   - Correct sale_id
   - term_months copied from product
   - liability_amount copied from product

**Expected Result:** Liability inherits product configuration

---

#### TC-SV-003: Validate valid claim

**Test ID:** TC-SV-003  
**Requirement:** FR-CP-001  
**Priority:** High

**Steps:**
1. Create active liability with max_value_per_claim = 500
2. Call validateClaim with claimAmount = 300
3. Assert result['valid'] = true
4. Assert result contains product and liability

**Expected Result:** Valid claim accepted

---

#### TC-SV-004: Validate claim exceeding maximum

**Test ID:** TC-SV-004  
**Requirement:** FR-CP-001  
**Priority:** High

**Steps:**
1. Create active liability with max_value_per_claim = 500
2. Call validateClaim with claimAmount = 600
3. Assert result['valid'] = false
4. Assert result['reason'] contains 'exceeds maximum'

**Expected Result:** Invalid claim rejected

---

#### TC-SV-005: Validate expired warranty

**Test ID:** TC-SV-005  
**Priority:** High

**Steps:**
1. Create expired liability (status = 'Expired')
2. Call validateClaim with any amount
3. Assert result['valid'] = false
4. Assert result['reason'] contains 'not active'

**Expected Result:** Expired warranty cannot claim

---

#### TC-SV-006: Create and approve RMA

**Test ID:** TC-SV-006  
**Requirement:** FR-RMA-001, FR-RMA-002  
**Priority:** High

**Steps:**
1. Create liability
2. Call createRMA
3. Assert RMA status = 'Pending'
4. Call approveRMA with authorizedBy
5. Assert RMA status = 'Approved'
6. Assert authorizationDate set

**Expected Result:** RMA workflow complete

---

#### TC-SV-007: Create and reject RMA

**Test ID:** TC-SV-007  
**Requirement:** FR-RMA-001, FR-RMA-003  
**Priority:** High

**Steps:**
1. Create RMA
2. Call rejectRMA with reason
3. Assert status = 'Rejected'
4. Assert resolution = provided reason

**Expected Result:** RMA rejection with documentation

---

#### TC-SV-008: Event dispatching

**Test ID:** TC-SV-008  
**Requirement:** FR-EV-001  
**Priority:** Medium

**Steps:**
1. Create service with mock EventDispatcher
2. Create product
3. Assert dispatch called with 'warranty.product.created'
4. Create liability
5. Assert dispatch called with 'warranty.created'
6. Approve RMA
7. Assert dispatch called with 'rma.approved' and 'warranty.claim_approved'

**Expected Result:** Events dispatched at correct points

---

#### TC-SV-009: Get liabilities by account

**Test ID:** TC-SV-009  
**Priority:** Medium

**Steps:**
1. Create liabilities for account 'ACC001'
2. Create liability for account 'ACC002'
3. Call getLiabilitiesByAccount('ACC001')
4. Assert only ACC001 liabilities returned
5. Assert count = 2

**Expected Result:** Account filtering works

---

#### TC-SV-010: Get RMAs by ticket

**Test ID:** TC-SV-010  
**Priority:** Medium

**Steps:**
1. Create RMA with ticket_id = 100
2. Create RMA with ticket_id = 200
3. Call getRMAsByTicket(100)
4. Assert only ticket 100 RMAs returned

**Expected Result:** Ticket filtering works

---

### 3.5 Event Tests

#### TC-EV-001: Event implements StoppableEventInterface

**Test ID:** TC-EV-001  
**Priority:** Low

**Steps:**
1. Create WarrantyEvent
2. Assert instanceof StoppableEventInterface
3. Assert isPropagationStopped() = false initially
4. Call stopPropagation()
5. Assert isPropagationStopped() = true

**Expected Result:** Event propagation control works

---

## 4. Integration Test Cases

### 4.1 Event Subscriber Integration

#### ITC-001: Notification on RMA approval

**Test ID:** ITC-001  
**Priority:** Medium

**Pre-conditions:**
- Event dispatcher configured
- Notification subscriber registered

**Steps:**
1. Create RMA
2. Approve RMA
3. Assert notification dispatched

**Expected Result:** Event triggers subscriber

---

### 4.2 Service Integration

#### ITC-002: Full warranty lifecycle

**Test ID:** ITC-002  
**Priority:** High

**Steps:**
1. Create warranty product
2. Create liability from sale
3. Validate claim
4. Create RMA
5. Approve RMA
6. Assert all state transitions correct

**Expected Result:** End-to-end workflow functional

---

## 5. Test Data

### 5.1 Standard Test Data

| Data Set | Description | Usage |
|----------|-------------|-------|
| STD-001 | Manufacturer fixed 12-month warranty | Default test case |
| STD-002 | Wholesaler amortized 24-month warranty | Amortization tests |
| STD-003 | Retailer fixed 6-month warranty | Short-term tests |
| STD-004 | Expired warranty (past expiration) | Expiry tests |
| STD-005 | Maximum claims reached | Claim limit tests |

### 5.2 Edge Case Data

| Data Set | Description | Usage |
|----------|-------------|-------|
| EDC-001 | Zero cost warranty | Zero value tests |
| EDC-002 | Unlimited claim value (0 = unlimited) | Unlimited tests |
| EDC-003 | Day-old warranty (1 day old) | Recent activation |
| EDC-004 | Day-before expiration | Near-expiry tests |

---

## 6. Test Environment

### 6.1 Requirements

- PHP 8.0+
- PHPUnit 9.0+
- Mockery for mocking

### 6.2 Test Configuration

```xml
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="tests/bootstrap.php"
         colors="true">
    <testsuites>
        <testsuite name="Unit">
            <directory>tests/Unit</directory>
        </testsuite>
        <testsuite name="Integration">
            <directory>tests/Integration</directory>
        </testsuite>
    </testsuites>
</phpunit>
```

---

## 7. Test Execution

### 7.1 Running Tests

```bash
# Run all tests
./vendor/bin/phpunit

# Run unit tests only
./vendor/bin/phpunit --testsuite Unit

# Run specific test class
./vendor/bin/phpunit tests/Unit/Entity/WarrantyProductTest.php

# Run with coverage
./vendor/bin/phpunit --coverage-html coverage
```

### 7.2 CI Integration

Tests should run on every push to the repository. PRs require all tests passing before merge.

---

## 8. Traceability Matrix

| Requirement | Test Case(s) | Status |
|------------|--------------|--------|
| FR-WP-001 | TC-WP-001, TC-SV-001 | Ready |
| FR-WP-002 | TC-WP-003, TC-SV-001 | Ready |
| FR-WL-001 | TC-WL-001, TC-SV-002 | Ready |
| FR-WL-004 | TC-WL-002, TC-WL-003, TC-WL-004 | Ready |
| FR-CP-001 | TC-SV-003, TC-SV-004, TC-SV-005 | Ready |
| FR-RMA-001 | TC-RMA-001, TC-SV-006 | Ready |
| FR-RMA-002 | TC-RMA-002, TC-SV-006 | Ready |
| FR-RMA-003 | TC-RMA-003, TC-SV-007 | Ready |
| FR-EV-001 | TC-SV-008, TC-EV-001 | Ready |

---

## 9. Revision History

| Version | Date | Author | Changes |
|---------|------|--------|---------|
| 1.0.0 | May 2026 | KSF Development Team | Initial test plan |