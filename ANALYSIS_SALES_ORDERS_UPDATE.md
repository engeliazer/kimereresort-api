# Analysis: POST & PUT /api/sales/orders Endpoints

## Overview
This document analyzes both the POST (create) and PUT (update) endpoints for sales orders and evaluates the feasibility of replacing the current PHP/Laravel implementation with stored procedures.

## Current Implementation Flow

---

## PART 1: POST /api/sales/orders (Create Order)

### Endpoint: `POST /api/sales/orders`

**Route:** `routes/apis/salesApi.php` → Resource route → `OrdersController::store()`

### Execution Flow

1. **Controller Entry Point** (`OrdersController::store()`)
   - Receives request with `orderSummary` and `orderDetails` arrays
   - Begins database transaction

2. **Order Number Generation**
   - Calls `Orders::createOrderNumber($store_id, $customer_id)`
   - Format: `{store_id}-{customer_id}-{sequential_number}`
   - Sequential number based on orders for current date (padded to 4 digits)

3. **Stock Session Retrieval**
   - Gets active stock session: `WHERE store_id = X AND status != 'VERIFIED'`
   - **Critical:** Fails if no stock session found (uses `$stockSession->id` without null check)

4. **Create Order Record**
   - Creates `Orders` record with:
     - `customer_id`, `store_id`, `order_date`, `total_amount`
     - `created_by`, `order_number`, `status`, `stock_session_id`

5. **Table Billing (Conditional)**
   - **If** `tableName` is provided and not empty:
     - Creates `TableBilling` record
     - Links to order via `order_id`
     - Sets status: `'OPEN'` if order status is 'COMPLETED', otherwise uses order status
     - Sets `bill_amount` = order `total_amount`
     - Uses same `stock_session_id` as order

6. **Create Order Details** (for each item in `orderDetails` array)
   - Creates `OrderDetails` record for each product:
     - `order_id`, `product_id`, `quantity`, `unit_price`, `subtotal`
     - `created_by`, `discount_rate`, `description`
     - **Status Logic:**
       - If `tableName` exists: status = `'WAITING'`
       - Otherwise: status = order status

7. **Conditional: Complete Order Processing** (if status == 'COMPLETED')

   If order is created with status 'COMPLETED', immediately processes sales:

   a. **Create Sales Record**
      - Creates `Sales` record with `order_id`, `store_id`, `total_amount`, `created_by`

   b. **Create Sale Details** (for each order detail)
      - Gets active stock session again (redundant query)
      - Creates `SaleDetails` for each order detail:
        - `sale_id`, `product_id`, `quantity`, `unit_price`, `subtotal`
        - `description`, `created_by`, `discount_rate`
        - `store_id`, `stock_session_id` (or 0 if no session)

   c. **Stock Movement Processing** (for each order detail)
      - Gets active stock session again (third time!)
      - Calls `StockMovement::saveMovement()` with:
        - `product_id`: From order detail
        - `from_store_id`: Order store_id
        - `to_store_id`: Always 1
        - `quantity`: From order detail
        - `activity`: 'New Sale'
        - `description`: 'Direct Sale'
        - `movement_date`: Current timestamp
        - `created_by`: From order summary
        - `stock_session_id`: Active session or 0
      - This triggers complex stock updates (see PUT endpoint analysis)

8. **Transaction Commit**
   - Commits transaction if all steps succeed
   - Returns order_id and success message

### Key Conditions & Business Rules (POST)

1. **Order Number Generation**
   - Unique per store per customer per day
   - Format: `{store_id}-{customer_id}-{4-digit-sequence}`
   - Sequence resets daily

2. **Stock Session Requirement**
   - **Critical Issue:** Code assumes stock session exists
   - Uses `$stockSession->id` without null check
   - Will fail if no active stock session

3. **Table Billing Logic**
   - Only created if `tableName` is provided
   - Status mapping: COMPLETED → OPEN, otherwise uses order status
   - Order details status: 'WAITING' if table exists, otherwise order status

4. **Immediate Completion**
   - If status = 'COMPLETED' on creation:
     - Creates sales record immediately
     - Processes stock movements immediately
     - No separate completion step needed

