# Warranty Management Module - UAT Plan

## Document Information

| Field | Value |
|-------|-------|
| Document Title | User Acceptance Testing Plan |
| Module | ksf_WarrantyManagement |
| Version | 1.0.0 |
| Author | KSF Development Team |
| Last Updated | May 2026 |

---

## 1. UAT Overview

### 1.1 Purpose

This User Acceptance Testing (UAT) Plan defines the approach for validating that the Warranty Management module meets business requirements and is ready for production deployment. UAT focuses on verifying end-to-end functionality from the user's perspective.

### 1.2 Scope

**Included:**
- Warranty product definition and management
- Warranty liability creation and tracking
- Claim validation workflows
- RMA creation, approval, and rejection
- Event system integration
- Amortized value calculations

**Excluded:**
- FrontAccounting platform adapter (tested separately)
- UI presentation layer (ksf_WarrantyManagement_UI)
- Integration with external systems

### 1.3 Success Criteria

The module will be considered ready for production when:
- All critical test scenarios pass
- All high-priority test scenarios pass
- No severity-1 defects remain open
- Fewer than 3 severity-2 defects remain open
- Business sign-off received from WarrantyManager

---

## 2. UAT Objectives

### 2.1 Primary Objectives

1. **Functional Validation**: Verify all functional requirements work as specified
2. **Business Workflow Validation**: Confirm business processes function correctly
3. **Data Integrity Validation**: Ensure warranty calculations and status transitions are accurate
4. **Integration Validation**: Verify event system dispatches correctly
5. **Error Handling Validation**: Confirm appropriate handling of invalid inputs

### 2.2 Success Metrics

| Metric | Target | Measurement Method |
|--------|--------|---------------------|
| Critical scenarios passed | 100% | Automated + manual testing |
| High-priority scenarios passed | 100% | Automated testing |
| Medium-priority scenarios passed | > 90% | Automated testing |
| Test execution time | < 5 minutes | CI pipeline |
| Defect escape rate | < 5% | Post-deployment issues |

---

## 3. Test Scenarios

### 3.1 Warranty Product Management

#### Scenario: WP-001 - Create Warranty Product

**Objective:** FR-WP-001  
**Priority:** Critical

**Pre-conditions:**
- User authenticated as WarrantyManager
- No existing product with SKU "WARR-UT-001"

**Test Steps:**
1. Navigate to warranty product creation form
2. Enter the following data:
   - SKU: WARR-UT-001
   - Provider Type: Manufacturer
   - Provider Name: Test Manufacturer Co
   - Term Type: Fixed
   - Term Months: 12
   - Coverage Details: ["parts", "labor"]
   - Cost to Provide: 25.00
   - Max Claims: 2
   - Max Value Per Claim: 500.00
3. Submit form
4. Verify product created successfully

**Expected Results:**
- Product created with unique ID
- All fields stored correctly
- Confirmation message displayed

**Pass Criteria:**
- [ ] Product exists with matching SKU
- [ ] All field values correct in database
- [ ] Appropriate success message shown

---

#### Scenario: WP-002 - Create Amortized Warranty Product

**Objective:** FR-WP-001  
**Priority:** High

**Pre-conditions:**
- User authenticated as WarrantyManager

**Test Steps:**
1. Create warranty product with:
   - Term Type: Amortized
   - Term Months: 24
   - Cost to Provide: 100.00
   - Max Value Per Claim: 750.00
2. Create liability from sale with activation today
3. Verify liability created with calculated expiration (24 months)

**Expected Results:**
- Product with Amortized term type created
- Liability expiration correctly calculated

**Pass Criteria:**
- [ ] Product term_type = 'Amortized'
- [ ] Liability expiration = activation + 24 months

---

#### Scenario: WP-003 - Duplicate SKU Rejection

**Objective:** FR-WP-001 (Business Rule)  
**Priority:** High

**Pre-conditions:**
- Product with SKU "WARR-DUP" exists

**Test Steps:**
1. Attempt to create product with SKU "WARR-DUP"
2. Submit form

**Expected Results:**
- Error message: "SKU already exists"
- No duplicate product created

