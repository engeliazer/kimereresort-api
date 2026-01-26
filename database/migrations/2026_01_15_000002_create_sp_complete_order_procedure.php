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
            DROP PROCEDURE IF EXISTS sp_complete_order;
        ");

        DB::unprepared("
            CREATE PROCEDURE sp_complete_order(
                IN p_order_id INT,
                IN p_updated_by INT,
                OUT p_result_status INT,
                OUT p_result_message VARCHAR(255)
            )
            BEGIN
                DECLARE v_order_exists INT DEFAULT 0;
                DECLARE v_current_status VARCHAR(50);
                DECLARE v_store_id INT;
                DECLARE v_total_amount DECIMAL(18,2);
                DECLARE v_stock_session_id INT DEFAULT 0;
                DECLARE v_sale_id INT;
                DECLARE v_order_detail_id INT;
                DECLARE v_product_id INT;
                DECLARE v_quantity DECIMAL(10,2);
                DECLARE v_unit_price DECIMAL(10,2);
                DECLARE v_subtotal DECIMAL(10,2);
                DECLARE v_discount_rate DECIMAL(10,2);
                DECLARE v_description TEXT;
                DECLARE v_business_type VARCHAR(50);
                DECLARE v_from_previous_quantity DECIMAL(10,2) DEFAULT 0;
                DECLARE v_to_previous_quantity DECIMAL(10,2) DEFAULT 0;
                DECLARE v_from_new_quantity DECIMAL(10,2) DEFAULT 0;
                DECLARE v_to_new_quantity DECIMAL(10,2) DEFAULT 0;
                DECLARE v_finished INT DEFAULT 0;
                
                DECLARE cur_order_details CURSOR FOR
                    SELECT id, product_id, quantity, unit_price, subtotal, discount_rate, description
                    FROM order_details
                    WHERE order_id = p_order_id;
                
                DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_finished = 1;
                
                -- TEMPORARILY COMMENTED OUT TO SEE REAL ERRORS
                -- DECLARE EXIT HANDLER FOR SQLEXCEPTION
                -- BEGIN
                --     ROLLBACK;
                --     GET DIAGNOSTICS CONDITION 1
                --         @sqlstate = RETURNED_SQLSTATE,
                --         @errno = MYSQL_ERRNO,
                --         @text = MESSAGE_TEXT;
                --     SET p_result_status = 0;
                --     SET p_result_message = CONCAT('SQL Error [', COALESCE(@sqlstate, ''), '][', COALESCE(CAST(@errno AS CHAR), ''), ']: ', COALESCE(@text, 'Unknown error'));
                -- END;
                
                -- Initialize OUT parameters
                SET p_result_status = 0;
                SET p_result_message = '';
                
                -- Guard 1: Check if order exists
                SELECT COUNT(*) INTO v_order_exists
                FROM orders
                WHERE id = p_order_id;
                
                main_block: BEGIN
                
                IF v_order_exists = 0 THEN
                    SET p_result_status = 404;
                    SET p_result_message = 'Order not found';
                    LEAVE main_block;
                END IF;
                
                -- Guard 2: Check if order is already completed (PREVENTS DOUBLE PROCESSING)
                SELECT status, store_id, total_amount
                INTO v_current_status, v_store_id, v_total_amount
                FROM orders
                WHERE id = p_order_id;
                
                IF v_current_status = 'COMPLETED' THEN
                    SET p_result_status = 400;
                    SET p_result_message = 'Order is already completed';
                    LEAVE main_block;
                END IF;
                
                -- Check if sale already exists (extra guard)
                IF EXISTS (SELECT 1 FROM sales WHERE order_id = p_order_id) THEN
                    SET p_result_status = 400;
                    SET p_result_message = 'Sale already exists for this order';
                    LEAVE main_block;
                END IF;
                
                -- Get active stock session (handle null)
                SELECT COALESCE(id, 0) INTO v_stock_session_id
                FROM stock_sessions
                WHERE store_id = v_store_id
                  AND status != 'VERIFIED'
                LIMIT 1;
                
                START TRANSACTION;
                
                -- Update order status to COMPLETED
                UPDATE orders
                SET status = 'COMPLETED',
                    updated_by = p_updated_by,
                    updated_at = NOW()
                WHERE id = p_order_id;
                
                -- Create sales record
                INSERT INTO sales (
                    order_id,
                    store_id,
                    total_amount,
                    created_by,
                    stock_session_id,
                    created_at,
                    updated_at
                ) VALUES (
                    p_order_id,
                    v_store_id,
                    v_total_amount,
                    p_updated_by,
                    v_stock_session_id,
                    NOW(),
                    NOW()
                );
                
                SET v_sale_id = LAST_INSERT_ID();
                
                -- Process order details: create sale_details and stock movements
                OPEN cur_order_details;
                
                detail_loop: LOOP
                    FETCH cur_order_details INTO
                        v_order_detail_id,
                        v_product_id,
                        v_quantity,
                        v_unit_price,
                        v_subtotal,
                        v_discount_rate,
                        v_description;
                    
                    IF v_finished = 1 THEN
                        LEAVE detail_loop;
                    END IF;
                    
                    -- Create sale detail
                    -- Note: discount_rate column doesn't exist in sale_details table
                    INSERT INTO sale_details (
                        sale_id,
                        product_id,
                        quantity,
                        unit_price,
                        subtotal,
                        created_by,
                        description,
                        store_id,
                        stock_session_id,
                        created_at,
                        updated_at
                    ) VALUES (
                        v_sale_id,
                        v_product_id,
                        v_quantity,
                        v_unit_price,
                        v_subtotal,
                        p_updated_by,
                        v_description,
                        v_store_id,
                        v_stock_session_id,
                        NOW(),
                        NOW()
                    );
                    
                    -- Process stock movement (only for Products/Material)
                    -- Get product business_type (handle NULL case)
                    SET v_business_type = NULL;
                    SELECT pc.business_type INTO v_business_type
                    FROM products p
                    JOIN product_categories pc ON p.category_id = pc.id
                    WHERE p.id = v_product_id
                    LIMIT 1;
                    
                    -- Only process stock movement for Products or Material
                    IF v_business_type IS NOT NULL AND v_business_type IN ('Products', 'Material') THEN
                        -- Get previous quantities
                        -- from_store_id = v_store_id, to_store_id = 1
                        IF v_store_id != 1 THEN
                            SELECT COALESCE(quantity, 0) INTO v_from_previous_quantity
                            FROM stock_statuses
                            WHERE product_id = v_product_id
                              AND store_id = v_store_id
                            LIMIT 1;
                        ELSE
                            SET v_from_previous_quantity = 0;
                        END IF;
                        
                        SET v_to_previous_quantity = 0; -- to_store_id = 1, always 0
                        
                        -- Calculate new quantities (Addition: subtract from source, add to destination)
                        IF v_store_id != 1 THEN
                            SET v_from_new_quantity = GREATEST(0, v_from_previous_quantity - v_quantity);
                        ELSE
                            SET v_from_new_quantity = 0;
                        END IF;
                        SET v_to_new_quantity = 0; -- to_store_id = 1, always 0
                        
                        -- Create stock movement record
                        INSERT INTO stock_movements (
                            product_id,
                            from_store_id,
                            to_store_id,
                            quantity,
                            activity,
                            description,
                            movement_date,
                            created_by,
                            stock_session_id,
                            from_previous_quantity,
                            to_previous_quantity,
                            from_new_quantity,
                            to_new_quantity,
                            created_at,
                            updated_at
                        ) VALUES (
                            v_product_id,
                            v_store_id,
                            1,
                            v_quantity,
                            'Order confirmation',
                            'Existing Order Conformation',
                            NOW(),
                            p_updated_by,
                            v_stock_session_id,
                            v_from_previous_quantity,
                            v_to_previous_quantity,
                            v_from_new_quantity,
                            v_to_new_quantity,
                            NOW(),
                            NOW()
                        );
                        
                        -- Update stock_statuses for to_store (store_id = 1, skip)
                        -- Update stock_statuses for from_store (if not store_id = 1)
                        IF v_store_id != 1 THEN
                            -- Update or create stock_status for from_store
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
                                v_product_id,
                                v_store_id,
                                v_from_new_quantity,
                                'Order confirmation',
                                p_updated_by,
                                p_updated_by,
                                NOW(),
                                NOW()
                            )
                            ON DUPLICATE KEY UPDATE
                                quantity = v_from_new_quantity,
                                updated_by = p_updated_by,
                                updated_at = NOW();
                        END IF;
                        
                        -- Update product_price_lists for from_store (if not store_id = 1)
                        IF v_store_id != 1 THEN
                            UPDATE product_price_lists
                            SET current_quantity = GREATEST(0, current_quantity - v_quantity),
                                updated_at = NOW()
                            WHERE product_id = v_product_id
                              AND service_center_id = v_store_id;
                        END IF;
                    END IF;
                    
                END LOOP;
                
                CLOSE cur_order_details;
                
                -- Call sp_process_sale_menu_components to handle menu component stock movements
                -- Wrap in handler to catch errors but don't fail the order completion
                BEGIN
                    DECLARE CONTINUE HANDLER FOR SQLEXCEPTION
                    BEGIN
                        -- If sp_process_sale_menu_components fails, log but don't fail the order completion
                        SET @menu_components_error = 1;
                    END;
                    
                    SET @menu_status = 0;
                    SET @menu_message = '';
                    CALL sp_process_sale_menu_components(v_sale_id, @menu_status, @menu_message);
                END;
                
                -- Call sp_stock_verification (with error handling to prevent failure)
                -- Wrap in handler to catch errors from sp_stock_verification
                BEGIN
                    DECLARE CONTINUE HANDLER FOR SQLEXCEPTION
                    BEGIN
                        -- If sp_stock_verification fails, log but don't fail the order completion
                        SET @stock_verification_error = 1;
                    END;
                    
                    SET @stock_verification_message = '';
                    CALL sp_stock_verification(v_store_id, @stock_verification_message);
                END;
                
                COMMIT;
                
                SET p_result_status = 100;
                SET p_result_message = 'Order completed successfully';
                
                END main_block;
            END
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_complete_order;
        ");
    }
};

