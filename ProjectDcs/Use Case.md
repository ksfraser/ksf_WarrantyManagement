# Warranty Management Module - Use Cases

## Document Information

| Field | Value |
|-------|-------|
| Document Title | Use Case Specification |
| Module | ksf_WarrantyManagement |
| Version | 1.0.0 |
| Author | KSF Development Team |
| Last Updated | May 2026 |

---

## 1. Use Case Overview

### 1.1 Actor Definitions

| Actor | Description | Access Level |
|-------|-------------|--------------|
| **WarrantyManager** | System user responsible for warranty operations | Full access |
| **CustomerServiceRep** | Front-line staff handling customer inquiries | Create RMA, view warranties |
| **Customer** | End customer viewing their warranty status | Read-only own data |
| **System** | Automated processes and integrations | System-to-system |
| **Auditor** | User reviewing warranty records for compliance | Read-only |

### 1.2 Use Case Index

| ID | Use Case | Primary Actor | Priority |
|----|----------|---------------|----------|
| UC-WP-001 | Define Warranty Product | WarrantyManager | High |
| UC-WP-002 | View Warranty Product | WarrantyManager, CustomerServiceRep | High |
| UC-WP-003 | Update Warranty Product | WarrantyManager | Medium |
| UC-WL-001 | Create Warranty from Sale | System | High |
| UC-WL-002 | View Customer Warranty Status | CustomerServiceRep, Customer | High |
| UC-WL-003 | Check Amortized Value | WarrantyManager, System | Medium |
| UC-CP-001 | Submit Warranty Claim | CustomerServiceRep, Customer | High |
| UC-CP-002 | Validate Warranty Claim | System | High |
| UC-RMA-001 | Create RMA Request | CustomerServiceRep | High |
| UC-RMA-002 | Review RMA Request | WarrantyManager | High |
| UC-RMA-003 | Approve RMA | WarrantyManager | High |
| UC-RMA-004 | Reject RMA | WarrantyManager | High |
| UC-RMA-005 | Track RMA Resolution | CustomerServiceRep | Medium |
| UC-EV-001 | Configure Event Listener | SystemIntegrator | Low |

---

## 2. Use Case Specifications

### 2.1 UC-WP-001: Define Warranty Product

**Description:** Create a new warranty product definition that can be applied to sales items.

**Primary Actor:** WarrantyManager

**Stakeholders:**
- WarrantyManager
- Finance Department (cost visibility)
- Sales Team (product configuration)

**Pre-conditions:**
- User authenticated with WarrantyManager role
- No existing warranty product with same SKU

**Post-conditions (success):**
- New warranty product created
- Product available for assignment to sales items
- Event dispatched

**Post-conditions (failure):**
- Error message displayed
- No product created

**Basic Flow:**
1. WarrantyManager navigates to Warranty Products
2. System displays warranty product form
3. WarrantyManager enters product details:
   - SKU ID (required)
   - Provider Type (Manufacturer/Wholesaler/Retailer)
   - Provider Name
   - Term Type (Fixed/Amortized)
   - Term Duration in Months
   - Coverage Details
   - Cost to Provide
   - Maximum Claims
   - Maximum Value Per Claim
4. WarrantyManager submits form
5. System validates all fields
6. System creates warranty product
7. System dispatches `warranty.product.created` event
8. System displays success message with product details

**Alternative Flows:**

**A1: Duplicate SKU**
1. WarrantyManager enters SKU already in system
2. System displays error: "SKU already exists"
3. WarrantyManager enters new SKU
4. Return to step 4 of basic flow

**A2: Invalid Term**
1. WarrantyManager enters term_months = 0
2. System displays error: "Term must be greater than 0"
3. WarrantyManager enters valid term
4. Return to step 4 of basic flow

---

### 2.2 UC-WP-002: View Warranty Product

**Description:** View details of an existing warranty product.

**Primary Actor:** WarrantyManager, CustomerServiceRep

**Pre-conditions:**
- User authenticated
- Warranty product exists

**Post-conditions:**
- Product details displayed

**Basic Flow:**
1. User searches for or selects warranty product
2. System retrieves product details
3. System displays product information:
   - SKU and description
   - Provider information
   - Term configuration
   - Cost and limits
   - Creation date
   - Active liability count

---

### 2.3 UC-WP-003: Update Warranty Product

**Description:** Modify an existing warranty product definition.

**Primary Actor:** WarrantyManager

**Pre-conditions:**
- User authenticated with WarrantyManager role
- Warranty product exists
- No active liabilities (or override permission)

**Post-conditions (success):**
- Product updated
- Updated timestamp modified

