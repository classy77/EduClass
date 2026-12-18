<?php
//require_once '..\vendor\composer\e3d4b530\googleapis-google-api-php-client-services-d09f541\autoload.php'; // Adjust path if needed
require_once dirname(__DIR__) . '/vendor/autoload.php'; 

$client = new Google_Client();
$client->setClientId('    ');
$client->setClientSecret('   ');
$client->setRedirectUri('http://localhost/EduClass/auth/google-callback.php');
$client->addScope("email");
$client->addScope("profile");

$auth_url = $client->createAuthUrl();
header('Location: ' . filter_var($auth_url, FILTER_SANITIZE_URL));
exit;
?>
