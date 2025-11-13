<?php
// process_order.php - Backend for processing orders and sending email notifications

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get the JSON data from the request
    $input = file_get_contents('php://input');
    $orderData = json_decode($input, true);
    
    // Validation
    $errors = [];
    
    if (empty($orderData['customer']['name'])) {
        $errors[] = "Name is required";
    }
    
    if (empty($orderData['customer']['email'])) {
        $errors[] = "Email is required";
    } elseif (!filter_var($orderData['customer']['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (empty($orderData['customer']['phone'])) {
        $errors[] = "Phone number is required";
    }
    
    if (empty($orderData['customer']['address'])) {
        $errors[] = "Address is required";
    }
    
    if (empty($orderData['items']) || count($orderData['items']) === 0) {
        $errors[] = "No items in the order";
    }
    
    // If no errors, process the order
    if (empty($errors)) {
        $email_status = [
            'owner' => false,
            'user' => false
        ];
        
        // 1. Send email notification to website owner (kashiflaskani23@gmail.com)
        $owner_to = "kashiflaskani23@gmail.com";
        $owner_subject = "NEW ORDER RECEIVED - Order #" . $orderData['orderId'];
        
        // Build order details for email
        $order_details = "ORDER DETAILS:\n";
        $order_details .= "Order ID: " . $orderData['orderId'] . "\n";
        $order_details .= "Date: " . date('Y-m-d H:i:s') . "\n";
        $order_details .= "Total: " . $orderData['total'] . "\n\n";
        
        $order_details .= "CUSTOMER INFORMATION:\n";
        $order_details .= "Name: " . $orderData['customer']['name'] . "\n";
        $order_details .= "Email: " . $orderData['customer']['email'] . "\n";
        $order_details .= "Phone: " . $orderData['customer']['phone'] . "\n";
        $order_details .= "Address: " . $orderData['customer']['address'] . "\n";
        $order_details .= "City: " . $orderData['customer']['city'] . "\n";
        $order_details .= "ZIP: " . $orderData['customer']['zip'] . "\n";
        if (!empty($orderData['customer']['notes'])) {
            $order_details .= "Special Instructions: " . $orderData['customer']['notes'] . "\n";
        }
        
        $order_details .= "\nORDER ITEMS:\n";
        $order_details .= "----------------------------------------\n";
        foreach ($orderData['items'] as $item) {
            $item_total = $item['price'] * $item['quantity'];
            $order_details .= $item['name'] . " x " . $item['quantity'] . " - $" . number_format($item_total, 2) . "\n";
        }
        $order_details .= "----------------------------------------\n";
        $order_details .= "TOTAL: " . $orderData['total'] . "\n\n";
        
        $order_details .= "This order was placed through the PakBiryani website.";
        
        $owner_headers = "From: orders@kashiflaskani23.com\r\n";
        $owner_headers .= "Reply-To: " . $orderData['customer']['email'] . "\r\n";
        $owner_headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        
        // Send email to owner
        $owner_sent = mail($owner_to, $owner_subject, $order_details, $owner_headers);
        $email_status['owner'] = $owner_sent;
        
        // 2. Send confirmation email to the customer
        $user_to = $orderData['customer']['email'];
        $user_subject = "Order Confirmation - PakBiryani - Order #" . $orderData['orderId'];
        
        $user_message = "
        Dear " . $orderData['customer']['name'] . ",
        
        Thank you for your order at PakBiryani! We have received your order and are preparing it for you.
        
        ORDER SUMMARY:
        Order ID: " . $orderData['orderId'] . "
        Order Date: " . date('F j, Y, g:i a') . "
        Total Amount: " . $orderData['total'] . "
        
        DELIVERY INFORMATION:
        Address: " . $orderData['customer']['address'] . "
        City: " . $orderData['customer']['city'] . "
        ZIP: " . $orderData['customer']['zip'] . "
        
        ORDER DETAILS:
        ";
        
        foreach ($orderData['items'] as $item) {
            $item_total = $item['price'] * $item['quantity'];
            $user_message .= "• " . $item['name'] . " x " . $item['quantity'] . " - $" . number_format($item_total, 2) . "\n";
        }
        
        $user_message .= "
        Total: " . $orderData['total'] . "
        
        We will contact you shortly to confirm your order and provide an estimated delivery time.
        
        If you have any questions about your order, please contact us at +92 300 1234567.
        
        Thank you for choosing PakBiryani!
        
        Best regards,
        PakBiryani Team
        info@kashiflaskani23.com
        +92 300 1234567
        
        ---
        This is an automated confirmation email. Please do not reply to this message.
        ";
        
        $user_headers = "From: orders@kashiflaskani23.com\r\n";
        $user_headers .= "Reply-To: kashiflaskani23.com\r\n";
        $user_headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        
        // Send email to user
        $user_sent = mail($user_to, $user_subject, $user_message, $user_headers);
        $email_status['user'] = $user_sent;
        
        // Prepare response
        $response = [
            "success" => true,
            "message" => "Order placed successfully!",
            "order_id" => $orderData['orderId'],
            "email_status" => $email_status
        ];
        
        // If both emails failed, still show success but with warning
        if (!$owner_sent && !$user_sent) {
            $response["message"] = "Your order was received but we encountered issues sending email notifications. We'll still process your order.";
        } elseif (!$owner_sent) {
            $response["message"] = "Your order was received and confirmation was sent to your email, but we couldn't notify our team. We'll still process your order.";
        } elseif (!$user_sent) {
            $response["message"] = "Your order was received and our team was notified, but we couldn't send confirmation to your email.";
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