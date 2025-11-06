<?php
/**
 * Shared Inventory Functions
 * Eliminates duplication between inventory.php and supplier_inventory.php
 */

/**
 * Validate inventory item data
 * @param array $data Item data to validate
 * @param string $type 'manager' or 'supplier'
 * @return array ['valid' => bool, 'message' => string, 'data' => array]
 */
function validateInventoryItem($data, $type = 'manager') {
    $name = $type === 'manager' ? ($data['name'] ?? '') : ($data['item_name'] ?? '');
    $name = capitalizeWords(sanitizeInput($name, 'string'));
    $brand = sanitizeInput($data['brand'] ?? '', 'string');
    $category = sanitizeInput($data['category'] ?? '', 'string');
    $sku = sanitizeInput($data['sku'] ?? '', 'string');
    
    $maxQuantity = $type === 'manager' ? 200 : 300;
    $maxNameLength = $type === 'manager' ? 200 : 255;
    
    // Validate quantity
    $quantityValidation = validateInt($data['quantity'] ?? 0, 0, $maxQuantity);
    if (!$quantityValidation['valid']) {
        return ['valid' => false, 'message' => $quantityValidation['message'], 'data' => null];
    }
    $quantity = $quantityValidation['value'];
    
    // Validate price
    $priceValidation = validateFloat($data['price'] ?? 0, 0);
    if (!$priceValidation['valid']) {
        return ['valid' => false, 'message' => $priceValidation['message'], 'data' => null];
    }
    $price = $priceValidation['value'];
    
    // Validate required fields
    if (empty($name) || empty($sku)) {
        if ($type === 'manager') {
            $location = sanitizeInput($data['location'] ?? '', 'string');
            if (empty($location)) {
                return ['valid' => false, 'message' => "Please fill in all required fields", 'data' => null];
            }
        } else {
            if (empty($brand) || empty($category)) {
                return ['valid' => false, 'message' => "Please fill in all required fields", 'data' => null];
            }
        }
    }
    
    if (strlen($name) > $maxNameLength) {
        return ['valid' => false, 'message' => "Item name cannot exceed {$maxNameLength} characters", 'data' => null];
    }
    
    $validatedData = [
        'name' => $name,
        'brand' => $brand,
        'category' => $category,
        'sku' => $sku,
        'quantity' => $quantity,
        'price' => $price
    ];
    
    if ($type === 'manager') {
        $validatedData['location'] = sanitizeInput($data['location'] ?? '', 'string');
    }
    
    return ['valid' => true, 'message' => '', 'data' => $validatedData];
}

/**
 * Check if SKU exists
 * @param string $sku SKU to check
 * @param int|null $excludeId Item ID to exclude (for updates)
 * @param string $type 'manager' or 'supplier'
 * @param int|null $supplierId Supplier ID (for supplier type)
 * @return bool
 */
function skuExists($sku, $excludeId = null, $type = 'manager', $supplierId = null) {
    global $pdo;
    
    if ($type === 'manager') {
        if ($excludeId) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM inventory WHERE sku = ? AND id != ?");
            $stmt->execute([$sku, $excludeId]);
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM inventory WHERE sku = ?");
            $stmt->execute([$sku]);
        }
    } else {
        if ($excludeId) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM supplier_inventory WHERE sku = ? AND supplier_id = ? AND id != ?");
            $stmt->execute([$sku, $supplierId, $excludeId]);
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM supplier_inventory WHERE sku = ? AND supplier_id = ?");
            $stmt->execute([$sku, $supplierId]);
        }
    }
    
    return $stmt->fetchColumn() > 0;
}

/**
 * Build inventory query with filters
 * @param string $type 'manager' or 'supplier'
 * @param int|null $supplierId Supplier ID (for supplier type)
 * @param string $categoryFilter Category filter
 * @param string $search Search term
 * @return array ['where' => string, 'params' => array]
 */
function buildInventoryQuery($type = 'manager', $supplierId = null, $categoryFilter = '', $search = '') {
    $where = $type === 'manager' ? "WHERE 1=1" : "WHERE supplier_id = ?";
    $params = $type === 'manager' ? [] : [$supplierId];
    
    if (!empty($categoryFilter)) {
        $where .= " AND category = ?";
        $params[] = $categoryFilter;
    }
    
    if (!empty($search)) {
        if ($type === 'manager') {
            $where .= " AND (name LIKE ? OR sku LIKE ? OR location LIKE ?)";
        } else {
            $where .= " AND (item_name LIKE ? OR brand LIKE ? OR sku LIKE ?)";
        }
        $search_term = "%$search%";
        $params[] = $search_term;
        $params[] = $search_term;
        if ($type === 'manager') {
            $params[] = $search_term;
        } else {
            $params[] = $search_term;
        }
    }
    
    return ['where' => $where, 'params' => $params];
}

/**
 * Get paginated inventory items
 * @param string $type 'manager' or 'supplier'
 * @param int|null $supplierId Supplier ID (for supplier type)
 * @param string $categoryFilter Category filter
 * @param string $search Search term
 * @param int $page Page number
 * @param int $perPage Items per page
 * @return array ['items' => array, 'totalItems' => int, 'totalPages' => int]
 */
function getPaginatedInventory($type = 'manager', $supplierId = null, $categoryFilter = '', $search = '', $page = 1, $perPage = 10) {
    global $pdo;
    
    $queryData = buildInventoryQuery($type, $supplierId, $categoryFilter, $search);
    $where = $queryData['where'];
    $params = $queryData['params'];
    
    // Get total count
    $tableName = $type === 'manager' ? 'inventory' : 'supplier_inventory';
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM $tableName $where");
    $countStmt->execute($params);
    $totalItems = (int)$countStmt->fetchColumn();
    
    // Calculate pagination
    $totalPages = max(1, (int)ceil($totalItems / $perPage));
    $page = max(1, min($page, $totalPages));
    $offset = ($page - 1) * $perPage;
    
    // Build query
    $orderBy = $type === 'manager' 
        ? "ORDER BY (COALESCE(quantity, 0) < 10) DESC, name ASC" 
        : "ORDER BY item_name";
    $query = "SELECT * FROM $tableName $where $orderBy LIMIT ? OFFSET ?";
    $stmt = $pdo->prepare($query);
    
    // Bind parameters
    $bindIndex = 1;
    foreach ($params as $p) {
        $stmt->bindValue($bindIndex, $p, PDO::PARAM_STR);
        $bindIndex++;
    }
    
    // Bind LIMIT and OFFSET as integers
    $stmt->bindValue($bindIndex, $perPage, PDO::PARAM_INT);
    $bindIndex++;
    $stmt->bindValue($bindIndex, $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $items = $stmt->fetchAll();
    
    return [
        'items' => $items,
        'totalItems' => $totalItems,
        'totalPages' => $totalPages,
        'page' => $page
    ];
}
?>

