# Warranty Management Module - Architecture

## Document Information

| Field | Value |
|-------|-------|
| Document Title | Technical Architecture Specification |
| Module | ksf_WarrantyManagement |
| Version | 1.0.0 |
| Author | KSF Development Team |
| Last Updated | 2026-05-24 |

---

## 1. Architecture Overview

### 1.1 Design Philosophy

The Warranty Management module follows the **Business Logic + Platform Adapters** architectural pattern as defined in the KSF Development Standards. Business logic is isolated in platform-agnostic classes within `src/Ksfraser/WarrantyManagement/`, enabling reuse across multiple platforms (FrontAccounting, WordPress, API integrations).

### 1.2 Module Structure

```
ksf_WarrantyManagement/
├── src/
│   └── Ksfraser/
│       └── WarrantyManagement/
│           ├── Entity/
│           │   ├── WarrantyProduct.php
│           │   ├── WarrantyLiability.php
│           │   └── WarrantyRMA.php
│           ├── Service/
│           │   └── WarrantyService.php
│           └── Events/
│               └── WarrantyEvent.php
├── tests/
│   └── Unit/
│       └── Entity/
├── composer.json
└── ProjectDcs/
    └── ProjectDcs/
```

### 1.3 Namespace Convention

```php
namespace Ksfraser\WarrantyManagement\{Entity,Service,Events};
```

All classes reside under the generic `Ksfraser\{Module}` namespace, following the convention:

- `Ksfraser\WarrantyManagement` → Business logic
- `Ksfraser\FA\WarrantyManagement` → FrontAccounting adapter (when applicable)
- `Ksfraser\WP\WarrantyManagement` → WordPress adapter (when applicable)

---

## 2. Class Architecture

### 2.1 Entity Classes

#### 2.1.1 WarrantyProduct

Represents a warranty product definition that can be applied to sales items.

```php
namespace Ksfraser\WarrantyManagement\Entity;

class WarrantyProduct
{
    private ?int $id;
    private string $skuId;
    private string $providerType;           // Manufacturer, Wholesaler, Retailer
    private string $providerName;
    private string $termType;               // Fixed, Amortized
    private int $termMonths;
    private array $coverageDetails;
    private float $costToProvide;
    private int $maxClaims;
    private float $maxValuePerClaim;
    private \DateTime $createdAt;
    private \DateTime $updatedAt;
}
```

**Constants:**
- `PROVIDER_MANUFACTURER`, `PROVIDER_WHOLESALER`, `PROVIDER_RETAILER`
- `TERM_FIXED`, `TERM_AMORTIZED`

**Key Methods:**
- `isFixed(): bool` - Check if warranty has fixed term
- `isAmortized(): bool` - Check if warranty is amortized
- `toArray(): array` - Export for storage/serialization

#### 2.1.2 WarrantyLiability

Represents an active warranty liability created from a sale.

```php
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
    private string $status;                  // Active, Expired, Used, Transferred
    private ?string $accountId;
    private ?int $contactId;
    private \DateTime $createdAt;
    private \DateTime $updatedAt;
}
```

**Constants:**
- `STATUS_ACTIVE`, `STATUS_EXPIRED`, `STATUS_USED`, `STATUS_TRANSFERRED`

**Key Methods:**
- `isActive(): bool` - Check if warranty is currently active
- `isExpired(): bool` - Check if warranty has expired
- `calculateAmortizedValue(): float` - Compute remaining liability value
- `toArray(): array` - Export for storage/serialization

#### 2.1.3 WarrantyRMA

Represents a Return Merchandise Authorization for warranty claims.

```php
namespace Ksfraser\WarrantyManagement\Entity;

class WarrantyRMA
{
    private ?int $id;
    private string $rmaNumber;
    private int $ticketId;
    private int $warrantyLiabilityId;
    private string $returnType;              // Repair, Replace, Refund
    private string $authorizationStatus;    // Pending, Approved, Rejected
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
}
```

**Constants:**
- `TYPE_REPAIR`, `TYPE_REPLACE`, `TYPE_REFUND`
- `STATUS_PENDING`, `STATUS_APPROVED`, `STATUS_REJECTED`

**Key Methods:**
- `isPending(): bool`
- `isApproved(): bool`
- `isRejected(): bool`
- `approve(string $authorizedBy): void`
- `reject(string $authorizedBy, ?string $reason = null): void`
- `toArray(): array`

### 2.2 Service Layer

#### 2.2.1 WarrantyService

The central service class orchestrating warranty operations.

