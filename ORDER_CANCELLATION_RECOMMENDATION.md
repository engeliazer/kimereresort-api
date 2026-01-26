# Order Cancellation Implementation Recommendation

## Current State Analysis

### Existing Cancellation Flow:
1. **Request Cancellation** (`requestSaleCancellation`)
   - Moves records to `deleted_sales`, `deleted_orders`, `deleted_sale_details`, `deleted_order_details`
   - Sets status to 'PENDING'
   - Requires approval

2. **Approve Cancellation** (`approveSaleCancellation`)
   - If approved, calls `sp_cancel_sale`
   - `sp_cancel_sale` reverses stock and **hard deletes** sales/orders

### Issues with Current `sp_cancel_sale`:
1. ❌ Hard deletes (loses audit trail in main tables)
2. ❌ Only handles 'Products', not 'Material'
3. ❌ Doesn't update `product_price_lists`
4. ❌ Missing proper quantity tracking (from_previous_quantity, from_new_quantity)
5. ❌ Doesn't check payment status (can cancel FULLY PAID sales?)
6. ❌ Doesn't handle non-completed orders
7. ❌ No guard against double cancellation
8. ❌ Stock movement direction might be wrong (1 -> store_id, but should reverse the original)

## Recommended Approach

### Design Principles:
1. **Consistent with new procedures** - Follow same pattern as `sp_complete_order`
2. **Handle both scenarios** - Completed and non-completed orders
3. **Proper stock reversal** - Reverse exactly what was done during completion
4. **Audit trail** - Keep records, don't hard delete
5. **Payment checks** - Prevent cancellation of fully paid orders
6. **Guards** - Prevent double cancellation

### Proposed Solution: `sp_cancel_order`

**Two scenarios to handle:**

#### Scenario 1: Order NOT Completed (Simple)
- Just update order status to 'CANCELLED'
- No stock reversal needed
- No sales to reverse

#### Scenario 2: Order IS Completed (Complex)
- Reverse stock movements (add back to source store)
- Update stock_statuses
- Update product_price_lists
- Mark sales/sale_details as cancelled (soft delete or status update)
- Update order status to 'CANCELLED'

### Procedure Design

```sql
CREATE PROCEDURE sp_cancel_order(
    IN p_order_id INT,
    IN p_cancelled_by INT,
    IN p_reason VARCHAR(500),
    OUT p_result_status INT,
    OUT p_result_message VARCHAR(255)
)
```

**What it should handle:**

1. **Validation & Guards:**
   - Check if order exists
   - Check if order is already cancelled
   - Check if order is completed (determines which path to take)
   - If completed: Check payment_status (prevent cancellation of FULLY PAID)
   - If completed: Check if sale exists

2. **For Non-Completed Orders:**
   - Update order.status = 'CANCELLED'
   - Update order.updated_by = p_cancelled_by
   - Done!

3. **For Completed Orders:**
   - Get sale_id from order
   - Loop through sale_details:
     - Get product business_type
     - If Products/Material:
       - Reverse stock movement:
         - Get current stock quantities
         - Add quantity back to source store (from_store_id)
         - Create reverse stock_movement record
         - Update stock_statuses (add quantity back)
         - Update product_price_lists (add quantity back)
   - Mark sale as cancelled (soft delete or status update)
   - Mark sale_details as cancelled
   - Update order.status = 'CANCELLED'

### Key Considerations

#### 1. Stock Reversal Logic
**Original completion:** `from_store_id -> to_store_id (1)`
**Cancellation reversal:** `from_store_id (1) -> to_store_id (original store)`

Wait, that's backwards! Let me check the original flow:
- Completion: `from_store_id = order.store_id, to_store_id = 1`
- This means: stock goes FROM the store TO store 1 (sold)
- Cancellation should: stock goes FROM store 1 BACK TO the original store

Actually, looking at `sp_cancel_sale`, it does: `from_store_id = 1, to_store_id = store_id`
This is correct - reversing the flow.

#### 2. Audit Trail Options

**Option A: Soft Delete (Recommended)**
- Add `cancelled_at`, `cancelled_by`, `cancellation_reason` columns
- Update status to 'CANCELLED'
- Keep all records

**Option B: Move to Deleted Tables (Current Approach)**
- Move to `deleted_*` tables
- Keep main tables clean
- But requires maintaining duplicate table structure

**Option C: Hybrid**
- Keep in main tables with status
- Also copy to deleted_* for reporting

