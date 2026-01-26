# CRITICAL: Routines Removed from Source Database

## Summary
**8 routines were REMOVED from the source database (`goldendish_hms`)**
These routines still exist in the target database (`goldendish_hms_test`).

**Date Checked:** 2026-01-04
**Source DB:** goldendish_hms
**Target DB:** goldendish_hms_test

---

## List of Removed Routines (8 total)

### 1. applyDepreciation
- **Type:** PROCEDURE
- **Status:** ✅ EXISTS in target database
- **Description:** Applies depreciation calculations for asset batches

### 2. sp_cancel_sale
- **Type:** PROCEDURE
- **Status:** ✅ EXISTS in target database
- **Description:** Cancels sales transactions

### 3. sp_create_food_production
- **Type:** PROCEDURE
- **Status:** ✅ EXISTS in target database
- **Description:** Creates food production records

### 4. sp_extend_check_in
- **Type:** PROCEDURE
- **Status:** ✅ EXISTS in target database
- **Description:** Extends check-in dates

### 5. sp_process_menu_sale
- **Type:** PROCEDURE
- **Status:** ✅ EXISTS in target database
- **Description:** Processes menu sales

### 6. sp_process_sale_menu_items
- **Type:** PROCEDURE
- **Status:** ✅ EXISTS in target database
- **Description:** Processes menu items in sales

### 7. sp_stock_verification
- **Type:** PROCEDURE
- **Status:** ✅ EXISTS in target database
- **Description:** Verifies stock levels

### 8. sp_update_lease_status
- **Type:** PROCEDURE
- **Status:** ✅ EXISTS in target database
- **Description:** Updates lease status

---

## Routines Still in Source (5 total - with EMPTY definitions)

These routines exist in the source but have empty/invalid definitions:

1. PrepareRoomDataForCurrentSession
2. sp_cancel_booking_details
3. sp_create_lease_with_order
4. sp_create_room_booking_details
5. sp_create_sale_from_stock_taking

---

## Recovery Options

### Option 1: Restore from Target Database
Since all 8 routines exist in `goldendish_hms_test`, you can extract them from there and restore to source:

```bash
# Extract routines from target database
mysql -u goldendish_hms_test -p goldendish_hms_test -e "
  SELECT ROUTINE_NAME, ROUTINE_TYPE 
  FROM information_schema.ROUTINES 
  WHERE ROUTINE_SCHEMA = 'goldendish_hms_test' 
  AND ROUTINE_NAME IN (
    'applyDepreciation',
    'sp_cancel_sale',
    'sp_create_food_production',
    'sp_extend_check_in',
    'sp_process_menu_sale',
    'sp_process_sale_menu_items',
    'sp_stock_verification',
    'sp_update_lease_status'
  )
"
```

### Option 2: Check Database Backups
If you have database backups from before the removal, you can restore the routines from backup.

### Option 3: Check Git/Version Control
If these routines were defined in migration files or SQL scripts, check your version control system.

---

## Next Steps

1. **Verify the removal was intentional** - Check if this was a planned cleanup
2. **Check application functionality** - Test if any features are broken
3. **Restore from target** - If needed, extract and restore from `goldendish_hms_test`
4. **Investigate what caused the removal** - Check database logs, migration scripts, or deployment scripts

---

## IMPORTANT NOTES

⚠️ **We did NOT remove these routines** - Our operations were read-only on the source database.

⚠️ **The target database (`goldendish_hms_test`) contains all 8 routines** - They can be restored from there if needed.

⚠️ **The source database currently has only 5 routines** - All with empty/invalid definitions.