**Pass Criteria:**
- [ ] Error message displayed
- [ ] No new product created
- [ ] Original product unchanged

---

#### Scenario: WP-004 - Invalid Term Rejection

**Objective:** FR-WP-001 (Validation)  
**Priority:** High

**Pre-conditions:**
- User authenticated as WarrantyManager

**Test Steps:**
1. Enter product with Term Months: 0
2. Submit form

**Expected Results:**
- Validation error displayed
- Product not created

**Pass Criteria:**
- [ ] Error message shown
- [ ] Product not created

---

### 3.2 Warranty Liability Management

#### Scenario: WL-001 - Create Liability from Sale

**Objective:** FR-WL-001  
**Priority:** Critical

**Pre-conditions:**
- Warranty product with ID 1 exists
- Sale transaction ready

**Test Steps:**
1. Trigger createLiability with:
   - sale_id: 1001
   - sale_item_id: 2001
   - warranty_product_id: 1
   - activation_date: 2026-05-13
2. Verify liability created

**Expected Results:**
- Liability created with:
  - sale_id = 1001
  - status = 'Active'
  - expiration = activation_date + term_months
  - liability_amount = product cost
  - current_value = liability_amount

**Pass Criteria:**
- [ ] Liability created with correct sale_id
- [ ] Status = Active
- [ ] Expiration date correct
- [ ] Amounts copied from product

---

#### Scenario: WL-002 - Amortized Value Calculation

**Objective:** FR-WL-004  
**Priority:** Critical

**Pre-conditions:**
- Warranty product with term_type = 'Amortized' exists
- Liability created

**Test Steps:**
1. Create liability:
   - activation_date: 2026-01-01
   - term_months: 12 (expires 2026-12-31)
   - liability_amount: 365.00
2. Calculate amortized value
3. Record value and test date

**Expected Results:**
- Value = 365 × (remaining days / 365)
- Value decreases over time
- Minimum value = 0

**Pass Criteria:**
- [ ] Day 1: value ≈ 365.00
- [ ] Day 182 (midpoint): value ≈ 182.50
- [ ] Day 365: value = 0 or near-zero

---

#### Scenario: WL-003 - Expired Liability Rejection

**Objective:** FR-WL-005  
**Priority:** High

**Pre-conditions:**
- Liability with status = 'Expired' exists

**Test Steps:**
1. Attempt to validate claim against expired liability
2. Record validation result

**Expected Results:**
- Validation fails
- Reason: "Warranty not active"

**Pass Criteria:**
- [ ] Validation returns valid = false
- [ ] Reason contains "not active"

---

### 3.3 Claims Processing

#### Scenario: CP-001 - Validate Within Limits

**Objective:** FR-CP-001  
**Priority:** Critical

**Pre-conditions:**
- Warranty product: max_value_per_claim = 500
- Active liability exists

**Test Steps:**
1. Call validateClaim with claimAmount = 400
2. Record result

**Expected Results:**
- Validation successful
- Result contains product and liability

**Pass Criteria:**
- [ ] valid = true
- [ ] product object present
- [ ] liability object present

---

#### Scenario: CP-002 - Validate Exceeds Limit

**Objective:** FR-CP-001  
**Priority:** Critical

**Pre-conditions:**
- Warranty product: max_value_per_claim = 500
- Active liability exists

**Test Steps:**
1. Call validateClaim with claimAmount = 600
2. Record result

**Expected Results:**
- Validation fails
- Reason: "Claim exceeds maximum value"

**Pass Criteria:**
- [ ] valid = false
- [ ] Reason mentions limit exceeded

---

#### Scenario: CP-003 - Validate Expired Warranty

**Objective:** FR-CP-001  
**Priority:** High

**Pre-conditions:**
- Liability with status = 'Expired'

**Test Steps:**
1. Call validateClaim with any amount
2. Record result

**Expected Results:**
- Validation fails
- Reason: "Warranty not active"

**Pass Criteria:**
- [ ] valid = false
- [ ] Reason correct

---

### 3.4 RMA Management

#### Scenario: RMA-001 - Create RMA

**Objective:** FR-RMA-001  
**Priority:** Critical

**Pre-conditions:**
- Valid liability exists
- Support ticket exists (optional)

