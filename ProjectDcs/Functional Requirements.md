# Warranty Management Module - Functional Requirements

## Document Information

| Field | Value |
|-------|-------|
| Document Title | Functional Requirements Specification |
| Module | ksf_WarrantyManagement |
| Version | 1.0.0 |
| Author | KSF Development Team |
| Last Updated | 2026-05-24 |

---

## 1. Introduction

### 1.1 Purpose

This document specifies the functional requirements for the Warranty Management module. These requirements define the behavior and features of the system from a business perspective, providing the foundation for design, development, and testing.

### 1.2 Scope

The functional requirements cover all warranty-related operations including product definition, liability tracking, claims processing, and RMA management.

---

## 2. Functional Requirements

### 2.1 Warranty Product Management

#### FR-WP-001: Create Warranty Product

**Description:** The system shall allow creation of warranty product definitions.

**Pre-conditions:**
- User has appropriate permissions
- Valid warranty product data provided

**Post-conditions:**
- Warranty product created with unique ID
- Product stored in repository

**Input Fields:**
| Field | Type | Required | Validation |
|-------|------|----------|------------|
| sku_id | string | Yes | Max 100 chars, unique |
| provider_type | enum | Yes | Manufacturer, Wholesaler, Retailer |
| provider_name | string | No | Max 255 chars |
| term_type | enum | Yes | Fixed, Amortized |
| term_months | integer | Yes | > 0 |
| coverage_details | array | No | Valid JSON |
| cost_to_provide | decimal | Yes | >= 0 |
| max_claims | integer | Yes | >= 0 |
| max_value_per_claim | decimal | Yes | >= 0 |

**Business Rules:**
- `sku_id` must be unique across all warranty products
- Default term type is Fixed
- Default term months is 12
- Default max claims is 1
- Default max value per claim is 0 (unlimited)

**Output:**
- Created WarrantyProduct entity
- `warranty.product.created` event dispatched

---

#### FR-WP-002: Retrieve Warranty Product

**Description:** The system shall allow retrieval of warranty products by ID or SKU.

**Pre-conditions:**
- Product exists in repository

**Post-conditions:**
- Product data returned

**Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| id | integer | No | Product ID |
| sku_id | string | No | Product SKU |

**Business Rules:**
- At least one parameter must be provided
- If both provided, ID takes precedence

**Output:**
- WarrantyProduct entity or null

---

#### FR-WP-003: List All Warranty Products

**Description:** The system shall provide a list of all warranty products.

**Pre-conditions:**
- None

**Post-conditions:**
- Array of all products returned

**Output:**
- Array of WarrantyProduct entities

---

#### FR-WP-004: Update Warranty Product

**Description:** The system shall allow updates to warranty product definitions.

**Pre-conditions:**
- Product exists
- User has update permissions

**Post-conditions:**
- Product updated
- `updatedAt` timestamp modified

**Business Rules:**
- Cannot update if active liabilities exist (flag for review)
- SKU cannot be changed if product is in use

---

#### FR-WP-005: Delete Warranty Product

**Description:** The system shall allow deletion of warranty products.

**Pre-conditions:**
- No active liabilities reference this product
- User has delete permissions

**Post-conditions:**
- Product removed from repository

**Business Rules:**
- Hard delete if no liabilities
- Soft delete (deprecation) if liabilities exist

---

### 2.2 Warranty Liability Management

#### FR-WL-001: Create Warranty Liability

**Description:** The system shall create warranty liabilities linked to sales.

**Pre-conditions:**
- Warranty product exists
- Valid sale information provided

**Post-conditions:**
- Liability created with calculated expiration
- Status set to Active
- Event dispatched

**Input Fields:**
| Field | Type | Required | Validation |
|-------|------|----------|------------|
| sale_id | integer | Yes | > 0 |
| sale_item_id | integer | No | > 0 |
| product_serial | string | No | Max 100 chars |
| warranty_product_id | integer | Yes | Valid product ID |
| activation_date | date | Yes | Valid date |
| account_id | string | No | Max 50 chars |
| contact_id | integer | No | > 0 |