5. **Redundant Queries**
   - Stock session retrieved 3 times in completion flow
   - Could be optimized

### Database Tables Involved (POST)

1. **orders** - Main order record (INSERT)
2. **order_details** - Order line items (INSERT multiple)
3. **table_billings** - Table billing record (INSERT, conditional)
4. **sales** - Sales record (INSERT, if status = COMPLETED)
5. **sale_details** - Sales line items (INSERT multiple, if status = COMPLETED)
6. **stock_movements** - Stock movement history (INSERT, if status = COMPLETED)
7. **stock_statuses** - Current stock levels (UPDATE, if status = COMPLETED)
8. **product_price_lists** - Product pricing (UPDATE, if status = COMPLETED)
9. **stock_sessions** - Active stock sessions (SELECT, multiple times)
10. **products** - Product master data (SELECT, for validation)
11. **product_categories** - Product category info (SELECT, for stock movement)

---

## PART 2: PUT /api/sales/orders/{id} (Update Order)

### Endpoint: `PUT /api/sales/orders/{id}`

**Route:** `routes/apis/salesApi.php` → Resource route → `OrdersController::update()`

### Execution Flow

1. **Controller Entry Point** (`OrdersController::update()`)
   - Receives request with update data
   - Calls `Orders::completeOrder($updates, $id)`

2. **Main Logic** (`Orders::completeOrder()` in `app/Models/sales/Orders.php`)

#### Step-by-Step Process:

**A. Initial Setup & Validation**
- Retrieves order by ID
- Begins database transaction
- Updates order with provided fields (excluding: id, created_by, created_at, order_number)

**B. Conditional Processing (if status == 'COMPLETED')**

If the order status is being set to 'COMPLETED', the following complex operations occur:

1. **Create Sales Record**
   - Creates a new `Sales` record with:
     - `order_id`: The order ID
     - `store_id`: From the order
     - `total_amount`: From the order
     - `created_by`: From updates (updated_by field)

2. **Create Sale Details** (for each order detail)
   - Retrieves all `OrderDetails` for the order
   - For each order detail:
     - Gets active stock session (where status != 'VERIFIED')
     - Creates `SaleDetails` record with:
       - `sale_id`: The newly created sale ID
       - `product_id`: From order detail
       - `quantity`: From order detail
       - `unit_price`: From order detail
       - `subtotal`: From order detail
       - `created_by`: From updates
       - `discount_rate`: From order detail
       - `purchase_price`: From order detail
       - `store_id`: From order
       - `stock_session_id`: Active stock session ID (or 0)

3. **Stock Movement Processing** (for each order detail)
   - Creates stock movement record via `StockMovement::saveMovement()`
   - This involves:
     - **Product Category Check**: Validates product category business_type ('Products' or 'Material')
     - **Quantity Calculations**:
       - Calculates previous quantities from `stock_statuses` table
       - Calculates new quantities (addition to store_id=1, subtraction from source store)
       - Handles special case where store_id=1 means no quantity tracking
     - **Stock Movement Record**: Creates record in `stock_movements` table
     - **Stock Status Updates**: Updates `stock_statuses` table
     - **Product Price List Updates**: Updates `product_price_lists` table (current_quantity)
     - **Business Logic**:
       - Only processes if business_type is 'Products' or 'Material'
       - Handles both 'Addition' and 'Subtraction' categories
       - Ensures quantities never go below 0

4. **Stock Verification**
   - Calls stored procedure `sp_stock_verification(store_id)`
   - Retrieves OUT parameter `@finalValue`
   - Wrapped in try-catch (errors are silently ignored)

**C. Transaction Commit/Rollback**
- If any step fails, transaction is rolled back
- Returns status code and message

## Key Conditions & Business Rules

### POST Endpoint Rules (Already covered above)

### PUT Endpoint Rules:

### 1. Status-Based Processing
- Only processes sales/sale details/stock movements if `status == 'COMPLETED'`
- Other status updates are simple order updates

### 2. Stock Session Management
- Always retrieves active stock session: `WHERE store_id = X AND status != 'VERIFIED'`
- Falls back to 0 if no active session found

### 3. Product Category Validation
- Only processes stock movements for products with `business_type IN ('Products', 'Material')`
- Other product types are skipped