**Basic Flow:**
1. WarrantyManager views warranty product
2. WarrantyManager clicks Edit
3. System displays editable form
4. WarrantyManager modifies fields
5. WarrantyManager saves changes
6. System validates changes
7. System updates product
8. System displays updated product

**Alternative Flows:**

**A1: Cannot Change SKU in Use**
1. WarrantyManager attempts to change SKU
2. System displays warning: "SKU cannot be changed while product is in use"
3. WarrantyManager cancels SKU change or proceeds with other changes

---

### 2.4 UC-WL-001: Create Warranty from Sale

**Description:** System automatically creates warranty liability when sale includes warranty.

**Primary Actor:** System

**Stakeholders:**
- Sales System
- Accounting System

**Pre-conditions:**
- Sale transaction completed
- Sale item includes warranty option
- Warranty product configured for item SKU

**Post-conditions:**
- Warranty liability created
- Status set to Active
- Expiration calculated

**Basic Flow:**
1. Sales system creates sale transaction
2. Sales system identifies warranty-eligible items
3. Sales system calls WarrantyService::createLiability()
4. System looks up warranty product by SKU
5. System creates WarrantyLiability:
   - Links to sale
   - Calculates expiration from term_months
   - Copies liability amount from product
   - Sets status = Active
6. System dispatches `warranty.created` event
7. Event listeners process (notifications, sync, etc.)
8. System returns liability ID

---

### 2.5 UC-WL-002: View Customer Warranty Status

**Description:** View all warranty liabilities for a customer account.

**Primary Actor:** CustomerServiceRep, Customer

**Pre-conditions:**
- User authenticated
- Customer account identified (via account_id or contact_id)

**Post-conditions:**
- List of active warranties displayed

**Basic Flow:**
1. User enters customer account or selects from list
2. System retrieves all liabilities for account
3. System displays warranty list:
   - Product name/SKU
   - Activation date
   - Expiration date
   - Current status
   - Current value (for amortized)
   - Linked RMAs
4. User can filter by status (Active/Expired/All)

**Customer View:**
- Customer sees only their own warranties
- Display limited to essential information
- No pricing/cost details shown

---

### 2.6 UC-WL-003: Check Amortized Value

**Description:** Calculate current value of an amortized warranty liability.

**Primary Actor:** WarrantyManager, System

**Pre-conditions:**
- Warranty liability exists
- Liability status is Active
- Warranty product term type is Amortized

**Post-conditions:**
- Current value returned

**Basic Flow:**
1. User/system requests amortized value
2. System loads WarrantyLiability
3. System calculates:
   ```
   Total Days = Expiration Date - Activation Date
   Elapsed Days = Current Date - Activation Date
   Remaining Ratio = 1 - (Elapsed Days / Total Days)
   Current Value = Liability Amount × Remaining Ratio
   ```
4. System returns current value (minimum 0)

---

### 2.7 UC-CP-001: Submit Warranty Claim

**Description:** Submit a warranty claim for processing.

**Primary Actor:** CustomerServiceRep, Customer

**Stakeholders:**
- Customer
- WarrantyManager (for approval)

**Pre-conditions:**
- Customer has active warranty
- Claim reason documented
- Support ticket created (optional)

**Post-conditions:**
- RMA created for valid claims
- Error returned for invalid claims

**Basic Flow:**
1. Customer/CSR describes issue
2. System validates warranty is active
3. CSR enters claim details:
   - Claimed amount
   - Description
   - Evidence/photos
4. System calls WarrantyService::validateClaim()
5. If valid:
   - System creates RMA
   - System dispatches events
   - Customer receives RMA number
6. If invalid:
   - System returns reason
   - CSR explains to customer

---

### 2.8 UC-CP-002: Validate Warranty Claim

**Description:** System validates claim against warranty terms.

**Primary Actor:** System

**Pre-conditions:**
- Liability ID provided
- Claim amount provided

**Post-conditions:**
- Validation result returned

**Basic Flow:**
1. System receives validation request
2. System loads WarrantyLiability
3. System checks: isActive() == true
4. If not active, return: {valid: false, reason: "Warranty not active"}
5. System loads WarrantyProduct
6. System checks: claimAmount <= maxValuePerClaim
7. If exceeded, return: {valid: false, reason: "Claim exceeds maximum value"}
8. System returns: {valid: true, product, liability}

**Validation Rules:**
| Check | Error Message |
|-------|---------------|
| Liability not found | Product not found |
| Liability not active | Warranty not active |
| Claim exceeds limit | Claim exceeds maximum value |
| Product not found | Product not found |

---

