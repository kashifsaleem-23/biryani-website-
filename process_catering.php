<?php
// process_catering.php - Backend for processing catering requests

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $name = htmlspecialchars(trim($_POST['name']));
    $phone = htmlspecialchars(trim($_POST['phone']));
    $email = htmlspecialchars(trim($_POST['email']));
    $eventType = htmlspecialchars(trim($_POST['event-type']));
    $guests = htmlspecialchars(trim($_POST['guests']));
    $date = htmlspecialchars(trim($_POST['date']));
    $package = htmlspecialchars(trim($_POST['package']));
    $message = htmlspecialchars(trim($_POST['message']));
    
    // Validation
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Name is required";
    }
    
    if (empty($phone)) {
        $errors[] = "Phone number is required";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (empty($eventType)) {
        $errors[] = "Event type is required";
    }
    
    if (empty($guests)) {
        $errors[] = "Number of guests is required";
    } elseif (!is_numeric($guests) || $guests < 10) {
        $errors[] = "Minimum 10 guests required";
    }
    
    if (empty($date)) {
        $errors[] = "Event date is required";
    }
    
    if (empty($package)) {
        $errors[] = "Package selection is required";
    }
    
    // If no errors, process the form
    if (empty($errors)) {
        $notification_status = [
            'email_owner' => false,
            'email_user' => false,
            'sms_owner' => false
        ];
        
        // 1. Send email notification to website owner (kashiflaskani23@gmail.com)
        $owner_to = "kashiflaskani23@gmail.com";
        $owner_subject = "New Catering Request: " . $eventType;
        $owner_body = "
        NEW CATERING REQUEST - PakBiryani Website
        
        Customer Details:
        ----------------
        Name: $name
        Phone: $phone
        Email: $email
        
        Event Details:
        -------------
        Event Type: $eventType
        Number of Guests: $guests
        Event Date: $date
        Preferred Package: $package
        
        Special Requests:
        ----------------
        $message
        
        ---
        This request was automatically sent from the catering form on PakBiryani website.
        Received: " . date('Y-m-d H:i:s') . "
        ";
        
        $owner_headers = "From: $email\r\n";
        $owner_headers .= "Reply-To: $email\r\n";
        $owner_headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        
        // Send email to owner
        $owner_sent = mail($owner_to, $owner_subject, $owner_body, $owner_headers);
        $notification_status['email_owner'] = $owner_sent;
        
        // 2. Send confirmation email to the user
        $user_subject = "Thank you for your catering request - PakBiryani";
        $user_message = "
        Dear $name,
        
        Thank you for your catering request with PakBiryani! We have received your inquiry and our team will contact you within 24 hours with a detailed quote and availability.
        
        Here's a summary of your request:
        ---------------------------------
        Event Type: $eventType
        Number of Guests: $guests
        Event Date: $date
        Preferred Package: $package
        
        Special Requests: $message
        
        We appreciate your interest in our authentic Pakistani catering services and look forward to making your event memorable!
        
        For urgent inquiries, please call us at +92 302 555 8632.
        
        Best regards,
        PakBiryani Catering Team
        catering@pakbiryani.com
        +92 302 555 8632
        
        ---
        This is an automated confirmation email. Please do not reply to this message.
        ";
        
        $user_headers = "From: catering@pakbiryani.com\r\n";
        $user_headers .= "Reply-To: catering@pakbiryani.com\r\n";
        $user_headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        
        // Send email to user
        $user_sent = mail($email, $user_subject, $user_message, $user_headers);
        $notification_status['email_user'] = $user_sent;
        
        // 3. Send SMS notification (simulated - in production you would use an SMS API)
        $sms_owner_phone = "03025558632";
        $sms_message = "New catering request from $name for $eventType on $date. $guests guests. Package: $package. Check email for details.";
        
        // In a real implementation, you would use an SMS API like Twilio, Clickatell, etc.
        // For demo purposes, we'll simulate this as successful
        $sms_sent = true; // This would be the actual API call result
        $notification_status['sms_owner'] = $sms_sent;
        
        // Prepare response
        $response = [
            "success" => true,
            "message" => "Thank you for your request! We will contact you within 24 hours.",
            "notification_status" => $notification_status
        ];
        
        // Check notification status and adjust message accordingly
        $successful_notifications = array_sum($notification_status);
        if ($successful_notifications === 0) {
            $response["message"] = "Your request was received but we encountered issues sending notifications. We'll still process your request.";
        } elseif ($successful_notifications < 3) {
            $response["message"] = "Your request was received but some notifications failed. We'll still process your request.";
        }
        
        echo json_encode($response);
        
    } else {
        echo json_encode([
            "success" => false, 
            "message" => "Please fix the following errors:", 
            "errors" => $errors
        ]);
    }
} else {
    echo json_encode([
        "success" => false, 
        "message" => "Invalid request method"
    ]);
}
?>