<?php
declare(strict_types=1);

final class AdminCustomers
{
    public const PAGE_SIZE = 25;
    public const SORT = [
        'recent' => ['Compras mais recentes', 'purchase_at DESC, id DESC'],
        'oldest' => ['Há mais tempo sem comprar', 'purchase_at ASC, id ASC'],
        'frequent' => ['Mais compras', 'purchase_count DESC, purchase_at DESC, id DESC'],
    ];

    public static function list(string $search, string $sort, int $page): array
    {
        $order = (self::SORT[$sort] ?? self::SORT['recent'])[1];
        $paid = AdminOrders::PURCHASE_STATUSES;
        $placeholders = implode(', ', array_fill(0, count($paid), '?'));
        $sql = <<<SQL
            WITH purchases AS (
                SELECT id, customer_name,
                       LOWER(TRIM(customer_email)) COLLATE utf8mb4_0900_as_cs AS email,
                       COALESCE(paid_at, created_at) AS purchase_at
                FROM orders
                WHERE status IN ($placeholders) AND TRIM(customer_email) <> ''
            ),
            ranked AS (
                SELECT purchases.*,
                       COUNT(*) OVER (PARTITION BY email) AS purchase_count,
                       ROW_NUMBER() OVER (PARTITION BY email ORDER BY purchase_at DESC, id DESC) AS latest
                FROM purchases
            )
            SELECT ranked.*, UNIX_TIMESTAMP(purchase_at) AS purchase_timestamp,
                   GREATEST(0, TIMESTAMPDIFF(DAY, purchase_at, NOW())) AS days_since_purchase,
                   COUNT(*) OVER () AS total_customers
            FROM ranked
            WHERE latest = 1
            SQL;
        $params = $paid;
        if ($search !== '') {
            $like = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $sql .= " AND (customer_name LIKE ? ESCAPE '!' OR email COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!')";
            array_push($params, $like, $like);
        }

        $query = Database::connection()->prepare($sql . " ORDER BY $order LIMIT ? OFFSET ?");
        foreach ($params as $i => $value) {
            $query->bindValue($i + 1, $value);
        }
        $query->bindValue(count($params) + 1, self::PAGE_SIZE, PDO::PARAM_INT);
        $query->bindValue(count($params) + 2, ($page - 1) * self::PAGE_SIZE, PDO::PARAM_INT);
        $query->execute();
        return $query->fetchAll();
    }

    public static function recency(int $days): string
    {
        return match ($days) {
            0 => 'Há menos de 1 dia',
            1 => 'Há 1 dia',
            default => 'Há ' . number_format($days, 0, ',', '.') . ' dias',
        };
    }
}
