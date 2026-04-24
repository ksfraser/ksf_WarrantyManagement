# ksf_WarrantyManagement - UAT Test Cases

## Test Setup
- FA installed with FA_WarrantyManagement, FA_SupportTickets

---

## TC-001: Add Warranty Product

**Preconditions**: User logged in

**Steps**:
1. Navigate to Warranty → Products
2. Click "Add Product"
3. Enter SKU: "WIDGET-001"
4. Select Provider: "Manufacturer"
5. Enter Provider Name: "Acme Corp"
6. Select Term Type: "Fixed"
7. Enter Term Months: "24"
8. Enter Cost: "50.00"
9. Enter Max Claims: "2"
10. Enter Max Value: "500.00"
11. Click "Add Product"

**Expected Result**: Product created, appears in list

---

## TC-002: Create Liability on Sale

**Preconditions**: Product defined

**Steps**:
1. Call add_warranty_liability() with sale data

**Expected**: Liability created with activation date, expiration date

---

## TC-003: Validate Claim

**Preconditions**: Valid liability exists

**Steps**:
1. Call validateClaim() with liability ID and claim amount

**Expected**: Valid or invalid with reason

---

## TC-004: Create RMA

**Preconditions**: Ticket exists, liability valid

**Steps**:
1. Create RMA linked to ticket and liability

**Expected**: RMA number generated (RMA-YYYYMMDD-XXXX)

---

## TC-005: Approve RMA

**Preconditions**: RMA exists

**Steps**:
1. Approve RMA with authorized_by user

**Expected**: Status changed to Approved, date set

---

## TC-006: Reject RMA

**Preconditions**: RMA exists

**Steps**:
1. Reject RMA with reason

**Expected**: Status changed to Rejected, resolution set

---

## TC-007: PSR-14 Events

**Preconditions**: Event listener configured

**Steps**:
1. Create warranty product
2. Observe event emission

**Expected**: warranty.product.created event dispatched