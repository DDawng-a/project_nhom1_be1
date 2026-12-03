<?php
require_once __DIR__ . '/db.php';

class Product extends Db
{
    /**
     * Lấy toàn bộ món ăn
     */
    public function getAllProduct()
    {
        $sql = self::$connection->prepare("SELECT * FROM `products` ORDER BY `created_at` DESC, `product_id` DESC");
        $sql->execute();
        $result = $sql->get_result();
        if (!$result) {
            return [];
        }
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Lấy 8 món được thêm vào mới nhất (mặc định đang mở bán)
     */
    public function getLatestProducts(int $limit = 8)
    {
        $sql = self::$connection->prepare("SELECT * FROM `products` WHERE `is_available` = 1 ORDER BY `created_at` DESC, `product_id` DESC LIMIT ?");
        $sql->bind_param('i', $limit);
        $sql->execute();
        $result = $sql->get_result();
        if (!$result) {
            return [];
        }
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /* Lấy thông tin chi tiết một sản phẩm theo ID kèm tên danh mục.
     * Trả về mảng dữ liệu sản phẩm nếu tìm thấy, hoặc null nếu không tồn tại.
     */
    public function getProductDetailById(int $productId): ?array
    {
        if ($productId <= 0) {
            return null;
        }

        $stmt = self::$connection->prepare(
            "SELECT p.*, c.category_name, c.category_id
             FROM `products` p
             JOIN `categories` c ON c.category_id = p.category_id
             WHERE p.product_id = ? LIMIT 1"
        );
        $stmt->bind_param('i', $productId);
        $stmt->execute();

        $product = $stmt->get_result()->fetch_assoc();
        return $product ?: null;
    }

    /**
     * Lấy danh sách sản phẩm gợi ý cùng danh mục (loại trừ món hiện tại, chỉ lấy món đang bán).
     */
    public function getRelatedProducts(int $categoryId, int $excludeProductId, int $limit = 4): array
    {
        if ($categoryId <= 0) {
            return [];
        }

        $limit = max(1, $limit);
        $stmt  = self::$connection->prepare(
            "SELECT * FROM `products`
             WHERE `category_id` = ? AND `product_id` != ? AND `is_available` = 1
             ORDER BY RAND() LIMIT ?"
        );
        $stmt->bind_param('iii', $categoryId, $excludeProductId, $limit);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Định dạng số tiền theo chuẩn Việt Nam (ví dụ: 55000 -> 55.000₫).
     */
    public static function formatPrice($amount): string
    {
        return number_format((float) $amount, 0, ',', '.') . '₫';
    }
}