**Business Rules:**
- Expiration date calculated from activation_date + term_months
- Liability amount copied from warranty product cost
- Current value initialized to liability amount
- Status defaults to Active

**Output:**
- Created WarrantyLiability entity
- `warranty.created` event dispatched

---

#### FR-WL-002: Retrieve Warranty Liability

**Description:** The system shall retrieve warranty liabilities.

**Pre-conditions:**
- Liability exists

**Post-conditions:**
- Liability data returned

**Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| id | integer | Yes | Liability ID |

**Output:**
- WarrantyLiability entity or null

---

#### FR-WL-003: List Liabilities by Account

**Description:** The system shall list all warranty liabilities for an account.

**Pre-conditions:**
- Account ID provided

**Post-conditions:**
- Filtered list returned

**Output:**
- Array of WarrantyLiability entities

---

#### FR-WL-004: Calculate Amortized Value

**Description:** The system shall calculate current value for amortized warranties.

**Pre-conditions:**
- Liability status is Active
- Warranty product term type is Amortized

**Post-conditions:**
- Current value calculated

**Formula:**
```
Remaining Ratio = (Expiration Date - Current Date) / (Expiration Date - Activation Date)
Current Value = Liability Amount × Remaining Ratio
```

**Output:**
- Current value as decimal (minimum 0)

---

#### FR-WL-005: Update Liability Status

**Description:** The system shall update liability status.

**Pre-conditions:**
- Valid status transition

**Post-conditions:**
- Status updated

**Valid Transitions:**
| From | To |
|------|-----|
| Active | Expired |
| Active | Used |
| Active | Transferred |

**Business Rules:**
- Once Expired, Used, or Transferred, cannot revert to Active
- Used status when claim count reaches max_claims

---

### 2.3 Claims Processing

#### FR-CP-001: Validate Claim

**Description:** The system shall validate warranty claims against terms.

**Pre-conditions:**
- Liability ID provided
- Claim amount provided

**Post-conditions:**
- Validation result returned

**Validation Checks:**
1. Liability exists
2. Liability status is Active
3. Warranty product exists
4. Claim amount does not exceed max_value_per_claim

**Output:**
| Field | Type | Description |
|-------|------|-------------|
| valid | boolean | Claim is valid |
| reason | string | Reason if invalid |
| product | WarrantyProduct | Product details if valid |
| liability | WarrantyLiability | Liability details if valid |

---

#### FR-CP-002: Get Claim Count

**Description:** The system shall track and return claim count for a liability.

**Pre-conditions:**
- Liability ID provided

**Post-conditions:**
- Count of RMAs for this liability returned

**Output:**
- Integer count of processed claims

---

### 2.4 RMA Management

#### FR-RMA-001: Create RMA

**Description:** The system shall create return merchandise authorizations.

**Pre-conditions:**
- Valid warranty liability exists
- Support ticket exists (optional)

**Post-conditions:**
- RMA created with unique number
- Status set to Pending

**Input Fields:**
| Field | Type | Required | Validation |
|-------|------|----------|------------|
| ticket_id | integer | No | > 0 |
| warranty_liability_id | integer | Yes | Valid liability ID |
| return_type | enum | Yes | Repair, Replace, Refund |
| contact_id | integer | No | > 0 |

**Business Rules:**
- RMA number format: RMA-YYYYMMDD-XXXXXX
- Default return type is Repair
- Initial status is Pending

**Output:**
- Created WarrantyRMA entity
- `rma.created` event dispatched

---

#### FR-RMA-002: Approve RMA

**Description:** The system shall approve return merchandise authorizations.

**Pre-conditions:**
- RMA exists
- Status is Pending
- User has approval permissions

