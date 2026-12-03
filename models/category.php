<?php
require_once __DIR__ . '/db.php';
class Category extends Db
{
    /**
     * Lấy toàn bộ danh mục sản phẩm phục vụ hiển thị điều hướng và bộ lọc.
     */
    public function getAllCategory(): array
    {
        $sql    = "SELECT * FROM `categories` ORDER BY `category_id` ASC";
        $result = self::$connection->query($sql);

        if (!$result) {
            return [];
        }

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Lấy thông tin chi tiết một danh mục theo ID.
     * Trả về mảng dữ liệu danh mục nếu tìm thấy, hoặc null nếu không tồn tại.
     */
    public function getCategoryById(int $categoryId): ?array
    {
        if ($categoryId <= 0) {
            return null;
        }

        $stmt = self::$connection->prepare(
            "SELECT * FROM `categories` WHERE `category_id` = ? LIMIT 1"
        );
        $stmt->bind_param('i', $categoryId);
        $stmt->execute();

        $category = $stmt->get_result()->fetch_assoc();
        return $category ?: null;
    }

    /**
     * Lấy danh sách sản phẩm theo danh mục, từ khóa tìm kiếm và tiêu chí sắp xếp.
     * - Khi có danh mục hợp lệ: lấy món thuộc danh mục đó.
     * - Khi không chọn danh mục: lấy các món đang mở bán (is_available = 1).
     */
    public function getFilteredProducts(int $categoryId, bool $hasValidCategory, string $keyword = '', string $sort = 'new'): array
    {
        // Whitelist các kiểu sắp xếp hợp lệ để tránh SQL injection qua ORDER BY
        $orderByMap = [
            'new'        => '`created_at` DESC, `product_id` DESC',
            'price_asc'  => '`price` ASC',
            'price_desc' => '`price` DESC',
            'name'       => '`product_name` ASC',
        ];
        $orderBy = $orderByMap[$sort] ?? $orderByMap['new'];

        $sql    = "SELECT * FROM `products` WHERE ";
        $params = [];
        $types  = '';

        if ($hasValidCategory) {
            $sql     .= "`category_id` = ?";
            $params[] = $categoryId;
            $types   .= 'i';
        } else {
            $sql .= "`is_available` = 1";
        }

        $keyword = trim($keyword);
        if ($keyword !== '') {
            $sql     .= " AND `product_name` LIKE ?";
            $params[] = '%' . $keyword . '%';
            $types   .= 's';
        }

        $sql .= " ORDER BY $orderBy";

        $stmt = self::$connection->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Cắt danh sách sản phẩm theo trang hiện tại và tính toán đầy đủ thông số phân trang.
     */
    public function paginateProducts(array $products, int $page = 1, int $perPage = 12): array
    {
        $perPage     = max(1, $perPage);
        $totalItems  = count($products);
        $totalPages  = max(1, (int) ceil($totalItems / $perPage));
        $currentPage = min(max(1, $page), $totalPages);
        $offset      = ($currentPage - 1) * $perPage;
        $items       = array_slice($products, $offset, $perPage);

        return [
            'items'       => $items,
            'totalItems'  => $totalItems,
            'totalPages'  => $totalPages,
            'currentPage' => $currentPage,
        ];
    }

    /**
     * Xây dựng URL category.php giữ nguyên các tham số lọc/sắp xếp/tìm kiếm hiện tại,
     * đồng thời ghi đè hoặc xóa tham số theo mảng $overrides.
     */
    public function buildFilterUrl(array $currentParams, array $overrides = []): string
    {
        $query = [];

        if (!empty($currentParams['id']) && (int) $currentParams['id'] > 0) {
            $query['id'] = (int) $currentParams['id'];
        }
        if (!empty($currentParams['sort']) && $currentParams['sort'] !== 'new') {
            $query['sort'] = $currentParams['sort'];
        }
        if (!empty($currentParams['q'])) {
            $query['q'] = $currentParams['q'];
        }
        if (!empty($currentParams['page']) && (int) $currentParams['page'] > 1) {
            $query['page'] = (int) $currentParams['page'];
        }

        foreach ($overrides as $key => $val) {
            if ($val === null || $val === '' || ($key === 'page' && (int) $val <= 1)) {
                unset($query[$key]);
            } else {
                $query[$key] = $val;
            }
        }

        return 'category.php' . ($query ? '?' . http_build_query($query) : '');
    }
}