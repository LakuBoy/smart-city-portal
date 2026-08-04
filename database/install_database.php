<?php
// ===================================================
// DATABASE INSTALLATION SCRIPT
// Run this script once to set up the database
// ===================================================

// Configuration
$host = 'localhost';
$username = 'root';
$password = '';

// Create database connection
$conn = new mysqli($host, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h2>Smart City Portal - Database Installation</h2>";
echo "<div style='font-family: monospace; background: #f5f5f5; padding: 20px; border-radius: 5px;'>";

// Read and execute schema file
$schema_file = 'schema.sql';
echo "Reading schema file: $schema_file<br>";

if (file_exists($schema_file)) {
    $schema_sql = file_get_contents($schema_file);
    
    // Split into individual queries
    $queries = explode(';', $schema_sql);
    
    $success_count = 0;
    $error_count = 0;
    
    foreach ($queries as $query) {
        $query = trim($query);
        if (!empty($query)) {
            if ($conn->query($query) === TRUE) {
                $success_count++;
            } else {
                $error_count++;
                echo "Error: " . $conn->error . "<br>";
                echo "Query: " . substr($query, 0, 100) . "...<br>";
            }
        }
    }
    
    echo "<br><strong>Schema Installation Results:</strong><br>";
    echo "Successful queries: <span style='color: green;'>$success_count</span><br>";
    echo "Failed queries: <span style='color: " . ($error_count > 0 ? 'red' : 'green') . ";'>$error_count</span><br>";
    
    if ($error_count == 0) {
        echo "<h3 style='color: green;'>✓ Database schema created successfully!</h3>";
        
        // Import sample data
        echo "<br>Importing sample data...<br>";
        $data_file = 'sample_data.sql';
        
        if (file_exists($data_file)) {
            $data_sql = file_get_contents($data_file);
            $data_queries = explode(';', $data_sql);
            
            $data_success = 0;
            $data_error = 0;
            
            foreach ($data_queries as $query) {
                $query = trim($query);
                if (!empty($query)) {
                    if ($conn->query($query) === TRUE) {
                        $data_success++;
                    } else {
                        $data_error++;
                    }
                }
            }
            
            echo "Sample data imported: <span style='color: green;'>$data_success queries</span><br>";
            
            if ($data_error > 0) {
                echo "Data errors: <span style='color: orange;'>$data_error</span><br>";
            }
        }
        
        echo "<h3 style='color: green;'>✓ Database installation complete!</h3>";
        
        // Display connection info
        echo "<br><strong>Database Connection Details:</strong><br>";
        echo "Host: localhost<br>";
        echo "Database: smartcity_portal<br>";
        echo "Username: smartcity_user<br>";
        echo "Password: secure_password_123<br>";
        
        // Test connection with application credentials
        echo "<br><strong>Testing application connection...</strong><br>";
        
        $test_conn = new mysqli('localhost', 'smartcity_user', 'secure_password_123', 'smartcity_portal');
        
        if ($test_conn->connect_error) {
            echo "<span style='color: red;'>✗ Application connection failed: " . $test_conn->connect_error . "</span><br>";
        } else {
            echo "<span style='color: green;'>✓ Application connection successful!</span><br>";
            $test_conn->close();
        }
        
        // Display test accounts
        echo "<br><strong>Test Accounts:</strong><br>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Email</th><th>Password</th><th>Role</th></tr>";
        echo "<tr><td>admin@jubacity.gov.ss</td><td>Admin@2023</td><td>Admin</td></tr>";
        echo "<tr><td>john.deng@email.com</td><td>Citizen@2023</td><td>Citizen</td></tr>";
        echo "<tr><td>mary.akech@email.com</td><td>Citizen@2023</td><td>Citizen</td></tr>";
        echo "</table>";
        
    } else {
        echo "<h3 style='color: red;'>✗ Database installation failed!</h3>";
    }
} else {
    echo "<span style='color: red;'>Schema file not found: $schema_file</span>";
}

$conn->close();

echo "</div>";
echo "<br><a href='../index.php'>Go to Application</a>";
?> 
