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
            DROP PROCEDURE IF EXISTS sp_process_sale_menu_items;
        ");

        DB::unprepared("
            CREATE PROCEDURE sp_process_sale_menu_items(
                IN p_sale_id INT,
                OUT p_status INT,
                OUT p_message VARCHAR(255),
                OUT p_processed_count INT
            )
            BEGIN
                DECLARE v_sale_detail_id INT;
                DECLARE v_finished INT DEFAULT 0;
                DECLARE v_proc_status INT;
                DECLARE v_proc_message VARCHAR(255);
                DECLARE v_count INT DEFAULT 0;
                DECLARE v_sale_exists INT DEFAULT 0;
                
                DECLARE cur_sale_details CURSOR FOR
                    SELECT id
                    FROM sale_details
                    WHERE sale_id = p_sale_id;
                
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
                    SET p_processed_count = v_count;
                END;
                
                main_block: BEGIN
                
                -- Validate sale exists
                SELECT COUNT(*)
                INTO v_sale_exists
                FROM sales
                WHERE id = p_sale_id;
                
                IF v_sale_exists = 0 THEN
                    SET p_status = 0;
                    SET p_message = 'Sale not found';
                    SET p_processed_count = 0;
                    LEAVE main_block;
                END IF;
                
                -- Start transaction
                START TRANSACTION;
                
                -- Process each sale detail
                OPEN cur_sale_details;
                
                detail_loop: LOOP
                    FETCH cur_sale_details INTO v_sale_detail_id;
                    
                    IF v_finished = 1 THEN
                        LEAVE detail_loop;
                    END IF;
                    
                    -- Call the menu sale processing procedure for each detail
                    CALL sp_process_menu_sale(v_sale_detail_id, v_proc_status, v_proc_message);
                    
                    IF v_proc_status = 1 THEN
                        SET v_count = v_count + 1;
                    ELSE
                        -- If processing fails, rollback and return error
                        ROLLBACK;
                        SET p_status = 0;
                        SET p_message = CONCAT('Failed processing sale detail ID ', v_sale_detail_id, ': ', v_proc_message);
                        SET p_processed_count = v_count;
                        LEAVE main_block;
                    END IF;
                    
                END LOOP;
                
                CLOSE cur_sale_details;
                
                -- Commit transaction
                COMMIT;
                
                SET p_status = 1;
                SET p_message = CONCAT('Successfully processed ', v_count, ' menu item(s) for sale ID ', p_sale_id);
                SET p_processed_count = v_count;
                
                END main_block;
            END
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_process_sale_menu_items;");
    }
};

