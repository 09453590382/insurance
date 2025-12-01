<?php
require 'vendor/autoload.php';
require 'db.php'; // your DB connection
session_start();

use Google\Client;
use Google\Service\Oauth2;

$client = new Client();
$client->setClientId('GOOGLE_CLIENT_ID');
$client->setClientSecret('GOOGLE_CLIENT_SECRET');
$client->setRedirectUri('http://localhost/testgit/insurance/callback.php');
$client->addScope('email');
$client->addScope('profile');

if (isset($_GET['code'])) {
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);

    if (!isset($token['error'])) {
        $client->setAccessToken($token['access_token']);
        $_SESSION['access_token'] = $token['access_token'];

        $oauth2 = new Oauth2($client);
        $userinfo = $oauth2->userinfo->get();

        // Get user info from Google profile
        $email = $userinfo->email;
        $fullname = $userinfo->name;
        $firstname = $userinfo->givenName ?? '';
        $lastname = $userinfo->familyName ?? '';

        // If Google didn’t provide firstname/lastname, split fullname
        if (!$firstname || !$lastname) {
            $nameParts = explode(' ', $fullname, 2);
            $firstname = $nameParts[0];
            $lastname = $nameParts[1] ?? '';
        }

        // Check if user exists in DB by email
        $stmt = $conn->prepare("SELECT id, role, firstname, lastname FROM user WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            // Existing user - fetch details
            $user = $result->fetch_assoc();
            $user_id = $user['id'];
            $role = $user['role'];
            $firstname = $user['firstname'];
            $lastname = $user['lastname'];
        } else {
            // New user - insert into DB (no username anymore ✅)
            $role = 'PolicyHolder'; // default role for Google users
            $insert = $conn->prepare("INSERT INTO user (firstname, lastname, email, role) VALUES (?, ?, ?, ?)");
            $insert->bind_param("ssss", $firstname, $lastname, $email, $role);
            $insert->execute();
            $user_id = $insert->insert_id;
        }

        // Set session variables
        $_SESSION['user_id'] = $user_id;
        $_SESSION['email'] = $email;
        $_SESSION['name'] = $fullname;
        $_SESSION['firstname'] = $firstname;
        $_SESSION['lastname'] = $lastname;
        $_SESSION['role'] = $role;
        $_SESSION['verified'] = false; // for OTP/2FA later

        // Redirect to OTP verification
        header('Location: verify-otp.php');
        exit;
    } else {
        echo "Error fetching token: " . htmlspecialchars($token['error']);
    }
} else {
    echo "No authorization code received.";
}
