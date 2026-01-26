# Order Cancellation Implementation

## Overview
Implementation of order cancellation using stored procedures, following the same pattern as `sp_create_order` and `sp_complete_order`.

## Requirements
1. ✅ **Payment Status Check:** Fully and partially paid orders CANNOT be cancelled
2. ✅ **Soft Delete:** Change status to 'CANCELLED' (not hard delete)
3. ✅ **Approval Required:** Use `deleted_sales` table as preliminary cancellation request table
4. ✅ **Flow:** Request → Approval → Procedure execution

## Implementation Details

### Flow
1. **Request Cancellation** (`requestSaleCancellation`) - Existing
   - Moves records to `deleted_sales` with status='PENDING'
   - Creates approval record
   - No changes needed

2. **Approve Cancellation** (`approveSaleCancellation`) - Updated
   - If APPROVED → Call `sp_cancel_order` (replaces `sp_cancel_sale`)
   - Passes `order_id`, `cancelled_by`, and `reason`
   - Handles procedure result status

3. **`sp_cancel_order` Procedure** - New
   - Validates order exists and not already cancelled
   - Checks payment_status (rejects FULL/PARTIAL)
   - Handles two scenarios:
     - **Non-completed orders:** Simple status update to 'CANCELLED'
     - **Completed orders:** Reverse stock movements + status update

### Procedure: `sp_cancel_order`

**Parameters:**
- `IN p_order_id INT` - Order ID to cancel
- `IN p_cancelled_by INT` - User ID who cancelled
- `IN p_reason VARCHAR(500)` - Cancellation reason
- `OUT p_result_status INT` - Result status (100 = success)
- `OUT p_result_message VARCHAR(255)` - Result message

**Logic Flow:**
1. Validate order exists
2. Check if already cancelled
3. If completed:
   - Get sale_id and payment_status
   - **Guard:** Reject if payment_status is FULL or PARTIAL
   - Reverse stock movements (for Products/Material only)
   - Update stock_statuses
   - Update product_price_lists
   - Update sale.status = 'CANCELLED'
4. Update order.status = 'CANCELLED'
5. Return result

**Stock Reversal Logic:**
- Reverses the movement done during completion
- Original: `store_id` → `1` (sold stock)
- Reversal: `1` → `store_id` (return to store)
- Updates `stock_statuses` and `product_price_lists` accordingly
- Creates reverse `stock_movements` record with activity 'Order Cancellation'

### Files Modified

1. **`database/migrations/2026_01_15_000003_create_sp_cancel_order_procedure.php`**
   - New migration for `sp_cancel_order` procedure

2. **`app/Http/Controllers/sales/SalesController.php`**
   - Updated `approveSaleCancellation()` method
   - Replaced `sp_cancel_sale` call with `sp_cancel_order`
   - Passes `order_id` instead of `sale_id`
   - Proper error handling with OUT parameters

### Guards and Validations

1. **Order Exists:** Checks if order exists before processing
2. **Already Cancelled:** Prevents double cancellation
3. **Payment Status:** Rejects FULL and PARTIAL paid orders
4. **Sale Exists:** For completed orders, verifies sale exists
5. **Business Type:** Only processes stock reversal for Products/Material

### Differences from Old `sp_cancel_sale`

1. ✅ **Soft Delete:** Updates status instead of hard deleting
2. ✅ **Payment Check:** Validates payment status before cancellation
3. ✅ **Proper Stock Reversal:** Correct direction and quantity tracking
4. ✅ **Handles Both Scenarios:** Non-completed and completed orders
5. ✅ **Consistent Pattern:** Follows same structure as `sp_complete_order`
6. ✅ **Better Error Handling:** Uses OUT parameters for status/message

### Testing Checklist

- [ ] Test non-completed order cancellation (simple status update)
- [ ] Test completed order cancellation (with stock reversal)
- [ ] Test payment status check (FULL - should reject)
- [ ] Test payment status check (PARTIAL - should reject)
- [ ] Test payment status check (PENDING - should allow)
- [ ] Test double cancellation prevention
- [ ] Test stock quantities are correctly reversed
- [ ] Test stock_statuses are updated correctly
- [ ] Test product_price_lists are updated correctly
- [ ] Test stock_movements record is created correctly
- [ ] Test order.status is set to 'CANCELLED'
- [ ] Test sale.status is set to 'CANCELLED' (if completed)

### Migration

Run the migration to create the procedure:
```bash
php artisan migrate --path=database/migrations/2026_01_15_000003_create_sp_cancel_order_procedure.php
```

### Notes

- The procedure uses `EXIT HANDLER` for error handling (currently commented out for debugging)
- Stock reversal only applies to Products/Material business types
- The procedure works with the existing `deleted_sales` approval flow
- No changes needed to `requestSaleCancellation` method

