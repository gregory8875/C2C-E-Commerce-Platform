<?php
    // Starts user session
    session_start();
    // Ends user session
    session_destroy();
    // Redirects user to index.php
    header("Location: index.php");
    exit;
?>