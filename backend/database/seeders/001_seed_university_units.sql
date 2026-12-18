-- Run once after 001_create_initial_schema.sql. Never seed a shared admin password.
SET NAMES utf8mb4;
START TRANSACTION;
INSERT INTO university_units (id, code, title, detail_table_name, schema_status)
VALUES
    (1, 'eng', 'دانشکده مهندسی', 'unit_details_eng', 'ready'),
    (2, 'lit', 'دانشکده ادبیات', 'unit_details_lit', 'ready');

INSERT INTO field_definitions
    (id, university_unit_id, name, label, column_name, field_type,
     is_required, sort_order, is_active, validation_rules, schema_status)
VALUES
    (1, 1, 'department_name', 'نام گروه آموزشی', 'department_name', 'text',
     1, 1, 1, '{"max_length":150}', 'ready'),
    (2, 1, 'project_title', 'عنوان پروژه', 'project_title', 'text',
     1, 2, 1, '{"max_length":255}', 'ready'),
    (3, 1, 'approval_date', 'تاریخ تصویب پروژه', 'approval_date', 'date',
     1, 3, 1, '{}', 'ready'),
    (4, 2, 'meeting_number', 'شماره جلسه تصویب', 'meeting_number', 'number',
     1, 1, 1, '{"min":1,"max":2147483647}', 'ready'),
    (5, 2, 'meeting_date', 'تاریخ جلسه تصویب', 'meeting_date', 'date',
     1, 2, 1, '{}', 'ready'),
    (6, 2, 'description', 'توضیحات', 'description', 'textarea',
     1, 3, 1, '{"max_length":2000}', 'ready');
COMMIT;
