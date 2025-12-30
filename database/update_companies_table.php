<?php
require_once 'config.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "Updating companies table...\n";
    
    // Add new columns if they don't exist
    $alterations = [
        "ALTER TABLE companies ADD COLUMN IF NOT EXISTS gender VARCHAR(20) DEFAULT NULL",
        "ALTER TABLE companies ADD COLUMN IF NOT EXISTS designation VARCHAR(255) DEFAULT NULL",
        "ALTER TABLE companies ADD COLUMN IF NOT EXISTS address TEXT DEFAULT NULL",
        "ALTER TABLE companies ADD COLUMN IF NOT EXISTS city VARCHAR(100) DEFAULT NULL",
        "ALTER TABLE companies ADD COLUMN IF NOT EXISTS approval_status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending'",
        "ALTER TABLE companies ADD COLUMN IF NOT EXISTS approved_at DATETIME DEFAULT NULL",
        "ALTER TABLE companies ADD COLUMN IF NOT EXISTS approved_by INT DEFAULT NULL"
    ];
    
    foreach ($alterations as $sql) {
        try {
            // MySQL doesn't support IF NOT EXISTS for ALTER TABLE, so we check first
            if (strpos($sql, 'gender') !== false) {
                $check = $db->query("SHOW COLUMNS FROM companies LIKE 'gender'");
                if ($check->rowCount() == 0) {
                    $db->exec("ALTER TABLE companies ADD COLUMN gender VARCHAR(20) DEFAULT NULL");
                    echo "✅ Added 'gender' column.\n";
                }
            } elseif (strpos($sql, 'designation') !== false) {
                $check = $db->query("SHOW COLUMNS FROM companies LIKE 'designation'");
                if ($check->rowCount() == 0) {
                    $db->exec("ALTER TABLE companies ADD COLUMN designation VARCHAR(255) DEFAULT NULL");
                    echo "✅ Added 'designation' column.\n";
                }
            } elseif (strpos($sql, 'address') !== false) {
                $check = $db->query("SHOW COLUMNS FROM companies LIKE 'address'");
                if ($check->rowCount() == 0) {
                    $db->exec("ALTER TABLE companies ADD COLUMN address TEXT DEFAULT NULL");
                    echo "✅ Added 'address' column.\n";
                }
            } elseif (strpos($sql, 'city') !== false) {
                $check = $db->query("SHOW COLUMNS FROM companies LIKE 'city'");
                if ($check->rowCount() == 0) {
                    $db->exec("ALTER TABLE companies ADD COLUMN city VARCHAR(100) DEFAULT NULL");
                    echo "✅ Added 'city' column.\n";
                }
            } elseif (strpos($sql, 'approval_status') !== false) {
                $check = $db->query("SHOW COLUMNS FROM companies LIKE 'approval_status'");
                if ($check->rowCount() == 0) {
                    $db->exec("ALTER TABLE companies ADD COLUMN approval_status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending'");
                    echo "✅ Added 'approval_status' column.\n";
                }
            } elseif (strpos($sql, 'approved_at') !== false) {
                $check = $db->query("SHOW COLUMNS FROM companies LIKE 'approved_at'");
                if ($check->rowCount() == 0) {
                    $db->exec("ALTER TABLE companies ADD COLUMN approved_at DATETIME DEFAULT NULL");
                    echo "✅ Added 'approved_at' column.\n";
                }
            } elseif (strpos($sql, 'approved_by') !== false) {
                $check = $db->query("SHOW COLUMNS FROM companies LIKE 'approved_by'");
                if ($check->rowCount() == 0) {
                    $db->exec("ALTER TABLE companies ADD COLUMN approved_by INT DEFAULT NULL");
                    echo "✅ Added 'approved_by' column.\n";
                }
            }
        } catch (PDOException $e) {
            // Column might already exist, continue
            if (strpos($e->getMessage(), 'Duplicate column') === false) {
                echo "⚠️  Warning: " . $e->getMessage() . "\n";
            }
        }
    }
    
    // Update existing companies to have 'pending' status if NULL
    $db->exec("UPDATE companies SET approval_status = 'pending' WHERE approval_status IS NULL");
    
    echo "\n✅ Companies table update completed!\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>

