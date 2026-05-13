# Warranty Management Module - Business Requirements

## Document Information

| Field | Value |
|-------|-------|
| Document Title | Business Requirements Specification |
| Module | ksf_WarrantyManagement |
| Version | 1.0.0 |
| Author | KSF Development Team |
| Last Updated | May 2026 |

---

## 1. Project Overview

### 1.1 Purpose Statement

The Warranty Management module provides a comprehensive product warranty tracking and claims management system for FrontAccounting. It enables businesses to manage warranty registrations, track warranty liabilities, process return merchandise authorizations (RMAs), and analyze warranty costs. The module integrates seamlessly with the FrontAccounting ecosystem while maintaining clean separation of business logic from platform-specific concerns.

### 1.2 Problem Statement

Organizations selling products with warranties face significant challenges:

- **Manual Tracking**: Warranty information scattered across spreadsheets and paper records
- **Expiry Gaps**: Customers claiming warranties on expired products
- **Cost Uncertainty**: No visibility into warranty cost liabilities
- **Inefficient RMAs**: Manual processing of return requests without standardized workflows
- **Supplier Disputes**: Difficulty reconciling warranty claims with supplier programs
- **Reporting Gaps**: Limited insight into warranty claim rates, costs, and trends

The Warranty Management module addresses these challenges by providing a unified, automated system for all warranty-related operations.

### 1.3 Module Positioning

```
ksf_WarrantyManagement/
├── Business Logic (Framework-Agnostic)
│   └── src/Ksfraser/WarrantyManagement/
│
ksf_WarrantyManagement_UI/
├── FrontAccounting UI Adapter
│
ksf_FA_WarrantyManagement/
├── FA Platform Adapter (if exists)
```

The module follows the KSF architecture pattern where business logic resides in `ksf_WarrantyManagement` while platform-specific UI components live in `ksf_WarrantyManagement_UI`.

---

## 2. Scope Definition

### 2.1 In-Scope Features

#### Warranty Product Management
- Define warranty products with configurable terms
- Support multiple provider types (Manufacturer, Wholesaler, Retailer)
- Configure term types (Fixed duration, Amortized)
- Set coverage details, costs, and claim limits
- Track SKU-to-warranty associations

#### Warranty Liability Tracking
- Create liability records linked to sales transactions
- Calculate expiration dates based on warranty terms
- Track current value with amortization support
- Support multiple liability statuses (Active, Expired, Used, Transferred)
- Associate liabilities with accounts and contacts

#### Claims Processing
- Validate claims against warranty terms
- Enforce maximum claim value limits
- Enforce maximum claim count limits
- Track claim history per liability

#### RMA Management
- Generate unique RMA numbers
- Support multiple return types (Repair, Replace, Refund)
- Manage authorization workflow (Pending, Approved, Rejected)
- Track resolution outcomes
- Link to credit notes and GL accounts

#### Event System
- Dispatch domain events for all state changes
- Support event listeners for integration
- Events: `warranty.product.created`, `warranty.created`, `warranty.claim_approved`, `rma.created`, `rma.approved`, `rma.rejected`

### 2.2 Out-of-Scope Features

The following features are planned for future versions and are explicitly excluded from the current scope:

- Automated warranty registration from point-of-sale
- Mobile application for warranty claims
- Extended warranty sales module
- Direct service management integration
- Predictive warranty analytics
- Customer self-service portal for warranty management
- Integration with shipping providers for RMA tracking

### 2.3 Boundaries

| Boundary | Description |
|----------|-------------|
| **Input** | Warranty product definitions, sales transactions, RMA requests, claim submissions |
| **Output** | Warranty validity reports, liability calculations, RMA status, cost analyses |
| **Storage** | MySQL database via FrontAccounting conventions |
| **Integration** | PSR-14 event dispatcher, FrontAccounting hooks |

---

## 3. Feature Specifications

### 3.1 Warranty Product Features

#### 3.1.1 Product Definition
- Each warranty product is identified by a unique SKU
- Provider type determines warranty source and responsibility
- Term configuration controls liability duration
- Coverage details stored as JSON array for flexibility

#### 3.1.2 Term Types

| Term Type | Description | Use Case |
|-----------|-------------|----------|
| **Fixed** | Warranty expires after fixed period from activation | Standard manufacturer warranties |
| **Amortized** | Liability value decreases over time | Extended warranties with declining coverage |

