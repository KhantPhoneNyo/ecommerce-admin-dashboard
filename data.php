<?php
// data.php

/**
 * Fetches products based on category, name, and search query.
 * @param PDO $pdo The PDO database connection object.
 * @param string|null $category Filter by category.
 * @param string|null $name Filter by product name.
 * @param string|null $searchQuery Search term for product name.
 * @return array An array of products.
 */
function showAllProducts(PDO $pdo, $category = null, $name = null, $searchQuery = null) {
    $sql = "SELECT * FROM products WHERE 1=1"; // Start with a true condition

    $params = [];

    if ($category !== null) {
        $sql .= " AND product_category = :category";
        $params[':category'] = $category;
    }

    if ($name !== null) {
        $sql .= " AND product_name = :name"; // Assuming 'product_name' is the column for product names
        $params[':name'] = $name;
    }

    if ($searchQuery !== null) {
        // Use LIKE for partial matching
        $sql .= " AND product_name LIKE :searchQuery";
        $params[':searchQuery'] = '%' . $searchQuery . '%';
    }

    // Add ordering, for example, by product_id or product_name
    $sql .= " ORDER BY product_name ASC";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (\PDOException $e) {
        error_log("Error in showAllProducts: " . $e->getMessage());
        return []; // Return empty array on error
    }
}

/**
 * Fetches all distinct categories from the products table.
 * @param PDO $pdo The PDO database connection object.
 * @return array An array of distinct categories.
 */
function getDistinctCategories(PDO $pdo) {
    try {
        $stmt = $pdo->query("SELECT DISTINCT product_category FROM products ORDER BY product_category ASC");
        return $stmt->fetchAll(PDO::FETCH_COLUMN, 0); // Fetch as a flat array of column values
    } catch (\PDOException $e) {
        error_log("Error in getDistinctCategories: " . $e->getMessage());
        return [];
    }
}

/**
 * Fetches all distinct product names (brands) from the products table.
 * @param PDO $pdo The PDO database connection object.
 * @return array An array of distinct product names.
 */
function getDistinctProductNames(PDO $pdo) {
    try {
        // Assuming 'product_name' is the column you want to use for the "Name" filter.
        // If you have a separate 'brand' column, change 'product_name' to 'product_brand' or similar.
        $stmt = $pdo->query("SELECT DISTINCT product_name FROM products ORDER BY product_name ASC");
        return $stmt->fetchAll(PDO::FETCH_COLUMN, 0); // Fetch as a flat array of column values
    } catch (\PDOException $e) {
        error_log("Error in getDistinctProductNames: " . $e->getMessage());
        return [];
    }
}

// You can keep showSpecificProduct here if it exists in your original data.php
function showSpecificProduct(PDO $pdo, string $productId): ?array {
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ?");
        $stmt->execute([$productId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching specific product: " . $e->getMessage());
        return null;
    }
}


?>