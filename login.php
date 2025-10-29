<?php
// Start of  user session
session_start();



if($_SERVER["REQUEST_METHOD"] == "POST"){
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);

    // Validation
    if(empty($email) || empty($password)){
        die("Error - All fields are required");

    }

    if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        die("Error - Invalid email format");
    }

    // DB details
    $host = "sql110.infinityfree.com";
    $db_user = "if0_38962628";
    $db_password = "Greg20040716";
    $db_name = "if0_38962628_iteca";

    //establish connection

    $conn = mysqli_connect($host, $db_user, $db_password, $db_name);

    //check connection
    if(!$conn){
        die("Connection failed ".mysqli_connect_error());
    }


    // Check that users exist in DB
    $sql = "SELECT * FROM users WHERE email = '$email'";

    $check = mysqli_query($conn, $sql);

    if(mysqli_num_rows($check)>0){
        $user = mysqli_fetch_assoc($check);
        // Verifies password
        if(password_verify($password, $user['password'])){
            $_SESSION["loggedin"] = true;
            $_SESSION["email"] = $user['email'];
            $_SESSION["user_id"] = $user['ID'];
            $_SESSION["role"] = $user['role'];
            $_SESSION["full_name"] = $user['full_name'];

            if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'manager') {
                header("Location: admin_dashboard.php");
                exit;
            } else {
                header("Location: index.php");
                exit;
            }

        }
        else {
            die("Error - Incorrect password");
        }
    }
    else {
        die("Error - No account found with that email");
    }

    mysqli_close($conn);
}


?>