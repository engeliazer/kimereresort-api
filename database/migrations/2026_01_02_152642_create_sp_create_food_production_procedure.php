<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_create_food_production;
        ");

        DB::unprepared("
            CREATE PROCEDURE sp_create_food_production(
                IN p_food_type_id INT,
                IN p_produced_product_id INT,
                IN p_produced_qty DECIMAL(18,6),
                IN p_kitchen_store_id INT,
                IN p_created_by INT,
                IN p_notes VARCHAR(500),
                OUT p_status INT,
                OUT p_message VARCHAR(255),
                OUT p_production_id INT
            )
            BEGIN
                DECLARE v_production_no VARCHAR(30);
                DECLARE v_bom_component_id INT;
                DECLARE v_bom_component_qty DECIMAL(18,6);
                DECLARE v_bom_uom VARCHAR(30);
                DECLARE v_calculated_qty DECIMAL(18,6);
                DECLARE v_stock_available DECIMAL(18,6);
                DECLARE v_finished INT DEFAULT 0;
                DECLARE v_product_exists INT DEFAULT 0;
                DECLARE v_product_status INT DEFAULT 0;
                DECLARE v_food_type_exists INT DEFAULT 0;
                DECLARE v_food_type_active INT DEFAULT 0;
                DECLARE v_bom_exists INT DEFAULT 0;
                
                DECLARE cur_bom CURSOR FOR
                    SELECT component_product_id, component_qty, uom
                    FROM food_bom
                    WHERE food_type_id = p_food_type_id
                      AND product_id = p_produced_product_id
                      AND (store_id = p_kitchen_store_id OR store_id IS NULL)
                      AND is_active = 1
                      AND (effective_from IS NULL OR effective_from <= CURDATE())
                      AND (effective_to IS NULL OR effective_to >= CURDATE());
                
                DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_finished = 1;
                
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    GET DIAGNOSTICS CONDITION 1
                        @sqlstate = RETURNED_SQLSTATE,
                        @errno = MYSQL_ERRNO,
                        @text = MESSAGE_TEXT;
                    SET p_status = 0;
                    SET p_message = CONCAT('Error: ', @sqlstate, ' - ', @text);
                    SET p_production_id = NULL;
                END;
                
                main_block: BEGIN
                
                -- Validate inputs
                -- Check if food type exists and is active
                SELECT COUNT(*) INTO v_food_type_exists
                FROM food_types
                WHERE id = p_food_type_id;
                
                IF v_food_type_exists = 0 THEN
                    SET p_status = 0;
                    SET p_message = 'Food type not found';
                    SET p_production_id = NULL;
                    LEAVE main_block;
                END IF;
                
                SELECT COUNT(*) INTO v_food_type_active
                FROM food_types
                WHERE id = p_food_type_id
                  AND is_active = 1;
                
                IF v_food_type_active = 0 THEN
                    SET p_status = 0;
                    SET p_message = 'Food type is not active';
                    SET p_production_id = NULL;
                    LEAVE main_block;
                END IF;
                
                -- Check if produced product exists and get its status
                SELECT COUNT(*), COALESCE(status, 1) INTO v_product_exists, v_product_status
                FROM products
                WHERE id = p_produced_product_id;
                
                IF v_product_exists = 0 THEN
                    SET p_status = 0;
                    SET p_message = 'Produced product not found';
                    SET p_production_id = NULL;
                    LEAVE main_block;
                END IF;
                
                -- Check if produced product is active (status = 1)
                IF v_product_status != 1 THEN
                    SET p_status = 0;
                    SET p_message = 'Produced product is not active (status = 0)';
                    SET p_production_id = NULL;
                    LEAVE main_block;
                END IF;
                
                -- Check if BOM exists for the food type and product
                SELECT COUNT(*) INTO v_bom_exists
                FROM food_bom
                WHERE food_type_id = p_food_type_id
                  AND product_id = p_produced_product_id
                  AND (store_id = p_kitchen_store_id OR store_id IS NULL)
                  AND is_active = 1
                  AND (effective_from IS NULL OR effective_from <= CURDATE())
                  AND (effective_to IS NULL OR effective_to >= CURDATE());
                
                IF v_bom_exists = 0 THEN
                    SET p_status = 0;
                    SET p_message = 'No active BOM found for this food type and product';
                    SET p_production_id = NULL;
                    LEAVE main_block;
                END IF;
                
                -- Generate production number (FP-YYYY-NNNNNN format)
                SELECT CONCAT('FP-', YEAR(CURDATE()), '-', LPAD(COALESCE(MAX(CAST(SUBSTRING(production_no, 8) AS UNSIGNED)), 0) + 1, 6, '0'))
                INTO v_production_no
                FROM food_productions
                WHERE production_no LIKE CONCAT('FP-', YEAR(CURDATE()), '-%');
                
                -- Start transaction
                START TRANSACTION;
                
                -- Create food production header
                INSERT INTO food_productions (
                    production_no,
                    production_date,
                    kitchen_store_id,
                    food_type_id,
                    produced_product_id,
                    produced_qty,
                    status,
                    notes,
                    created_by,
                    created_at,
                    updated_at
                ) VALUES (
                    v_production_no,
                    NOW(),
                    p_kitchen_store_id,
                    p_food_type_id,
                    p_produced_product_id,
                    p_produced_qty,
                    'DRAFT',
                    p_notes,
                    p_created_by,
                    NOW(),
                    NOW()
                );
                
                SET p_production_id = LAST_INSERT_ID();
                
                -- Process BOM components and create production details
                OPEN cur_bom;
                
                bom_loop: LOOP
                    FETCH cur_bom INTO v_bom_component_id, v_bom_component_qty, v_bom_uom;
                    
                    IF v_finished = 1 THEN
                        LEAVE bom_loop;
                    END IF;
                    
                    -- Calculate required quantity (BOM qty * production qty)
                    SET v_calculated_qty = v_bom_component_qty * p_produced_qty;
                    
                    -- Check stock availability
                    SELECT COALESCE(quantity, 0) INTO v_stock_available
                    FROM stock_statuses
                    WHERE product_id = v_bom_component_id
                      AND store_id = p_kitchen_store_id;
                    
                    IF v_stock_available < v_calculated_qty THEN
                        ROLLBACK;
                        SET p_status = 0;
                        SET p_message = CONCAT('Insufficient stock for component product ID ', v_bom_component_id, '. Available: ', v_stock_available, ', Required: ', v_calculated_qty);
                        SET p_production_id = NULL;
                        LEAVE main_block;
                    END IF;
                    
                    -- Create production detail
                    INSERT INTO food_production_details (
                        food_production_id,
                        raw_product_id,
                        raw_qty_used,
                        uom,
                        created_at,
                        updated_at
                    ) VALUES (
                        p_production_id,
                        v_bom_component_id,
                        v_calculated_qty,
                        v_bom_uom,
                        NOW(),
                        NOW()
                    );
                    
                    -- Deduct raw material from stock
                    UPDATE stock_statuses
                    SET quantity = quantity - v_calculated_qty,
                        updated_at = NOW(),
                        updated_by = p_created_by
                    WHERE product_id = v_bom_component_id
                      AND store_id = p_kitchen_store_id;
                    
                    -- Record stock movement (raw material consumption)
                    INSERT INTO stock_movements (
                        product_id,
                        from_store_id,
                        to_store_id,
                        quantity,
                        activity,
                        description,
                        movement_date,
                        created_by,
                        created_at,
                        updated_at
                    ) VALUES (
                        v_bom_component_id,
                        p_kitchen_store_id,
                        p_kitchen_store_id,
                        v_calculated_qty,
                        'FOOD PRODUCTION',
                        CONCAT('Raw material consumed for production ', v_production_no),
                        CURDATE(),
                        p_created_by,
                        NOW(),
                        NOW()
                    );
                    
                END LOOP;
                
                CLOSE cur_bom;
                
                -- Add produced product to stock
                INSERT INTO stock_statuses (
                    product_id,
                    store_id,
                    quantity,
                    activity,
                    created_by,
                    updated_by,
                    created_at,
                    updated_at
                ) VALUES (
                    p_produced_product_id,
                    p_kitchen_store_id,
                    p_produced_qty,
                    'FOOD PRODUCTION',
                    p_created_by,
                    p_created_by,
                    NOW(),
                    NOW()
                )
                ON DUPLICATE KEY UPDATE
                    quantity = quantity + p_produced_qty,
                    updated_at = NOW(),
                    updated_by = p_created_by;
                
                -- Record stock movement (produced product added)
                INSERT INTO stock_movements (
                    product_id,
                    from_store_id,
                    to_store_id,
                    quantity,
                    activity,
                    description,
                    movement_date,
                    created_by,
                    created_at,
                    updated_at
                ) VALUES (
                    p_produced_product_id,
                    p_kitchen_store_id,
                    p_kitchen_store_id,
                    p_produced_qty,
                    'FOOD PRODUCTION',
                    CONCAT('Produced product added from production ', v_production_no),
                    CURDATE(),
                    p_created_by,
                    NOW(),
                    NOW()
                );
                
                -- Commit transaction
                COMMIT;
                
                SET p_status = 1;
                SET p_message = CONCAT('Food production created successfully. Production No: ', v_production_no);
                
                END main_block;
            END
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_create_food_production;");
    }
};

