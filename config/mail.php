<?php
/**
 * Email Configuration for CONVOI VinTech
 * Cấu hình email cho hệ thống authentication
 */

return [
    // SMTP Server Settings
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'encryption' => 'tls',
    
    // Authentication
    'username' => 'nguyennguyen1axz@gmail.com',
    'password' => 'gfgh foss zirz objx',

    // Sender Information
    'from_email' => 'nguyennguyen1axz@gmail.com',
    'from_name' => 'CONVOI VinTech',
    
    // Email Settings
    'charset' => 'UTF-8',
    'timeout' => 60,
    
    // Debug Settings (0 = off, 1 = client, 2 = server)
    'debug' => 2,
    
    // Additional Settings
    'verify_peer' => false,
    'verify_peer_name' => false,
    'allow_self_signed' => true,
];
?>
