<?php
    session_start();

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // Check for login
        if (!isset($_SESSION["user_id"])) {
            echo "No session user_id found.";
            exit;
        } else {
            echo "User is logged in with user_id " . $_SESSION["user_id"];
        }

        $user_id = $_SESSION["user_id"];
        $title = trim($_POST["title"]);
        $description = trim($_POST["description"]);
        $price = $_POST["price"];
        $category = $_POST["category"];

        // Also grab latitude and longitude from POST (you forgot this before)
        $latitude = $_POST["latitude"] ?? null;
        $longitude = $_POST["longitude"] ?? null;

        if (!$latitude || !$longitude) {
            die("Latitude and longitude are required.");
        }

        $target_dir = "Images/";

        // Connect to DB
        $host = "sql110.infinityfree.com";
        $db_user = "if0_38962628";
        $db_password = "Greg20040716";
        $db_name = "if0_38962628_iteca";

        $conn = mysqli_connect($host, $db_user, $db_password, $db_name);

        if (!$conn) {
            die("Connection failed: " . mysqli_connect_error());
        }

        // Insert product first (without image)
        $sql = "INSERT INTO products (user_id, title, description, price, category, latitude, longitude) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);

        // Fix bind param types: user_id (i), title (s), description (s), price (d), category (s), latitude (d), longitude (d)
        mysqli_stmt_bind_param($stmt, "issdssd", $user_id, $title, $description, $price, $category, $latitude, $longitude);
        mysqli_stmt_execute($stmt);

        // Get inserted product ID
        $product_id = $conn->insert_id;

        // Now handle multiple images
        foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
            if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
                $image_name = basename($_FILES['images']['name'][$key]);
                $unique_name = time() . "_" . $key . "_" . $image_name; // added $key to avoid duplicates
                $target_file = $target_dir . $unique_name;

                if (move_uploaded_file($tmp_name, $target_file)) {
                    // Insert image path into product_images table
                    $img_sql = "INSERT INTO product_images (product_id, image_url) VALUES (?, ?)";
                    $img_stmt = mysqli_prepare($conn, $img_sql);
                    mysqli_stmt_bind_param($img_stmt, "is", $product_id, $target_file);
                    mysqli_stmt_execute($img_stmt);
                    mysqli_stmt_close($img_stmt);
                } else {
                    echo "Failed to upload image: $image_name<br>";
                }
            } else {
                echo "Error uploading image: " . $_FILES['images']['name'][$key] . "<br>";
            }
        }

        mysqli_stmt_close($stmt);
        mysqli_close($conn);

        header("Location: index.php");
        exit;
    }
?>