### 2.9 UC-RMA-001: Create RMA Request

**Description:** Create a return merchandise authorization.

**Primary Actor:** CustomerServiceRep

**Pre-conditions:**
- Warranty claim validated
- Support ticket exists (optional)
- Return type determined

**Post-conditions:**
- RMA created with Pending status
- Unique RMA number assigned

**Basic Flow:**
1. CSR selects validated claim
2. CSR selects return type (Repair/Replace/Refund)
3. CSR adds notes
4. CSR submits RMA request
5. System generates RMA number: RMA-YYYYMMDD-XXXXXX
6. System creates WarrantyRMA:
   - rma_number = generated
   - status = Pending
   - return_type = selected
7. System dispatches `rma.created` event
8. System notifies relevant parties
9. System returns RMA details

---

### 2.10 UC-RMA-002: Review RMA Request

**Description:** WarrantyManager reviews pending RMA for authorization decision.

**Primary Actor:** WarrantyManager

**Pre-conditions:**
- RMA exists
- RMA status is Pending
- User is WarrantyManager

**Post-conditions:**
- RMA status unchanged (until decision made)

**Basic Flow:**
1. WarrantyManager views RMA queue
2. System displays pending RMAs
3. WarrantyManager selects RMA
4. System displays RMA details:
   - Customer information
   - Warranty details
   - Claim history
   - Attached notes
5. WarrantyManager reviews claim validity
6. WarrantyManager makes decision (approve/reject)

---

### 2.11 UC-RMA-003: Approve RMA

**Description:** Authorize an RMA for processing.

**Primary Actor:** WarrantyManager

**Pre-conditions:**
- RMA exists
- RMA status is Pending
- User has approval authority

**Post-conditions:**
- RMA status changed to Approved
- Authorization recorded
- Events dispatched

**Basic Flow:**
1. WarrantyManager reviews RMA (UC-RMA-002)
2. WarrantyManager clicks Approve
3. System prompts for approval confirmation
4. WarrantyManager confirms
5. System updates RMA:
   - status = Approved
   - authorization_date = now
   - authorized_by = WarrantyManager
6. System dispatches:
   - `rma.approved`
   - `warranty.claim_approved`
7. System triggers downstream processes:
   - Shipping notification
   - Credit note creation (if refund)
   - Inventory update (if replace)
8. System notifies customer

---

### 2.12 UC-RMA-004: Reject RMA

**Description:** Deny an RMA with documented reason.

**Primary Actor:** WarrantyManager

**Pre-conditions:**
- RMA exists
- RMA status is Pending
- User has rejection authority

**Post-conditions:**
- RMA status changed to Rejected
- Rejection reason recorded

**Basic Flow:**
1. WarrantyManager reviews RMA (UC-RMA-002)
2. WarrantyManager clicks Reject
3. System prompts for rejection reason
4. WarrantyManager enters reason
5. WarrantyManager confirms
6. System updates RMA:
   - status = Rejected
   - authorization_date = now
   - authorized_by = WarrantyManager
   - resolution = entered reason
7. System dispatches `rma.rejected`
8. System notifies customer with reason

---

### 2.13 UC-RMA-005: Track RMA Resolution

**Description:** Update and track RMA resolution progress.

**Primary Actor:** CustomerServiceRep

**Pre-conditions:**
- RMA approved
- Resolution in progress

**Post-conditions:**
- Resolution recorded
- Customer notified

**Basic Flow:**
1. CustomerServiceRep views approved RMA
2. CSR updates resolution status:
   - Product received at facility
   - Repair in progress
   - Replacement shipped
   - Refund processed
3. CSR adds resolution notes
4. CSR records shipping tracking
5. System updates RMA record
6. System notifies customer of status change

**Resolution Types:**

| Type | Resolution Flow |
|------|----------------|
| Repair | Receive → Diagnose → Repair → Return |
| Replace | Receive → Verify → Ship replacement → Return defective |
| Refund | Generate credit note → Process refund → Close RMA |

---

### 2.14 UC-EV-001: Configure Event Listener

**Description:** Register listener for warranty domain events.

**Primary Actor:** SystemIntegrator

**Pre-conditions:**
- PSR-14 EventDispatcher configured
- Valid listener callback available

**Post-conditions:**
- Events routed to listener

**Basic Flow:**
1. SystemIntegrator creates event subscriber
2. Subscriber implements getSubscribedEvents():
   ```php
   return [
       'warranty.created' => ['onWarrantyCreated', 0],
       'rma.approved' => ['onRMAApproved', 0],
   ];
   ```
3. Subscriber registers with dispatcher
4. Events dispatched automatically routed

