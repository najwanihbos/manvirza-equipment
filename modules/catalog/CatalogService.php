<?php
/**
 * Layanan Katalog Peralatan & Ketersediaan Berbasis Tanggal
 */
require_once __DIR__ . '/../../includes/helper.php';

class CatalogService
{
    public static function getCategoriesWithCount(): array
    {
        $sql = 'SELECT c.*,
                (SELECT COUNT(*) FROM equipment e WHERE e.category_id = c.id AND e.status = "aktif") AS equipment_count,
                (SELECT COUNT(*) FROM equipment_units eu
                 JOIN equipment e2 ON e2.id = eu.equipment_id
                 WHERE e2.category_id = c.id AND e2.status = "aktif" AND eu.availability_status = "tersedia") AS ready_units
                FROM categories c
                ORDER BY c.sort_order ASC, c.category_name ASC';
        return db()->query($sql)->fetchAll();
    }

    public static function searchCatalog(array $filters, int $page = 1, int $perPage = 9): array
    {
        $q = trim((string) ($filters['q'] ?? ''));
        $cats = $filters['categories'] ?? [];
        if (!is_array($cats)) {
            $cats = $cats !== '' ? [(int) $cats] : [];
        }
        $cats = array_values(array_filter(array_map('intval', $cats)));
        $startDate = trim((string) ($filters['start_date'] ?? ''));
        $endDate = trim((string) ($filters['end_date'] ?? ''));
        $onlyAvailable = !empty($filters['only_available']);
        $sort = (string) ($filters['sort'] ?? 'relevant');

        $where = ['e.status = "aktif"'];
        $params = [];

        if ($q !== '') {
            $where[] = '(e.name LIKE ? OR e.subtitle LIKE ? OR e.description LIKE ? OR e.code_prefix LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like);
        }

        if (!empty($cats)) {
            $placeholders = implode(',', array_fill(0, count($cats), '?'));
            $where[] = "e.category_id IN ($placeholders)";
            foreach ($cats as $cid) {
                $params[] = $cid;
            }
        }

        $orderBy = match ($sort) {
            'price_asc'  => 'e.price_per_day ASC, e.id ASC',
            'price_desc' => 'e.price_per_day DESC, e.id ASC',
            default      => 'e.is_featured DESC, e.id ASC',
        };

        $sql = 'SELECT e.*, c.category_name, c.slug AS category_slug,
                (SELECT image_path FROM equipment_images ei WHERE ei.equipment_id = e.id AND ei.is_primary = 1 ORDER BY ei.sort_order ASC LIMIT 1) AS primary_image
                FROM equipment e
                JOIN categories c ON c.id = e.category_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY ' . $orderBy;

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $all = $stmt->fetchAll();

        $filtered = [];
        foreach ($all as $item) {
            $avail = available_units_count((int) $item['id'], $startDate ?: null, $endDate ?: null);
            $item['available_units'] = $avail;
            if ($onlyAvailable && $avail <= 0) {
                continue;
            }
            $filtered[] = $item;
        }

        $total = count($filtered);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;
        $items = array_slice($filtered, $offset, $perPage);

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    public static function getFeatured(int $limit = 4): array
    {
        $sql = 'SELECT e.*, c.category_name,
                (SELECT image_path FROM equipment_images ei WHERE ei.equipment_id = e.id AND ei.is_primary = 1 ORDER BY ei.sort_order ASC LIMIT 1) AS primary_image
                FROM equipment e
                JOIN categories c ON c.id = e.category_id
                WHERE e.status = "aktif"
                ORDER BY e.is_featured DESC, e.id ASC
                LIMIT ?';
        $stmt = db()->prepare($sql);
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['available_units'] = available_units_count((int) $r['id']);
        }
        return $rows;
    }

    public static function findDetail(int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT e.*, c.category_name, c.slug AS category_slug
             FROM equipment e
             JOIN categories c ON c.id = e.category_id
             WHERE e.id = ? AND e.status = "aktif"
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $item = $stmt->fetch();
        if (!$item) {
            return null;
        }

        $imgStmt = db()->prepare('SELECT * FROM equipment_images WHERE equipment_id = ? ORDER BY is_primary DESC, sort_order ASC');
        $imgStmt->execute([$id]);
        $item['images'] = $imgStmt->fetchAll();

        $unitStmt = db()->prepare('SELECT COUNT(*) FROM equipment_units WHERE equipment_id = ?');
        $unitStmt->execute([$id]);
        $item['total_units'] = (int) $unitStmt->fetchColumn();

        return $item;
    }

    public static function activePromotions(): array
    {
        $today = date('Y-m-d');
        $stmt = db()->prepare(
            'SELECT * FROM promotions
             WHERE status = "aktif" AND start_date <= ? AND end_date >= ?
             ORDER BY discount_percent DESC, end_date ASC'
        );
        $stmt->execute([$today, $today]);
        return $stmt->fetchAll();
    }
}

