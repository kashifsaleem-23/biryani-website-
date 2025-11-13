error_reporting(E_ALL);
ini_set('display_errors', 1);





<?php
// Always return JSON
header('Content-Type: application/json');

// Collect and sanitize form inputs
$name    = isset($_POST['name']) ? trim($_POST['name']) : '';
$email   = isset($_POST['email']) ? trim($_POST['email']) : '';
$phone   = isset($_POST['phone']) ? trim($_POST['phone']) : '';
$subject = isset($_POST['subject']) ? trim($_POST['subject']) : '';
$message = isset($_POST['message']) ? trim($_POST['message']) : '';

$errors = [];

// Validate inputs
if (empty($name)) {
    $errors[] = "Full name is required.";
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Valid email address is required.";
}
if (empty($subject)) {
    $errors[] = "Subject is required.";
}
if (empty($message)) {
    $errors[] = "Message is required.";
}

// If there are errors, return JSON and stop
if (!empty($errors)) {
    echo json_encode([
        "success" => false,
        "message" => "Validation failed. Please check your inputs.",
        "errors"  => $errors
    ]);
    exit;
}

// Email details
$to = "kashiflaskani23@gmail.com";  // Change this to your email
$siteName = "PakBiryani Website";

// Build email body for website owner
$ownerSubject = "Contact Form Submission: $subject";
$ownerMessage = "You have received a new message from your website contact form:\n\n";
$ownerMessage .= "Name: $name\n";
$ownerMessage .= "Email: $email\n";
$ownerMessage .= "Phone: $phone\n";
$ownerMessage .= "Subject: $subject\n";
$ownerMessage .= "Message:\n$message\n";

// Headers
$headers  = "From: $name <$email>\r\n";
$headers .= "Reply-To: $email\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

// Try sending to website owner
$ownerSent = mail($to, $ownerSubject, $ownerMessage, $headers);

// Confirmation email to the user
$userSubject = "Thank you for contacting $siteName";
$userMessage = "Dear $name,\n\nThank you for reaching out to $siteName.\n";
$userMessage .= "We have received your message and will respond soon.\n\n";
$userMessage .= "Your Message:\n$message\n\n";
$userMessage .= "Best regards,\n$siteName Team";

$userHeaders  = "From: $siteName <$to>\r\n";
$userHeaders .= "Content-Type: text/plain; charset=UTF-8\r\n";

$userSent = mail($email, $userSubject, $userMessage, $userHeaders);

// Build JSON response
$response = [
    "success" => $ownerSent,
    "message" => $ownerSent ? "Message sent successfully." : "Failed to send message. Please try again.",
    "email_status" => [
        "owner" => $ownerSent,
        "user"  => $userSent
    ]
];

// Send JSON back
echo json_encode($response);
?>
