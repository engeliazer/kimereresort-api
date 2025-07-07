-- View creation commands for goldendish_hms_test database

-- current_stock_summary
DROP VIEW IF EXISTS `goldendish_hms_test`.`current_stock_summary`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`current_stock_summary` AS 
select `cs`.`store_id` AS `store_id`,
`cs`.`product_id` AS `product_id`,
`p`.`name` AS `product_name`,
`p`.`category_id` AS `category_id`,
`c`.`name` AS `category_name`,
0 AS `sell_price`,
sum(`cs`.`quantity`) AS `total_quantity` 
from ((`stock_statuses` `cs` 
join `products` `p` on(`cs`.`product_id` = `p`.`id`)) 
join `product_categories` `c` on(`p`.`category_id` = `c`.`id`)) 
where `cs`.`quantity` > 0 
group by `cs`.`product_id`,`p`.`name`,`p`.`category_id`,`c`.`name`,`cs`.`store_id`;

-- sales_stock_summary
DROP VIEW IF EXISTS `goldendish_hms_test`.`sales_stock_summary`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`sales_stock_summary` AS 
select `ss`.`store_id` AS `store_id`,
`ss`.`product_id` AS `product_id`,
`p`.`name` AS `product_name`,
`p`.`category_id` AS `category_id`,
`c`.`business_type` AS `business_type`,
`c`.`name` AS `category_name`,
`ppl`.`price` AS `sell_price`,
sum(`ss`.`quantity`) AS `total_quantity`,
`sc`.`name` AS `store_name`,
`ss`.`id` AS `id` 
from ((((`stock_statuses` `ss` 
join `products` `p` on(`ss`.`product_id` = `p`.`id`)) 
join `service_centers` `sc` on(`sc`.`id` = `ss`.`store_id`)) 
join `product_categories` `c` on(`p`.`category_id` = `c`.`id`)) 
left join `product_price_lists` `ppl` on(`ppl`.`service_center_id` = `ss`.`store_id` and `ppl`.`product_id` = `ss`.`product_id`)) 
where `ss`.`quantity` is not null 
group by `ss`.`product_id`,`p`.`name`,`p`.`category_id`,`c`.`name`,`ss`.`store_id`,`ppl`.`price`,`c`.`business_type`,`sc`.`name`;

-- vw_approvals
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_approvals`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_approvals` AS 
select `a`.`store_id` AS `store_id`,
`a`.`process_id` AS `process_id`,
`a`.`id` AS `id`,
`a`.`process_name` AS `process_name`,
`a`.`description` AS `description`,
`a`.`status` AS `status`,
`a`.`created_by` AS `created_by`,
cast(`a`.`created_at` as date) AS `created_at`,
concat(`u`.`first_name`,' ',`u`.`last_name`) AS `processed_by` 
from (`approvals` `a` 
join `users` `u` on(`u`.`id` = `a`.`created_by`));

-- vw_cancellable_leases
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_cancellable_leases`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_cancellable_leases` AS 
select `l`.`id` AS `id`,
`l`.`start_date` AS `start_date`,
`l`.`end_date` AS `end_date`,
`l`.`store_id` AS `store_id`,
`l`.`rate` AS `rate`,
`l`.`quantity` AS `quantity`,
`l`.`total_amount_due` AS `total_amount_due`,
`l`.`lease_space_id` AS `lease_space_id`,
`c`.`name` AS `customer_name`,
`c`.`company` AS `company`,
`ls`.`name` AS `space_name`,
`ls`.`description` AS `space_details`,
`lst`.`name` AS `lease_category`,
`lst`.`category` AS `category`,
`lb`.`reference` AS `reference`,
`c`.`phone` AS `customer_phone`,
`c`.`email` AS `customer_email`,
`l`.`status` AS `status` 
from ((((`leases` `l` 
join `lease_bookings` `lb` on(`l`.`booking_id` = `lb`.`id`)) 
join `customers` `c` on(`c`.`id` = `l`.`customer_id`)) 
join `lease_spaces` `ls` on(`ls`.`id` = `l`.`lease_space_id`)) 
join `lease_service_types` `lst` on(`lst`.`id` = `ls`.`lease_service_type_id`)) 
where cast(`l`.`end_date` as date) > cast(current_timestamp() as date) and `l`.`status` = 'ACTIVE';

-- vw_cancellable_sales
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_cancellable_sales`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_cancellable_sales` AS 
select `s`.`id` AS `id`,
`s`.`order_id` AS `order_id`,
`s`.`store_id` AS `store_id`,
`s`.`total_amount` AS `total_amount`,
`s`.`created_by` AS `created_by`,
`s`.`updated_by` AS `updated_by`,
`s`.`created_at` AS `created_at`,
`s`.`updated_at` AS `updated_at`,
`s`.`payment_status` AS `payment_status`,
`s`.`stock_session_id` AS `stock_session_id`,
`ss`.`stock_date` AS `stock_date`,
`ss`.`status` AS `session_status`,
concat(`u`.`first_name`,' ',`u`.`last_name`) AS `sold_by`,
group_concat(concat(`p`.`name`,': ',`sd`.`quantity`,' @',`sd`.`unit_price`) separator ', ') AS `product_name` 
from ((((`sales` `s` 
join `stock_sessions` `ss` on(`s`.`stock_session_id` = `ss`.`id`)) 
join `users` `u` on(`s`.`created_by` = `u`.`id`)) 
join `sale_details` `sd` on(`s`.`id` = `sd`.`sale_id`)) 
join `products` `p` on(`sd`.`product_id` = `p`.`id`)) 
where `s`.`payment_status` = 'PENDING' and !exists(select 1 from `deleted_sales` `ds` where `ds`.`id` = `s`.`id` and `ds`.`status` in ('PENDING','REJECTED','APPROVED','VERIFIED') limit 1) 
group by `s`.`id`;

-- vw_company_receipts
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_company_receipts`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_company_receipts` AS 
select `cm`.`id` AS `company_id`,
cast(`r`.`created_at` as date) AS `receipt_date`,
`r`.`receipt_number` AS `receipt_number`,
sum(`rd`.`amount`) AS `receipt_amount`,
min(`rd`.`id`) AS `receipt_id`,
sum(sum(`rd`.`amount`)) over ( partition by `cm`.`id` order by cast(`r`.`created_at` as date),`rd`.`id` rows between  unbounded  preceding  and  current row ) AS `running_receipt_balance` 
from (((((`customers` `c` 
left join `companies` `cm` on(`cm`.`id` = `c`.`company_id`)) 
join `orders` `o` on(`o`.`customer_id` = `c`.`id`)) 
join `sales` `s` on(`s`.`order_id` = `o`.`id`)) 
join `receipt_details` `rd` on(`rd`.`sale_id` = `s`.`id`)) 
join `receipts` `r` on(`r`.`id` = `rd`.`receipt_id`)) 
group by `cm`.`id`,cast(`r`.`created_at` as date),`r`.`receipt_number` 
order by `cm`.`id`,cast(`r`.`created_at` as date),`rd`.`id`;

