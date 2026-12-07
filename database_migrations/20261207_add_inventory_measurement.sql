ALTER TABLE inventory_management
    ADD COLUMN measurement VARCHAR(20) NOT NULL DEFAULT 'piece/s' AFTER quantity;