#### 3.1.3 Cost Configuration
- `cost_to_provide`: Cost to the business for providing warranty coverage
- `max_value_per_claim`: Maximum claim amount allowed
- `max_claims`: Number of claims permitted per warranty period

### 3.2 Liability Management

#### 3.2.1 Liability Lifecycle

```
Created → Active → Expired/Used/Transferred
```

#### 3.2.2 Amortized Value Calculation

For amortized warranties, current value is calculated as:

```
Current Value = Liability Amount × (1 - (Elapsed Days / Total Days))
```

Where:
- `Elapsed Days` = Current Date - Activation Date
- `Total Days` = Expiration Date - Activation Date

### 3.3 RMA Workflow

#### 3.3.1 Authorization States

| Status | Description | Next States |
|--------|-------------|-------------|
| **Pending** | Awaiting review | Approved, Rejected |
| **Approved** | Return authorized | N/A |
| **Rejected** | Return denied | N/A |

#### 3.3.2 Return Types

| Type | Description | Resolution |
|------|-------------|------------|
| **Repair** | Product returned for repair | Repaired product returned |
| **Replace** | Product replaced under warranty | Replacement unit shipped |
| **Refund** | Full or partial refund issued | Credit note or payment refund |

---

## 4. Integration Dependencies

### 4.1 Required Dependencies

| Dependency | Version | Purpose |
|------------|---------|---------|
| PHP | 8.0+ | Runtime environment |
| `ksfraser/traits` | Latest | Reusable trait library |
| `ksfraser/exceptions` | Latest | Exception hierarchy |
| PSR-14 | Latest | Event dispatcher interface |
| `psr/event-dispatcher` | ^1.0 | Event dispatcher implementation |

### 4.2 Optional Dependencies

| Dependency | Integration Point | Purpose |
|------------|-------------------|---------|
| FrontAccounting | Platform adapter | Database integration |
| `ksf_WarrantyManagement_UI` | UI layer | Presentation components |
| CRM Module | Sales integration | Customer data |
| Service Module | Claims integration | Ticket linking |

### 4.3 Event Integrations

The module dispatches domain events that can be consumed by other modules:

```php
// Event Examples
'warranty.product.created'  // New warranty product defined
'warranty.created'          // Liability created for sale
'warranty.claim_approved'   // Claim authorized
'rma.created'               // RMA initiated
'rma.approved'              // RMA authorized
'rma.rejected'              // RMA denied
```

---

## 5. User Roles and Permissions

### 5.1 Role Definitions

| Role | Permissions |
|------|-------------|
| **System Administrator** | Full access to warranty configuration, products, and all operations |
| **Warranty Manager** | Manage warranty products, process claims, handle RMAs |
| **Customer Service** | View warranties, create RMAs, process simple claims |
| **Auditor** | Read-only access to all warranty data and reports |
| **Customer** | View own warranty status via customer portal |

### 5.2 FrontAccounting Integration

| Role | FA Role Mapping |
|------|-----------------|
| System Administrator | Setup only (system configuration) |
| Warranty Manager | Transactions + Setup |
| Customer Service | Transactions only |
| Auditor | Inquiry only |

---

## 6. Data Retention and Archival

### 6.1 Retention Policy

| Data Type | Retention Period | Archival Action |
|-----------|------------------|----------------|
| Warranty Products | Indefinite | Active unless superseded |
| Warranty Liabilities | 7 years | Archive to cold storage |
| RMA Records | 7 years | Archive to cold storage |
| Claim History | 7 years | Archive to cold storage |
| Audit Logs | 5 years | Standard retention |

### 6.2 Data Anonymization

For GDPR compliance, expired and closed records may have personal information anonymized after the retention period.

---

## 7. Success Metrics

### 7.1 Key Performance Indicators

| Metric | Target | Measurement |
|--------|--------|-------------|
| Claim Processing Time | < 2 business days | Average time from submission to resolution |
| Warranty Coverage Accuracy | 100% | Claims validated within terms |
| RMA Authorization Rate | 85% | Approved / Total RMAs |
| Cost Prediction Accuracy | ±10% | Budget vs. actual comparison |
| Customer Satisfaction | > 90% | Survey scores |

### 7.2 Reporting Requirements

- Monthly warranty cost summary
- Quarterly claim analysis by product category
- Annual warranty liability projection
- RMA turnaround time trends

---

## 8. Revision History

| Version | Date | Author | Changes |
|---------|------|--------|---------|
| 1.0.0 | May 2026 | KSF Development Team | Initial specification |