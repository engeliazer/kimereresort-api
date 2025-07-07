<?php
$host = 'www.mastermauzo.co.tz:3306';
$user = 'goldendish_hms';
$password = '@Hms2024';
$source_db = 'goldendish_hms';
$target_db = 'goldendish_hms_test';

try {
    // Connect to source database
    $pdo = new PDO("mysql:host=$host;dbname=$source_db", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get all functions
    $stmt = $pdo->query("SHOW FUNCTION STATUS WHERE Db = '$source_db'");
    $functions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Found " . count($functions) . " functions:\n";
    foreach ($functions as $function) {
        echo "- " . $function['Name'] . "\n";
    }
    
    // Get all procedures
    $stmt = $pdo->query("SHOW PROCEDURE STATUS WHERE Db = '$source_db'");
    $procedures = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "\nFound " . count($procedures) . " procedures:\n";
    foreach ($procedures as $procedure) {
        echo "- " . $procedure['Name'] . "\n";
    }
    
    // Connect to target database
    $pdo_target = new PDO("mysql:host=$host;dbname=$target_db", $user, $password);
    $pdo_target->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Extract and create functions
    foreach ($functions as $function) {
        $name = $function['Name'];
        $stmt = $pdo->query("SHOW CREATE FUNCTION `$name`");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $create_function = $row['Create Function'];
        // Replace the database name in the function definition
        $create_function = str_replace("`$source_db`.", "", $create_function);
        
        try {
            // Drop the function if it exists
            $pdo_target->exec("DROP FUNCTION IF EXISTS `$name`");
            // Create the function
            $pdo_target->exec($create_function);
            echo "Successfully created function: $name\n";
        } catch (PDOException $e) {
            echo "Error creating function $name: " . $e->getMessage() . "\n";
        }
    }
    
    // Extract and create procedures
    foreach ($procedures as $procedure) {
        $name = $procedure['Name'];
        $stmt = $pdo->query("SHOW CREATE PROCEDURE `$name`");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $create_procedure = $row['Create Procedure'];
        // Replace the database name in the procedure definition
        $create_procedure = str_replace("`$source_db`.", "", $create_procedure);
        
        try {
            // Drop the procedure if it exists
            $pdo_target->exec("DROP PROCEDURE IF EXISTS `$name`");
            // Create the procedure
            $pdo_target->exec($create_procedure);
            echo "Successfully created procedure: $name\n";
        } catch (PDOException $e) {
            echo "Error creating procedure $name: " . $e->getMessage() . "\n";
        }
    }
    
    echo "\nFunctions and procedures have been extracted and created successfully!\n";
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?> 