<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Services\BusinessRules;
use DomainException;
use PDO;
use Throwable;

/**
 * Production MariaDB / MySQL Repository (PDO Prepared Statements + InnoDB Transactions).
 * Demonstrates JOIN, LEFT JOIN, GROUP BY, aggregates, filtering, sorting, pagination,
 * calculated fields, SELECT ... FOR UPDATE oversell protection, and audit logging.
 */
final class MysqlRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function getCategories(bool $activeOnly = true): array
    {
        $sql = 'SELECT c.*, COUNT(p.id) AS product_count
                FROM categories c
                LEFT JOIN products p ON p.category_id = c.id AND p.is_available = 1
                ' . ($activeOnly ? 'WHERE c.is_active = 1 ' : '') . '
                GROUP BY c.id
                ORDER BY c.sort_order ASC, c.name ASC';
        return $this->pdo->query($sql)->fetchAll();
    }

    public function getCategoryById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM categories WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function saveCategory(?int $id, array $data, int $adminId): array
    {
        $data['name'] = trim($data['name']);
        $slug = self::slugify($data['name']);

        // Check for duplicate category names or slugs.
        $sql = 'SELECT id FROM categories
                WHERE (name = :name OR slug = :slug)';

        $params = [
            ':name' => $data['name'],
            ':slug' => $slug,
        ];

        // Exclude the current category when editing.
        if ($id !== null) {
            $sql .= ' AND id <> :id';
            $params[':id'] = $id;
        }

        $check = $this->pdo->prepare($sql);
        $check->execute($params);

        if ($check->fetchColumn() !== false) {
            throw new DomainException(
                'A category with this name or slug already exists.'
            );
        }

        if ($id !== null) {
            $old = $this->getCategoryById($id);

            if (!$old) {
                throw new DomainException('Category not found.');
            }
        }

        try {
            if ($id === null) {
                $stmt = $this->pdo->prepare(
                    'INSERT INTO categories
                     (name, slug, description, sort_order, is_active)
                     VALUES
                     (:name, :slug, :description, :sort_order, :is_active)'
                );
            } else {
                $stmt = $this->pdo->prepare(
                    'UPDATE categories
                     SET name = :name,
                         slug = :slug,
                         description = :description,
                         sort_order = :sort_order,
                         is_active = :is_active
                     WHERE id = :id'
                );
            }

            $values = [
                ':name' => $data['name'],
                ':slug' => $slug,
                ':description' => $data['description'],
                ':sort_order' => (int)($data['sort_order'] ?? 0),
                ':is_active' => !empty($data['is_active']) ? 1 : 0,
            ];

            if ($id !== null) {
                $values[':id'] = $id;
            }

            $stmt->execute($values);

        } catch (\PDOException $e) {
            // Handle duplicate entries during concurrent requests.
            if ($e->getCode() === '23000'
                && (int)($e->errorInfo[1] ?? 0) === 1062) {
                throw new DomainException(
                    'A category with this name or slug already exists.',
                    0,
                    $e
                );
            }

            throw $e;
        }

        if ($id === null) {
            $newId = (int)$this->pdo->lastInsertId();

            $this->recordAudit(
                $adminId,
                'category_update',
                'categories',
                $newId,
                'Created category ' . $data['name'],
                null,
                $data['name']
            );

            return $this->getCategoryById($newId);
        }

        $this->recordAudit(
            $adminId,
            'category_update',
            'categories',
            $id,
            'Updated category ' . $data['name'],
            $old['name'],
            $data['name']
        );

        return $this->getCategoryById($id);
    }

    public function getArtisans(): array
    {
        return $this->pdo->query('SELECT * FROM artisans ORDER BY name ASC')->fetchAll();
    }

    public function getTags(): array
    {
        return $this->pdo->query('SELECT * FROM tags ORDER BY name ASC')->fetchAll();
    }

    public function searchProducts(array $filters): array
    {
        $where = [];
        $params = [];

        if (empty($filters['include_unavailable'])) {
            $where[] = 'p.is_available = 1';
        }
        if (!empty($filters['q'])) {
            $where[] = '(p.name LIKE :q1 OR p.description LIKE :q2 OR a.name LIKE :q3 OR a.ethnic_group LIKE :q4 OR c.name LIKE :q5)';
            $like = '%' . trim((string)$filters['q']) . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
            $params[':q5'] = $like;
        }
        if (!empty($filters['category_id'])) {
            $where[] = 'p.category_id = :category_id';
            $params[':category_id'] = (int)$filters['category_id'];
        }
        if (!empty($filters['tag_id'])) {
            $where[] = 'EXISTS (SELECT 1 FROM product_tags pt WHERE pt.product_id = p.id AND pt.tag_id = :tag_id)';
            $params[':tag_id'] = (int)$filters['tag_id'];
        }
        if (isset($filters['min_price']) && $filters['min_price'] !== '' && $filters['min_price'] !== null) {
            $where[] = 'p.price >= :min_price';
            $params[':min_price'] = (float)$filters['min_price'];
        }
        if (isset($filters['max_price']) && $filters['max_price'] !== '' && $filters['max_price'] !== null) {
            $where[] = 'p.price <= :max_price';
            $params[':max_price'] = (float)$filters['max_price'];
        }
        if (!empty($filters['in_stock_only'])) {
            $where[] = 'p.stock > 0';
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $orderSql = match ($filters['sort'] ?? 'featured') {
            'price_asc'  => 'p.price ASC, p.name ASC',
            'price_desc' => 'p.price DESC, p.name ASC',
            'name_asc'   => 'p.name ASC',
            'newest'     => 'p.created_at DESC, p.id DESC',
            default      => 'p.is_featured DESC, p.id ASC',
        };

        $page = max(1, (int)($filters['page'] ?? 1));
        $perPage = max(1, min(48, (int)($filters['per_page'] ?? 8)));
        $offset = ($page - 1) * $perPage;

        $countSql = "SELECT COUNT(*) FROM products p
                     INNER JOIN categories c ON c.id = p.category_id
                     INNER JOIN artisans a ON a.id = p.artisan_id
                     $whereSql";
        $cStmt = $this->pdo->prepare($countSql);
        $cStmt->execute($params);
        $total = (int)$cStmt->fetchColumn();

        $sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                       a.name AS artisan_name, a.ethnic_group, a.district AS artisan_district, a.bio AS artisan_bio,
                       GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR ',') AS tag_names
                FROM products p
                INNER JOIN categories c ON c.id = p.category_id
                INNER JOIN artisans a ON a.id = p.artisan_id
                LEFT JOIN product_tags pt ON pt.product_id = p.id
                LEFT JOIN tags t ON t.id = pt.tag_id
                $whereSql
                GROUP BY p.id
                ORDER BY $orderSql
                LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        foreach ($rows as &$r) {
            $r['tags'] = $r['tag_names'] ? explode(',', (string)$r['tag_names']) : [];
            $r['price'] = (float)$r['price'];
            $r['stock'] = (int)$r['stock'];
            $r['is_available'] = (int)$r['is_available'];
        }

        return [
            'items'       => $rows,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => max(1, (int)ceil($total / $perPage)),
        ];
    }

    public function getFeaturedProducts(int $limit = 8): array
    {
        return $this->searchProducts(['sort' => 'featured', 'page' => 1, 'per_page' => $limit])['items'];
    }

    public function getProductById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                    a.name AS artisan_name, a.ethnic_group, a.district AS artisan_district, a.bio AS artisan_bio, a.verified_badge
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             INNER JOIN artisans a ON a.id = p.artisan_id
             WHERE p.id = :id'
        );
        $stmt->execute([':id' => $id]);
        $product = $stmt->fetch();
        if (!$product) {
            return null;
        }
        $tStmt = $this->pdo->prepare(
            'SELECT t.id, t.name FROM tags t INNER JOIN product_tags pt ON pt.tag_id = t.id WHERE pt.product_id = :pid ORDER BY t.name'
        );
        $tStmt->execute([':pid' => $id]);
        $tags = $tStmt->fetchAll();
        $product['tags'] = array_column($tags, 'name');
        $product['tag_ids'] = array_map('intval', array_column($tags, 'id'));
        $product['price'] = (float)$product['price'];
        $product['stock'] = (int)$product['stock'];
        $product['is_available'] = (int)$product['is_available'];
        return $product;
    }

    public function getProductBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id FROM products WHERE slug = :slug');
        $stmt->execute([':slug' => $slug]);
        $id = $stmt->fetchColumn();
        return $id ? $this->getProductById((int)$id) : null;
    }

    public function productNameExistsInCategory(int $categoryId, string $name, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM products WHERE category_id = :cid AND LOWER(name) = LOWER(:name)';
        $params = [':cid' => $categoryId, ':name' => trim($name)];
        if ($excludeId !== null) {
            $sql .= ' AND id != :eid';
            $params[':eid'] = $excludeId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function saveProduct(?int $id, array $data, int $adminId): array
    {
        $this->pdo->beginTransaction();
        try {
            $tagIds = array_map('intval', $data['tag_ids'] ?? []);
            if ($id === null) {
                $slug = self::slugify($data['name']) . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
                $stmt = $this->pdo->prepare(
                    'INSERT INTO products (category_id, artisan_id, name, slug, description, price, stock, image_path, is_available, is_featured, low_stock_threshold)
                     VALUES (:category_id, :artisan_id, :name, :slug, :description, :price, :stock, :image_path, :is_available, :is_featured, :low_stock_threshold)'
                );
                $stmt->execute([
                    ':category_id' => (int)$data['category_id'],
                    ':artisan_id'  => (int)$data['artisan_id'],
                    ':name'        => $data['name'],
                    ':slug'        => $slug,
                    ':description' => $data['description'],
                    ':price'       => (float)$data['price'],
                    ':stock'       => (int)$data['stock'],
                    ':image_path'  => $data['image_path'],
                    ':is_available'=> !empty($data['is_available']) ? 1 : 0,
                    ':is_featured' => !empty($data['is_featured']) ? 1 : 0,
                    ':low_stock_threshold' => (int)($data['low_stock_threshold'] ?? LOW_STOCK_THRESHOLD),
                ]);
                $productId = (int)$this->pdo->lastInsertId();
                $this->syncProductTags($productId, $tagIds);
                $this->recordAudit($adminId, 'product_create', 'products', $productId, 'Created product ' . $data['name'], null, sprintf('RM %.2f / Stock %d', $data['price'], $data['stock']));
                $this->pdo->commit();
                return $this->getProductById($productId);
            }

            $old = $this->getProductById($id);
            if (!$old) {
                throw new DomainException('Product not found.');
            }
            $stmt = $this->pdo->prepare(
                'UPDATE products
                 SET category_id = :category_id, artisan_id = :artisan_id, name = :name, description = :description,
                     price = :price, stock = :stock, image_path = :image_path, is_available = :is_available,
                     is_featured = :is_featured, low_stock_threshold = :low_stock_threshold
                 WHERE id = :id'
            );
            $stmt->execute([
                ':id'          => $id,
                ':category_id' => (int)$data['category_id'],
                ':artisan_id'  => (int)$data['artisan_id'],
                ':name'        => $data['name'],
                ':description' => $data['description'],
                ':price'       => (float)$data['price'],
                ':stock'       => (int)$data['stock'],
                ':image_path'  => $data['image_path'] ?: $old['image_path'],
                ':is_available'=> !empty($data['is_available']) ? 1 : 0,
                ':is_featured' => !empty($data['is_featured']) ? 1 : 0,
                ':low_stock_threshold' => (int)($data['low_stock_threshold'] ?? $old['low_stock_threshold']),
            ]);
            $this->syncProductTags($id, $tagIds);

            if (abs((float)$old['price'] - (float)$data['price']) > 0.001) {
                $this->recordAudit($adminId, 'price_change', 'products', $id, 'Updated price for ' . $data['name'], sprintf('RM %.2f', $old['price']), sprintf('RM %.2f', $data['price']));
            }
            if ((int)$old['stock'] !== (int)$data['stock']) {
                $this->recordAudit($adminId, 'stock_change', 'products', $id, 'Updated stock for ' . $data['name'], (string)$old['stock'], (string)$data['stock']);
            }
            if ($old['name'] !== $data['name'] || (int)$old['is_available'] !== (!empty($data['is_available']) ? 1 : 0)) {
                $this->recordAudit($adminId, 'product_update', 'products', $id, 'Updated details for ' . $data['name'], $old['name'], $data['name']);
            }

            $this->pdo->commit();
            return $this->getProductById($id);
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function quickUpdateProductPriceStock(int $id, float $price, int $stock, bool $isAvailable, int $adminId): array
    {
        $old = $this->getProductById($id);
        if (!$old) {
            throw new DomainException('Product not found.');
        }
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('UPDATE products SET price = :price, stock = :stock, is_available = :avail WHERE id = :id');
            $stmt->execute([':price' => $price, ':stock' => $stock, ':avail' => $isAvailable ? 1 : 0, ':id' => $id]);

            if (abs((float)$old['price'] - $price) > 0.001) {
                $this->recordAudit($adminId, 'price_change', 'products', $id, 'Changed price of ' . $old['name'], sprintf('RM %.2f', $old['price']), sprintf('RM %.2f', $price));
            }
            if ((int)$old['stock'] !== $stock) {
                $this->recordAudit($adminId, 'stock_change', 'products', $id, 'Changed stock of ' . $old['name'], (string)$old['stock'], (string)$stock);
            }

            // Record changes to product availability.
            if ((bool)$old['is_available'] !== $isAvailable) {
                $this->recordAudit(
                    $adminId,
                    'availability_change',
                    'products',
                    $id,
                    'Changed availability of ' . $old['name'],
                    (bool)$old['is_available'] ? 'Available' : 'Hidden',
                    $isAvailable ? 'Available' : 'Hidden'
                );
            }

            $this->pdo->commit();

            return $this->getProductById($id);
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function syncProductTags(int $productId, array $tagIds): void
    {
        $del = $this->pdo->prepare('DELETE FROM product_tags WHERE product_id = :pid');
        $del->execute([':pid' => $productId]);
        if ($tagIds) {
            $ins = $this->pdo->prepare('INSERT IGNORE INTO product_tags (product_id, tag_id) VALUES (:pid, :tid)');
            foreach ($tagIds as $tid) {
                $ins->execute([':pid' => $productId, ':tid' => $tid]);
            }
        }
    }

    public function getUserById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function getUserByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = :email');
        $stmt->execute([':email' => strtolower(trim($email))]);
        return $stmt->fetch() ?: null;
    }

    public function createUser(array $data): array
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (full_name, email, contact_number, address_line, postcode, city, state, password_hash, role, status)
             VALUES (:full_name, :email, :contact_number, :address_line, :postcode, :city, :state, :password_hash, :role, :status)'
        );
        $stmt->execute([
            ':full_name'      => $data['full_name'],
            ':email'          => strtolower(trim($data['email'])),
            ':contact_number' => $data['contact_number'],
            ':address_line'   => $data['address_line'],
            ':postcode'       => $data['postcode'],
            ':city'           => $data['city'],
            ':state'          => $data['state'],
            ':password_hash'  => $data['password_hash'],
            ':role'           => $data['role'] ?? 'member',
            ':status'         => 'active',
        ]);
        return $this->getUserById((int)$this->pdo->lastInsertId());
    }

    public function updateUserProfile(int $userId, array $data): array
    {
        $sql = 'UPDATE users SET full_name = :full_name, contact_number = :contact_number,
                address_line = :address_line, postcode = :postcode, city = :city, state = :state'
             . (!empty($data['password_hash']) ? ', password_hash = :password_hash' : '')
             . ' WHERE id = :id';
        $params = [
            ':id'             => $userId,
            ':full_name'      => $data['full_name'],
            ':contact_number' => $data['contact_number'],
            ':address_line'   => $data['address_line'],
            ':postcode'       => $data['postcode'],
            ':city'           => $data['city'],
            ':state'          => $data['state'],
        ];
        if (!empty($data['password_hash'])) {
            $params[':password_hash'] = $data['password_hash'];
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $this->getUserById($userId);
    }

    public function listMembers(array $filters = []): array
    {
        $where = ["u.role = 'member'"];
        $params = [];
        if (!empty($filters['q'])) {
            $where[] = '(u.full_name LIKE :q1 OR u.email LIKE :q2 OR u.city LIKE :q3)';
            $like = '%' . trim((string)$filters['q']) . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }
        if (!empty($filters['state'])) {
            $where[] = 'u.state = :state';
            $params[':state'] = $filters['state'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'u.status = :status';
            $params[':status'] = $filters['status'];
        }
        $sql = "SELECT u.id, u.full_name, u.email, u.contact_number, u.city, u.state, u.status, u.created_at,
                       COUNT(o.id) AS order_count,
                       COALESCE(SUM(CASE WHEN o.status IN ('Confirmed','Processing','Completed') THEN o.total_amount ELSE 0 END), 0) AS total_spent
                FROM users u
                LEFT JOIN orders o ON o.user_id = u.id
                WHERE " . implode(' AND ', $where) . "
                GROUP BY u.id
                ORDER BY u.created_at DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function updateMemberStatus(int $memberId, string $status, int $adminId): array
    {
        if (!in_array($status, ['active', 'suspended'], true)) {
            throw new DomainException('Invalid member status.');
        }
        $old = $this->getUserById($memberId);
        if (!$old || $old['role'] !== 'member') {
            throw new DomainException('Member not found.');
        }
        $stmt = $this->pdo->prepare('UPDATE users SET status = :status WHERE id = :id');
        $stmt->execute([':status' => $status, ':id' => $memberId]);
        $this->recordAudit($adminId, 'member_update', 'users', $memberId, 'Updated member status for ' . $old['full_name'], $old['status'], $status);
        return $this->getUserById($memberId);
    }

    private function resolveOrCreateCartId(?int $userId, string $sessionToken): int
    {
        if ($userId !== null) {
            $stmt = $this->pdo->prepare('SELECT id FROM carts WHERE user_id = :uid');
            $stmt->execute([':uid' => $userId]);
            $cid = $stmt->fetchColumn();
            if ($cid) return (int)$cid;
            $ins = $this->pdo->prepare('INSERT INTO carts (user_id) VALUES (:uid)');
            $ins->execute([':uid' => $userId]);
            return (int)$this->pdo->lastInsertId();
        }
        $stmt = $this->pdo->prepare('SELECT id FROM carts WHERE session_token = :tok');
        $stmt->execute([':tok' => $sessionToken]);
        $cid = $stmt->fetchColumn();
        if ($cid) return (int)$cid;
        $ins = $this->pdo->prepare('INSERT INTO carts (session_token) VALUES (:tok)');
        $ins->execute([':tok' => $sessionToken]);
        return (int)$this->pdo->lastInsertId();
    }

    public function getCartItems(?int $userId, string $sessionToken): array
    {
        $cartId = $this->resolveOrCreateCartId($userId, $sessionToken);
        $stmt = $this->pdo->prepare(
            'SELECT ci.product_id, ci.quantity, p.name, p.slug, p.price, p.stock, p.image_path, p.is_available,
                    c.name AS category_name, a.name AS artisan_name,
                    ROUND(p.price * ci.quantity, 2) AS line_total
             FROM cart_items ci
             INNER JOIN products p ON p.id = ci.product_id
             INNER JOIN categories c ON c.id = p.category_id
             INNER JOIN artisans a ON a.id = p.artisan_id
             WHERE ci.cart_id = :cid
             ORDER BY ci.id ASC'
        );
        $stmt->execute([':cid' => $cartId]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['price'] = (float)$r['price'];
            $r['stock'] = (int)$r['stock'];
            $r['quantity'] = (int)$r['quantity'];
            $r['line_total'] = round($r['price'] * $r['quantity'], 2);
        }
        return $rows;
    }

    public function setCartItem(?int $userId, string $sessionToken, int $productId, int $quantity): array
    {
        $product = $this->getProductById($productId);
        if (!$product) {
            throw new DomainException('Product not found.');
        }
        BusinessRules::assertCartQuantityAllowed($product, $quantity);
        $cartId = $this->resolveOrCreateCartId($userId, $sessionToken);
        $stmt = $this->pdo->prepare(
            'INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (:cid, :pid, :qty)
             ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)'
        );
        $stmt->execute([':cid' => $cartId, ':pid' => $productId, ':qty' => $quantity]);
        return $this->getCartItems($userId, $sessionToken);
    }

    public function removeCartItem(?int $userId, string $sessionToken, int $productId): array
    {
        $cartId = $this->resolveOrCreateCartId($userId, $sessionToken);
        $stmt = $this->pdo->prepare('DELETE FROM cart_items WHERE cart_id = :cid AND product_id = :pid');
        $stmt->execute([':cid' => $cartId, ':pid' => $productId]);
        return $this->getCartItems($userId, $sessionToken);
    }

    public function clearCart(?int $userId, string $sessionToken): void
    {
        $cartId = $this->resolveOrCreateCartId($userId, $sessionToken);
        $stmt = $this->pdo->prepare('DELETE FROM cart_items WHERE cart_id = :cid');
        $stmt->execute([':cid' => $cartId]);
    }

    public function mergeGuestCartToUser(string $sessionToken, int $userId): void
    {
        $guestItems = $this->getCartItems(null, $sessionToken);
        if (!$guestItems) return;
        $userItems = $this->getCartItems($userId, $sessionToken);
        $byProd = [];
        foreach ($userItems as $ui) {
            $byProd[(int)$ui['product_id']] = (int)$ui['quantity'];
        }
        foreach ($guestItems as $gi) {
            $pid = (int)$gi['product_id'];
            $merged = min(MAX_QTY_PER_ITEM, (int)$gi['stock'], ($byProd[$pid] ?? 0) + (int)$gi['quantity']);
            if ($merged >= 1) {
                try {
                    $this->setCartItem($userId, $sessionToken, $pid, $merged);
                } catch (DomainException) {
                    // skip unavailable items
                }
            }
        }
        $this->clearCart(null, $sessionToken);
    }

    public function countMemberNonCancelledOrders(int $userId): int
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = :uid AND status NOT IN ('Cancelled','Failed')");
        $stmt->execute([':uid' => $userId]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * ATOMIC SINGLE-TRANSACTION CHECKOUT WITH ROW LOCKING (SELECT ... FOR UPDATE).
     * Prevents overselling when two users simultaneously buy the last unit;
     * rolls back completely on any stock, payment, or business-rule failure.
     */
    public function createOrderAtomic(int $userId, array $checkoutData, string $paymentOutcome = 'success'): array
    {
        if (!in_array($paymentOutcome, ['success', 'pending', 'fail'], true)) {
            throw new DomainException('Invalid simulated payment outcome.');
        }

        $user = $this->getUserById($userId);
        if (!$user) {
            throw new DomainException('Member account not found.');
        }
        if ($user['status'] !== 'active') {
            throw new DomainException('Your account is suspended and cannot place orders.');
        }

        $cartItems = $this->getCartItems($userId, '');
        if (empty($cartItems)) {
            throw new DomainException('Your cart is empty.');
        }

        $this->pdo->beginTransaction();
        try {
            // 1. Lock every involved product row FOR UPDATE in deterministic ID order to avoid deadlocks
            $productIds = array_map(static fn($i) => (int)$i['product_id'], $cartItems);
            sort($productIds);
            $placeholders = implode(',', array_fill(0, count($productIds), '?'));
            $lockStmt = $this->pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders) FOR UPDATE");
            $lockStmt->execute($productIds);
            $lockedRows = [];
            foreach ($lockStmt->fetchAll() as $row) {
                $lockedRows[(int)$row['id']] = $row;
            }

            // 2. Re-verify availability, live price, and stock on the server
            $verifiedItems = [];
            foreach ($cartItems as $ci) {
                $pid = (int)$ci['product_id'];
                if (!isset($lockedRows[$pid])) {
                    throw new DomainException('One of the craft items in your cart no longer exists.');
                }
                $prod = $lockedRows[$pid];
                BusinessRules::assertCartQuantityAllowed($prod, (int)$ci['quantity']);
                $verifiedItems[] = [
                    'product_id' => $pid,
                    'name'       => $prod['name'],
                    'price'      => (float)$prod['price'],
                    'quantity'   => (int)$ci['quantity'],
                    'line_total' => round((float)$prod['price'] * (int)$ci['quantity'], 2),
                ];
            }

            // 3. Calculate server-side totals, discounts, shipping, and 10% platform commission
            $priorCount = $this->countMemberNonCancelledOrders($userId);
            $totals = BusinessRules::calculateTotals(
                $verifiedItems,
                $checkoutData['shipping_state'],
                $checkoutData['coupon_code'] ?? null,
                $priorCount
            );
            if (!empty($checkoutData['coupon_code']) && $totals['coupon_error']) {
                throw new DomainException($totals['coupon_error']);
            }



            // 6. Deduct stock atomically with safety WHERE stock >= :qty check
            $decStmt = $this->pdo->prepare('UPDATE products SET stock = stock - :qty WHERE id = :id AND stock >= :qty_check');
            foreach ($verifiedItems as $vi) {
                $decStmt->execute([
                    ':qty'       => $vi['quantity'],
                    ':id'        => $vi['product_id'],
                    ':qty_check' => $vi['quantity'],
                ]);
                if ($decStmt->rowCount() !== 1) {
                    throw new DomainException('Insufficient stock for "' . $vi['name'] . '" — another buyer just purchased the last unit.');
                }
            }

            // 7. Create order -> Pending Payment -> Confirmed (or stays Pending Payment if simulated pending)
            $orderStatus = ($paymentOutcome === 'pending') ? 'Pending Payment' : 'Confirmed';
            $paymentStatus = ($paymentOutcome === 'pending') ? 'Pending' : 'Paid';
            $orderNumber = 'CRW-' . date('Ym') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            $paymentRef = 'PAY-' . date('YmdHis') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

            $oStmt = $this->pdo->prepare(
                'INSERT INTO orders (order_number, user_id, status, subtotal, discount_amount, shipping_fee, platform_commission, total_amount,
                    shipping_name, shipping_phone, shipping_address, shipping_postcode, shipping_city, shipping_state,
                    payment_method, payment_reference, coupon_code, notes)
                 VALUES (:order_number, :user_id, :status, :subtotal, :discount_amount, :shipping_fee, :platform_commission, :total_amount,
                    :shipping_name, :shipping_phone, :shipping_address, :shipping_postcode, :shipping_city, :shipping_state,
                    :payment_method, :payment_reference, :coupon_code, :notes)'
            );
            $oStmt->execute([
                ':order_number'        => $orderNumber,
                ':user_id'             => $userId,
                ':status'              => $orderStatus,
                ':subtotal'            => $totals['subtotal'],
                ':discount_amount'     => $totals['discount_amount'],
                ':shipping_fee'        => $totals['shipping_fee'],
                ':platform_commission' => $totals['platform_commission'],
                ':total_amount'        => $totals['total_amount'],
                ':shipping_name'       => $checkoutData['shipping_name'],
                ':shipping_phone'      => $checkoutData['shipping_phone'],
                ':shipping_address'    => $checkoutData['shipping_address'],
                ':shipping_postcode'   => $checkoutData['shipping_postcode'],
                ':shipping_city'       => $checkoutData['shipping_city'],
                ':shipping_state'      => $checkoutData['shipping_state'],
                ':payment_method'      => $checkoutData['payment_method'],
                ':payment_reference'   => $paymentRef,
                ':coupon_code'         => $totals['applied_coupon'],
                ':notes'               => $checkoutData['notes'] ?? '',
            ]);
            $orderId = (int)$this->pdo->lastInsertId();

            $oiStmt = $this->pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name_snapshot, unit_price, quantity, line_total)
                 VALUES (:oid, :pid, :name, :price, :qty, :total)'
            );
            foreach ($verifiedItems as $vi) {
                $oiStmt->execute([
                    ':oid'   => $orderId,
                    ':pid'   => $vi['product_id'],
                    ':name'  => $vi['name'],
                    ':price' => $vi['price'],
                    ':qty'   => $vi['quantity'],
                    ':total' => $vi['line_total'],
                ]);
            }

            // Simulate payment failure after stock deduction
            // and order creation to test transaction rollback.
            if ($paymentOutcome === 'fail') {
                throw new DomainException(
                    'Payment declined. The transaction has been rolled back.'
                );
            }

            $pStmt = $this->pdo->prepare(
                'INSERT INTO payments (order_id, method, amount, status, transaction_ref, paid_at)
                 VALUES (:oid, :method, :amount, :status, :ref, :paid_at)'
            );
            $pStmt->execute([
                ':oid'     => $orderId,
                ':method'  => $checkoutData['payment_method'],
                ':amount'  => $totals['total_amount'],
                ':status'  => $paymentStatus,
                ':ref'     => $paymentRef,
                ':paid_at' => $paymentStatus === 'Paid' ? date('Y-m-d H:i:s') : null,
            ]);

            // 8. Clear member cart inside the same transaction
            $this->clearCart($userId, '');

            // Load receipt data while a failed read can still roll back the checkout.
            $order = $this->getOrderById($orderId);
            if ($order === null) {
                throw new \RuntimeException('New order could not be loaded.');
            }
            if (!$this->pdo->commit()) {
                throw new \RuntimeException('Order commit could not be confirmed.');
            }
            return $order;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function getOrderById(int $orderId, ?int $restrictToUserId = null): ?array
    {
        $sql = 'SELECT o.*, u.full_name AS member_name, u.email AS member_email
                FROM orders o
                INNER JOIN users u ON u.id = o.user_id
                WHERE o.id = :id';
        $params = [':id' => $orderId];
        if ($restrictToUserId !== null) {
            $sql .= ' AND o.user_id = :uid';
            $params[':uid'] = $restrictToUserId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $order = $stmt->fetch();
        if (!$order) return null;

        $iStmt = $this->pdo->prepare(
            'SELECT oi.*, p.image_path, p.slug FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = :oid'
        );
        $iStmt->execute([':oid' => $orderId]);
        $order['items'] = $iStmt->fetchAll();
        return $order;
    }

    public function getOrdersByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT o.*, COUNT(oi.id) AS item_count
             FROM orders o
             LEFT JOIN order_items oi ON oi.order_id = o.id
             WHERE o.user_id = :uid
             GROUP BY o.id
             ORDER BY o.created_at DESC'
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function listOrders(array $filters = []): array
    {
        $where = [];
        $params = [];
        if (!empty($filters['status'])) {
            $where[] = 'o.status = :status';
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(o.order_number LIKE :q1 OR u.full_name LIKE :q2 OR u.email LIKE :q3)';
            $like = '%' . trim((string)$filters['q']) . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'DATE(o.created_at) >= :df';
            $params[':df'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'DATE(o.created_at) <= :dt';
            $params[':dt'] = $filters['date_to'];
        }
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
        $sql = "SELECT o.*, u.full_name AS member_name, u.email AS member_email,
                       pay.status AS payment_status,
                       (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
                FROM orders o
                INNER JOIN users u ON u.id = o.user_id
                LEFT JOIN payments pay ON pay.order_id = o.id AND pay.transaction_ref = o.payment_reference
                $whereSql
                ORDER BY o.created_at DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function updateOrderStatus(int $orderId, string $newStatus, int $adminId): array
    {
        $order = $this->getOrderById($orderId);
        if (!$order) {
            throw new DomainException('Order not found.');
        }
        BusinessRules::assertOrderStatusTransition($order['status'], $newStatus);

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE orders
                SET status = :st
                WHERE id = :id AND status = :old'
            );

            $stmt->execute([
                ':st'  => $newStatus,
                ':id'  => $orderId,
                ':old' => $order['status']
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new DomainException(
                    'Order status has already changed. Please refresh and try again.'
                );
            }

            // A pending payment can be settled or explicitly failed. Cancellation is
            // a separate order action and does not imply that a refund occurred.
            $paymentStatus = $order['status'] === 'Pending Payment'
                ? match ($newStatus) {
                    'Confirmed' => 'Paid',
                    'Failed'    => 'Failed',
                    default     => null,
                }
                : null;
            if ($paymentStatus !== null) {
                $pay = $this->pdo->prepare(
                    "UPDATE payments SET status = :payment_status, paid_at = :paid_at
                     WHERE order_id = :oid AND transaction_ref = :ref
                       AND status = 'Pending' AND paid_at IS NULL"
                );
                $pay->execute([
                    ':payment_status' => $paymentStatus,
                    ':paid_at' => $paymentStatus === 'Paid' ? date('Y-m-d H:i:s') : null,
                    ':oid'     => $orderId,
                    ':ref'     => $order['payment_reference'],
                ]);
                if ($pay->rowCount() !== 1) {
                    throw new DomainException('Expected one matching pending payment. Check the payment record.');
                }
            }

            if (BusinessRules::shouldRestoreStockOnCancel($order['status'], $newStatus)) {
                $rStmt = $this->pdo->prepare('UPDATE products SET stock = stock + :qty WHERE id = :pid');
                foreach ($order['items'] as $item) {
                    $rStmt->execute([':qty' => (int)$item['quantity'], ':pid' => (int)$item['product_id']]);
                }
            }

            $this->recordAudit(
                $adminId,
                'order_status_change',
                'orders',
                $orderId,
                'Updated order ' . $order['order_number'] . ' status'
                    . ($paymentStatus !== null ? ' and marked the payment as ' . $paymentStatus : ''),
                $order['status'],
                $newStatus
            );
            $updated = $this->getOrderById($orderId);
            if ($updated === null || $updated['status'] !== $newStatus) {
                throw new \RuntimeException('Cannot verify the updated order.');
            }
            if (!$this->pdo->commit()) {
                throw new \RuntimeException('Order update commit could not be confirmed.');
            }
            return $updated;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function logEmailNotification(?int $orderId, string $email, string $subject, string $bodyPreview, string $status = 'Sent'): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO email_notifications (order_id, recipient_email, subject, body_preview, status)
             VALUES (:oid, :email, :subject, :body, :status)'
        );
        $stmt->execute([
            ':oid' => $orderId,
            ':email' => $email,
            ':subject' => $subject,
            ':body' => $bodyPreview,
            ':status' => $status,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function getEmailByOrderId(int $orderId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM email_notifications WHERE order_id = :oid ORDER BY id DESC LIMIT 1');
        $stmt->execute([':oid' => $orderId]);
        return $stmt->fetch() ?: null;
    }

    public function listAuditLogs(array $filters = []): array
    {
        $where = [];
        $params = [];
        if (!empty($filters['action_type'])) {
            $where[] = 'al.action_type = :at';
            $params[':at'] = $filters['action_type'];
        }
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
        $sql = "SELECT al.*, u.full_name AS admin_name
                FROM audit_logs al
                INNER JOIN users u ON u.id = al.admin_id
                $whereSql
                ORDER BY al.created_at DESC, al.id DESC
                LIMIT 200";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function recordAudit(int $adminId, string $actionType, string $table, int $targetId, string $summary, ?string $oldVal, ?string $newVal): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO audit_logs (admin_id, action_type, target_table, target_id, summary, old_value, new_value, ip_address)
             VALUES (:aid, :type, :tbl, :tid, :sum, :oldv, :newv, :ip)'
        );
        $stmt->execute([
            ':aid'  => $adminId,
            ':type' => $actionType,
            ':tbl'  => $table,
            ':tid'  => $targetId,
            ':sum'  => $summary,
            ':oldv' => $oldVal,
            ':newv' => $newVal,
            ':ip'   => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        ]);
    }

    public function getDashboardAnalytics(array $filters = []): array
    {
        $where = [];
        $params = [];
        if (!empty($filters['date_from'])) {
            $where[] = 'DATE(o.created_at) >= :df';
            $params[':df'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'DATE(o.created_at) <= :dt';
            $params[':dt'] = $filters['date_to'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'o.status = :st';
            $params[':st'] = $filters['status'];
        }
        if (!empty($filters['category_id'])) {
            $where[] = 'EXISTS (SELECT 1 FROM order_items oi2 INNER JOIN products p2 ON p2.id = oi2.product_id WHERE oi2.order_id = o.id AND p2.category_id = :cat_filter)';
            $params[':cat_filter'] = (int)$filters['category_id'];
        }
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $kpiStmt = $this->pdo->prepare(
            "SELECT COUNT(*) AS transactions,
                    COALESCE(SUM(CASE WHEN o.status IN ('Confirmed','Processing','Completed') THEN o.total_amount ELSE 0 END), 0) AS total_sales,
                    COALESCE(SUM(CASE WHEN o.status IN ('Confirmed','Processing','Completed') THEN o.platform_commission ELSE 0 END), 0) AS total_commission
             FROM orders o $whereSql"
        );
        $kpiStmt->execute($params);
        $kpi = $kpiStmt->fetch();

        $totalMembers = (int)$this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'member'")->fetchColumn();
        $totalProducts = (int)$this->pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();

        $lowStock = $this->pdo->query(
            'SELECT p.id, p.name, p.stock, p.low_stock_threshold, p.price, c.name AS category_name
             FROM products p INNER JOIN categories c ON c.id = p.category_id
             WHERE p.stock <= p.low_stock_threshold
             ORDER BY p.stock ASC, p.name ASC'
        )->fetchAll();

        // Sales by Category (JOIN + GROUP BY + SUM)
        $catWhere = $where;
        $catWhere[] = "o.status IN ('Confirmed','Processing','Completed')";
        $catParams = $params;
        if (!empty($filters['category_id'])) {
            $catWhere[] = 'c.id = :cat_id_exact';
            $catParams[':cat_id_exact'] = (int)$filters['category_id'];
        }
        $catStmt = $this->pdo->prepare(
            'SELECT c.name AS category, ROUND(COALESCE(SUM(oi.line_total), 0), 2) AS sales, SUM(oi.quantity) AS units
             FROM order_items oi
             INNER JOIN orders o ON o.id = oi.order_id
             INNER JOIN products p ON p.id = oi.product_id
             INNER JOIN categories c ON c.id = p.category_id
             WHERE ' . implode(' AND ', $catWhere) . '
             GROUP BY c.id, c.name
             ORDER BY sales DESC'
        );
        $catStmt->execute($catParams);
        $salesByCategory = $catStmt->fetchAll();

        // Sales over Time (monthly GROUP BY)
        $timeWhere = $where;
        $timeWhere[] = "o.status IN ('Confirmed','Processing','Completed')";
        $timeStmt = $this->pdo->prepare(
            "SELECT DATE_FORMAT(o.created_at, '%Y-%m') AS period, ROUND(SUM(o.total_amount), 2) AS sales, COUNT(*) AS orders
             FROM orders o
             WHERE " . implode(' AND ', $timeWhere) . "
             GROUP BY DATE_FORMAT(o.created_at, '%Y-%m')
             ORDER BY period ASC"
        );
        $timeStmt->execute($params);
        $salesOverTime = $timeStmt->fetchAll();

        // Orders by Status (GROUP BY)
        $stStmt = $this->pdo->prepare(
            "SELECT o.status, COUNT(*) AS count FROM orders o $whereSql GROUP BY o.status ORDER BY count DESC"
        );
        $stStmt->execute($params);
        $ordersByStatus = $stStmt->fetchAll();

        return [
            'kpis' => [
                'total_sales'      => round((float)$kpi['total_sales'], 2),
                'total_commission' => round((float)$kpi['total_commission'], 2),
                'transactions'     => (int)$kpi['transactions'],
                'members'          => $totalMembers,
                'products'         => $totalProducts,
                'low_stock_count'  => count($lowStock),
            ],
            'low_stock_products' => $lowStock,
            'sales_by_category'  => $salesByCategory,
            'sales_over_time'    => $salesOverTime,
            'orders_by_status'   => $ordersByStatus,
        ];
    }

    private static function slugify(string $text): string
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $text) ?? 'item', '-'));
        return $slug ?: 'craft';
    }
}