```php
namespace Ksfraser\WarrantyManagement\Service;

use Ksfraser\WarrantyManagement\Entity\WarrantyProduct;
use Ksfraser\WarrantyManagement\Entity\WarrantyLiability;
use Ksfraser\WarrantyManagement\Entity\WarrantyRMA;
use Psr\EventDispatcher\EventDispatcherInterface;

class WarrantyService
{
    private ?EventDispatcherInterface $eventDispatcher;
    private array $productRepository;
    private array $liabilityRepository;
    private array $rmaRepository;
    
    public function createProduct(array $data): WarrantyProduct;
    public function createLiability(array $data): WarrantyLiability;
    public function validateClaim(int $liabilityId, float $claimAmount): array;
    public function createRMA(array $data): WarrantyRMA;
    public function approveRMA(int $rmaId, string $authorizedBy): ?WarrantyRMA;
    public function rejectRMA(int $rmaId, string $authorizedBy, ?string $reason = null): ?WarrantyRMA;
    
    // Repository accessors
    public function getProduct(int $id): ?WarrantyProduct;
    public function getLiability(int $id): ?WarrantyLiability;
    public function getRMA(int $id): ?WarrantyRMA;
    public function getLiabilitiesByAccount(?string $accountId): array;
    public function getRMAsByTicket(int $ticketId): array;
}
```

### 2.3 Event System

#### 2.3.1 WarrantyEvent

Implements PSR-14 `StoppableEventInterface` for domain event dispatching.

```php
namespace Ksfraser\WarrantyManagement\Events;

use Psr\EventDispatcher\StoppableEventInterface;

class WarrantyEvent implements StoppableEventInterface
{
    private string $name;
    private $data;
    private bool $propagationStopped = false;
    
    public function getName(): string;
    public function getData();
    public function isPropagationStopped(): bool;
    public function stopPropagation(): void;
}
```

#### 2.3.2 Dispatched Events

| Event Name | Trigger | Data |
|------------|---------|------|
| `warranty.product.created` | New warranty product created | `product` |
| `warranty.created` | Liability created | `liability`, `product` |
| `warranty.claim_approved` | RMA approved | `rma`, `authorized_by` |
| `rma.created` | RMA initiated | `rma` |
| `rma.approved` | RMA authorized | `rma`, `authorized_by` |
| `rma.rejected` | RMA denied | `rma`, `authorized_by`, `reason` |

---

## 3. Data Flow Architecture

### 3.1 Warranty Creation Flow

```
Sale Transaction
    │
    ▼
WarrantyService::createLiability()
    │
    ├── Lookup WarrantyProduct by SKU
    │
    ├── Create WarrantyLiability entity
    │   ├── Set expiration from term_months
    │   ├── Set liability_amount from product cost
    │   └── Initialize status = Active
    │
    ├── Store in liabilityRepository
    │
    ▼
Dispatch 'warranty.created' event
    │
    └── Event listeners (notifications, sync, etc.)
```

### 3.2 Claim Processing Flow

```
Customer Request
    │
    ▼
WarrantyService::validateClaim()
    │
    ├── Load WarrantyLiability
    │
    ├── Check isActive()
    │
    ├── Load WarrantyProduct
    │
    ├── Verify claimAmount <= maxValuePerClaim
    │
    └── Return validation result
            │
            ├── valid: true
            │       │
            │       ▼
            │   Create RMA Request
            │
            └── valid: false
                    │
                    ▼
                Return Reason
```

### 3.3 RMA Authorization Flow

```
RMA Request
    │
    ▼
WarrantyService::createRMA()
    │
    ├── Generate RMA number (RMA-YYYYMMDD-XXXXXX)
    │
    ├── Set status = Pending
    │
    ▼
Dispatch 'rma.created' event
    │
    ▼
Review by Warranty Manager
    │
    ├── Approve → WarrantyService::approveRMA()
    │           │
    │           ├── Set status = Approved
    │           ├── Record authorizedBy and date
    │           │
    │           └── Dispatch 'rma.approved', 'warranty.claim_approved'
    │
    └── Reject → WarrantyService::rejectRMA()
                │
                ├── Set status = Rejected
                ├── Record reason
                │
                └── Dispatch 'rma.rejected'
```

---

## 4. Database Schema

### 4.1 Tables

#### warranty_products