---

## 3. Use Case Diagrams

### 3.1 Warranty Product Use Cases

```
┌─────────────────────────────────────────────────────────────┐
│                    Warranty Products                          │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│   ┌──────────────┐     ┌──────────────┐     ┌──────────────┐ │
│   │UC-WP-001     │     │UC-WP-002     │     │UC-WP-003     │ │
│   │Define       │     │View          │     │Update        │ │
│   │Product      │     │Product       │     │Product       │ │
│   └──────┬──────┘     └──────────────┘     └──────────────┘ │
│          │                                                  │
│          ▼                                                  │
│   ┌──────────────┐                                         │
│   │Warranty      │                                         │
│   │Product       │                                         │
│   │Entity        │                                         │
│   └──────────────┘                                         │
│                                                              │
│   Actors: WarrantyManager                                   │
│                                                              │
└─────────────────────────────────────────────────────────────┘
```

### 3.2 Warranty Liability Use Cases

```
┌─────────────────────────────────────────────────────────────┐
│                    Warranty Liabilities                      │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│   ┌──────────────┐     ┌──────────────┐     ┌──────────────┐ │
│   │UC-WL-001     │     │UC-WL-002     │     │UC-WL-003     │ │
│   │Create from   │     │View Status   │     │Check         │ │
│   │Sale          │     │             │     │Amortized     │ │
│   └──────┬──────┘     └──────┬──────┘     │Value         │ │
│          │                  │            └──────────────┘ │
│          ▼                  ▼                          │
│   ┌──────────────┐   ┌──────────────┐                 │
│   │Warranty      │◀──│Warranty      │                 │
│   │Liability     │   │Liability     │                 │
│   │Entity        │   │List          │                 │
│   └──────────────┘   └──────────────┘                 │
│                                                              │
│   Actors: System, CustomerServiceRep, Customer, WarrantyManager│
│                                                              │
└─────────────────────────────────────────────────────────────┘
```

### 3.3 Claims and RMA Use Cases

```
┌─────────────────────────────────────────────────────────────┐
│                    Claims & RMA Processing                  │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│   ┌──────────────┐     ┌──────────────┐     ┌──────────────┐ │
│   │UC-CP-001     │     │UC-CP-002     │     │UC-RMA-001    │ │
│   │Submit        │────▶│Validate      │────▶│Create RMA    │ │
│   │Claim         │     │Claim         │     │Request       │ │
│   └──────────────┘     └──────────────┘     └──────┬──────┘ │
│                                                     │       │
│                    ┌──────────────────────────────┐│       │
│                    │                              ││       │
│                    │   ┌──────────────┐            ││       │
│                    │   │UC-RMA-002   │◀───────────┘│       │
│                    │   │Review       │            │        │
│                    │   │RMA          │            │        │
│                    │   └──────┬──────┘            │        │
│                    │          │                  │        │
│                    │    ┌─────┴─────┐            │        │
│                    │    ▼           ▼            │        │
│                    │  ┌────────┐ ┌────────┐      │        │
│                    │  │UC-RMA-003│ │UC-RMA-004│      │        │
│                    │  │Approve │ │Reject  │──────┘        │
│                    │  └────────┘ └────────┘               │
│                    │                                      │
│                    └──────────────────────────────────────┘│
│                                                              │
│   Actors: CustomerServiceRep, Customer, WarrantyManager       │
│                                                              │
└─────────────────────────────────────────────────────────────┘
```

---

## 4. Sequence Diagrams

### 4.1 RMA Approval Sequence

```
CustomerServiceRep          System         WarrantyManager           Events
        │                    │                  │                    │
        │──UC-RMA-001───────▶│                  │                    │
        │  Create RMA        │                  │                    │
        │                    │──Store RMA──────▶│                    │
        │                    │                  │                    │
        │                    │                  │──UC-RMA-002───────▶│
        │                    │                  │  Review RMA         │
        │                    │                  │                    │
        │                    │                  │──UC-RMA-003───────▶│
        │                    │                  │  Approve            │
        │                    │◀──Update RMA─────│                    │
        │                    │                  │                    │
        │                    │                  │                    │
        │                    │◀──────────────────│──rma.approved────▶│
        │                    │                  │                    │
        │                    │◀──────────────────│──claim_approved──▶│
        │                    │                  │                    │
        │◀──Notify───────────│                  │                    │
        │  RMA Approved      │                  │                    │
```

---

## 5. Revision History

| Version | Date | Author | Changes |
|---------|------|--------|---------|
| 1.0.0 | May 2026 | KSF Development Team | Initial specification |