#### 3. Payment Status Check
- Should prevent cancellation if `payment_status = 'FULL'`
- Or require special permission
- This is a business rule decision

#### 4. Stock Movement Details
- Should include `from_previous_quantity`, `from_new_quantity`
- Should match the pattern from `sp_complete_order`
- Activity: 'Order Cancellation'
- Description: 'Cancelled Order: {order_number}'

### Implementation Recommendation

**Create: `sp_cancel_order`**

**Parameters:**
```sql
IN p_order_id INT
IN p_cancelled_by INT
IN p_reason VARCHAR(500)
OUT p_result_status INT
OUT p_result_message VARCHAR(255)
```

**Logic Flow:**
```
1. Validate order exists
2. Check if already cancelled
3. Get order status and sale_id (if exists)
4. If status != 'COMPLETED':
   - Simple cancellation (just update status)
5. If status = 'COMPLETED':
   - Check payment_status (if FULL, require special flag or reject)
   - Reverse stock movements for each sale_detail
   - Mark sale/sale_details as cancelled
   - Update order status
6. Return result
```

### Alternative: Two Procedures

**Option 1: Single Procedure** (Recommended)
- `sp_cancel_order` - Handles both scenarios

**Option 2: Two Procedures**
- `sp_cancel_order` - Simple cancellation (non-completed)
- `sp_cancel_completed_order` - Complex cancellation (completed)

**Recommendation: Single procedure** - Simpler, consistent with our pattern

### Integration with Existing Flow

**Current flow uses:**
1. `requestSaleCancellation` - Moves to deleted_* tables
2. Approval process
3. `approveSaleCancellation` - Calls `sp_cancel_sale`

**New flow could be:**
1. Keep `requestSaleCancellation` as-is (moves to deleted_* for audit)
2. Keep approval process
3. Update `approveSaleCancellation` to call new `sp_cancel_order` instead of `sp_cancel_sale`
4. New procedure handles stock reversal properly

### Questions to Resolve

1. **Payment Status:**
   - Can fully paid orders be cancelled?
   - If yes, what happens to payments?

2. **Audit Trail:**
   - Keep soft delete (status = 'CANCELLED')?
   - Or continue using deleted_* tables?
   - Or both?

3. **Stock Reversal:**
   - Should we reverse the exact stock movements?
   - Or just add quantities back?

4. **Non-Completed Orders:**
   - Should they go through approval process?
   - Or can they be cancelled directly?

5. **Table Billing:**
   - What happens to table_billing if order is cancelled?

## Recommended Implementation (Updated Based on Requirements)

### Requirements Clarified:
1. ✅ **Payment Status:** Fully and partially paid orders CANNOT be cancelled
2. ✅ **Soft Delete:** Change status to 'CANCELLED' (not hard delete)
3. ✅ **Approval Required:** Use `deleted_sales` table as preliminary cancellation request table
4. ✅ **Flow:** Request → Approval → Procedure execution

### Updated Flow:

1. **Request Cancellation** (`requestSaleCancellation`) - Keep as-is
   - Moves to `deleted_sales` with status='PENDING'
   - Creates approval record

2. **Approve Cancellation** (`approveSaleCancellation`) - Update
   - If APPROVED → Call `sp_cancel_order` (instead of `sp_cancel_sale`)
   - Pass `order_id` (get from sale.order_id)

3. **`sp_cancel_order` Procedure** - New/Updated
   - Check payment_status (reject if FULL or PARTIAL)
   - Reverse stock if completed
   - Update status to 'CANCELLED' (soft delete)
   - Handle both completed and non-completed orders

### Step 1: Create `sp_cancel_order` Procedure
- Handle both completed and non-completed orders
- Check payment_status (reject FULL/PARTIAL)
- Proper stock reversal with quantity tracking
- Soft delete (status = 'CANCELLED')
- Guards against double cancellation

### Step 2: Update Controller
- Update `approveSaleCancellation` to call `sp_cancel_order`
- Pass `order_id` (from sale.order_id)
- Handle both scenarios

### Step 3: Testing
- Test non-completed order cancellation
- Test completed order cancellation
- Test payment status checks (FULL/PARTIAL rejection)
- Test double cancellation prevention
- Verify stock quantities are correct

## Estimated Procedure Count

**1 procedure:** `sp_cancel_order`
- Handles both scenarios internally
- Consistent with our procedure pattern (create, complete, cancel)
- Total: 3 procedures (create, complete, cancel)