```sql
CREATE TABLE {PREFIX}warranty_products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sku_id VARCHAR(100) NOT NULL UNIQUE,
    provider_type ENUM('Manufacturer', 'Wholesaler', 'Retailer') DEFAULT 'Manufacturer',
    provider_name VARCHAR(255),
    term_type ENUM('Fixed', 'Amortized') DEFAULT 'Fixed',
    term_months INT DEFAULT 12,
    coverage_details JSON,
    cost_to_provide DECIMAL(10,2) DEFAULT 0,
    max_claims INT DEFAULT 1,
    max_value_per_claim DECIMAL(10,2) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

#### warranty_liabilities

```sql
CREATE TABLE {PREFIX}warranty_liabilities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL,
    sale_item_id INT,
    product_serial VARCHAR(100),
    warranty_product_id INT NOT NULL,
    activation_date DATE NOT NULL,
    expiration_date DATE,
    liability_amount DECIMAL(10,2) DEFAULT 0,
    current_value DECIMAL(10,2) DEFAULT 0,
    status ENUM('Active', 'Expired', 'Used', 'Transferred') DEFAULT 'Active',
    account_id VARCHAR(50),
    contact_id INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (warranty_product_id) REFERENCES {PREFIX}warranty_products(id),
    INDEX idx_sale_id (sale_id),
    INDEX idx_status (status),
    INDEX idx_expiration (expiration_date)
);
```

#### warranty_rmas

```sql
CREATE TABLE {PREFIX}warranty_rmas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rma_number VARCHAR(50) NOT NULL UNIQUE,
    ticket_id INT,
    warranty_liability_id INT NOT NULL,
    return_type ENUM('Repair', 'Replace', 'Refund') DEFAULT 'Repair',
    authorization_status ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
    authorization_date DATETIME,
    authorized_by VARCHAR(100),
    resolution TEXT,
    credit_note_id INT,
    return_shipping_info TEXT,
    debit_gl VARCHAR(50),
    account_id VARCHAR(50),
    contact_id INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (warranty_liability_id) REFERENCES {PREFIX}warranty_liabilities(id),
    INDEX idx_rma_number (rma_number),
    INDEX idx_status (authorization_status)
);
```

---

## 5. Integration Interfaces

### 5.1 Repository Interface Pattern

For future database adapter implementation:

```php
interface WarrantyProductRepositoryInterface
{
    public function findById(int $id): ?WarrantyProduct;
    public function findBySku(string $sku): ?WarrantyProduct;
    public function save(WarrantyProduct $product): void;
    public function delete(int $id): void;
}

interface WarrantyLiabilityRepositoryInterface
{
    public function findById(int $id): ?WarrantyLiability;
    public function findBySale(int $saleId): array;
    public function findActiveByAccount(string $accountId): array;
    public function save(WarrantyLiability $liability): void;
}

interface WarrantyRMARepositoryInterface
{
    public function findById(int $id): ?WarrantyRMA;
    public function findByTicket(int $ticketId): array;
    public function save(WarrantyRMA $rma): void;
}
```

### 5.2 Event Listener Interface

```php
interface WarrantyEventSubscriberInterface
{
    public static function getSubscribedEvents(): array;
}
```

Example subscriber registration:
```php
return [
    'warranty.created' => ['onWarrantyCreated', 0],
    'rma.approved' => ['onRMAApproved', 0],
];
```

---

## 6. Class Diagram

```
┌─────────────────────────────────────────────────────────────────┐
│                     WarrantyManagement Module                    │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  ┌─────────────────────┐       ┌─────────────────────────────┐  │
│  │  WarrantyProduct    │       │     WarrantyService         │  │
│  ├─────────────────────┤       ├─────────────────────────────┤  │
│  │ -id                 │       │ -eventDispatcher           │  │
│  │ -skuId              │──────▶│ -productRepository[]       │  │
│  │ -providerType       │       │ -liabilityRepository[]      │  │
│  │ -termType           │       │ -rmaRepository[]            │  │
│  │ -termMonths         │       ├─────────────────────────────┤  │
│  │ -costToProvide      │       │ +createProduct()            │  │
│  │ -maxClaims          │       │ +createLiability()          │  │
│  │ -maxValuePerClaim   │       │ +validateClaim()           │  │
│  └─────────────────────┘       │ +createRMA()                │  │
│           │                    │ +approveRMA()               │  │
│           │                    │ +rejectRMA()                 │  │
│           ▼                    └──────────┬──────────────────┘  │
│  ┌─────────────────────┐                │                      │
│  │ WarrantyLiability   │                ▼                      │
│  ├─────────────────────┤       ┌─────────────────────────────┐│
│  │ -saleId             │◀──────│    WarrantyEvent            ││
│  │ -productSerial      │       ├─────────────────────────────┤  │
│  │ -activationDate     │       │ -name                       │  │
│  │ -expirationDate     │       │ -data                       │  │
│  │ -liabilityAmount    │       │ -propagationStopped         │  │
│  │ -currentValue       │       └─────────────────────────────┘  │
│  │ -status             │                                        │
│  └──────────┬──────────┘                                        │
│             │                                                   │
│             ▼                                                   │
│  ┌─────────────────────┐                                       │
│  │    WarrantyRMA      │                                       │
│  ├─────────────────────┤                                       │
│  │ -rmaNumber          │                                       │
│  │ -ticketId          │                                       │
│  │ -returnType         │                                       │
│  │ -authorizationStatus│                                      │
│  │ -resolution         │                                       │
│  └─────────────────────┘                                       │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
```

---

## 7. Dependencies

### 7.1 External Dependencies

| Package | Version | Purpose |
|---------|---------|---------|
| `psr/event-dispatcher` | ^1.0 | Event dispatcher interfaces |
| `ksfraser/traits` | latest | Reusable trait library |
| `ksfraser/exceptions` | latest | Exception hierarchy |

### 7.2 Internal Dependencies

| Module | Integration Type |
|--------|------------------|
| `ksf_WarrantyManagement_UI` | Presentation adapter |
| `ksf_FA_WarrantyManagement` | FrontAccounting adapter (if exists) |
| `ksf_CRM` | Customer data access |
| `ksf_Service` | Support ticket integration |

---

## 8. Error Handling

### 8.1 Exception Hierarchy

```
\Exception
└── Ksfraser\Exceptions\Domain\WarrantyException
    ├── WarrantyProductNotFoundException
    ├── WarrantyLiabilityNotFoundException
    ├── WarrantyExpiredException
    ├── WarrantyClaimLimitExceededException
    └── RMANotFoundException