-- vw_company_portfolio
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_company_portfolio`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_company_portfolio` AS 
select `cm`.`id` AS `company_id`,
`c`.`name` AS `customer_name`,
`o`.`store_id` AS `store_id`,
`sc`.`name` AS `store_name`,
`o`.`order_number` AS `order_number`,
`s`.`id` AS `sale_id`,
cast(`s`.`created_at` as date) AS `transaction_date`,
`sd`.`subtotal` AS `amount`,
sum(`sd`.`subtotal`) over ( partition by `cm`.`id` order by cast(`s`.`created_at` as date),`sd`.`id` rows between  unbounded  preceding  and  current row ) AS `balance`,
NULL AS `running_receipt_balance`,
concat(`pc`.`name`,' - ',`p`.`name`,' x',`sd`.`quantity`,' @',`sd`.`unit_price`) AS `product_name`,
`sd`.`id` AS `sale_detail_id`,
NULL AS `receipt_no`,
NULL AS `receipt_amount`,
1 AS `transaction_type`,
NULL AS `receipt_id` 
from (((((((`customers` `c` 
left join `companies` `cm` on(`cm`.`id` = `c`.`company_id`)) 
join `orders` `o` on(`o`.`customer_id` = `c`.`id`)) 
join `sales` `s` on(`s`.`order_id` = `o`.`id`)) 
join `sale_details` `sd` on(`s`.`id` = `sd`.`sale_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `o`.`store_id`)) 
join `products` `p` on(`sd`.`product_id` = `p`.`id`)) 
join `product_categories` `pc` on(`p`.`category_id` = `pc`.`id`)) 
union all 
select `cm`.`id` AS `company_id`,
`cm`.`name` AS `company_name`,
NULL AS `store_id`,
NULL AS `store_name`,
NULL AS `order_number`,
NULL AS `sale_id`,
cast(`r`.`receipt_date` as date) AS `transaction_date`,
NULL AS `amount`,
(select sum(`sd`.`subtotal`) from (((`sale_details` `sd` 
join `sales` `s` on(`sd`.`sale_id` = `s`.`id`)) 
join `orders` `o` on(`s`.`order_id` = `o`.`id`)) 
join `customers` `c` on(`o`.`customer_id` = `c`.`id`)) 
where `c`.`company_id` = `cm`.`id` and cast(`s`.`created_at` as date) <= cast(`r`.`receipt_date` as date)) AS `balance`,
`r`.`running_receipt_balance` AS `running_receipt_balance`,
NULL AS `product_name`,
NULL AS `sale_detail_id`,
`r`.`receipt_number` AS `receipt_no`,
`r`.`receipt_amount` AS `receipt_amount`,
2 AS `transaction_type`,
`r`.`receipt_id` AS `receipt_id` 
from (`companies` `cm` 
left join `vw_company_receipts` `r` on(`r`.`company_id` = `cm`.`id`)) 
order by `transaction_date`,`transaction_type`,`sale_detail_id` is null,`sale_detail_id`,`receipt_id` is null,`receipt_id`;

-- vw_stock_session_collection_summary
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_stock_session_collection_summary`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_stock_session_collection_summary` AS 
select `ss`.`id` AS `stock_session_id`,
`ss`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
cast(`ss`.`created_at` as date) AS `session_date`,
`pd`.`payment_mode` AS `payment_mode`,
sum(`pd`.`amount`) AS `total_amount` 
from ((`stock_sessions` `ss` 
join `service_centers` `sc` on(`sc`.`id` = `ss`.`store_id`)) 
join `payment_details` `pd` on(`pd`.`stock_session_id` = `ss`.`id`)) 
group by `ss`.`id`,`ss`.`store_id`,`sc`.`subscriber_id`,cast(`ss`.`created_at` as date),`pd`.`payment_mode`;

-- vw_stock_sessions_with_unpaid_sales
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_stock_sessions_with_unpaid_sales`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_stock_sessions_with_unpaid_sales` AS 
select `ss`.`id` AS `stock_session_id`,
`ss`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
cast(`ss`.`created_at` as date) AS `session_date`,
`s`.`id` AS `sale_id`,
`s`.`total_amount` AS `total_amount`,
`s`.`payment_status` AS `payment_status` 
from ((`stock_sessions` `ss` 
join `service_centers` `sc` on(`sc`.`id` = `ss`.`store_id`)) 
join `sales` `s` on(`s`.`stock_session_id` = `ss`.`id`)) 
where `s`.`payment_status` in ('Pending','Partial');

-- vw_stock_status
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_stock_status`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_stock_status` AS 
select `ss`.`store_id` AS `store_id`,
`ss`.`product_id` AS `product_id`,
`p`.`name` AS `product_name`,
`pc`.`name` AS `category_name`,
`pc`.`business_type` AS `business_type`,
`ss`.`quantity` AS `quantity`,
`ss`.`created_at` AS `created_at`,
`sc`.`subscriber_id` AS `subscriber_id` 
from (((`stock_statuses` `ss` 
join `products` `p` on(`p`.`id` = `ss`.`product_id`)) 
join `product_categories` `pc` on(`pc`.`id` = `p`.`category_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `ss`.`store_id`)) 
where `ss`.`quantity` > 0;

-- vw_customer_portfolio
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_customer_portfolio`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_customer_portfolio` AS 
select `c`.`id` AS `customer_id`,
`c`.`name` AS `customer_name`,
`cm`.`name` AS `company_name`,
`cm`.`id` AS `company_id`,
`o`.`store_id` AS `store_id`,
`sc`.`name` AS `store_name`,
`o`.`order_number` AS `order_number`,
`s`.`id` AS `sale_id`,
cast(`s`.`created_at` as date) AS `transaction_date`,
`sd`.`subtotal` AS `amount`,
sum(`sd`.`subtotal`) over ( partition by `c`.`id` order by cast(`s`.`created_at` as date),`sd`.`id` rows between  unbounded  preceding  and  current row ) AS `balance`,
NULL AS `running_receipt_balance`,
concat(`pc`.`name`,' - ',`p`.`name`,' x',`sd`.`quantity`,' @',`sd`.`unit_price`) AS `product_name`,
`sd`.`id` AS `sale_detail_id`,
NULL AS `receipt_no`,
NULL AS `receipt_amount`,
1 AS `transaction_type`,
NULL AS `receipt_id` 
from (((((((`customers` `c` 
left join `companies` `cm` on(`cm`.`id` = `c`.`company_id`)) 
join `orders` `o` on(`o`.`customer_id` = `c`.`id`)) 
join `sales` `s` on(`s`.`order_id` = `o`.`id`)) 
join `sale_details` `sd` on(`s`.`id` = `sd`.`sale_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `o`.`store_id`)) 
join `products` `p` on(`sd`.`product_id` = `p`.`id`)) 
join `product_categories` `pc` on(`p`.`category_id` = `pc`.`id`)) 
union all 
select `c`.`id` AS `customer_id`,
`c`.`name` AS `customer_name`,
`cm`.`name` AS `company_name`,
`cm`.`id` AS `company_id`,
NULL AS `store_id`,
NULL AS `store_name`,
NULL AS `order_number`,
NULL AS `sale_id`,
cast(`r`.`receipt_date` as date) AS `transaction_date`,
NULL AS `amount`,
(select sum(`sd`.`subtotal`) from ((`sale_details` `sd` 
join `sales` `s` on(`sd`.`sale_id` = `s`.`id`)) 
join `orders` `o` on(`s`.`order_id` = `o`.`id`)) 
where `o`.`customer_id` = `c`.`id` and cast(`s`.`created_at` as date) <= cast(`r`.`receipt_date` as date)) AS `balance`,
`r`.`running_receipt_balance` AS `running_receipt_balance`,
NULL AS `product_name`,
NULL AS `sale_detail_id`,
`r`.`receipt_number` AS `receipt_no`,
`r`.`receipt_amount` AS `receipt_amount`,
2 AS `transaction_type`,
`r`.`receipt_id` AS `receipt_id` 
from ((`customers` `c` 
left join `companies` `cm` on(`cm`.`id` = `c`.`company_id`)) 
join `vw_customer_receipts` `r` on(`r`.`customer_id` = `c`.`id`)) 
order by `transaction_date`,`transaction_type`,`sale_detail_id` is null,`sale_detail_id`,`receipt_id` is null,`receipt_id`;

-- vw_customer_receipts
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_customer_receipts`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_customer_receipts` AS 
select `c`.`id` AS `customer_id`,
`cm`.`id` AS `company_id`,
cast(`r`.`created_at` as date) AS `receipt_date`,
`r`.`receipt_number` AS `receipt_number`,
sum(`rd`.`amount`) AS `receipt_amount`,
min(`rd`.`id`) AS `receipt_id`,
sum(sum(`rd`.`amount`)) over ( partition by `c`.`id` order by cast(`r`.`created_at` as date),`rd`.`id` rows between  unbounded  preceding  and  current row ) AS `running_receipt_balance` 
from (((((`customers` `c` 
left join `companies` `cm` on(`cm`.`id` = `c`.`company_id`)) 
join `orders` `o` on(`o`.`customer_id` = `c`.`id`)) 
join `sales` `s` on(`s`.`order_id` = `o`.`id`)) 
join `receipt_details` `rd` on(`rd`.`sale_id` = `s`.`id`)) 
join `receipts` `r` on(`r`.`id` = `rd`.`receipt_id`)) 
group by `c`.`id`,`cm`.`id`,cast(`r`.`created_at` as date),`r`.`receipt_number` 
order by `c`.`id`,cast(`r`.`created_at` as date),`rd`.`id`;

-- vw_lease_booking_details
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_lease_booking_details`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_lease_booking_details` AS 
select `lbd`.`id` AS `id`,
`lbd`.`booking_id` AS `booking_id`,
`lbd`.`status` AS `status`,
`lbd`.`check_in_at` AS `check_in_at`,
`lbd`.`check_out_time` AS `check_out_time`,
`lb`.`reference` AS `reference`,
`lb`.`start_date` AS `start_date`,
`lb`.`end_date` AS `end_date`,
`lb`.`lease_space_id` AS `lease_space_id`,
`lb`.`status` AS `booking_status`,
`c`.`name` AS `customer_name`,
`c`.`company` AS `company`,
`c`.`phone` AS `customer_phone`,
`c`.`email` AS `customer_email`,
`ls`.`name` AS `space_name`,
`lst`.`name` AS `lease_type`,
`lst`.`category` AS `category`,
`sc`.`id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
`l`.`id` AS `lease_id`,
`l`.`status` AS `lease_status`,
`l`.`end_date` AS `lease_end_date`,
`ls`.`rate` AS `rate` 
from ((((((`lease_booking_details` `lbd` 
join `lease_bookings` `lb` on(`lb`.`id` = `lbd`.`booking_id`)) 
join `customers` `c` on(`c`.`id` = `lb`.`customer_id`)) 
join `lease_spaces` `ls` on(`lb`.`lease_space_id` = `ls`.`id`)) 
join `lease_service_types` `lst` on(`ls`.`lease_service_type_id` = `lst`.`id`)) 
join `service_centers` `sc` on(`lb`.`store_id` = `sc`.`id`)) 
left join (select `l1`.`id` AS `id`,
`l1`.`booking_id` AS `booking_id`,
`l1`.`status` AS `status`,
`l1`.`end_date` AS `end_date` 
from (`leases` `l1` 
join (select max(`leases`.`id`) AS `max_id`,
`leases`.`booking_id` AS `booking_id` 
from `leases` 
where ucase(`leases`.`status`) = 'ACTIVE' 
group by `leases`.`booking_id`) `l2` on(`l1`.`id` = `l2`.`max_id`))) `l` on(`l`.`booking_id` = `lbd`.`booking_id`));

-- vw_lease_sale_summary
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_lease_sale_summary`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_lease_sale_summary` AS 
select `s`.`id` AS `id`,
`s`.`total_amount` AS `sales_amount`,
`s`.`payment_status` AS `payment_status`,
`s`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
`c`.`name` AS `customer_name`,
`c`.`phone` AS `customer_phone`,
`c`.`email` AS `customer_email`,
`c`.`company` AS `company`,
concat(`u`.`first_name`,' ',`u`.`last_name`) AS `sold_by`,
`o`.`id` AS `order_id`,
`ls`.`name` AS `space_name`,
`lst`.`name` AS `category_name`,
`lb`.`reference` AS `reference`,
`lb`.`status` AS `status`,
`lb`.`id` AS `booking_id`,
cast(`s`.`created_at` as date) AS `sale_date`,
sum(`sd`.`subtotal`) AS `total_amount` 
from ((((((((`sales` `s` 
join `orders` `o` on(`o`.`id` = `s`.`order_id`)) 
join `customers` `c` on(`c`.`id` = `o`.`customer_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `s`.`store_id`)) 
join `users` `u` on(`u`.`id` = `s`.`created_by`)) 
join `lease_bookings` `lb` on(`lb`.`id` = `o`.`lease_id`)) 
join `lease_spaces` `ls` on(`ls`.`id` = `lb`.`lease_space_id`)) 
join `lease_service_types` `lst` on(`ls`.`lease_service_type_id` = `lst`.`id`)) 
join `sale_details` `sd` on(`sd`.`sale_id` = `s`.`id`)) 
where `o`.`lease_id` is not null and `sd`.`product_id` = 3 
group by `s`.`id`,`s`.`total_amount`,`s`.`payment_status`,`s`.`store_id`,`sc`.`subscriber_id`,`c`.`name`,`c`.`phone`,`c`.`email`,`c`.`company`,`u`.`first_name`,`u`.`last_name`,`o`.`id`,`ls`.`name`,`lst`.`name`,`lb`.`reference`,`lb`.`status`,`lb`.`id`,cast(`s`.`created_at` as date) 
order by `s`.`id` desc;

-- vw_lease_status_change_requests
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_lease_status_change_requests`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_lease_status_change_requests` AS 
select `lscr`.`id` AS `id`,
`lscr`.`previous_status` AS `previous_status`,
`lscr`.`new_status` AS `new_status`,
`lscr`.`description` AS `description`,
`lscr`.`lease_id` AS `lease_id`,
`lscr`.`status` AS `status`,
cast(`lscr`.`created_at` as date) AS `created_at`,
concat(`u`.`first_name`,' ',`u`.`last_name`) AS `processed_by` 
from (`lease_status_change_requests` `lscr` 
join `users` `u` on(`u`.`id` = `lscr`.`created_by`));

-- vw_leases
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_leases`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_leases` AS 
select `l`.`id` AS `id`,
`l`.`start_date` AS `start_date`,
`l`.`end_date` AS `end_date`,
`l`.`store_id` AS `store_id`,
`l`.`rate` AS `rate`,
`l`.`quantity` AS `quantity`,
`l`.`total_amount_due` AS `total_amount_due`,
`l`.`lease_space_id` AS `lease_space_id`,
`c`.`name` AS `customer_name`,
`c`.`company` AS `company`,
`ls`.`name` AS `space_name`,
`ls`.`description` AS `space_details`,
`lst`.`name` AS `lease_category`,
`lst`.`category` AS `category`,
`lb`.`reference` AS `reference`,
`c`.`phone` AS `customer_phone`,
`c`.`email` AS `customer_email`,
`l`.`status` AS `status` 
from ((((`leases` `l` 
join `lease_bookings` `lb` on(`l`.`booking_id` = `lb`.`id`)) 
join `customers` `c` on(`c`.`id` = `l`.`customer_id`)) 
join `lease_spaces` `ls` on(`ls`.`id` = `l`.`lease_space_id`)) 
join `lease_service_types` `lst` on(`lst`.`id` = `ls`.`lease_service_type_id`));

-- vw_manual_stock_updates
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_manual_stock_updates`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_manual_stock_updates` AS 
select `msu`.`id` AS `id`,
`msu`.`product_id` AS `product_id`,
`p`.`name` AS `product_name`,
`pc`.`name` AS `category_name`,
`sc`.`name` AS `store_name`,
`msu`.`previous_quantity` AS `previous_quantity`,
`msu`.`new_quantity` AS `new_quantity`,
`msu`.`new_quantity` - `msu`.`previous_quantity` AS `quantity_difference`,
cast(`msu`.`created_at` as date) AS `created_at`,
`msu`.`reason` AS `category`,
`msu`.`store_id` AS `store_id`,
concat(`u`.`first_name`,' ',`u`.`last_name`) AS `created_by`,
`sc`.`subscriber_id` AS `subscriber_id` 
from ((((`manual_stock_updates` `msu` 
join `service_centers` `sc` on(`sc`.`id` = `msu`.`store_id`)) 
join `products` `p` on(`p`.`id` = `msu`.`product_id`)) 
join `product_categories` `pc` on(`pc`.`id` = `p`.`category_id`)) 
join `users` `u` on(`u`.`id` = `msu`.`created_by`));

-- vw_non_selling_products
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_non_selling_products`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_non_selling_products` AS 
with AllProductIds as (
    select `c`.`id` AS `category_id`,
    `p`.`id` AS `product_id` 
    from (`product_categories` `c` 
    left join `products` `p` on(`c`.`id` = `p`.`category_id`))
)
select `c`.`name` AS `category_name`,
cast(`sd`.`created_at` as date) AS `sale_date`,
`c`.`store_id` AS `store_id`,
count(case when `sd`.`product_id` is null then 1 end) AS `never_in_sale_details`,
count(case when `sd`.`product_id` is not null then 1 end) AS `no_sale_records` 
from ((`product_categories` `c` 
left join `AllProductIds` `api` on(`c`.`id` = `api`.`category_id`)) 
left join `sale_details` `sd` on(`api`.`product_id` = `sd`.`product_id`)) 
where `c`.`business_type` in ('Products','Services') 
group by `c`.`id`,cast(`sd`.`created_at` as date),`c`.`store_id`;

-- vw_other_bill_details
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_other_bill_details`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_other_bill_details` AS 
select `s`.`id` AS `id`,
`s`.`total_amount` AS `sales_amount`,
`s`.`payment_status` AS `payment_status`,
`s`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
`c`.`name` AS `customer_name`,
`c`.`phone` AS `customer_phone`,
`c`.`email` AS `customer_email`,
`c`.`company` AS `company`,
`c`.`id` AS `customer_id`,
concat(`u`.`first_name`,' ',`u`.`last_name`) AS `sold_by`,
`o`.`id` AS `order_id`,
`o`.`order_number` AS `order_number`,
`ls`.`name` AS `space_name`,
`lst`.`name` AS `category_name`,
concat(`lb`.`reference`,'-OB') AS `reference`,
`lb`.`status` AS `status`,
`lb`.`id` AS `booking_id`,
cast(`s`.`created_at` as date) AS `sale_date`,
sum(`sd`.`subtotal`) AS `total_amount` 
from ((((((((`sales` `s` 
join `orders` `o` on(`o`.`id` = `s`.`order_id`)) 
join `customers` `c` on(`c`.`id` = `o`.`customer_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `s`.`store_id`)) 
join `users` `u` on(`u`.`id` = `s`.`created_by`)) 
join `lease_bookings` `lb` on(`lb`.`id` = `o`.`lease_id`)) 
join `lease_spaces` `ls` on(`ls`.`id` = `lb`.`lease_space_id`)) 
join `lease_service_types` `lst` on(`ls`.`lease_service_type_id` = `lst`.`id`)) 
join `sale_details` `sd` on(`sd`.`sale_id` = `s`.`id`)) 
where `o`.`lease_id` is not null and `sd`.`product_id` <> 3 
group by `s`.`id`,`s`.`total_amount`,`s`.`payment_status`,`s`.`store_id`,`sc`.`subscriber_id`,`c`.`name`,`c`.`phone`,`c`.`id`,`c`.`email`,`c`.`company`,`u`.`first_name`,`u`.`last_name`,`o`.`id`,`ls`.`name`,`lst`.`name`,`lb`.`reference`,`lb`.`status`,`lb`.`id`,cast(`s`.`created_at` as date),`o`.`order_number` 
order by `s`.`id` desc;

-- vw_payment_details


-- vw_pending_approvals
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_pending_approvals`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_pending_approvals` AS 
select `a`.`id` AS `id`,
`a`.`process_id` AS `process_id`,
`a`.`description` AS `description`,
`a`.`status` AS `status`,
`a`.`created_by` AS `created_by`,
`a`.`created_at` AS `created_at`,
`a`.`processed_by` AS `processed_by`,
`a`.`processed_at` AS `processed_at`,
`a`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
`p`.`name` AS `process_name`,
concat(`u`.`first_name`,' ',`u`.`last_name`) AS `created_by_name`,
concat(`pu`.`first_name`,' ',`pu`.`last_name`) AS `processed_by_name` 
from ((((`approvals` `a` 
join `processes` `p` on(`p`.`id` = `a`.`process_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `a`.`store_id`)) 
join `users` `u` on(`u`.`id` = `a`.`created_by`)) 
left join `users` `pu` on(`pu`.`id` = `a`.`processed_by`)) 
where `a`.`status` = 'Pending' 
order by `a`.`created_at` desc;

-- vw_pending_lease_approvals
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_pending_lease_approvals`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_pending_lease_approvals` AS 
select `a`.`id` AS `id`,
`a`.`process_id` AS `process_id`,
`a`.`description` AS `description`,
`a`.`status` AS `status`,
`a`.`created_by` AS `created_by`,
`a`.`created_at` AS `created_at`,
`a`.`processed_by` AS `processed_by`,
`a`.`processed_at` AS `processed_at`,
`a`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
`p`.`name` AS `process_name`,
concat(`u`.`first_name`,' ',`u`.`last_name`) AS `created_by_name`,
concat(`pu`.`first_name`,' ',`pu`.`last_name`) AS `processed_by_name` 
from ((((`approvals` `a` 
join `processes` `p` on(`p`.`id` = `a`.`process_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `a`.`store_id`)) 
join `users` `u` on(`u`.`id` = `a`.`created_by`)) 
left join `users` `pu` on(`pu`.`id` = `a`.`processed_by`)) 
where `a`.`status` = 'Pending' and `p`.`name` like '%Lease%' 
order by `a`.`created_at` desc;

-- vw_product_categories
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_product_categories`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_product_categories` AS 
select `pc`.`id` AS `id`,
`pc`.`name` AS `name`,
`pc`.`description` AS `description`,
`pc`.`store_id` AS `store_id`,
`pc`.`business_type` AS `business_type`,
`sc`.`subscriber_id` AS `subscriber_id`,
count(`p`.`id`) AS `product_count` 
from (`product_categories` `pc` 
join `service_centers` `sc` on(`sc`.`id` = `pc`.`store_id`)) 
left join `products` `p` on(`p`.`category_id` = `pc`.`id`) 
group by `pc`.`id`,`pc`.`name`,`pc`.`description`,`pc`.`store_id`,`pc`.`business_type`,`sc`.`subscriber_id`;

-- vw_product_sales_summary
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_product_sales_summary`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_product_sales_summary` AS 
select `p`.`id` AS `product_id`,
`p`.`name` AS `product_name`,
`pc`.`name` AS `category_name`,
`pc`.`business_type` AS `business_type`,
`s`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
cast(`s`.`created_at` as date) AS `sale_date`,
sum(`sd`.`quantity`) AS `total_quantity`,
sum(`sd`.`subtotal`) AS `total_amount` 
from ((((`products` `p` 
join `product_categories` `pc` on(`pc`.`id` = `p`.`category_id`)) 
join `sale_details` `sd` on(`sd`.`product_id` = `p`.`id`)) 
join `sales` `s` on(`s`.`id` = `sd`.`sale_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `s`.`store_id`)) 
group by `p`.`id`,`p`.`name`,`pc`.`name`,`pc`.`business_type`,`s`.`store_id`,`sc`.`subscriber_id`,cast(`s`.`created_at` as date);

-- vw_product_stock_summary
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_product_stock_summary`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_product_stock_summary` AS 
select `ss`.`store_id` AS `store_id`,
`ss`.`product_id` AS `product_id`,
`p`.`name` AS `product_name`,
`pc`.`name` AS `category_name`,
`pc`.`business_type` AS `business_type`,
`ss`.`quantity` AS `quantity`,
`ss`.`created_at` AS `created_at`,
`sc`.`subscriber_id` AS `subscriber_id` 
from (((`stock_statuses` `ss` 
join `products` `p` on(`p`.`id` = `ss`.`product_id`)) 
join `product_categories` `pc` on(`pc`.`id` = `p`.`category_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `ss`.`store_id`)) 
where `ss`.`quantity` > 0;

-- vw_receipt_details
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_receipt_details`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_receipt_details` AS 
select `r`.`id` AS `id`,
`r`.`receipt_number` AS `receipt_number`,
`r`.`amount` AS `amount`,
`r`.`payment_mode` AS `payment_mode`,
`r`.`reference_number` AS `reference_number`,
`r`.`created_at` AS `created_at`,
`r`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
`c`.`name` AS `customer_name`,
`c`.`phone` AS `customer_phone`,
`c`.`email` AS `customer_email`,
`c`.`company` AS `company`,
`c`.`id` AS `customer_id`,
concat(`u`.`first_name`,' ',`u`.`last_name`) AS `received_by`,
`o`.`id` AS `order_id`,
`o`.`order_number` AS `order_number`,
cast(`r`.`created_at` as date) AS `receipt_date` 
from ((((`receipts` `r` 
join `orders` `o` on(`o`.`id` = `r`.`order_id`)) 
join `customers` `c` on(`c`.`id` = `o`.`customer_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `r`.`store_id`)) 
join `users` `u` on(`u`.`id` = `r`.`created_by`)) 
order by `r`.`id` desc;

-- vw_sale_details
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_sale_details`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_sale_details` AS 
select `sd`.`id` AS `id`,
`sd`.`sale_id` AS `sale_id`,
`sd`.`product_id` AS `product_id`,
`p`.`name` AS `product_name`,
`pc`.`name` AS `category_name`,
`pc`.`business_type` AS `business_type`,
`sd`.`quantity` AS `quantity`,
`sd`.`unit_price` AS `unit_price`,
`sd`.`subtotal` AS `subtotal`,
`s`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
`s`.`created_at` AS `created_at`,
cast(`s`.`created_at` as date) AS `sale_date`,
`c`.`name` AS `customer_name`,
`c`.`phone` AS `customer_phone`,
`c`.`email` AS `customer_email`,
`c`.`company` AS `company`,
`c`.`id` AS `customer_id`,
concat(`u`.`first_name`,' ',`u`.`last_name`) AS `sold_by` 
from ((((((`sale_details` `sd` 
join `sales` `s` on(`s`.`id` = `sd`.`sale_id`)) 
join `products` `p` on(`p`.`id` = `sd`.`product_id`)) 
join `product_categories` `pc` on(`pc`.`id` = `p`.`category_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `s`.`store_id`)) 
join `orders` `o` on(`o`.`id` = `s`.`order_id`)) 
join `customers` `c` on(`c`.`id` = `o`.`customer_id`)) 
join `users` `u` on(`u`.`id` = `s`.`created_by`);

-- vw_sales_summary
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_sales_summary`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_sales_summary` AS 
select `s`.`id` AS `id`,
`s`.`total_amount` AS `total_amount`,
`s`.`payment_status` AS `payment_status`,
`s`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
`c`.`name` AS `customer_name`,
`c`.`phone` AS `customer_phone`,
`c`.`email` AS `customer_email`,
`c`.`company` AS `company`,
`c`.`id` AS `customer_id`,
concat(`u`.`first_name`,' ',`u`.`last_name`) AS `sold_by`,
`o`.`id` AS `order_id`,
`o`.`order_number` AS `order_number`,
cast(`s`.`created_at` as date) AS `sale_date` 
from ((((`sales` `s` 
join `orders` `o` on(`o`.`id` = `s`.`order_id`)) 
join `customers` `c` on(`c`.`id` = `o`.`customer_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `s`.`store_id`)) 
join `users` `u` on(`u`.`id` = `s`.`created_by`)) 
order by `s`.`id` desc;

-- vw_overall_stock_status
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_overall_stock_status`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_overall_stock_status` AS 
select `ss`.`store_id` AS `store_id`,
`sc`.`name` AS `store_name`,
`ss`.`product_id` AS `product_id`,
`p`.`name` AS `product_name`,
`pc`.`name` AS `category_name`,
`pc`.`business_type` AS `business_type`,
sum(`ss`.`quantity`) AS `total_quantity`,
`sc`.`subscriber_id` AS `subscriber_id` 
from ((((`stock_statuses` `ss` 
join `service_centers` `sc` on(`sc`.`id` = `ss`.`store_id`)) 
join `products` `p` on(`p`.`id` = `ss`.`product_id`)) 
join `product_categories` `pc` on(`pc`.`id` = `p`.`category_id`)) 
where `ss`.`quantity` > 0 
group by `ss`.`store_id`,`sc`.`name`,`ss`.`product_id`,`p`.`name`,`pc`.`name`,`pc`.`business_type`,`sc`.`subscriber_id`;

-- vw_pending_lease_cancellations
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_pending_lease_cancellations`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_pending_lease_cancellations` AS 
select `lscr`.`id` AS `id`,
`lscr`.`lease_id` AS `lease_id`,
`lscr`.`previous_status` AS `previous_status`,
`lscr`.`new_status` AS `new_status`,
`lscr`.`description` AS `description`,
`lscr`.`status` AS `status`,
`lscr`.`created_by` AS `created_by`,
`lscr`.`created_at` AS `created_at`,
`lscr`.`processed_by` AS `processed_by`,
`lscr`.`processed_at` AS `processed_at`,
`lscr`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
concat(`u`.`first_name`,' ',`u`.`last_name`) AS `created_by_name`,
concat(`pu`.`first_name`,' ',`pu`.`last_name`) AS `processed_by_name` 
from ((((`lease_status_change_requests` `lscr` 
join `service_centers` `sc` on(`sc`.`id` = `lscr`.`store_id`)) 
join `users` `u` on(`u`.`id` = `lscr`.`created_by`)) 
left join `users` `pu` on(`pu`.`id` = `lscr`.`processed_by`)) 
where `lscr`.`status` = 'Pending' and `lscr`.`new_status` = 'Cancelled' 
order by `lscr`.`created_at` desc;

-- vw_pending_sale_cancellations
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_pending_sale_cancellations`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_pending_sale_cancellations` AS 
select `scr`.`id` AS `id`,
`scr`.`sale_id` AS `sale_id`,
`scr`.`previous_status` AS `previous_status`,
`scr`.`new_status` AS `new_status`,
`scr`.`description` AS `description`,
`scr`.`status` AS `status`,
`scr`.`created_by` AS `created_by`,
`scr`.`created_at` AS `created_at`,
`scr`.`processed_by` AS `processed_by`,
`scr`.`processed_at` AS `processed_at`,
`scr`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
concat(`u`.`first_name`,' ',`u`.`last_name`) AS `created_by_name`,
concat(`pu`.`first_name`,' ',`pu`.`last_name`) AS `processed_by_name` 
from ((((`sale_cancellation_requests` `scr` 
join `service_centers` `sc` on(`sc`.`id` = `scr`.`store_id`)) 
join `users` `u` on(`u`.`id` = `scr`.`created_by`)) 
left join `users` `pu` on(`pu`.`id` = `scr`.`processed_by`)) 
where `scr`.`status` = 'Pending' 
order by `scr`.`created_at` desc;

-- vw_pending_table_billings
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_pending_table_billings`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_pending_table_billings` AS 
select `tb`.`id` AS `id`,
`tb`.`table_id` AS `table_id`,
`t`.`name` AS `table_name`,
`tb`.`customer_id` AS `customer_id`,
`c`.`name` AS `customer_name`,
`c`.`phone` AS `customer_phone`,
`tb`.`total_amount` AS `total_amount`,
`tb`.`payment_status` AS `payment_status`,
`tb`.`created_at` AS `created_at`,
`tb`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
concat(`u`.`first_name`,' ',`u`.`last_name`) AS `created_by` 
from (((((`table_billings` `tb` 
join `tables` `t` on(`t`.`id` = `tb`.`table_id`)) 
join `customers` `c` on(`c`.`id` = `tb`.`customer_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `tb`.`store_id`)) 
join `users` `u` on(`u`.`id` = `tb`.`created_by`)) 
where `tb`.`payment_status` in ('Pending','Partial') 
order by `tb`.`created_at` desc;

-- vw_product_purchase_details
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_product_purchase_details`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_product_purchase_details` AS 
select `ppd`.`id` AS `id`,
`ppd`.`purchase_id` AS `purchase_id`,
`ppd`.`product_id` AS `product_id`,
`p`.`name` AS `product_name`,
`pc`.`name` AS `category_name`,
`pc`.`business_type` AS `business_type`,
`ppd`.`quantity` AS `quantity`,
`ppd`.`unit_price` AS `unit_price`,
`ppd`.`subtotal` AS `subtotal`,
`pp`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
`pp`.`created_at` AS `created_at`,
cast(`pp`.`created_at` as date) AS `purchase_date` 
from ((((`product_purchase_details` `ppd` 
join `product_purchases` `pp` on(`pp`.`id` = `ppd`.`purchase_id`)) 
join `products` `p` on(`p`.`id` = `ppd`.`product_id`)) 
join `product_categories` `pc` on(`pc`.`id` = `p`.`category_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `pp`.`store_id`));

-- vw_product_purchases
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_product_purchases`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_product_purchases` AS 
select `pp`.`id` AS `id`,
`pp`.`total_amount` AS `total_amount`,
`pp`.`payment_status` AS `payment_status`,
`pp`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
`c`.`name` AS `supplier_name`,
`c`.`phone` AS `supplier_phone`,
`c`.`email` AS `supplier_email`,
`c`.`id` AS `supplier_id`,
concat(`u`.`first_name`,' ',`u`.`last_name`) AS `created_by`,
cast(`pp`.`created_at` as date) AS `purchase_date` 
from (((`product_purchases` `pp` 
join `customers` `c` on(`c`.`id` = `pp`.`supplier_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `pp`.`store_id`)) 
join `users` `u` on(`u`.`id` = `pp`.`created_by`)) 
order by `pp`.`id` desc;

-- vw_product_store_portfolio
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_product_store_portfolio`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_product_store_portfolio` AS 
select `p`.`id` AS `product_id`,
`p`.`name` AS `product_name`,
`pc`.`name` AS `category_name`,
`pc`.`business_type` AS `business_type`,
`s`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
cast(`s`.`created_at` as date) AS `transaction_date`,
sum(case when `s`.`type` = 'Purchase' then `s`.`quantity` else 0 end) AS `purchase_quantity`,
sum(case when `s`.`type` = 'Sale' then `s`.`quantity` else 0 end) AS `sale_quantity`,
sum(case when `s`.`type` = 'Purchase' then `s`.`amount` else 0 end) AS `purchase_amount`,
sum(case when `s`.`type` = 'Sale' then `s`.`amount` else 0 end) AS `sale_amount` 
from ((((`product_store_portfolio` `s` 
join `products` `p` on(`p`.`id` = `s`.`product_id`)) 
join `product_categories` `pc` on(`pc`.`id` = `p`.`category_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `s`.`store_id`)) 
group by `p`.`id`,`p`.`name`,`pc`.`name`,`pc`.`business_type`,`s`.`store_id`,`sc`.`subscriber_id`,cast(`s`.`created_at` as date);

-- vw_purchase_requests
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_purchase_requests`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_purchase_requests` AS 
select `pr`.`id` AS `id`,
`pr`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
`pr`.`status` AS `status`,
`pr`.`created_by` AS `created_by`,
`pr`.`created_at` AS `created_at`,
`pr`.`processed_by` AS `processed_by`,
`pr`.`processed_at` AS `processed_at`,
concat(`u`.`first_name`,' ',`u`.`last_name`) AS `created_by_name`,
concat(`pu`.`first_name`,' ',`pu`.`last_name`) AS `processed_by_name` 
from (((`purchase_requests` `pr` 
join `service_centers` `sc` on(`sc`.`id` = `pr`.`store_id`)) 
join `users` `u` on(`u`.`id` = `pr`.`created_by`)) 
left join `users` `pu` on(`pu`.`id` = `pr`.`processed_by`)) 
order by `pr`.`created_at` desc;

-- vw_purchase_requests_details
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_purchase_requests_details`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_purchase_requests_details` AS 
select `prd`.`id` AS `id`,
`prd`.`purchase_request_id` AS `purchase_request_id`,
`prd`.`product_id` AS `product_id`,
`p`.`name` AS `product_name`,
`pc`.`name` AS `category_name`,
`pc`.`business_type` AS `business_type`,
`prd`.`quantity` AS `quantity`,
`prd`.`unit_price` AS `unit_price`,
`prd`.`subtotal` AS `subtotal`,
`pr`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
`pr`.`created_at` AS `created_at`,
cast(`pr`.`created_at` as date) AS `request_date` 
from ((((`purchase_request_details` `prd` 
join `purchase_requests` `pr` on(`pr`.`id` = `prd`.`purchase_request_id`)) 
join `products` `p` on(`p`.`id` = `prd`.`product_id`)) 
join `product_categories` `pc` on(`pc`.`id` = `p`.`category_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `pr`.`store_id`));

-- vw_purchase_stock_status
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_purchase_stock_status`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_purchase_stock_status` AS 
select `pss`.`store_id` AS `store_id`,
`pss`.`product_id` AS `product_id`,
`p`.`name` AS `product_name`,
`pc`.`name` AS `category_name`,
`pc`.`business_type` AS `business_type`,
`pss`.`quantity` AS `quantity`,
`pss`.`created_at` AS `created_at`,
`sc`.`subscriber_id` AS `subscriber_id` 
from ((((`purchase_stock_statuses` `pss` 
join `products` `p` on(`p`.`id` = `pss`.`product_id`)) 
join `product_categories` `pc` on(`pc`.`id` = `p`.`category_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `pss`.`store_id`)) 
where `pss`.`quantity` > 0;

-- vw_purchase_vs_sales
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_purchase_vs_sales`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_purchase_vs_sales` AS 
select `t`.`category_name` AS `category_name`,
`t`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
cast(`t`.`created_at` as date) AS `transaction_date`,
sum(case when `t`.`type` = 'Purchase' then `t`.`quantity` else 0 end) AS `purchase_quantity`,
sum(case when `t`.`type` = 'Sale' then `t`.`quantity` else 0 end) AS `sale_quantity`,
sum(case when `t`.`type` = 'Purchase' then `t`.`amount` else 0 end) AS `purchase_amount`,
sum(case when `t`.`type` = 'Sale' then `t`.`amount` else 0 end) AS `sale_amount` 
from (`product_store_portfolio` `t` 
join `service_centers` `sc` on(`sc`.`id` = `t`.`store_id`)) 
group by `t`.`category_name`,`t`.`store_id`,`sc`.`subscriber_id`,cast(`t`.`created_at` as date);

-- vw_receipts
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_receipts`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_receipts` AS 
select `r`.`id` AS `id`,
`r`.`receipt_number` AS `receipt_number`,
`r`.`amount` AS `amount`,
`r`.`payment_mode` AS `payment_mode`,
`r`.`reference_number` AS `reference_number`,
`r`.`created_at` AS `created_at`,
`r`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
`c`.`name` AS `customer_name`,
`c`.`phone` AS `customer_phone`,
`c`.`email` AS `customer_email`,
`c`.`company` AS `company`,
`c`.`id` AS `customer_id`,
concat(`u`.`first_name`,' ',`u`.`last_name`) AS `received_by`,
`o`.`id` AS `order_id`,
`o`.`order_number` AS `order_number`,
cast(`r`.`created_at` as date) AS `receipt_date` 
from ((((`receipts` `r` 
join `orders` `o` on(`o`.`id` = `r`.`order_id`)) 
join `customers` `c` on(`c`.`id` = `o`.`customer_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `r`.`store_id`)) 
join `users` `u` on(`u`.`id` = `r`.`created_by`)) 
order by `r`.`id` desc;

-- vw_room_status
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_room_status`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_room_status` AS 
select `ls`.`id` AS `lease_space_id`,
`ls`.`name` AS `space_name`,
`lst`.`name` AS `category_name`,
`ls`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
`lb`.`id` AS `booking_id`,
`lb`.`status` AS `status`,
`lb`.`start_date` AS `start_date`,
`lb`.`end_date` AS `end_date`,
`c`.`name` AS `customer_name`,
`c`.`phone` AS `customer_phone`,
`c`.`email` AS `customer_email`,
`c`.`company` AS `company`,
`c`.`id` AS `customer_id` 
from (((((`lease_spaces` `ls` 
join `lease_service_types` `lst` on(`lst`.`id` = `ls`.`lease_service_type_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `ls`.`store_id`)) 
left join `lease_bookings` `lb` on(`lb`.`lease_space_id` = `ls`.`id` and `lb`.`status` = 'Active')) 
left join `orders` `o` on(`o`.`lease_id` = `lb`.`id`)) 
left join `customers` `c` on(`c`.`id` = `o`.`customer_id`));

-- vw_sale_item_details
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_sale_item_details`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_sale_item_details` AS 
select `sd`.`id` AS `id`,
`sd`.`sale_id` AS `sale_id`,
`sd`.`product_id` AS `product_id`,
`p`.`name` AS `product_name`,
`pc`.`name` AS `category_name`,
`pc`.`business_type` AS `business_type`,
`sd`.`quantity` AS `quantity`,
`sd`.`unit_price` AS `unit_price`,
`sd`.`subtotal` AS `subtotal`,
`s`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
`s`.`created_at` AS `created_at`,
cast(`s`.`created_at` as date) AS `sale_date`,
`c`.`name` AS `customer_name`,
`c`.`phone` AS `customer_phone`,
`c`.`email` AS `customer_email`,
`c`.`company` AS `company`,
`c`.`id` AS `customer_id`,
concat(`u`.`first_name`,' ',`u`.`last_name`) AS `sold_by` 
from ((((((`sale_details` `sd` 
join `sales` `s` on(`s`.`id` = `sd`.`sale_id`)) 
join `products` `p` on(`p`.`id` = `sd`.`product_id`)) 
join `product_categories` `pc` on(`pc`.`id` = `p`.`category_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `s`.`store_id`)) 
join `orders` `o` on(`o`.`id` = `s`.`order_id`)) 
join `customers` `c` on(`c`.`id` = `o`.`customer_id`)) 
join `users` `u` on(`u`.`id` = `s`.`created_by`);

-- vw_sales_by_category
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_sales_by_category`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_sales_by_category` AS 
select `pc`.`name` AS `category_name`,
`pc`.`business_type` AS `business_type`,
`s`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
cast(`s`.`created_at` as date) AS `sale_date`,
sum(`sd`.`quantity`) AS `total_quantity`,
sum(`sd`.`subtotal`) AS `total_amount` 
from ((((`sale_details` `sd` 
join `sales` `s` on(`s`.`id` = `sd`.`sale_id`)) 
join `products` `p` on(`p`.`id` = `sd`.`product_id`)) 
join `product_categories` `pc` on(`pc`.`id` = `p`.`category_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `s`.`store_id`)) 
group by `pc`.`name`,`pc`.`business_type`,`s`.`store_id`,`sc`.`subscriber_id`,cast(`s`.`created_at` as date);

-- vw_sales_vs_requisitions
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_sales_vs_requisitions`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_sales_vs_requisitions` AS 
select `t`.`category_name` AS `category_name`,
`t`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
cast(`t`.`created_at` as date) AS `transaction_date`,
sum(case when `t`.`type` = 'Sale' then `t`.`quantity` else 0 end) AS `sale_quantity`,
sum(case when `t`.`type` = 'Requisition' then `t`.`quantity` else 0 end) AS `requisition_quantity`,
sum(case when `t`.`type` = 'Sale' then `t`.`amount` else 0 end) AS `sale_amount`,
sum(case when `t`.`type` = 'Requisition' then `t`.`amount` else 0 end) AS `requisition_amount` 
from (`product_store_portfolio` `t` 
join `service_centers` `sc` on(`sc`.`id` = `t`.`store_id`)) 
group by `t`.`category_name`,`t`.`store_id`,`sc`.`subscriber_id`,cast(`t`.`created_at` as date);

-- vw_session_sales
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_session_sales`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_session_sales` AS 
select `ss`.`id` AS `stock_session_id`,
`ss`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
cast(`ss`.`created_at` as date) AS `session_date`,
`s`.`id` AS `sale_id`,
`s`.`total_amount` AS `total_amount`,
`s`.`payment_status` AS `payment_status`,
`c`.`name` AS `customer_name`,
`c`.`phone` AS `customer_phone`,
`c`.`email` AS `customer_email`,
`c`.`company` AS `company`,
`c`.`id` AS `customer_id`,
concat(`u`.`first_name`,' ',`u`.`last_name`) AS `sold_by` 
from (((((`stock_sessions` `ss` 
join `service_centers` `sc` on(`sc`.`id` = `ss`.`store_id`)) 
join `sales` `s` on(`s`.`stock_session_id` = `ss`.`id`)) 
join `orders` `o` on(`o`.`id` = `s`.`order_id`)) 
join `customers` `c` on(`c`.`id` = `o`.`customer_id`)) 
join `users` `u` on(`u`.`id` = `s`.`created_by`)) 
order by `ss`.`id` desc;

-- vw_stock_movement
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_stock_movement`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_stock_movement` AS 
select `sm`.`id` AS `id`,
`sm`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
`sm`.`product_id` AS `product_id`,
`p`.`name` AS `product_name`,
`pc`.`name` AS `category_name`,
`pc`.`business_type` AS `business_type`,
`sm`.`quantity` AS `quantity`,
`sm`.`type` AS `type`,
`sm`.`reference_id` AS `reference_id`,
`sm`.`created_at` AS `created_at`,
cast(`sm`.`created_at` as date) AS `movement_date`,
concat(`u`.`first_name`,' ',`u`.`last_name`) AS `created_by` 
from (((((`stock_movements` `sm` 
join `service_centers` `sc` on(`sc`.`id` = `sm`.`store_id`)) 
join `products` `p` on(`p`.`id` = `sm`.`product_id`)) 
join `product_categories` `pc` on(`pc`.`id` = `p`.`category_id`)) 
join `users` `u` on(`u`.`id` = `sm`.`created_by`)) 
order by `sm`.`id` desc;

-- vw_stock_requests
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_stock_requests`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_stock_requests` AS 
select `sr`.`id` AS `id`,
`s`.`name` AS `store_name`,
`s`.`id` AS `store_id`,
`s`.`subscriber_id` AS `subscriber_id`,
`s`.`id` AS `requesting_store_id`,
`sr`.`status` AS `status`,
`sr`.`created_by` AS `created_by`,
`sr`.`created_at` AS `created_at`,
`sr`.`processed_by` AS `processed_by`,
`sr`.`processed_at` AS `processed_at`,
concat(`u`.`first_name`,' ',`u`.`last_name`) AS `created_by_name`,
concat(`pu`.`first_name`,' ',`pu`.`last_name`) AS `processed_by_name` 
from ((((`stock_requests` `sr` 
join `service_centers` `s` on(`s`.`id` = `sr`.`requesting_store_id`)) 
join `users` `u` on(`u`.`id` = `sr`.`created_by`)) 
left join `users` `pu` on(`pu`.`id` = `sr`.`processed_by`)) 
order by `sr`.`created_at` desc;

-- vw_stock_requisition_details
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_stock_requisition_details`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_stock_requisition_details` AS 
select `srd`.`id` AS `id`,
`srd`.`stock_requisition_id` AS `stock_requisition_id`,
`srd`.`product_id` AS `product_id`,
`p`.`name` AS `product_name`,
`pc`.`name` AS `category_name`,
`pc`.`business_type` AS `business_type`,
`srd`.`quantity` AS `quantity`,
`srd`.`unit_price` AS `unit_price`,
`srd`.`subtotal` AS `subtotal`,
`sr`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
`sr`.`created_at` AS `created_at`,
cast(`sr`.`created_at` as date) AS `requisition_date` 
from ((((`stock_requisition_details` `srd` 
join `stock_requisitions` `sr` on(`sr`.`id` = `srd`.`stock_requisition_id`)) 
join `products` `p` on(`p`.`id` = `srd`.`product_id`)) 
join `product_categories` `pc` on(`pc`.`id` = `p`.`category_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `sr`.`store_id`));

-- vw_stock_requisitions
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_stock_requisitions`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_stock_requisitions` AS 
select `sr`.`id` AS `id`,
`sr`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
`sr`.`status` AS `status`,
`sr`.`created_by` AS `created_by`,
`sr`.`created_at` AS `created_at`,
`sr`.`processed_by` AS `processed_by`,
`sr`.`processed_at` AS `processed_at`,
concat(`u`.`first_name`,' ',`u`.`last_name`) AS `created_by_name`,
concat(`pu`.`first_name`,' ',`pu`.`last_name`) AS `processed_by_name` 
from (((`stock_requisitions` `sr` 
join `service_centers` `sc` on(`sc`.`id` = `sr`.`store_id`)) 
join `users` `u` on(`u`.`id` = `sr`.`created_by`)) 
left join `users` `pu` on(`pu`.`id` = `sr`.`processed_by`)) 
order by `sr`.`created_at` desc; 

-- vw_stock_session_details
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_stock_session_details`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_stock_session_details` AS 
select `ssd`.`id` AS `id`,
`ssd`.`stock_session_id` AS `stock_session_id`,
`ssd`.`product_id` AS `product_id`,
`p`.`name` AS `product_name`,
`pc`.`name` AS `category_name`,
`pc`.`business_type` AS `business_type`,
`ssd`.`quantity` AS `quantity`,
`ssd`.`unit_price` AS `unit_price`,
`ssd`.`subtotal` AS `subtotal`,
`ss`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
`ss`.`created_at` AS `created_at`,
cast(`ss`.`created_at` as date) AS `session_date` 
from ((((`stock_session_details` `ssd` 
join `stock_sessions` `ss` on(`ss`.`id` = `ssd`.`stock_session_id`)) 
join `products` `p` on(`p`.`id` = `ssd`.`product_id`)) 
join `product_categories` `pc` on(`pc`.`id` = `p`.`category_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `ss`.`store_id`));

-- vw_stock_sessions
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_stock_sessions`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_stock_sessions` AS 
select `ss`.`id` AS `id`,
`ss`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
`ss`.`status` AS `status`,
`ss`.`created_by` AS `created_by`,
`ss`.`created_at` AS `created_at`,
`ss`.`processed_by` AS `processed_by`,
`ss`.`processed_at` AS `processed_at`,
concat(`u`.`first_name`,' ',`u`.`last_name`) AS `created_by_name`,
concat(`pu`.`first_name`,' ',`pu`.`last_name`) AS `processed_by_name` 
from (((`stock_sessions` `ss` 
join `service_centers` `sc` on(`sc`.`id` = `ss`.`store_id`)) 
join `users` `u` on(`u`.`id` = `ss`.`created_by`)) 
left join `users` `pu` on(`pu`.`id` = `ss`.`processed_by`)) 
order by `ss`.`created_at` desc;

-- vw_stock_status_summary
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_stock_status_summary`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_stock_status_summary` AS 
select `ss`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
`p`.`category_id` AS `category_id`,
`pc`.`name` AS `category_name`,
`pc`.`business_type` AS `business_type`,
sum(`ss`.`quantity`) AS `total_quantity`,
sum(`ss`.`quantity` * `p`.`sell_price`) AS `total_value` 
from (((`stock_statuses` `ss` 
join `products` `p` on(`p`.`id` = `ss`.`product_id`)) 
join `product_categories` `pc` on(`pc`.`id` = `p`.`category_id`)) 
join `service_centers` `sc` on(`sc`.`id` = `ss`.`store_id`)) 
where `ss`.`quantity` > 0 
group by `ss`.`store_id`,`p`.`category_id`;

-- vw_store_portfolio
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_store_portfolio`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_store_portfolio` AS 
select `s`.`id` AS `id`,
`s`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
`s`.`customer_id` AS `customer_id`,
`c`.`name` AS `customer_name`,
`s`.`order_id` AS `order_id`,
`s`.`transaction_date` AS `transaction_date`,
`s`.`total_amount` AS `total_amount`,
`s`.`payment_status` AS `payment_status`,
`s`.`created_at` AS `created_at`,
sum(`s`.`total_amount`) over (partition by `s`.`store_id`,`s`.`customer_id` order by `s`.`transaction_date`) AS `running_balance` 
from ((`sales` `s` 
join `service_centers` `sc` on(`sc`.`id` = `s`.`store_id`)) 
join `customers` `c` on(`c`.`id` = `s`.`customer_id`)) 
where `s`.`payment_status` in ('pending','partial') 
and `s`.`deleted_at` is null 
order by `s`.`transaction_date`;

-- vw_store_receipts
DROP VIEW IF EXISTS `goldendish_hms_test`.`vw_store_receipts`;
CREATE ALGORITHM=UNDEFINED VIEW `goldendish_hms_test`.`vw_store_receipts` AS 
select `r`.`id` AS `id`,
`r`.`store_id` AS `store_id`,
`sc`.`subscriber_id` AS `subscriber_id`,
`r`.`customer_id` AS `customer_id`,
`c`.`name` AS `customer_name`,
`r`.`order_id` AS `order_id`,
`r`.`receipt_date` AS `receipt_date`,
`r`.`receipt_number` AS `receipt_number`,
`r`.`receipt_amount` AS `receipt_amount`,
`r`.`created_at` AS `created_at`,
sum(`r`.`receipt_amount`) over (partition by `r`.`store_id`,`r`.`customer_id` order by `r`.`receipt_date`) AS `running_balance` 
from ((`receipts` `r` 
join `service_centers` `sc` on(`sc`.`id` = `r`.`store_id`)) 
join `customers` `c` on(`c`.`id` = `r`.`customer_id`)) 
order by `r`.`receipt_date`;