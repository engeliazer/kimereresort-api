# Product Deletion Impact Analysis

This document lists all tables that reference `product_id` and will be affected when a product is deleted.

## Tables with CASCADE DELETE (Automatically Deleted)

These tables have foreign key constraints with `onDelete('cascade')`, meaning records will be **automatically deleted** when a product is deleted:

### Sales & Orders
1. **`sale_details`** - Sale detail records
   - Foreign Key: `product_id` → `products.id` (CASCADE)
   - Migration: `2024_06_25_105359_create_sale_details_table.php`

2. **`order_details`** - Order detail records
   - Foreign Key: `product_id` → `products.id` (CASCADE)
   - Migration: `2024_06_25_105357_create_order_details_table.php`

### Purchases
3. **`purchases`** - Purchase records
   - Foreign Key: `product_id` → `products.id` (CASCADE)
   - Migration: `2024_06_25_105356_create_purchases_table.php`

4. **`purchase_request_details`** - Purchase request detail records
   - Foreign Key: `product_id` → `products.id` (CASCADE)
   - Migration: `2024_08_09_160048_create_purchase_request_details_table.php`

5. **`product_purchase_details`** - Product purchase detail records
   - Foreign Key: `product_id` → `products.id` (CASCADE)
   - Migration: `2024_09_22_183939_create_product_purchase_details_table.php`

6. **`purchase_price_lists`** - Purchase price list records
   - Foreign Key: `product_id` → `products.id` (CASCADE)
   - Migration: `2024_08_12_124115_create_purchase_price_lists_table.php`

### Stock Management
7. **`current_stocks`** - Current stock records
   - Foreign Key: `product_id` → `products.id` (CASCADE)
   - Migration: `2024_06_25_110436_create_current_stocks_table.php`

8. **`stocks`** - Stock records
   - Foreign Key: `product_id` → `products.id` (CASCADE)
   - Migration: `2024_06_25_110437_create_stocks_table.php`

9. **`stock_statuses`** - Stock status records
   - Foreign Key: `product_id` → `products.id` (CASCADE)
   - Migration: `2024_07_27_123633_create_stock_statuses_table.php`

10. **`stock_movements`** - Stock movement records
    - Foreign Key: `product_id` → `products.id` (CASCADE)
    - Migration: `2024_07_27_101502_create_stock_movements_table.php`

11. **`stock_requests`** - Stock request records
    - Foreign Key: `product_id` → `products.id` (CASCADE)
    - Migration: `2024_08_07_105753_create_stock_requests_table.php`

12. **`stock_requisition_details`** - Stock requisition detail records
    - Foreign Key: `product_id` → `products.id` (CASCADE)
    - Migration: `2024_09_19_223738_create_stock_requisition_details_table.php`

13. **`stock_verifications`** - Stock verification records
    - Foreign Key: `product_id` → `products.id` (CASCADE)
    - Migration: `2024_09_09_111116_create_stock_verifications_table.php`

14. **`spoil_products`** - Spoiled product records
    - Foreign Key: `product_id` → `products.id` (CASCADE)
    - Migration: `2024_09_16_030036_create_spoil_products_table.php`

15. **`manual_stock_updates`** - Manual stock update records
    - Foreign Key: `product_id` → `products.id` (CASCADE)
    - Migration: `2025_01_01_012120_create_manual_stock_updates_table.php`

### Food & Menu Management
16. **`menu_components`** - Menu component records (both as menu product and component)
    - Foreign Keys: 
      - `menu_product_id` → `products.id` (CASCADE)
      - `component_product_id` → `products.id` (CASCADE)
    - Migration: `2026_01_02_150503_create_menu_components_table.php`

17. **`food_bom`** - Food Bill of Materials (both as product and component)
    - Foreign Keys:
      - `product_id` → `products.id` (CASCADE)
      - `component_product_id` → `products.id` (CASCADE)
    - Migration: `2026_01_02_151944_create_food_bom_table.php`

18. **`food_productions`** - Food production records
    - Foreign Key: `produced_product_id` → `products.id` (CASCADE)
    - Migration: `2026_01_02_113914_create_food_productions_table.php`

19. **`food_production_details`** - Food production detail records
    - Foreign Key: `raw_product_id` → `products.id` (CASCADE)
    - Migration: `2026_01_02_150504_create_food_production_details_table.php`

## Tables WITHOUT CASCADE DELETE (Manual Action Required)

These tables have foreign key constraints **without** `onDelete('cascade')`, meaning records will **NOT be automatically deleted**. You may need to handle these manually or they may prevent deletion:

### Pricing
20. **`product_price_lists`** - Product price list records
    - Foreign Key: `product_id` → `products.id` (NO CASCADE)
    - Migration: `2024_07_21_111724_create_product_price_lists_table.php`
    - **Action Required**: Delete or update records manually before deleting product

### Leases
21. **`lease_services`** - Lease service records
    - Foreign Key: `product_id` → `products.id` (NO CASCADE)
    - Migration: `2024_06_30_171001_create_lease_services_table.php`
    - **Action Required**: Delete or update records manually before deleting product

### Menu Types
22. **`menu_types`** - Menu type records (has menu_product_id)
    - Foreign Key: `menu_product_id` → `products.id` (SET NULL on delete)
    - Migration: `2026_01_08_191129_add_menu_product_id_to_menu_types_table.php`
    - **Action**: Will be set to NULL automatically (safe)

## Summary

### Total Tables Affected: 22

- **19 tables** with CASCADE DELETE (automatically deleted)
- **2 tables** without CASCADE (require manual action)
- **1 table** with SET NULL (automatically handled)

### Critical Considerations

1. **Historical Data**: Deleting a product will remove all historical sales, orders, purchases, and stock records associated with it. This may impact:
   - Financial reports
   - Inventory history
   - Sales analytics
   - Audit trails

2. **Dependencies**: Before deleting a product, check:
   - Active orders containing this product
   - Active purchase requests
   - Current stock levels
   - Menu components that use this product
   - Food BOMs that reference this product

3. **Recommended Approach**:
   - Consider soft-deleting products instead of hard-deleting
   - Archive products rather than delete
   - Add a status field (ACTIVE/INACTIVE) to products
   - Only delete products that have no historical transactions

### Manual Cleanup Required

Before deleting a product, manually handle:
- `product_price_lists` - Delete or update price list entries
- `lease_services` - Delete or update lease service entries

### Stored Procedures Affected

The following stored procedures reference products and may need to be reviewed:
- `sp_create_order`
- `sp_complete_order`
- `sp_cancel_order`
- `sp_create_food_production`
- `sp_process_menu_sale`
- `sp_process_sale_menu_components`

---

**Last Updated**: 2026-01-26
**Generated from**: Database migrations analysis
