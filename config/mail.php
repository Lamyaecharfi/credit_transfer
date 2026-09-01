<?php
// Fill in your Gmail address and the 16-character APP PASSWORD you
// generated (Google Account -> Security -> 2-Step Verification -> App
// passwords). Do NOT use your normal Gmail password here.
return [
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'encryption' => 'tls', // PHPMailer::ENCRYPTION_STARTTLS
    'username' => 'credittransfer.uniten@gmail.com', // full address, not just the local part
    'password' => 'enywwfwqaoqhepla', // the 16-char App Password, no spaces — NOT your Gmail login password
    'from_email' => 'credittransfer.uniten@gmail.com',
    'from_name' => 'Credit Transfer System',

    // Base URL of the app on your machine, no trailing slash.
    // Used to build the confirmation link sent by email.
    'app_url' => 'http://192.168.100.15/credit_transfer',
];