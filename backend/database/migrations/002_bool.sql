-- Existing installations: apply only this migration. Preserve all previous types.
ALTER TABLE field_definitions
    MODIFY COLUMN field_type ENUM('text','number','date','textarea','bool') NOT NULL;
