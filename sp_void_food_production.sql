-- =====================================================
-- Stored procedure: sp_void_food_production
-- This procedure voids a food production and reverses
-- all stock movements made during production creation
-- =====================================================

DROP PROCEDURE IF EXISTS sp_void_food_production;

DELIMITER $$

CREATE PROCEDURE sp_void_food_production(
    IN p_production_id INT,
    IN p_voided_by INT,
    IN p_void_reason VARCHAR(255),
    OUT p_status INT,
    OUT p_message VARCHAR(255)
)
BEGIN
    DECLARE v_production_status VARCHAR(25);
    DECLARE v_production_no VARCHAR(30);
    DECLARE v_kitchen_store_id INT;
    DECLARE v_produced_product_id INT;
    DECLARE v_produced_qty DECIMAL(18,6);
    DECLARE v_raw_product_id INT;
    DECLARE v_raw_qty_used DECIMAL(18,6);
    DECLARE v_finished INT DEFAULT 0;
    DECLARE v_production_exists INT DEFAULT 0;
    DECLARE v_stock_updated INT DEFAULT 0;
    
    DECLARE cur_production_details CURSOR FOR
        SELECT raw_product_id, raw_qty_used
        FROM food_production_details
        WHERE food_production_id = p_production_id;
    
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
    
    -- Validate that production exists
    SELECT COUNT(*) INTO v_production_exists
    FROM food_productions
    WHERE id = p_production_id;
    
    IF v_production_exists = 0 THEN
        SET p_status = 0;
        SET p_message = CONCAT('Food production not found. ID: ', p_production_id);
        LEAVE main_block;
    END IF;
    
    -- Get production details
    SELECT status, production_no, kitchen_store_id, produced_product_id, produced_qty
    INTO v_production_status, v_production_no, v_kitchen_store_id, v_produced_product_id, v_produced_qty
    FROM food_productions
    WHERE id = p_production_id;
    
    -- Check if production is already voided
    IF v_production_status = 'VOID' THEN
        SET p_status = 0;
        SET p_message = 'Production is already voided';
        LEAVE main_block;
    END IF;
    
    -- Start transaction
    START TRANSACTION;
    
    -- Process production details (raw materials) and reverse stock
    OPEN cur_production_details;
    
    details_loop: LOOP
        FETCH cur_production_details INTO v_raw_product_id, v_raw_qty_used;
        
        IF v_finished = 1 THEN
            LEAVE details_loop;
        END IF;
        
        -- Add back raw material to stock (reverse the deduction)
        UPDATE stock_statuses
        SET quantity = quantity + v_raw_qty_used,
            updated_at = NOW(),
            updated_by = p_voided_by
        WHERE product_id = v_raw_product_id
          AND store_id = v_kitchen_store_id;
        
        -- Check if update was successful
        IF ROW_COUNT() = 0 THEN
            ROLLBACK;
            SET p_status = 0;
            SET p_message = CONCAT('Failed to reverse stock for raw product ID ', v_raw_product_id, '. Stock record may not exist.');
            LEAVE main_block;
        END IF;
        
        SET v_stock_updated = 1;
        
        -- Record stock movement (raw material return)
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
            v_raw_product_id,
            v_kitchen_store_id,
            v_kitchen_store_id,
            v_raw_qty_used,
            'VOIDED PRODUCTION',
            CONCAT('Raw material returned from voided production ', v_production_no),
            CURDATE(),
            p_voided_by,
            NOW(),
            NOW()
        );
        
    END LOOP;
    
    CLOSE cur_production_details;
    
    -- Remove produced product from stock (reverse the addition)
    UPDATE stock_statuses
    SET quantity = quantity - v_produced_qty,
        updated_at = NOW(),
        updated_by = p_voided_by
    WHERE product_id = v_produced_product_id
      AND store_id = v_kitchen_store_id;
    
    -- Check if update was successful
    IF ROW_COUNT() = 0 THEN
        ROLLBACK;
        SET p_status = 0;
        SET p_message = CONCAT('Failed to remove produced product from stock. Product ID: ', v_produced_product_id, ', Store ID: ', v_kitchen_store_id);
        LEAVE main_block;
    END IF;
    
    -- Record stock movement (produced product removal)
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
        v_produced_product_id,
        v_kitchen_store_id,
        v_kitchen_store_id,
        v_produced_qty,
        'VOIDED PRODUCTION',
        CONCAT('Produced product removed from voided production ', v_production_no),
        CURDATE(),
        p_voided_by,
        NOW(),
        NOW()
    );
    
    -- Update production status to VOID
    UPDATE food_productions
    SET status = 'VOID',
        voided_by = p_voided_by,
        voided_at = NOW(),
        void_reason = p_void_reason,
        updated_at = NOW()
    WHERE id = p_production_id;
    
    -- Commit transaction
    COMMIT;
    
    SET p_status = 1;
    SET p_message = CONCAT('Food production voided successfully. Production No: ', v_production_no);
    
    END main_block;
    
END$$

DELIMITER ;

