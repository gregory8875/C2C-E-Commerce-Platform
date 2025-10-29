<?php
session_start();

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $fullname = trim($_POST["fullname"]);
    $email = trim($_POST["email"]);
    $phonenumber = trim($_POST["phonenumber"]);
    $password = trim($_POST["password"]);
    
    if(empty($fullname) || empty($email) || empty($phonenumber) || empty($password)){
        die("Error - All fields required");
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

    
    //check if email exists in db

    $sql = "SELECT * FROM users WHERE email = '$email'";

    $check = mysqli_query($conn, $sql);

    if(mysqli_num_rows($check)>0){
        die("Error: email already registered");
    }
 
    //hashing the password

    $hash = password_hash($password, PASSWORD_DEFAULT);

    //inserting user

    $sql = "INSERT INTO users (full_name, email, phone_number, password, role) VALUES ('$fullname', '$email', '$phonenumber', '$hash', 'user')";

    if(mysqli_query($conn, $sql)){
        // Redirect to login
        header("Location: login.html");
        exit;
    }
    else{
        echo "Error: ".mysqli_error($conn);
    }

    mysqli_close($conn);

}

?>