**Post-conditions:**
- Status changed to Approved
- Authorization date recorded
- Authorized by recorded

**Input:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| rma_id | integer | Yes | RMA ID |
| authorized_by | string | Yes | Approver identifier |

**Output:**
- Updated WarrantyRMA entity
- `rma.approved` event dispatched
- `warranty.claim_approved` event dispatched

---

#### FR-RMA-003: Reject RMA

**Description:** The system shall reject return merchandise authorizations.

**Pre-conditions:**
- RMA exists
- Status is Pending
- User has approval permissions

**Post-conditions:**
- Status changed to Rejected
- Rejection reason recorded
- Authorized by recorded

**Input:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| rma_id | integer | Yes | RMA ID |
| authorized_by | string | Yes | Rejector identifier |
| reason | string | No | Rejection reason |

**Output:**
- Updated WarrantyRMA entity
- `rma.rejected` event dispatched

---

#### FR-RMA-004: Get RMAs by Ticket

**Description:** The system shall retrieve all RMAs for a support ticket.

**Pre-conditions:**
- Ticket ID provided

**Post-conditions:**
- List of RMAs returned

**Output:**
- Array of WarrantyRMA entities

---

#### FR-RMA-005: Link RMA to Credit Note

**Description:** The system shall link an approved RMA to a credit note.

**Pre-conditions:**
- RMA exists
- RMA status is Approved

**Post-conditions:**
- Credit note ID recorded on RMA

**Input:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| rma_id | integer | Yes | RMA ID |
| credit_note_id | integer | Yes | Credit note reference |

---

#### FR-RMA-006: Set RMA Resolution

**Description:** The system shall record RMA resolution details.

**Pre-conditions:**
- RMA exists
- RMA status is Approved or Rejected

**Post-conditions:**
- Resolution text recorded

**Input:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| rma_id | integer | Yes | RMA ID |
| resolution | string | Yes | Resolution description |
| return_shipping_info | string | No | Shipping tracking info |
| debit_gl | string | No | GL account for debit |

---

### 2.6 RBAC Integration

#### FR-WP-006: RBAC Integration
**Description:** All entity queries MUST be filtered through RBAC.

**Pre-conditions:**
- ksfraser/rbac module installed and configured
- User authenticated with valid session

**Post-conditions:**
- Queries filtered by user's team-based access permissions

**Features:**
- JOIN against 0_rbac_record_access for warranty_product, warranty_liability, warranty_rma queries
- JOIN against 0_rbac_team_members for current user resolution
- Support PUBLIC and FULL projections per entity
- Enforce team-based access at query level

---

#### FR-WP-007: DTO Projections
**Description:** Entities shall define PUBLIC and FULL data projections.

**Pre-conditions:**
- RBAC module determines user's effective access level

**Post-conditions:**
- Entity returned with fields scoped to user's projection level

**Projections:**
| Entity | PUBLIC Fields | FULL Fields |
|--------|---------------|-------------|
| WarrantyProduct | sku_id, provider_name, term_type, term_months, status | + cost_to_provide, max_claims, max_value_per_claim, coverage_details |
| WarrantyLiability | sale_id, product_serial, activation_date, status | + liability_amount, current_value, account_id, contact_id |
| WarrantyRMA | rma_number, return_type, authorization_status | + resolution, credit_note_id, return_shipping_info, debit_gl |

---

#### FR-WP-008: Contract Linkage for Visibility
**Description:** Warranty data may inherit visibility from linked contract records.

**Pre-conditions:**
- Contract record exists and is linked to warranty product/liability

**Post-conditions:**
- User may see warranty records based on contract-level access rules

**Business Rules:**
- Contract-based visibility inheritance via query-level rules in repositories
- Not automatic RBAC inheritance — implemented as module-specific business logic
- Service Manager sees all records; Technicians see assigned RMAs; Sales sees PUBLIC warranty products