### 4. Store ID Special Handling
- Store ID = 1 is treated specially (no quantity tracking)
- Previous/new quantities are set to 0 for store_id = 1

### 5. Quantity Constraints
- All quantity calculations ensure values never go below 0
- Uses `MAX(0, calculated_quantity)` logic

### 6. Transaction Safety
- Entire operation wrapped in database transaction
- Any failure triggers rollback
- Multiple tables updated atomically

## Database Tables Involved

### POST Endpoint Tables:
1. **orders** - Main order record (INSERT)
2. **order_details** - Order line items (INSERT multiple)
3. **table_billings** - Table billing record (INSERT, conditional)
4. **sales** - Sales record (INSERT, if status = COMPLETED)
5. **sale_details** - Sales line items (INSERT multiple, if status = COMPLETED)
6. **stock_movements** - Stock movement history (INSERT, if status = COMPLETED)
7. **stock_statuses** - Current stock levels (UPDATE, if status = COMPLETED)
8. **product_price_lists** - Product pricing (UPDATE, if status = COMPLETED)
9. **stock_sessions** - Active stock sessions (SELECT, multiple times)
10. **products** - Product master data (SELECT, for validation)
11. **product_categories** - Product category info (SELECT, for stock movement)

### PUT Endpoint Tables:
1. **orders** - Main order record (UPDATE)
2. **order_details** - Order line items (SELECT, for processing)
3. **sales** - Sales record (INSERT, if status = COMPLETED)
4. **sale_details** - Sales line items (INSERT multiple, if status = COMPLETED)
5. **stock_movements** - Stock movement history (INSERT, if status = COMPLETED)
6. **stock_statuses** - Current stock levels (UPDATE, if status = COMPLETED)
7. **product_price_lists** - Product pricing (UPDATE, if status = COMPLETED)
8. **stock_sessions** - Active stock sessions (SELECT, multiple times)
9. **products** - Product master data (SELECT, for validation)
10. **product_categories** - Product category information (SELECT, for stock movement)

## Dependencies

- `StockMovement::saveMovement()` - Complex method with multiple sub-operations
- `StockMovement::updateStockStatus()` - Updates stock levels
- `sp_stock_verification()` - Existing stored procedure (called but errors ignored)

## Stored Procedure Feasibility Analysis

### ✅ Advantages of Stored Procedures

1. **Performance**
   - Reduced network round-trips (single call vs multiple queries)
   - Server-side execution closer to data
   - Potential for better query optimization by database engine
   - Atomic operations at database level

2. **Data Integrity**
   - All logic in one place at database level
   - Less prone to application-level bugs
   - Better transaction management
   - Reduced risk of partial updates

3. **Consistency**
   - Same logic regardless of calling application
   - Less code duplication
   - Easier to maintain business rules

4. **Security**
   - Can implement row-level security
   - Reduced SQL injection risk (if properly parameterized)
   - Better audit trail capabilities

### ❌ Disadvantages of Stored Procedures

1. **Portability**
   - Database-specific (MySQL in this case)
   - Harder to migrate to different database
   - Vendor lock-in

2. **Version Control**
   - Stored procedures are harder to version control
   - Migration files help but still more complex
   - Less visible in code reviews

3. **Testing**
   - Harder to unit test stored procedures
   - Requires database setup for testing
   - Less integration with PHP testing frameworks

4. **Debugging**
   - More difficult to debug stored procedures
   - Limited debugging tools compared to application code
   - Error messages can be less descriptive

5. **Developer Experience**
   - Requires SQL expertise
   - Less IDE support (autocomplete, refactoring)
   - Harder for PHP developers to maintain

6. **Scalability Concerns**
   - Stored procedures can become bottlenecks
   - Less flexible for horizontal scaling
   - Database connection pooling becomes critical

7. **Code Complexity**
   - Complex business logic in SQL can be hard to read
   - Limited support for modern programming constructs
   - Error handling is more primitive

## Recommendation: Hybrid Approach

### Recommended Strategy

**Create stored procedures for both POST and PUT operations**, but keep validation, authorization, and response formatting in PHP.

### Proposed Stored Procedures

#### 1. `sp_create_order` (Order Creation Only)

