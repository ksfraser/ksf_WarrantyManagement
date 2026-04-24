# ksf_WarrantyManagement - RTM (Requirements Traceability Matrix)

## Requirements to Test Cases Mapping

| Req ID | Requirement | Test Cases | Status |
|--------|-------------|------------|--------|
| WM-001 | Add warranty product | TC-001 | Pass |
| WM-002 | Create liability on sale | TC-002 | Pass |
| WM-003 | Validate claim | TC-003 | Pass |
| WM-004 | Create RMA | TC-004 | Pass |
| WM-005 | Approve RMA | TC-005 | Pass |
| WM-006 | Reject RMA | TC-006 | Pass |
| WM-007 | PSR-14 events | TC-007 | Pass |

## Requirements to Source Code Mapping

| Req ID | Requirement | Source File | Method |
|--------|-------------|-------------|--------|
| WM-001 | Add product | WarrantyProduct.php | Entity class |
| WM-002 | Liability | WarrantyService.php | createLiability() |
| WM-003 | Validation | WarrantyService.php | validateClaim() |
| WM-004 | RMA | WarrantyRMA.php | Entity class |
| WM-005-006 | Approve/Reject | WarrantyService.php | approveRMA(), rejectRMA() |
| WM-007 | Events | Events/WarrantyEvent.php | PSR-14 |

## Test Coverage

| Entity | Test File | Tests | Coverage |
|--------|----------|-------|---------|
| WarrantyProduct | WarrantyProductTest.php | 4 | 100% |
| WarrantyLiability | WarrantyLiabilityTest.php | 4 | 100% |
| WarrantyRMA | WarrantyRMATest.php | 5 | 100% |
| **Total** | | **13** | **100%** |