**Test Steps:**
1. Call createRMA with:
   - warranty_liability_id: 1
   - return_type: 'Repair'
2. Record returned RMA

**Expected Results:**
- RMA created with:
  - Unique RMA number (format: RMA-YYYYMMDD-XXXXXX)
  - status = 'Pending'
  - return_type = 'Repair'

**Pass Criteria:**
- [ ] RMA number matches pattern
- [ ] Status = Pending
- [ ] Return type correct

---

#### Scenario: RMA-002 - Approve RMA

**Objective:** FR-RMA-002  
**Priority:** Critical

**Pre-conditions:**
- Pending RMA exists

**Test Steps:**
1. Call approveRMA(rmaId, 'warranty.manager@company.com')
2. Verify RMA updated

**Expected Results:**
- status = 'Approved'
- authorization_date = current timestamp
- authorized_by = 'warranty.manager@company.com'

**Pass Criteria:**
- [ ] Status changed to Approved
- [ ] Authorization date set
- [ ] Authorized by correct

---

#### Scenario: RMA-003 - Reject RMA

**Objective:** FR-RMA-003  
**Priority:** Critical

**Pre-conditions:**
- Pending RMA exists

**Test Steps:**
1. Call rejectRMA(rmaId, 'warranty.manager@company.com', 'Not covered under warranty')
2. Verify RMA updated

**Expected Results:**
- status = 'Rejected'
- resolution = 'Not covered under warranty'
- authorized_by = 'warranty.manager@company.com'

**Pass Criteria:**
- [ ] Status changed to Rejected
- [ ] Resolution recorded
- [ ] Authorized by correct

---

#### Scenario: RMA-004 - Status Transition Validation

**Objective:** FR-RMA-002, FR-RMA-003  
**Priority:** High

**Pre-conditions:**
- Approved RMA exists

**Test Steps:**
1. Attempt to approve already-approved RMA
2. Record result

**Expected Results:**
- Operation succeeds (idempotent)
- OR RMA remains Approved

**Pass Criteria:**
- [ ] No data corruption
- [ ] Status remains Approved

---

### 3.5 Event System

#### Scenario: EV-001 - Product Created Event

**Objective:** FR-EV-001  
**Priority:** High

**Pre-conditions:**
- EventDispatcher mock configured

**Test Steps:**
1. Create warranty product
2. Verify event dispatched

**Expected Results:**
- Event name: 'warranty.product.created'
- Event data contains product

**Pass Criteria:**
- [ ] Event dispatched
- [ ] Correct name
- [ ] Correct data

---

#### Scenario: EV-002 - RMA Events Chain

**Objective:** FR-EV-001  
**Priority:** High

**Pre-conditions:**
- EventDispatcher mock configured

**Test Steps:**
1. Create RMA
2. Approve RMA
3. Verify multiple events dispatched

**Expected Results:**
- rma.created dispatched on creation
- rma.approved dispatched on approval
- warranty.claim_approved dispatched on approval

**Pass Criteria:**
- [ ] All events dispatched
- [ ] Correct order
- [ ] Correct data per event

---

### 3.6 Edge Cases

#### Scenario: EC-001 - Zero Cost Warranty

**Objective:** Edge Case  
**Priority:** Medium

**Pre-conditions:**
- Product with cost_to_provide = 0

**Test Steps:**
1. Create product with zero cost
2. Create liability from product
3. Calculate amortized value

**Expected Results:**
- All operations complete without errors
- Amortized value = 0 throughout

**Pass Criteria:**
- [ ] No errors thrown
- [ ] Amortized value returns 0

---

#### Scenario: EC-002 - Claim at Exact Limit

**Objective:** Edge Case  
**Priority:** Medium

**Pre-conditions:**
- Product: max_value_per_claim = 500

**Test Steps:**
1. Validate claim with exact amount: 500
2. Record result

**Expected Results:**
- Validation succeeds (equal to limit is valid)

**Pass Criteria:**
- [ ] valid = true
- [ ] Amount exactly at limit accepted

---

#### Scenario: EC-003 - Immediate Amortization Check

**Objective:** Edge Case  
**Priority:** Medium

