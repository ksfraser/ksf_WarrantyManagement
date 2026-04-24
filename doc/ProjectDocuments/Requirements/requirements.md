# ksf_WarrantyManagement - Requirements

## Project Overview

**Name**: ksf_WarrantyManagement (ksfraser/ksf-warrantymanagement)
**Type**: Composer-installable PHP library / FA module
**Purpose**: Warranty management - SKU definitions, liability tracking, RMA, claims

---

## 1. Scope

### 1.1 Core Entities
- **WarrantyProduct**: SKU warranty definitions (provider, term, coverage)
- **WarrantyLiability**: Liability created on sale (fixed vs amortized)
- **WarrantyRMA**: Return Merchandise Authorization

### 1.2 Warranty Types
- Fixed term (expires after X months)
- Amortized (depreciating liability)

### 1.3 Provider Types
- Manufacturer
- Wholesaler
- Retailer

### 1.4 Integration
- Sales → Liability creation
- Support Tickets → Warranty validation
- RMA → Project workflow

---

## 2. Functional Requirements

### 2.1 Product Definitions
- [ ] Add warranty product (SKU, provider, term, limits)
- [ ] Update warranty product
- [ ] Delete warranty product

### 2.2 Liability Tracking  
- [ ] Create liability on sale
- [ ] Calculate amortized value
- [ ] Track expiration
- [ ] Link to account/contact

### 2.3 Claims
- [ ] Validate claim against warranty
- [ ] Check claim limits
- [ ] Approve/Create RMA
- [ ] Reject claim

### 2.4 RMA Workflow
- [ ] Approve RMA (triggers project creation)
- [ ] Reject RMA
- [ ] Link to credit note
- [ ] Link to GL

### 2.5 Events
- [ ] warranty.product.created/updated/deleted
- [ ] warranty.created/claim_approved/claim_rejected
- [ ] rma.created/approved/rejected