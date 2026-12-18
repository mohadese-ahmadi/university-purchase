SET NAMES utf8mb4;
SHOW TABLES;
SELECT u.code, u.title, COUNT(f.id) AS required_fields
FROM university_units u
LEFT JOIN field_definitions f ON f.university_unit_id=u.id
    AND f.is_active=1 AND f.schema_status='ready' AND f.is_required=1
WHERE u.id IN (1,2)
GROUP BY u.id, u.code, u.title ORDER BY u.id;

START TRANSACTION;
INSERT INTO purchase_requests (university_unit_id,item_title,quantity,approximate_unit_price)
VALUES (1,'لپ‌تاپ',3,30000000);
SET @eng_id=LAST_INSERT_ID();
INSERT INTO unit_details_eng (request_id,department_name,project_title,approval_date)
VALUES (@eng_id,'کامپیوتر','آزمایشگاه هوشمند','2026-12-10');

INSERT INTO purchase_requests (university_unit_id,item_title,quantity,approximate_unit_price)
VALUES (2,'کتاب',2,150000);
SET @lit_id=LAST_INSERT_ID();
INSERT INTO unit_details_lit (request_id,meeting_number,meeting_date,description)
VALUES (@lit_id,12,'2026-12-12','خرید کتاب برای کتابخانه');

SELECT p.id,p.item_title,e.project_title,l.description
FROM purchase_requests p
LEFT JOIN unit_details_eng e ON e.request_id=p.id
LEFT JOIN unit_details_lit l ON l.request_id=p.id
WHERE p.id IN (@eng_id,@lit_id);
ROLLBACK;
SELECT (SELECT COUNT(*) FROM purchase_requests WHERE id IN (@eng_id,@lit_id))
     + (SELECT COUNT(*) FROM unit_details_eng WHERE request_id=@eng_id)
     + (SELECT COUNT(*) FROM unit_details_lit WHERE request_id=@lit_id)
     AS rows_after_rollback;