---

#### FR-WP-009: Soft Delete & Access Inheritance
**Description:** Warranty entities shall support soft delete with access inheritance.

**Pre-conditions:**
- RBAC module grants access to parent record

**Post-conditions:**
- Access cascades to child entities; deleted records gated by permission

**Access Inheritance:**
| Parent | Child | Inheritance |
|--------|-------|-------------|
| warranty_product | warranty_liability | FULL cap inheritance |
| warranty_liability | warranty_rma | FULL cap inheritance |

**Soft Delete Rules:**
- warranty_liability: soft delete (status transition or flag)
- warranty_rma: soft delete after resolution
- warranty_product: deprecation (not hard delete) when liabilities exist
- Deleted/deprecated records gated by can_view_deleted type-level permission

---

### 2.5 Event System

#### FR-EV-001: Dispatch Domain Events

**Description:** The system shall dispatch domain events for all state changes.

**Pre-conditions:**
- EventDispatcher configured
- Valid event data available

**Post-conditions:**
- Event dispatched to all subscribers

**Dispatch Points:**
| Event | Trigger |
|-------|---------|
| warranty.product.created | New product created |
| warranty.created | New liability created |
| warranty.claim_approved | RMA approved |
| rma.created | New RMA created |
| rma.approved | RMA authorized |
| rma.rejected | RMA denied |

---

#### FR-EV-002: Stop Event Propagation

**Description:** The system shall support stopping event propagation.

**Pre-conditions:**
- Event implements StoppableEventInterface

**Post-conditions:**
- No further listeners notified for stopped event

---

## 3. Data Requirements

### 3.1 Data Integrity

| Requirement | Description |
|-------------|-------------|
| DR-001 | All warranty product SKUs must be unique |
| DR-002 | Liability references must be valid foreign keys |
| DR-003 | RMA numbers must be unique |
| DR-004 | Authorization dates must not be in the future |
| DR-005 | Activation dates must not be in the future for new liabilities |

### 3.2 Data Relationships

```
warranty_products (1) ──── (∞) warranty_liabilities
                                │
                                ▼
                          warranty_rmas
                                │
                                ▼
                          fa_st_tickets (optional)
```

---

## 4. Non-Functional Requirements

### 4.1 Performance

| Requirement | Target | Measurement |
|-------------|--------|-------------|
| PR-001 | Claim validation response time | < 100ms |
| PR-002 | RMA creation response time | < 200ms |
| PR-003 | Liability listing for account | < 500ms for 1000 records |

### 4.2 Security

| Requirement | Description |
|-------------|-------------|
| SR-001 | All database queries use prepared statements |
| SR-002 | User input is sanitized before storage |
| SR-003 | Role-based access control enforced |

### 4.3 Logging

| Requirement | Description |
|-------------|-------------|
| LR-001 | All state changes logged with user and timestamp |
| LR-002 | Event dispatch failures logged |
| LR-003 | Validation failures logged for audit |

---

## 5. Requirement Traceability Matrix

| Requirement ID | Test Case ID | Priority |
|----------------|--------------|----------|
| FR-WP-001 | TC-WP-001 | High |
| FR-WP-002 | TC-WP-002 | High |
| FR-WP-003 | TC-WP-003 | Medium |
| FR-WL-001 | TC-WL-001 | High |
| FR-WL-002 | TC-WL-002 | High |
| FR-WL-004 | TC-WL-004 | High |
| FR-CP-001 | TC-CP-001 | High |
| FR-RMA-001 | TC-RMA-001 | High |
| FR-RMA-002 | TC-RMA-002 | High |
| FR-RMA-003 | TC-RMA-003 | High |
| FR-EV-001 | TC-EV-001 | Medium |

---

## 6. Revision History

| Version | Date | Author | Changes |
|---------|------|--------|---------|
| 1.0.0 | May 2026 | KSF Development Team | Initial specification |