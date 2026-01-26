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
            DROP PROCEDURE IF EXISTS sp_process_sale_menu_components;
        ");

        DB::unprepared("
            CREATE PROCEDURE sp_process_sale_menu_components(
                IN p_sale_id INT,
                OUT p_status INT,
                OUT p_message VARCHAR(255)
            )
            BEGIN
                DECLARE v_sale_detail_id INT;
                DECLARE v_menu_product_id INT;
                DECLARE v_sale_quantity DECIMAL(18,6);
                DECLARE v_store_id INT;
                DECLARE v_created_by INT;
                DECLARE v_component_product_id INT;
                DECLARE v_component_qty DECIMAL(18,6);
                DECLARE v_component_uom VARCHAR(30);
                DECLARE v_calculated_qty DECIMAL(18,6);
                DECLARE v_stock_available DECIMAL(18,6);
                DECLARE v_finished INT DEFAULT 0;
                DECLARE v_sale_exists INT DEFAULT 0;
                DECLARE v_menu_components_exist INT DEFAULT 0;
                DECLARE v_processed_count INT DEFAULT 0;
                
                -- Cursor for sale details with classification_id = 6
                DECLARE cur_sale_details CURSOR FOR
                    SELECT sd.id, sd.product_id, sd.quantity, sd.store_id, sd.created_by
                    FROM sale_details sd
                    JOIN products p ON sd.product_id = p.id
                    WHERE sd.sale_id = p_sale_id
                      AND p.classification_id = 6;
                
                -- Cursor for menu components
                DECLARE cur_menu_components CURSOR FOR
                    SELECT component_product_id, component_qty, uom
                    FROM menu_components
                    WHERE menu_product_id = v_menu_product_id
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
                    SET p_message = CONCAT('SQL Error [', COALESCE(@sqlstate, ''), '][', COALESCE(CAST(@errno AS CHAR), ''), ']: ', COALESCE(@text, 'Unknown error'));
                END;
                
                -- Initialize OUT parameters
                SET p_status = 0;
                SET p_message = 'Procedure started';
                
                main_block: BEGIN
                
                -- Validate that sale exists
                SELECT COUNT(*) INTO v_sale_exists
                FROM sales
                WHERE id = p_sale_id;
                
                IF v_sale_exists = 0 THEN
                    SET p_status = 0;
                    SET p_message = CONCAT('Sale not found. ID: ', p_sale_id);
                    LEAVE main_block;
                END IF;
                
                -- Start transaction
                START TRANSACTION;
                
                -- Process each sale detail with classification_id = 6
                OPEN cur_sale_details;
                
                sale_details_loop: LOOP
                    FETCH cur_sale_details INTO v_sale_detail_id, v_menu_product_id, v_sale_quantity, v_store_id, v_created_by;
                    
                    IF v_finished = 1 THEN
                        LEAVE sale_details_loop;
                    END IF;
                    
                    -- Check if product is linked to a menu type (has menu components)
                    SELECT COUNT(*) INTO v_menu_components_exist
                    FROM menu_components
                    WHERE menu_product_id = v_menu_product_id
                      AND is_active = 1
                      AND (effective_from IS NULL OR effective_from <= CURDATE())
                      AND (effective_to IS NULL OR effective_to >= CURDATE());
                    
                    IF v_menu_components_exist = 0 THEN
                        -- Not a menu item, skip to next sale detail
                        ITERATE sale_details_loop;
                    END IF;
                    
                    -- Process menu components for this product
                    SET v_finished = 0;
                    OPEN cur_menu_components;
                    
                    component_loop: LOOP
                        FETCH cur_menu_components INTO v_component_product_id, v_component_qty, v_component_uom;
                        
                        IF v_finished = 1 THEN
                            LEAVE component_loop;
                        END IF;
                        
                        -- Calculate required quantity (component qty * sale quantity)
                        SET v_calculated_qty = v_component_qty * v_sale_quantity;
                        
                        -- Check stock availability
                        SELECT COALESCE(quantity, 0) INTO v_stock_available
                        FROM stock_statuses
                        WHERE product_id = v_component_product_id
                          AND store_id = v_store_id;
                        
                        IF v_stock_available < v_calculated_qty THEN
                            ROLLBACK;
                            SET p_status = 0;
                            SET p_message = CONCAT(
                                'Insufficient stock for menu component product ID ', 
                                v_component_product_id, 
                                ' (Menu Product ID: ', 
                                v_menu_product_id, 
                                '). Available: ', 
                                v_stock_available, 
                                ', Required: ', 
                                v_calculated_qty
                            );
                            LEAVE main_block;
                        END IF;
                        
                        -- Deduct component from stock
                        UPDATE stock_statuses
                        SET quantity = quantity - v_calculated_qty,
                            updated_at = NOW(),
                            updated_by = v_created_by
                        WHERE product_id = v_component_product_id
                          AND store_id = v_store_id;
                        
                        -- Check if update was successful
                        IF ROW_COUNT() = 0 THEN
                            ROLLBACK;
                            SET p_status = 0;
                            SET p_message = CONCAT('Failed to update stock for component product ID ', v_component_product_id, '. Stock record may not exist.');
                            LEAVE main_block;
                        END IF;
                        
                        -- Record stock movement (menu component consumption)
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
                            v_component_product_id,
                            v_store_id,
                            v_store_id,
                            v_calculated_qty,
                            'MENU SALE',
                            CONCAT('Menu component consumed for sale ID ', p_sale_id, ', sale detail ID ', v_sale_detail_id, ' (Menu Product ID: ', v_menu_product_id, ')'),
                            CURDATE(),
                            v_created_by,
                            NOW(),
                            NOW()
                        );
                        
                    END LOOP;
                    
                    CLOSE cur_menu_components;
                    SET v_processed_count = v_processed_count + 1;
                    
                END LOOP;
                
                CLOSE cur_sale_details;
                
                -- Commit transaction
                COMMIT;
                
                IF v_processed_count > 0 THEN
                    SET p_status = 1;
                    SET p_message = CONCAT('Sale processed successfully. Menu components deducted for ', v_processed_count, ' menu product(s) in sale ID ', p_sale_id);
                ELSE
                    SET p_status = 1;
                    SET p_message = CONCAT('Sale processed. No menu products (classification_id = 6) with components found in sale ID ', p_sale_id);
                END IF;
                
                END main_block;
            END
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_process_sale_menu_components;");
    }
};
