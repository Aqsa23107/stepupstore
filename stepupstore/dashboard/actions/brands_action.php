<?php
require_once __DIR__ . "/../settings/session_start.php";
require_once __DIR__ . "/../settings/auth_check.php";
require_once __DIR__ . "/../settings/db.php";

$errors = [];

// Handle DELETE
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $id = intval($_GET['id'] ?? 0);

    if ($id <= 0) {
        $_SESSION['errors'] = ["Invalid brand ID."];
        header("Location: ../brands.php");
        exit;
    }

    $res = mysqli_query($conn, "SELECT name FROM brands WHERE id = {$id} LIMIT 1");
    if ($res && mysqli_num_rows($res) > 0) {
        $brand = mysqli_fetch_assoc($res);
        $brand_name = $brand['name'];

        $delete_query = "DELETE FROM brands WHERE id = {$id}";
        if (mysqli_query($conn, $delete_query)) {
            $_SESSION['success'] = "Brand '{$brand_name}' deleted successfully.";
        } else {
            $_SESSION['errors'] = ["Failed to delete brand: " . mysqli_error($conn)];
        }
    } else {
        $_SESSION['errors'] = ["Brand not found."];
    }

    header("Location: ../brands.php");
    exit;
}

// Handle POST (Add or Update)
if ($_SERVER['REQUEST_METHOD'] == "POST") {

    $action = $_POST['action'] ?? 'add';
    $name   = trim($_POST['name'] ?? '');

    // check if brand name is empty
    if (empty($name)) {
        $errors[] = "Brand name is required";
    }

    // sanitize brand name
    $escaped_name = mysqli_real_escape_string($conn, $name);

    // 1. UPDATE EXISTING BRAND
    if ($action === 'update') {
        $id = intval($_POST['id'] ?? 0);

        if ($id <= 0) {
            $errors[] = "Invalid brand ID for update";
        }

        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            header("Location: ../brands.php");
            exit;
        }

        // check duplicate excluding current brand id
        $check_query = "SELECT id FROM brands WHERE name = '{$escaped_name}' AND id != {$id} LIMIT 1";
        $result = mysqli_query($conn, $check_query);

        if (mysqli_num_rows($result) > 0) {
            $errors[] = "Brand '{$name}' already exists";
            $_SESSION['errors'] = $errors;
            header("Location: ../brands.php");
            exit;
        }

        // update brand
        $update_query = "UPDATE brands SET name = '{$escaped_name}' WHERE id = {$id}";
        if (mysqli_query($conn, $update_query)) {
            $_SESSION['success'] = "Brand updated successfully";
        } else {
            $errors[] = "Failed to update brand: " . mysqli_error($conn);
            $_SESSION['errors'] = $errors;
        }

        header("Location: ../brands.php");
        exit;
    }

    // 2. ADD NEW BRAND
    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        header("Location: ../brands.php");
        exit;
    }

    // check brand is already added or not (verify duplication)
    $check_query = "SELECT id FROM brands WHERE name = '{$escaped_name}' LIMIT 1";
    $result = mysqli_query($conn, $check_query);

    if (mysqli_num_rows($result) > 0) {
        $errors[] = "Brand '{$name}' already exists";
        $_SESSION['errors'] = $errors;
        header("Location: ../brands.php");
        exit;
    }

    // insert brand into database
    $insert_query = "INSERT INTO brands (name) VALUES ('{$escaped_name}')";
    if (mysqli_query($conn, $insert_query)) {
        $_SESSION['success'] = "Brand '{$name}' added successfully";
    } else {
        $errors[] = "Failed to add brand: " . mysqli_error($conn);
        $_SESSION['errors'] = $errors;
    }

    header("Location: ../brands.php");
    exit;

} else {
    header("Location: ../brands.php");
    exit;
}
