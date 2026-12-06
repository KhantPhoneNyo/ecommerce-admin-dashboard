<?php
function getProducts($pdo){

    $sql = "select product_id as ID, product_name as Name, product_category as Category,
    product_price as Price, product_stock as Stock, product_image as Image from products";
    $stmt = $pdo->query($sql);
    $product=$stmt->fetchAll(PDO::FETCH_ASSOC);
    return $product;
}

function getSpecificProduct(PDO $pdo, int $id) {
    $stmt = $pdo->prepare("SELECT product_id, product_name, product_category, product_price, product_stock, product_image FROM products WHERE product_id = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

?>
