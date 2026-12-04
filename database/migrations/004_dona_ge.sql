SET @add_dona_ge = NOT EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'products' AND column_name = 'dona_ge_mode'
);
SET @sql = IF(@add_dona_ge,
    "ALTER TABLE products ADD COLUMN dona_ge_mode ENUM('none', 'shared', 'exclusive') NOT NULL DEFAULT 'none' AFTER active",
    'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE products SET dona_ge_mode = 'shared'
WHERE @add_dona_ge AND category IN ('Dona Gê', 'Coleção Dona Gê', 'Coleção da Dona Gê');
