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
            DROP PROCEDURE IF EXISTS sp_create_order;
        ");

        DB::unprepared("
            CREATE PROCEDURE sp_create_order(
                IN p_customer_id INT,
                IN p_store_id INT,
                IN p_order_date DATE,
                IN p_total_amount DECIMAL(18,2),
                IN p_created_by INT,
                IN p_status VARCHAR(50),
                IN p_table_name VARCHAR(255),
                IN p_table_description VARCHAR(500),
                IN p_order_details JSON,
                OUT p_result_status INT,
                OUT p_result_message VARCHAR(255),
                OUT p_order_id INT
            )
            BEGIN
                DECLARE v_order_number VARCHAR(50);
                DECLARE v_stock_session_id INT DEFAULT 0;
                DECLARE v_order_count INT DEFAULT 0;
                DECLARE v_customer_exists INT DEFAULT 0;
                DECLARE v_store_exists INT DEFAULT 0;
                DECLARE v_order_detail_count INT DEFAULT 0;
                DECLARE v_detail_index INT DEFAULT 0;
                DECLARE v_product_id INT;
                DECLARE v_quantity DECIMAL(10,2);
                DECLARE v_unit_price DECIMAL(10,2);
                DECLARE v_subtotal DECIMAL(10,2);
                DECLARE v_discount_rate DECIMAL(10,2);
                DECLARE v_description TEXT;
                DECLARE v_order_detail_status VARCHAR(50);
                DECLARE v_finished INT DEFAULT 0;
                
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    GET DIAGNOSTICS CONDITION 1
                        @sqlstate = RETURNED_SQLSTATE,
                        @errno = MYSQL_ERRNO,
                        @text = MESSAGE_TEXT;
                    SET p_result_status = 0;
                    SET p_result_message = CONCAT('Error: ', COALESCE(@text, 'Unknown error'));
                    SET p_order_id = NULL;
                END;
                
                -- Initialize OUT parameters
                SET p_result_status = 0;
                SET p_result_message = '';
                SET p_order_id = NULL;
                
                -- Validate customer exists
                SELECT COUNT(*) INTO v_customer_exists
                FROM customers
                WHERE id = p_customer_id;
                
                main_block: BEGIN
                
                IF v_customer_exists = 0 THEN
                    SET p_result_status = 404;
                    SET p_result_message = 'Customer not found';
                    SET p_order_id = NULL;
                    LEAVE main_block;
                END IF;
                
                -- Validate store exists
                SELECT COUNT(*) INTO v_store_exists
                FROM service_centers
                WHERE id = p_store_id;
                
                IF v_store_exists = 0 THEN
                    SET p_result_status = 404;
                    SET p_result_message = 'Store not found';
                    SET p_order_id = NULL;
                    LEAVE main_block;
                END IF;
                
                -- Get active stock session (handle null)
                SELECT COALESCE(id, 0) INTO v_stock_session_id
                FROM stock_sessions
                WHERE store_id = p_store_id
                  AND status != 'VERIFIED'
                LIMIT 1;
                
                -- Generate order number (store_id-customer_id-sequential)
                SELECT COUNT(*) INTO v_order_count
                FROM orders
                WHERE store_id = p_store_id
                  AND DATE(order_date) = p_order_date;
                
                SET v_order_count = v_order_count + 1;
                SET v_order_number = CONCAT(p_store_id, '-', p_customer_id, '-', LPAD(v_order_count, 4, '0'));
                
                -- Validate order_details JSON is not empty
                SET v_order_detail_count = JSON_LENGTH(p_order_details);
                
                IF v_order_detail_count = 0 THEN
                    SET p_result_status = 400;
                    SET p_result_message = 'Order details cannot be empty';
                    SET p_order_id = NULL;
                    LEAVE main_block;
                END IF;
                
                START TRANSACTION;
                
                -- Create order record
                INSERT INTO orders (
                    customer_id,
                    store_id,
                    order_date,
                    total_amount,
                    created_by,
                    order_number,
                    status,
                    stock_session_id,
                    created_at,
                    updated_at
                ) VALUES (
                    p_customer_id,
                    p_store_id,
                    p_order_date,
                    p_total_amount,
                    p_created_by,
                    v_order_number,
                    p_status,
                    v_stock_session_id,
                    NOW(),
                    NOW()
                );
                
                SET p_order_id = LAST_INSERT_ID();
                
                -- Create table billing if table_name is provided
                IF p_table_name IS NOT NULL AND p_table_name != '' THEN
                    INSERT INTO table_billings (
                        order_id,
                        name,
                        description,
                        bill_amount,
                        status,
                        stock_session_id,
                        created_by,
                        updated_by,
                        created_at,
                        updated_at
                    ) VALUES (
                        p_order_id,
                        p_table_name,
                        COALESCE(p_table_description, p_table_name),
                        p_total_amount,
                        IF(p_status = 'COMPLETED', 'OPEN', p_status),
                        v_stock_session_id,
                        p_created_by,
                        p_created_by,
                        NOW(),
                        NOW()
                    );
                END IF;
                
                -- Process order details from JSON
                SET v_detail_index = 0;
                
                detail_loop: WHILE v_detail_index < v_order_detail_count DO
                    SET v_product_id = JSON_UNQUOTE(JSON_EXTRACT(p_order_details, CONCAT('$[', v_detail_index, '].product_id')));
                    SET v_quantity = JSON_UNQUOTE(JSON_EXTRACT(p_order_details, CONCAT('$[', v_detail_index, '].quantity')));
                    SET v_unit_price = JSON_UNQUOTE(JSON_EXTRACT(p_order_details, CONCAT('$[', v_detail_index, '].sell_price')));
                    SET v_subtotal = JSON_UNQUOTE(JSON_EXTRACT(p_order_details, CONCAT('$[', v_detail_index, '].amount')));
                    SET v_discount_rate = COALESCE(JSON_UNQUOTE(JSON_EXTRACT(p_order_details, CONCAT('$[', v_detail_index, '].discount'))), 0);
                    SET v_description = JSON_UNQUOTE(JSON_EXTRACT(p_order_details, CONCAT('$[', v_detail_index, '].description')));
                    
                    -- Set order detail status based on table_name
                    IF p_table_name IS NOT NULL AND p_table_name != '' THEN
                        SET v_order_detail_status = 'WAITING';
                    ELSE
                        SET v_order_detail_status = p_status;
                    END IF;
                    
                    -- Validate product exists
                    IF NOT EXISTS (SELECT 1 FROM products WHERE id = v_product_id) THEN
                        ROLLBACK;
                        SET p_result_status = 404;
                        SET p_result_message = CONCAT('Product not found: ', v_product_id);
                        SET p_order_id = NULL;
                        LEAVE main_block;
                    END IF;
                    
                    -- Insert order detail
                    INSERT INTO order_details (
                        order_id,
                        product_id,
                        quantity,
                        unit_price,
                        subtotal,
                        created_by,
                        discount_rate,
                        description,
                        status,
                        created_at,
                        updated_at
                    ) VALUES (
                        p_order_id,
                        v_product_id,
                        v_quantity,
                        v_unit_price,
                        v_subtotal,
                        p_created_by,
                        v_discount_rate,
                        v_description,
                        v_order_detail_status,
                        NOW(),
                        NOW()
                    );
                    
                    SET v_detail_index = v_detail_index + 1;
                END WHILE;
                
                COMMIT;
                
                SET p_result_status = 100;
                SET p_result_message = 'Order created successfully';
                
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
            DROP PROCEDURE IF EXISTS sp_create_order;
        ");
    }
};

