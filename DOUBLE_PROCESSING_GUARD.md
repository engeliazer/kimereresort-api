# Double Processing Prevention - Stock Movements

## The Problem

If an order is created with `status = 'COMPLETED'` via POST:
1. `sp_create_order` creates the order
2. `sp_complete_order` processes stock movements

If someone then calls PUT on that same order:
1. `sp_complete_order` would process stock movements **AGAIN**
2. This would **double the stock movements** - WRONG!

## Solution: Guards in `sp_complete_order`

### Guard 1: Check Order Status
```sql
-- At the start of sp_complete_order
DECLARE v_current_status VARCHAR(50);
SELECT status INTO v_current_status 
FROM orders 
WHERE id = p_order_id;

IF v_current_status = 'COMPLETED' THEN
    SET p_result_status = 400;
    SET p_result_message = 'Order is already completed';
    LEAVE sp;
END IF;
```

### Guard 2: Check if Sale Exists
```sql
-- Check if sale already exists for this order
DECLARE v_sale_exists INT DEFAULT 0;
SELECT COUNT(*) INTO v_sale_exists
FROM sales
WHERE order_id = p_order_id;

IF v_sale_exists > 0 THEN
    SET p_result_status = 400;
    SET p_result_message = 'Sale already exists for this order';
    LEAVE sp;
END IF;
```

### Guard 3: Check Stock Movements (Optional - Extra Safety)
```sql
-- For each order detail, check if stock movement already exists
-- This is extra safety, but Guard 1 and 2 should be sufficient
```

## Recommended Approach

**Use Guard 1 (Order Status Check) - This is sufficient and simplest**

Reasoning:
- If order is already 'COMPLETED', we shouldn't process again
- This is the primary guard
- Guard 2 (sale exists) is redundant if Guard 1 works
- Guard 3 is overkill

## Implementation

```sql
CREATE PROCEDURE sp_complete_order(
    IN p_order_id INT,
    IN p_updated_by INT,
    OUT p_result_status INT,
    OUT p_result_message VARCHAR(255)
)
BEGIN
    DECLARE v_current_status VARCHAR(50);
    DECLARE v_order_exists INT DEFAULT 0;
    
    -- Initialize OUT parameters
    SET p_result_status = 0;
    SET p_result_message = '';
    
    -- Guard 1: Check if order exists
    SELECT COUNT(*) INTO v_order_exists
    FROM orders
    WHERE id = p_order_id;
    
    IF v_order_exists = 0 THEN
        SET p_result_status = 404;
        SET p_result_message = 'Order not found';
        LEAVE sp;
    END IF;
    
    -- Guard 2: Check if already completed (PREVENTS DOUBLE PROCESSING)
    SELECT status INTO v_current_status
    FROM orders
    WHERE id = p_order_id;
    
    IF v_current_status = 'COMPLETED' THEN
        SET p_result_status = 400;
        SET p_result_message = 'Order is already completed';
        LEAVE sp;
    END IF;
    
    -- Proceed with completion logic...
    -- (create sales, sale_details, stock movements)
    
END
```

## Flow Scenarios

### Scenario 1: POST with status='COMPLETED'
```
1. sp_create_order → creates order with status='PENDING' (or whatever)
2. sp_complete_order → checks status (not COMPLETED yet) → processes
3. Order status updated to 'COMPLETED'
✅ No double processing
```

### Scenario 2: POST with status='PENDING', then PUT
```
1. sp_create_order → creates order with status='PENDING'
2. PUT calls sp_complete_order → checks status (PENDING) → processes
3. Order status updated to 'COMPLETED'
✅ No double processing
```

### Scenario 3: POST with status='COMPLETED', then PUT (malicious/accidental)
```
1. sp_create_order → creates order with status='PENDING'
2. sp_complete_order → processes, sets status='COMPLETED'
3. PUT calls sp_complete_order → checks status (COMPLETED) → REJECTS
✅ Prevents double processing!
```

## Conclusion

**The guard in `sp_complete_order` is CRITICAL** to prevent double processing of stock movements. The simplest and most effective guard is checking if `order.status = 'COMPLETED'` before processing.