**Purpose:** Creates order, order_details, and optionally table_billing. Does NOT handle completion.

**Parameters:**
```sql
IN p_customer_id INT
IN p_store_id INT
IN p_order_date DATE
IN p_total_amount DECIMAL(18,2)
IN p_created_by INT
IN p_status VARCHAR(50)
IN p_table_name VARCHAR(255) NULL
IN p_table_description VARCHAR(500) NULL
IN p_order_details JSON  -- Array of order detail objects
OUT p_result_status INT
OUT p_result_message VARCHAR(255)
OUT p_order_id INT
```

**What it should handle:**
1. Validate customer and store exist
2. Generate order number (store_id-customer_id-sequential)
3. Get active stock session (with proper null handling - default to 0)
4. Create order record
5. Create table billing (if table_name provided)
6. Create order details (from JSON array)
   - Status: 'WAITING' if table_name exists, otherwise use order status

**What it should NOT handle:**
- Sales creation
- Sale details creation
- Stock movements
- Order completion logic

**What should remain in PHP:**
1. Request validation
2. Authorization checks
3. Response formatting
4. JSON parsing/validation
5. **Calling `sp_complete_order` if status = 'COMPLETED'**

#### 2. `sp_complete_order` (Order Completion - Reusable)

**Purpose:** Handles order completion logic (sales, sale_details, stock movements). Can be called from POST (if status=COMPLETED) or PUT.

**Parameters:**
```sql
IN p_order_id INT
IN p_updated_by INT
OUT p_result_status INT
OUT p_result_message VARCHAR(255)
```

**What it should handle:**
1. Validate order exists
2. **CRITICAL: Check if order is already completed**
   - If order.status = 'COMPLETED', return error (already completed)
   - If sale already exists for this order_id, return error (already processed)
3. Update order status to 'COMPLETED'
4. Get active stock session (with proper null handling)
5. Create sales record (only if not exists)
6. Create sale details for all order details (only if not exists)
7. Process stock movements for each order detail:
   - **CRITICAL: Check if stock movement already exists for this order/product combination**
   - Only process if not already processed
   - Only for products with business_type IN ('Products', 'Material')
   - Create stock_movements records
   - Update stock_statuses (to_store_id = 1)
   - Update product_price_lists (to_store_id = 1)
   - Handle store_id = 1 special case (no quantity tracking)
8. Call sp_stock_verification(store_id)

**Important Guards to Prevent Double Processing:**
- Check order.status != 'COMPLETED' before processing
- Check if sale exists for order_id before creating
- Check if stock_movement exists for order/product before processing
- All checks should happen at the START of the procedure

**What should remain in PHP:**
1. Request validation
2. Authorization checks
3. Response formatting

**Usage Pattern:**
- **POST endpoint:** If status = 'COMPLETED', call `sp_create_order` then `sp_complete_order`
- **PUT endpoint:** Just call `sp_complete_order` (order already exists)

### Procedure Call Flow

#### POST Endpoint Flow:
```
1. Validate request in PHP
2. Call sp_create_order
   - Creates order, order_details, table_billing (if needed)
   - Returns order_id
3. IF status = 'COMPLETED':
   - Call sp_complete_order(order_id)
   - sp_complete_order checks: Is order already completed? (No, just created)
   - Creates sales, sale_details, processes stock movements
4. Return response
```

**Note:** Since order is just created, it won't be completed yet, so no double processing.

#### PUT Endpoint Flow:
```
1. Validate request in PHP
2. Call sp_complete_order(order_id)
   - sp_complete_order checks: Is order already completed? 
     - If YES: Return error (already completed, prevents double processing)
     - If NO: Proceed
   - Updates order status to 'COMPLETED'
   - Creates sales, sale_details, processes stock movements
3. Return response
```

**Critical Protection:** The procedure MUST check if order is already completed before processing to prevent double stock movements.

### Benefits of This Design

1. **Separation of Concerns:**
   - Order creation is separate from completion
   - Completion logic is reusable

2. **No Code Duplication:**
   - Completion logic exists in one place
   - Can complete orders created elsewhere

3. **Flexibility:**
   - Can create orders without completing
   - Can complete orders later via PUT
   - Can complete orders immediately via POST

