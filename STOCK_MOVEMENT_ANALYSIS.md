# Stock Movement: Embedded vs Separate Procedure

## Current Usage Analysis

`StockMovement::saveMovement()` is used in:
1. **Order Completion** (2 places) - Sales/Orders
2. **Purchase Completion** (2 places) - ProductPurchase
3. **Direct Stock Movements** - StockMovementController
4. **Stock Requisitions** - StockRequisitionController
5. **Product Spoilage** - SpoilProductController

## Option 1: Embed in `sp_complete_order` ✅ **RECOMMENDED**

### Pros:
- **Simpler architecture** - One procedure, one transaction
- **Better performance** - No procedure call overhead
- **Tightly coupled** - Stock movement is part of order completion flow
- **Order-specific** - Logic is specific to orders (to_store_id=1, activity='New Sale')
- **Atomic operation** - All order completion in one transaction
- **Easier error handling** - One place to handle errors

### Cons:
- **Less reusable** - Can't reuse for other contexts
- **Larger procedure** - More complex code in one place

### When to use:
- Stock movement is tightly coupled to order completion
- Logic is specific to orders
- Performance is important
- Simplicity is preferred

---

## Option 2: Separate Procedure `sp_process_order_stock_movement`

### Pros:
- **Reusable** - Can be called from other contexts
- **Separation of concerns** - Stock logic isolated
- **Easier to test** - Test stock movements independently
- **Smaller procedures** - Each procedure has single responsibility

### Cons:
- **More complex** - Two procedures to coordinate
- **Performance overhead** - Additional procedure call
- **More parameters** - Need to pass data between procedures
- **Transaction complexity** - Need to manage transactions across procedures
- **Order-specific anyway** - Logic is still specific to orders

### When to use:
- Stock movement logic needs to be reused elsewhere
- You want maximum modularity
- You're planning to use it for other operations

---

## Recommendation: **EMBED IT**

### Reasoning:

1. **Order-specific logic:**
   ```sql
   -- Always the same for orders:
   from_store_id = order.store_id
   to_store_id = 1
   activity = 'New Sale'
   category = 'Addition'
   ```

2. **Tightly coupled:**
   - Must run after sale_details creation
   - Uses same stock_session_id
   - Part of same transaction
   - Processes all order details together

3. **Performance:**
   - One procedure call vs two
   - No parameter passing overhead
   - Single transaction boundary

4. **Future-proof:**
   - Can extract later if needed
   - Current design doesn't prevent refactoring
   - If you need general stock movement procedure later, create `sp_process_stock_movement` separately

### Implementation:

```sql
CREATE PROCEDURE sp_complete_order(...)
BEGIN
    -- ... create sales, sale_details ...
    
    -- Process stock movements (embedded)
    DECLARE cur_order_details CURSOR FOR
        SELECT product_id, quantity, unit_price, subtotal
        FROM order_details
        WHERE order_id = p_order_id;
    
    -- Loop through order details and process stock movements
    -- (All logic embedded here)
    
END
```

---

## Alternative: Hybrid Approach

If you want both benefits:

1. **Embed in `sp_complete_order`** for order-specific logic
2. **Create `sp_process_stock_movement`** separately for general use (purchases, transfers, etc.)

This way:
- Order completion is simple and fast
- Other operations can use the general procedure
- Best of both worlds

---

## Final Recommendation

**Embed stock movement in `sp_complete_order`** because:
- It's order-specific and tightly coupled
- Simpler and faster
- Can always extract later if needed
- Other operations (purchases, transfers) can have their own procedures