```

### 8.2 Validation Rules

| Field | Rule | Error |
|-------|------|-------|
| SKU | Required, unique | `warranty.product.sku.required` |
| Term Months | > 0 | `warranty.term.months.invalid` |
| Max Claims | >= 0 | `warranty.max.claims.invalid` |
| Claim Amount | >= 0 | `warranty.claim.amount.invalid` |

---

## 9. Security Considerations

### 9.1 Data Access Control

- All warranty data associated with customer accounts
- RMA authorization requires appropriate role permissions
- Audit trail for all state changes

### 9.2 Input Validation

- All inputs sanitized before storage
- SQL injection prevention via parameterized queries
- XSS prevention via output escaping

---

## 10. RBAC Integration (ksfraser/rbac)

### 10.1 Module Registration

ksf_WarrantyManagement registers with ksfraser/rbac:
- record_types: 'warranty_product', 'warranty_liability', 'warranty_rma'
- projections: 'public' (basic product/claim info), 'full' (all fields including cost, provider, coverage details)
- allow_invite: false
- children: warranty_liability (child of warranty_product), warranty_rma (child of warranty_liability)

### 10.2 Entity Projections

| Entity | PUBLIC Fields | FULL Fields |
|--------|---------------|-------------|
| WarrantyProduct | sku_id, provider_name, term_type, term_months, status | + cost_to_provide, max_claims, max_value_per_claim, coverage_details |
| WarrantyLiability | sale_id, product_serial, activation_date, status | + liability_amount, current_value, account_id, contact_id |
| WarrantyRMA | rma_number, return_type, authorization_status | + resolution, credit_note_id, return_shipping_info, debit_gl |

### 10.3 Access Model

- **Service Manager**: FULL access to all warranty products, liabilities, and RMAs
- **Technician**: FULL access to assigned RMAs, PUBLIC to warranty products and liabilities
- **Sales**: PUBLIC view of warranty products only

### 10.4 SQL Enforcement

All warranty entity queries MUST JOIN against 0_rbac_record_access:
```sql
JOIN 0_rbac_record_access ra
  ON ra.record_id    = w.id
 AND ra.record_type  = :recordType
 AND ra.module       = 'warranty_management'
 AND ra.inactive     = 0
 AND ra.can_view     = 1
JOIN 0_rbac_team_members tm
  ON tm.team_id  = ra.team_id
 AND tm.user_id  = :currentUserId
 AND tm.inactive = 0
```

### 10.5 Access Inheritance

When a team is granted access to a warranty_product:
- Access cascades to warranty_liabilities (inherit parent caps)
- Access cascades to warranty_rmas (inherit parent caps)

When a team is granted access to a warranty_liability:
- Access cascades to warranty_rmas under that liability (inherit parent caps)

### 10.6 Contract Linkage for Visibility

Warranty data linked to contracts may inherit visibility via module-specific query-level rules. This is NOT automatic RBAC inheritance — it's implemented as a business rule in the repository layer. Service Managers see all records regardless of contract linkage.

### 10.7 Soft Delete

- warranty_liability records use soft delete (status = 'Expired' or liability-level flag)
- warranty_rma records use soft delete after resolution
- warranty_product records are deprecated (not hard-deleted) when liabilities exist
- Deleted/deprecated records gated by can_view_deleted type-level permission

---

## 11. Revision History

| Version | Date | Author | Changes |
|---------|------|--------|---------|
| 1.0.0 | May 2026 | KSF Development Team | Initial specification |