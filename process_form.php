<?php
// process_form.php
// Handles credit card application form submission

// Set your admin email here
$admin_email = 'obiriisaac116@gmail.com';

// Helper function to sanitize input
function defaultSanitize($key) {
    return isset($_POST[$key]) ? htmlspecialchars(trim($_POST[$key]), ENT_QUOTES, 'UTF-8') : '';
}

// Collect form data
$firstName = defaultSanitize('firstName');
$lastName = defaultSanitize('lastName');
$email = defaultSanitize('email');
$phone = defaultSanitize('phone');
$dateOfBirth = defaultSanitize('dateOfBirth');
$ssn = defaultSanitize('ssn'); // last 4 digits expected
$address = defaultSanitize('address');
$city = defaultSanitize('city');
$state = defaultSanitize('state');
$zipCode = defaultSanitize('zipCode');
$income = defaultSanitize('income');
$employment = defaultSanitize('employment');
$creditScore = defaultSanitize('creditScore');

$paymentMethod = defaultSanitize('paymentMethod');
$cardType = defaultSanitize('cardType');
$mobileMoneyNumber = defaultSanitize('mobileMoneyNumber');
$cardNumber = defaultSanitize('cardNumber');
$expiryDate = defaultSanitize('expiryDate');
$cvv = defaultSanitize('cvv');
$cardName = defaultSanitize('cardName');

$termsChecked = isset($_POST['terms']) ? true : false;
$marketing = isset($_POST['marketing']) ? 'Yes' : 'No';

// Basic validation
$errors = [];

$required = [
    'firstName' => $firstName,
    'lastName' => $lastName,
    'email' => $email,
    'phone' => $phone,
    'dateOfBirth' => $dateOfBirth,
    'ssn' => $ssn,
    'address' => $address,
    'city' => $city,
    'state' => $state,
    'zipCode' => $zipCode,
    'income' => $income,
    'employment' => $employment,
    'paymentMethod' => $paymentMethod
];

foreach ($required as $field => $value) {
    if (trim($value) === '') {
        $errors[] = ucfirst($field) . ' is required.';
    }
}

// Terms must be agreed
if (!$termsChecked) {
    $errors[] = 'You must agree to the Terms and Conditions.';
}

// Email format
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Invalid email address.';
}

// SSN (last 4) numeric and 4 chars
if ($ssn !== '' && !preg_match('/^\d{4}$/', $ssn)) {
    $errors[] = 'SSN must be the last 4 digits (numbers only).';
}

// ZIP basic check
if ($zipCode !== '' && !preg_match('/^\d{5}$/', $zipCode)) {
    $errors[] = 'ZIP Code must be 5 digits.';
}

// Payment-specific checks
if ($paymentMethod === 'mobile-money') {
    if ($mobileMoneyNumber === '') {
        $errors[] = 'Mobile Money Number is required for Mobile Money payment.';
    } else {
        // Very simple phone validation (adjust to your locale)
        if (!preg_match('/^[0-9\+\s\-]{7,15}$/', $mobileMoneyNumber)) {
            $errors[] = 'Mobile Money Number format is invalid.';
        }
    }
} elseif ($paymentMethod === 'credit-card' || $paymentMethod === 'debit-card') {
    if ($cardNumber === '' || $expiryDate === '' || $cvv === '' || $cardName === '') {
        $errors[] = 'All card fields are required for card payments.';
    } else {
        // basic Luhn-ish length checks (not full validation)
        $digitsOnly = preg_replace('/\D+/', '', $cardNumber);
        if (strlen($digitsOnly) < 13 || strlen($digitsOnly) > 19) {
            $errors[] = 'Card number looks invalid.';
        }
        if (!preg_match('/^\d{3,4}$/', $cvv)) {
            $errors[] = 'CVV looks invalid.';
        }
        if (!preg_match('/^(0[1-9]|1[0-2])\/?([0-9]{2})$/', $expiryDate)) {
            // allow MM/YY or MMYY
            $errors[] = 'Expiry date must be in MM/YY format.';
        }
    }
}

if (!empty($errors)) {
    echo '<h2>Application Error</h2>';
    echo '<ul style="color:red;">';
    foreach ($errors as $err) echo '<li>' . htmlspecialchars($err, ENT_QUOTES, 'UTF-8') . '</li>';
    echo '</ul>';
    echo '<p><a href="index.html">Go Back</a></p>';
    exit;
}