4. **Maintainability:**
   - Changes to completion logic only affect one procedure
   - Easier to test each procedure independently

**Estimated Count: 2 procedures**

- **`sp_create_order`** - Order creation only
- **`sp_complete_order`** - Order completion (reusable)

## Implementation Considerations

### If Proceeding with Stored Procedures:

1. **Error Handling**
   - Implement comprehensive error handling
   - Return meaningful error codes and messages
   - Use OUT parameters for status/message

2. **Transaction Management**
   - Use explicit transactions in procedure
   - Proper rollback on errors
   - Consider savepoints for complex operations

3. **Validation**
   - Validate all inputs
   - Check order exists
   - Verify order is in valid state for completion
   - Check stock availability (if applicable)

4. **Performance**
   - Use appropriate indexes
   - Consider cursor vs. set-based operations
   - Optimize for expected data volumes

5. **Testing**
   - Create comprehensive test cases
   - Test edge cases (no stock session, invalid products, etc.)
   - Test transaction rollback scenarios
   - Performance testing with realistic data volumes

6. **Documentation**
   - Document all parameters
   - Document return codes
   - Document side effects
   - Document dependencies on other procedures

## Conclusion

**Is it a good idea?** 
- **Yes, with caveats** - For the core order completion logic, a stored procedure can provide better performance and data integrity. However, keep validation, authorization, and complex business logic in PHP.

**Would it be better than current code?**
- **Potentially yes** for performance and data integrity
- **Potentially no** for maintainability and developer experience
- **Best approach:** Hybrid - use stored procedure for data operations, keep business logic in PHP

**How many procedures?**
- **Recommended: 2 procedures** (`sp_create_order`, `sp_complete_order`)
- **Design:** `sp_create_order` handles creation only; `sp_complete_order` is called from both POST (if COMPLETED) and PUT
- **No duplication:** Completion logic exists in one reusable procedure

## Comparison: POST vs PUT

### Similarities
- Both create sales/sale_details when status = 'COMPLETED'
- Both process stock movements identically
- Both use same stock session retrieval logic
- Both wrap operations in transactions

### Differences

| Aspect | POST | PUT |
|--------|------|-----|
| **Order Creation** | Creates new order | Updates existing order |
| **Order Number** | Generates new number | Uses existing number |
| **Table Billing** | Creates if tableName provided | Not handled (assumes exists) |
| **Order Details** | Creates from request array | Uses existing order details |
| **Stock Session** | Assumes exists (potential bug) | Handles null case |
| **Status Logic** | Can create as COMPLETED | Updates to COMPLETED |

### Critical Issues Found

1. **POST Endpoint Bug:**
   - Line 135: `'stock_session_id' => $stockSession->id`
   - No null check - will fail if no active stock session
   - Should be: `$stockSession ? $stockSession->id : 0`

2. **Redundant Queries:**
   - Stock session retrieved multiple times in both endpoints
   - Could be optimized by retrieving once and reusing

3. **Inconsistent Error Handling:**
   - POST: Explicit error messages for each failure point
   - PUT: Generic error messages
   - Stock verification errors silently ignored in PUT

## Next Steps

1. **Fix Critical Bug:**
   - Add null check for stock session in POST endpoint
   - Or handle in stored procedure

2. **Create Detailed Specifications:**
   - Document `sp_create_order` parameters and logic (creation only)
   - Document `sp_complete_order` parameters and logic (reusable completion)
   - Document error codes and messages
   - Document call flow: POST calls both if COMPLETED, PUT calls only completion

3. **Implement Test Cases:**
   - Test POST with/without table billing
   - Test POST with COMPLETED status
   - Test PUT with various status updates
   - Test edge cases (no stock session, invalid products, etc.)

4. **Create Stored Procedures:**
   - Start with `sp_complete_order` (simpler, updates existing)
   - Then `sp_create_order` (more complex, creates new)
   - Add comprehensive error handling

5. **Migration Strategy:**
   - Test stored procedures thoroughly
   - Migrate PUT endpoint first (less risky)
   - Then migrate POST endpoint
   - Monitor performance and adjust

6. **Optimization:**
   - Reduce redundant stock session queries
   - Consider batch operations for order details
   - Add proper indexes if needed