**Pre-conditions:**
- Amortized warranty product

**Test Steps:**
1. Create liability with activation_date = today
2. Immediately calculate amortized value
3. Record result

**Expected Results:**
- Value = liability_amount (100% remaining)

**Pass Criteria:**
- [ ] Full value returned
- [ ] No negative values

---

## 4. Test Execution Schedule

### 4.1 Phase 1: Unit Testing (Day 1)

**Objective:** Verify individual component functionality

| Time | Activity | Responsible |
|------|----------|-------------|
| Morning | Execute unit test suite | QA Engineer |
| Afternoon | Review failed tests | Dev Team |

### 4.2 Phase 2: Integration Testing (Day 2)

**Objective:** Verify component interactions

| Time | Activity | Responsible |
|------|----------|-------------|
| Morning | Execute integration tests | QA Engineer |
| Afternoon | End-to-end workflow testing | QA Engineer |

### 4.3 Phase 3: UAT Sign-off (Day 3)

**Objective:** Business validation

| Time | Activity | Responsible |
|------|----------|-------------|
| Morning | Business scenario execution | WarrantyManager |
| Afternoon | Review and sign-off | WarrantyManager + PM |

---

## 5. Defect Management

### 5.1 Severity Levels

| Severity | Definition | Examples |
|----------|------------|----------|
| **Severity 1** | System crash, data loss, security issue | Liability calculation error > 50% |
| **Severity 2** | Major functionality broken | Cannot approve RMA |
| **Severity 3** | Minor functionality affected | Minor display issue |
| **Severity 4** | Cosmetic issue | Minor UI glitch |

### 5.2 Defect Report Format

```
Defect ID: [Module]-[Number]
Title: [Brief description]
Severity: [1-4]
Test Scenario: [Scenario ID]
Steps to Reproduce:
1. [Step 1]
2. [Step 2]
Expected Result: [What should happen]
Actual Result: [What actually happened]
Attachments: [Screenshots/logs]
Status: [Open/In Progress/Resolved/Closed]
```

---

## 6. Sign-off Criteria

### 6.1 Test Execution Summary

| Metric | Required | Actual | Status |
|--------|----------|--------|--------|
| Critical scenarios passed | 100% | __% | __ |
| High-priority scenarios passed | 100% | __% | __ |
| Medium-priority scenarios passed | > 90% | __% | __ |
| Severity 1 defects open | 0 | __ | __ |
| Severity 2 defects open | < 3 | __ | __ |

### 6.2 Sign-off Checklist

- [ ] All critical test scenarios executed and passed
- [ ] All high-priority test scenarios executed and passed
- [ ] No Severity 1 defects remain open
- [ ] Fewer than 3 Severity 2 defects remain open
- [ ] Code review completed
- [ ] Test documentation updated
- [ ] Performance acceptable
- [ ] Security review completed (if applicable)

### 6.3 Approval Signatures

| Role | Name | Signature | Date |
|------|------|-----------|------|
| WarrantyManager | | | |
| QA Lead | | | |
| Project Manager | | | |
| Technical Lead | | | |

---

## 7. Deliverables

### 7.1 Pre-UAT Deliverables

- [ ] Test Plan approved
- [ ] Test data prepared
- [ ] Test environment ready
- [ ] Unit tests passing
- [ ] Integration tests passing

### 7.2 UAT Deliverables

- [ ] Executed test scenarios with results
- [ ] Defect reports filed
- [ ] Test execution summary
- [ ] Sign-off documentation

### 7.3 Post-UAT Deliverables

- [ ] Final test report
- [ ] Deployment approval
- [ ] Rollback plan (if needed)

---

## 8. Risks and Mitigation

| Risk | Impact | Probability | Mitigation |
|------|--------|-------------|------------|
| FA integration delays | High | Medium | Mock FA for initial testing |
| Complex amortization edge cases | Medium | Low | Additional boundary tests |
| Event system integration issues | Medium | Low | Extensive event mocking |

---

## 9. Revision History

| Version | Date | Author | Changes |
|---------|------|--------|---------|
| 1.0.0 | May 2026 | KSF Development Team | Initial UAT plan |