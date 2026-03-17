<?php
// Generate password hash for admin123
echo "Password hash for 'admin123':\n";
echo password_hash('admin123', PASSWORD_DEFAULT) . "\n";
?>
