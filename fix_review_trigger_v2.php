<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$sql = <<<'SQL'
CREATE OR REPLACE DEFINER = CURRENT_USER TRIGGER trg_reviews_validate_ins
BEFORE INSERT ON reviews
FOR EACH ROW
BEGIN
    DECLARE v_user BIGINT UNSIGNED;
    DECLARE v_product BIGINT UNSIGNED;
    DECLARE v_order_status VARCHAR(30);

    SELECT o.user_id, oi.product_id, o.status
    INTO v_user, v_product, v_order_status
    FROM order_items oi
    JOIN orders o ON o.order_id = oi.order_id
    WHERE oi.order_item_id = NEW.order_item_id;

    IF v_user IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Invalid order item';
    END IF;

    IF v_user <> NEW.user_id THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Review user does not own the order item';
    END IF;

    IF v_product <> NEW.product_id THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Review product does not match order item';
    END IF;

    IF v_order_status NOT IN ('delivered', 'completed') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Only delivered orders can be reviewed';
    END IF;
END
SQL;

DB::unprepared($sql);

dump(DB::select('SHOW CREATE TRIGGER trg_reviews_validate_ins'));
