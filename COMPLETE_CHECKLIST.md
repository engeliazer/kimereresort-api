# Complete Checklist: POST & PUT /api/sales/orders

## POST Endpoint Activities

### Order Creation
- [x] Generate order number (store_id-customer_id-sequential, date-based)
- [x] Get active stock session (WHERE store_id = X AND status != 'VERIFIED')
- [x] Handle null stock session (BUG: currently doesn't, should default to 0)
- [x] Create order record with all fields
- [x] Create order_details for each product
- [x] Set order_details.status based on tableName:
  - If tableName exists: status = 'WAITING'
  - Otherwise: status = order.status

### Table Billing (Conditional)
- [x] Check if tableName is provided and not empty
- [x] Create table_billing record if condition met
- [x] Set table_billing.status:
  - If order.status = 'COMPLETED': table_billing.status = 'OPEN'
  - Otherwise: table_billing.status = order.status
- [x] Set bill_amount = order.total_amount
- [x] Use same stock_session_id as order

### Order Completion (if status = 'COMPLETED')
- [x] Create sales record
- [x] Create sale_details for each order_detail
- [x] Set sale_details fields:
  - sale_id, product_id, quantity, unit_price, subtotal
  - created_by, discount_rate, store_id, stock_session_id
  - **MISSING: purchase_price** (PUT has it, POST doesn't set it)
- [x] Process stock movements for each order_detail
- [x] Stock movement activity: 'New Sale'
- [x] Stock movement description: 'Direct Sale'
- [ ] **MISSING: Call sp_stock_verification** (PUT does this, POST doesn't)

## PUT Endpoint Activities

### Order Update
- [x] Update order with provided fields
- [x] Exclude fields: id, created_by, created_at, order_number
- [x] Can update any field (status, payment_mode, bill_type, etc.)

### Order Completion (if status = 'COMPLETED')
- [x] Check if order exists
- [x] **GUARD: Check if order is already COMPLETED** (prevents double processing)
- [x] Create sales record
- [x] Create sale_details for each order_detail
- [x] Set sale_details fields:
  - sale_id, product_id, quantity, unit_price, subtotal
  - created_by, discount_rate, **purchase_price**, store_id, stock_session_id
- [x] Process stock movements for each order_detail
- [x] Stock movement activity: 'Order confirmation'
- [x] Stock movement description: 'Existing Order Conformation'
- [x] Call sp_stock_verification(store_id)
- [x] Handle sp_stock_verification errors (silently ignored in current code)

## Stock Movement Processing (Both Endpoints)

### Product Validation
- [x] Get product category via product_id
- [x] Check business_type IN ('Products', 'Material')
- [x] Skip if business_type is other

### Quantity Calculations
- [x] Get previous quantities from stock_statuses:
  - from_previous_quantity (from_store_id)
  - to_previous_quantity (to_store_id)
- [x] Handle store_id = 1 special case:
  - If from_store_id = 1: from_previous_quantity = 0
  - If to_store_id = 1: to_previous_quantity = 0
- [x] Calculate new quantities:
  - If category = 'Addition':
    - from_new_quantity = from_previous - quantity (or 0 if store_id=1)
    - to_new_quantity = to_previous + quantity (or 0 if store_id=1)
  - If category = 'Subtraction':
    - from_new_quantity = from_previous + quantity (or 0 if store_id=1)
    - to_new_quantity = to_previous - quantity (or 0 if store_id=1)
- [x] Ensure quantities never go below 0

### Stock Movement Record
- [x] Create stock_movements record with:
  - product_id, from_store_id, to_store_id, quantity
  - activity, description, movement_date
  - created_by, stock_session_id
  - from_previous_quantity, to_previous_quantity
  - from_new_quantity, to_new_quantity

### Stock Status Updates (to_store)
- [x] Update product_price_lists.current_quantity (if exists)
- [x] Update stock_statuses.quantity (if exists)
- [x] Create stock_statuses record if doesn't exist
- [x] Only for business_type IN ('Products', 'Material')

### Stock Status Updates (from_store)
- [x] Only if isInitial = false (orders always use false)
- [x] Update product_price_lists.current_quantity (if exists)
- [x] Update stock_statuses.quantity (if exists)
- [x] Only for business_type IN ('Products', 'Material')

## Transaction Management

### POST
- [x] Begin transaction at start
- [x] Rollback on any failure
- [x] Commit on success

### PUT
- [x] Begin transaction at start
- [x] Rollback on any failure
- [x] Commit on success

## Missing Items Found

### 1. purchase_price in POST
**Issue:** POST endpoint doesn't set `purchase_price` in sale_details, but PUT does.
**Location:** POST line 203-214, PUT line 91-102
**Impact:** Inconsistent data
**Action:** Should POST also set purchase_price? Need to check if order_details has purchase_price field.

### 2. sp_stock_verification in POST
**Issue:** POST doesn't call `sp_stock_verification` after completion, but PUT does.
**Location:** POST doesn't have it, PUT line 136-143
**Impact:** Stock verification might not run for orders created as COMPLETED
**Action:** Should POST also call sp_stock_verification?

### 3. Activity/Description Differences
**Issue:** POST and PUT use different activity/description strings:
- POST: activity='New Sale', description='Direct Sale'
- PUT: activity='Order confirmation', description='Existing Order Conformation'
**Impact:** Different audit trail
**Action:** Should they be consistent? Or is this intentional?

### 4. Stock Session Null Check Bug
**Issue:** POST line 135: `'stock_session_id' => $stockSession->id` - will fail if null
**Impact:** Critical bug
**Action:** Must fix: `$stockSession ? $stockSession->id : 0`

## Additional Considerations

### Order Details Fields
- [x] order_id, product_id, quantity, unit_price, subtotal
- [x] created_by, discount_rate, description, status
- [ ] **CHECK: Does order_details have purchase_price field?** (PUT uses it)

### Sale Details Fields
- [x] sale_id, product_id, quantity, unit_price, subtotal
- [x] created_by, discount_rate, store_id, stock_session_id
- [ ] **CHECK: purchase_price** - used in PUT, not in POST

### Order Fields (fillable)
- [x] customer_id, store_id, order_date, total_amount
- [x] created_by, order_number, updated_by
- [x] payment_mode, status, lease_id, bill_type
- [x] stock_session_id, related_order_id

### Edge Cases
- [x] No active stock session (should default to 0)
- [x] Product category doesn't exist
- [x] Product business_type is not 'Products' or 'Material'
- [x] Stock status doesn't exist (should create)
- [x] Product price list doesn't exist (should skip)
- [x] Order already completed (PUT guard)
- [x] Sale already exists (PUT guard)
- [x] Empty order_details array
- [x] Zero or negative quantities (should be prevented in validation)

## Questions to Resolve

1. **Should POST set purchase_price in sale_details?**
   - Check if order_details has purchase_price
   - Check if it's available in POST request

2. **Should POST call sp_stock_verification?**
   - Currently only PUT calls it
   - Should be consistent

3. **Should activity/description be consistent?**
   - POST: 'New Sale' / 'Direct Sale'
   - PUT: 'Order confirmation' / 'Existing Order Conformation'
   - Is this intentional difference?

4. **What happens if order_details is empty?**
   - Should validate in PHP or procedure?

5. **What if product doesn't exist?**
   - Should validate foreign key exists

6. **What if customer doesn't exist?**
   - Should validate in sp_create_order

7. **What if store doesn't exist?**
   - Should validate in sp_create_order