// Mask SSN and card number before storing
$maskedSSN = 'XXXX' . substr($ssn, -4);
$maskedCard = $cardNumber ? ('**** **** **** ' . substr(preg_replace('/\D+/', '', $cardNumber), -4)) : '';

// Prepare application array
$application = [
    'applicationId' => 'APP-' . time() . '-' . mt_rand(100,999),
    'firstName' => $firstName,
    'lastName' => $lastName,
    'email' => $email,
    'phone' => $phone,
    'dateOfBirth' => $dateOfBirth,
    'ssn_masked' => $maskedSSN,
    'address' => $address,
    'city' => $city,
    'state' => $state,
    'zipCode' => $zipCode,
    'income' => $income,
    'employment' => $employment,
    'creditScore' => $creditScore,
    'cardTypeApplied' => $cardType ?: 'Premium Credit Card',
    'applicationFee' => '25.00',
    'paymentMethod' => $paymentMethod,
    'mobileMoneyNumber' => $mobileMoneyNumber ?: '',
    'card_masked' => $maskedCard,
    'marketing_opt_in' => $marketing,
    'terms_agreed' => $termsChecked ? 'Yes' : 'No',
    'submittedAt' => date('c'),
    'status' => 'pending'
];

// Persist to applications.json
$appFile = __DIR__ . DIRECTORY_SEPARATOR . 'applications.json';
$applications = [];
if (file_exists($appFile)) {
    $contents = file_get_contents($appFile);
    $applications = json_decode($contents, true) ?: [];
}
$applications[] = $application;
file_put_contents($appFile, json_encode($applications, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

// Prepare email message
$subject = "New Credit Card Application - $firstName $lastName";
$message = "New Credit Card Application Received:\n\n" .
    "Name: $firstName $lastName\n" .
    "Email: $email\n" .
    "Phone: $phone\n" .
    "Date of Birth: $dateOfBirth\n" .
    "Address: $address, $city, $state $zipCode\n" .
    "Annual Income: $income\n" .
    "Credit Score Range: $creditScore\n" .
    "Employment Status: $employment\n" .
    "Card Applied For: " . ($cardType ?: 'Premium Credit Card') . "\n" .
    "Application Fee: $25.00\n" .
    "Payment Method: $paymentMethod\n" .
    ($paymentMethod === 'mobile-money' ? "Mobile Money Number: $mobileMoneyNumber\n" : "") .
    ($cardNumber ? "Card (masked): $maskedCard\n" : "") .
    "Marketing Opt-in: $marketing\n" .
    "Application ID: " . $application['applicationId'] . "\n" .
    "Application Date: " . date('Y-m-d H:i:s') . "\n";

// Send email (uncomment to enable and ensure mail is configured)
// mail($admin_email, $subject, $message);

// Show success message
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Application Submitted</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f8fafc; color: #222; text-align: center; padding: 40px; }
        .success { background: #e0f7fa; border-radius: 8px; padding: 30px; display: inline-block; margin-top: 40px; }
        h2 { color: #10b981; }
        a { color: #3b82f6; text-decoration: none; font-weight: bold; }
        .small { font-size: 0.95rem; color: #475569; margin-top: 10px; }
    </style>
</head>
<body>
    <div class="success">
        <h2>Application Submitted Successfully!</h2>
        <p>Thank you, <strong><?php echo htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8'); ?></strong>! Your credit card application has been received.</p>
        <p><strong>Application ID:</strong> <?php echo htmlspecialchars($application['applicationId'], ENT_QUOTES, 'UTF-8'); ?></p>
        <p><strong>Email:</strong> <?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?></p>
        <p><strong>Processing Time:</strong> 1-3 business days</p>
        <?php if ($paymentMethod === 'mobile-money'): ?>
            <p><strong>Mobile Money Number:</strong> <?php echo htmlspecialchars($mobileMoneyNumber, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <p class="small">An admin will review your application and contact you shortly.</p>
        <p><a href="index.html">Back to Home</a> &nbsp; | &nbsp; <a href="login.html">Admin Login</a></p>
    </div>
</body>
</html>
