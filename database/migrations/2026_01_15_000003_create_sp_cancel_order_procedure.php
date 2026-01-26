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
            DROP PROCEDURE IF EXISTS sp_cancel_order;
        ");

        DB::unprepared("
            CREATE PROCEDURE sp_cancel_order(
                IN p_order_id INT,
                IN p_cancelled_by INT,
                IN p_reason VARCHAR(500),
                OUT p_result_status INT,
                OUT p_result_message VARCHAR(255)
            )
            BEGIN
                DECLARE v_order_exists INT DEFAULT 0;
                DECLARE v_current_status VARCHAR(50);
                DECLARE v_store_id INT;
                DECLARE v_sale_id INT;
                DECLARE v_payment_status VARCHAR(50);
                DECLARE v_stock_session_id INT DEFAULT 0;
                DECLARE v_order_detail_id INT;
                DECLARE v_product_id INT;
                DECLARE v_quantity DECIMAL(10,2);
                DECLARE v_unit_price DECIMAL(10,2);
                DECLARE v_subtotal DECIMAL(10,2);
                DECLARE v_description TEXT;
                DECLARE v_business_type VARCHAR(50);
                DECLARE v_from_previous_quantity DECIMAL(10,2) DEFAULT 0;
                DECLARE v_to_previous_quantity DECIMAL(10,2) DEFAULT 0;
                DECLARE v_from_new_quantity DECIMAL(10,2) DEFAULT 0;
                DECLARE v_to_new_quantity DECIMAL(10,2) DEFAULT 0;
                DECLARE v_finished INT DEFAULT 0;
                DECLARE v_order_number VARCHAR(50);
                
                DECLARE cur_sale_details CURSOR FOR
                    SELECT product_id, quantity, unit_price, subtotal, description
                    FROM sale_details
                    WHERE sale_id = v_sale_id;
                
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
                
                -- Get order details
                SELECT status, store_id, order_number
                INTO v_current_status, v_store_id, v_order_number
                FROM orders
                WHERE id = p_order_id;
                
                -- Guard 2: Check if order is already cancelled
                IF v_current_status = 'CANCELLED' THEN
                    SET p_result_status = 400;
                    SET p_result_message = 'Order is already cancelled';
                    LEAVE main_block;
                END IF;
                
                -- Guard 3: If order is completed, check payment status
                IF v_current_status = 'COMPLETED' THEN
                    -- Get sale_id and payment_status
                    SELECT id, COALESCE(payment_status, 'PENDING') INTO v_sale_id, v_payment_status
                    FROM sales
                    WHERE order_id = p_order_id
                    LIMIT 1;
                    
                    -- Guard 4: Check payment status - cannot cancel FULL or PARTIAL paid orders
                    IF v_payment_status IN ('FULL', 'PARTIAL') THEN
                        SET p_result_status = 400;
                        SET p_result_message = CONCAT('Cannot cancel order with payment status: ', v_payment_status);
                        LEAVE main_block;
                    END IF;
                    
                    -- Guard 5: Check if sale exists
                    IF v_sale_id IS NULL THEN
                        SET p_result_status = 404;
                        SET p_result_message = 'Sale not found for this order';
                        LEAVE main_block;
                    END IF;
                END IF;
                
                START TRANSACTION;
                
                -- Scenario 1: Order NOT Completed (Simple)
                IF v_current_status != 'COMPLETED' THEN
                    -- Just update order status to CANCELLED
                    UPDATE orders
                    SET status = 'CANCELLED',
                        updated_by = p_cancelled_by,
                        updated_at = NOW()
                    WHERE id = p_order_id;
                    
                    COMMIT;
                    SET p_result_status = 100;
                    SET p_result_message = 'Order cancelled successfully';
                    LEAVE main_block;
                END IF;
                
                -- Scenario 2: Order IS Completed (Complex - reverse stock)
                -- Get active stock session for stock movements
                SELECT COALESCE(id, 0) INTO v_stock_session_id
                FROM stock_sessions
                WHERE store_id = v_store_id
                  AND status != 'VERIFIED'
                LIMIT 1;
                
                -- Process sale_details: reverse stock movements
                OPEN cur_sale_details;
                
                reversal_loop: LOOP
                    FETCH cur_sale_details INTO
                        v_product_id,
                        v_quantity,
                        v_unit_price,
                        v_subtotal,
                        v_description;
                    
                    IF v_finished = 1 THEN
                        LEAVE reversal_loop;
                    END IF;
                    
                    -- Process stock reversal (only for Products/Material)
                    -- Get product business_type (handle NULL case)
                    SET v_business_type = NULL;
                    SELECT pc.business_type INTO v_business_type
                    FROM products p
                    JOIN product_categories pc ON p.category_id = pc.id
                    WHERE p.id = v_product_id
                    LIMIT 1;
                    
                    -- Only process stock reversal for Products or Material
                    IF v_business_type IS NOT NULL AND v_business_type IN ('Products', 'Material') THEN
                        -- Get previous quantities for reversal
                        -- Reversal: from_store_id = 1 (sold stock), to_store_id = v_store_id (return to store)
                        SET v_from_previous_quantity = 0; -- from_store_id = 1, always 0
                        
                        IF v_store_id != 1 THEN
                            SELECT COALESCE(quantity, 0) INTO v_to_previous_quantity
                            FROM stock_statuses
                            WHERE product_id = v_product_id
                              AND store_id = v_store_id
                            LIMIT 1;
                        ELSE
                            SET v_to_previous_quantity = 0;
                        END IF;
                        
                        -- Calculate new quantities (Reversal: add back to store)
                        SET v_from_new_quantity = 0; -- from_store_id = 1, always 0
                        
                        IF v_store_id != 1 THEN
                            SET v_to_new_quantity = v_to_previous_quantity + v_quantity;
                        ELSE
                            SET v_to_new_quantity = 0;
                        END IF;
                        
                        -- Create reverse stock movement record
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
                            1,
                            v_store_id,
                            v_quantity,
                            'Order Cancellation',
                            CONCAT('Cancelled Order: ', v_order_number),
                            NOW(),
                            p_cancelled_by,
                            v_stock_session_id,
                            v_from_previous_quantity,
                            v_to_previous_quantity,
                            v_from_new_quantity,
                            v_to_new_quantity,
                            NOW(),
                            NOW()
                        );
                        
                        -- Update stock_statuses for to_store (add quantity back)
                        IF v_store_id != 1 THEN
                            -- Update or create stock_status for to_store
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
                                v_to_new_quantity,
                                'Order Cancellation',
                                p_cancelled_by,
                                p_cancelled_by,
                                NOW(),
                                NOW()
                            )
                            ON DUPLICATE KEY UPDATE
                                quantity = v_to_new_quantity,
                                updated_by = p_cancelled_by,
                                updated_at = NOW();
                        END IF;
                        
                        -- Update product_price_lists for to_store (add quantity back)
                        IF v_store_id != 1 THEN
                            UPDATE product_price_lists
                            SET current_quantity = current_quantity + v_quantity,
                                updated_at = NOW()
                            WHERE product_id = v_product_id
                              AND service_center_id = v_store_id;
                        END IF;
                    END IF;
                    
                END LOOP;
                
                CLOSE cur_sale_details;
                
                -- Note: Sale cancellation is tracked via deleted_sales table (already populated by requestSaleCancellation)
                -- No need to update sales table as it doesn't have a status column
                
                -- Update order status to CANCELLED (soft delete)
                UPDATE orders
                SET status = 'CANCELLED',
                    updated_by = p_cancelled_by,
                    updated_at = NOW()
                WHERE id = p_order_id;
                
                COMMIT;
                
                SET p_result_status = 100;
                SET p_result_message = 'Order cancelled successfully';
                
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
            DROP PROCEDURE IF EXISTS sp_cancel_order;
        ");
    }
};

