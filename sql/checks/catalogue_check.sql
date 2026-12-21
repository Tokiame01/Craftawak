
SELECT DATABASE() AS selected_database, VERSION() AS database_version;

SELECT COUNT(*) AS base_tables
FROM information_schema.tables
WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE';

SELECT table_name, column_name, column_type, is_nullable, column_key
FROM information_schema.columns
WHERE table_schema = DATABASE()
ORDER BY table_name, ordinal_position;

SELECT table_name, constraint_name, column_name, referenced_table_name,
       referenced_column_name
FROM information_schema.key_column_usage
WHERE table_schema = DATABASE() AND referenced_table_name IS NOT NULL
ORDER BY table_name, constraint_name, ordinal_position;

-- Does the schema enforce a unique name within a category and unique tag pairs?
SELECT table_name, index_name,
       GROUP_CONCAT(column_name ORDER BY seq_in_index SEPARATOR ', ') AS key_columns
FROM information_schema.statistics
WHERE table_schema = DATABASE() AND non_unique = 0
  AND table_name IN ('products','product_tags')
GROUP BY table_name, index_name
ORDER BY table_name, index_name;

-- Assessment minimum: four categories and twenty products. Team target: 24 products.
SELECT (SELECT COUNT(*) FROM categories) AS category_count,
       (SELECT COUNT(*) FROM products) AS product_count;

-- Include an empty category. A tag JOIN here could count one product multiple times.
SELECT c.id, c.name, COUNT(p.id) AS product_count, COALESCE(SUM(p.stock), 0) AS units
FROM categories c
LEFT JOIN products p ON p.category_id = c.id
GROUP BY c.id, c.name
ORDER BY c.id;

-- Review the catalogue text, category and artisan against the actual source data.
SELECT p.id, p.name, p.description, p.price, p.stock, c.name AS category,
       a.name AS artisan
FROM products p
LEFT JOIN categories c ON c.id = p.category_id
LEFT JOIN artisans a ON a.id = p.artisan_id
ORDER BY p.id;

-- Expect no duplicate names within a category.
SELECT category_id, TRIM(name) AS product_name, COUNT(*) AS occurrences
FROM products
GROUP BY category_id, TRIM(name)
HAVING COUNT(*) > 1;

-- Rows returned here need review.
SELECT id, name, price, stock
FROM products
WHERE name IS NULL OR CHAR_LENGTH(TRIM(name)) NOT BETWEEN 3 AND 100
   OR description IS NULL OR CHAR_LENGTH(TRIM(description)) NOT BETWEEN 20 AND 1000
   OR price IS NULL OR price <= 0 OR price > 99999.99 OR price <> ROUND(price, 2)
   OR stock IS NULL OR stock NOT BETWEEN 0 AND 9999 OR stock <> FLOOR(stock)
ORDER BY id;

-- Verify a product has no repeated tag pair.
SELECT product_id, tag_id, COUNT(*) AS occurrences
FROM product_tags
GROUP BY product_id, tag_id
HAVING COUNT(*) > 1;
