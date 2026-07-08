<?php
/**
 * Test page: verifies the database connection works
 * and displays the institutions already in the database.
 *
 * Open in browser, e.g. http://localhost/credit_transfer/test_connection.php
 */

require_once __DIR__ . '/config/database.php';

try {
    $pdo = Database::getConnection();
    echo "<h2>✅ Successfully connected to credit_transfer_db</h2>";

    $stmt = $pdo->query("SELECT id, name, country, mqa_accreditation_status FROM institutions");
    $institutions = $stmt->fetchAll();

    if (count($institutions) === 0) {
        echo "<p>No institutions found. Did you import schema.sql (with the sample data)?</p>";
    } else {
        echo "<table border='1' cellpadding='8' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Country</th><th>MQA Status</th></tr>";
        foreach ($institutions as $inst) {
            echo "<tr>";
            echo "<td>{$inst['id']}</td>";
            echo "<td>{$inst['name']}</td>";
            echo "<td>{$inst['country']}</td>";
            echo "<td>{$inst['mqa_accreditation_status']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "<h2>❌ Error</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
}
