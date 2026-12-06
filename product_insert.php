<?php
include("connect.php");

try {
    if (isset($_FILES['img'])) {
        $target = $_FILES['img']['name']; 
        $tmp = $_FILES['img']['tmp_name'];
        $targetDir = "img/" . $target; 
        move_uploaded_file($tmp, $targetDir); 
    }

    if (isset($_POST['submit'])) {
        $id = $_POST['pid'];
        $product_name = $_POST['pname'];
        $product_category = $_POST['pcategory'];
        $price = $_POST['price'];
        $stock = $_POST['stock'];

        $sql = "INSERT INTO products (product_id, product_name, product_category, product_stock, product_price, product_image)
                VALUES (:id, :product_name, :product_category, :stock, :price, :product_img)";
        $stmt = $pdo->prepare($sql);

        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':product_name', $product_name);
        $stmt->bindParam(':product_category', $product_category);
        $stmt->bindParam(':stock', $stock);
        $stmt->bindParam(':price', $price);
        $stmt->bindParam(':product_img', $targetDir); 

        if ($stmt->execute()) {
            echo "Data inserted successfully!";
        } else {
            echo "Error inserting data!";
        }
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>