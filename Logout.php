<?php 
session_start();
include 'header.php';
?>
<?php
        // put your code here
        header("Location: Index.php");
        session_destroy();
        exit();
        ?>
<?php include 'footer.php'; ?>
