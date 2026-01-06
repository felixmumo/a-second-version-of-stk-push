<?php
/* =========================================
   SIMPLE SANDBOX STK PUSH (CLEAN OUTPUT)
   LOGIC: UNCHANGED
   ========================================= */

// -------- SANDBOX CREDENTIALS --------
$consumerKey    = 'KYV8a8NhVC2BhOA39UGBcWCTKy9iUXVJs86WX3xsMUubSsko';
$consumerSecret = 'Rll7LAnbmbus2UFTF7KFS2tbJBO00JlJkEZXGr0XgtkMecI9l5hGnKjhX8AEAFSh';

// -------- SANDBOX DEFAULTS --------
$shortcode = '174379';
$passkey   = 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919';
$callback  = 'https://example.com/callback.php';

/* ====================================
   GET ACCESS TOKEN
==================================== */
function getAccessToken($key, $secret)
{
    $url = 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';

    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD        => $key . ':' . $secret
    ]);

    $response = curl_exec($curl);
    curl_close($curl);

    $result = json_decode($response, true);
    return $result['access_token'] ?? null;
}

$message = '';

/* ====================================
   HANDLE FORM SUBMISSION
==================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $phone  = trim($_POST['phone'] ?? '');
    $amount = (int) ($_POST['amount'] ?? 0);

    if ($amount <= 0 || empty($phone)) {
        $message = '<div class="alert error">Invalid input.</div>';
    } else {

        if ($phone[0] === '0') {
            $phone = '254' . substr($phone, 1);
        }
        if ($phone[0] === '+') {
            $phone = substr($phone, 1);
        }

        $token = getAccessToken($consumerKey, $consumerSecret);

        if (!$token) {
            $message = '<div class="alert error">Authentication failed.</div>';
        } else {

            $timestamp = date('YmdHis');
            $password  = base64_encode($shortcode . $passkey . $timestamp);

            $payload = [
                "BusinessShortCode" => $shortcode,
                "Password"         => $password,
                "Timestamp"        => $timestamp,
                "TransactionType"  => "CustomerPayBillOnline",
                "Amount"           => $amount,
                "PartyA"           => $phone,
                "PartyB"           => $shortcode,
                "PhoneNumber"      => $phone,
                "CallBackURL"      => $callback,
                "AccountReference" => "SANDBOX_TEST",
                "TransactionDesc"  => "Simple STK Push"
            ];

            $curl = curl_init('https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest');
            curl_setopt_array($curl, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $token
                ],
                CURLOPT_POSTFIELDS     => json_encode($payload)
            ]);

            $response = curl_exec($curl);
            curl_close($curl);

            $result = json_decode($response, true);

            if (isset($result['ResponseCode']) && $result['ResponseCode'] === '0') {
                $message = '<div class="alert success">
                    Request sent successfully. Please check your phone to complete payment.
                </div>';
            } else {
                $message = '<div class="alert error">Failed to send STK request.</div>';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Sandbox STK Push</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
/* ===============================
   PREMIUM UI STYLING
================================ */

*{
    box-sizing:border-box;
    font-family: 'Segoe UI', system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
}

body{
    margin:0;
    min-height:100vh;
    display:flex;
    align-items:center;
    justify-content:center;
    background:linear-gradient(135deg,#0f2027,#203a43,#2c5364);
}

.card{
    width:100%;
    max-width:420px;
    background:#ffffff;
    border-radius:18px;
    padding:32px 28px;
    box-shadow:
        0 30px 80px rgba(0,0,0,0.35),
        inset 0 1px 0 rgba(255,255,255,0.4);
    animation:fadeIn 0.6s ease;
}

h3{
    margin:0 0 20px;
    text-align:center;
    font-weight:600;
    color:#1f2933;
    letter-spacing:.4px;
}

label{
    font-size:14px;
    color:#374151;
    font-weight:500;
}

input{
    width:100%;
    padding:12px 14px;
    margin-top:6px;
    margin-bottom:18px;
    border-radius:10px;
    border:1px solid #d1d5db;
    outline:none;
    font-size:15px;
    transition:0.25s;
}

input:focus{
    border-color:#2563eb;
    box-shadow:0 0 0 3px rgba(37,99,235,0.15);
}

button{
    width:100%;
    padding:14px;
    border:none;
    border-radius:12px;
    font-size:16px;
    font-weight:600;
    color:#fff;
    background:linear-gradient(135deg,#16a34a,#22c55e);
    cursor:pointer;
    transition:transform .15s, box-shadow .15s;
}

button:hover{
    transform:translateY(-1px);
    box-shadow:0 12px 25px rgba(34,197,94,0.4);
}

.alert{
    margin-top:20px;
    padding:14px 16px;
    border-radius:12px;
    font-size:14.5px;
    text-align:center;
}

.alert.success{
    background:#ecfdf5;
    color:#065f46;
    border:1px solid #6ee7b7;
}

.alert.error{
    background:#fef2f2;
    color:#7f1d1d;
    border:1px solid #fecaca;
}

@keyframes fadeIn{
    from{
        opacity:0;
        transform:translateY(10px);
    }
    to{
        opacity:1;
        transform:none;
    }
}
</style>
</head>

<body>

<div class="card">
    <h3>M-PESA Sandbox Payment</h3>

    <form method="POST">
        <label>Phone Number</label>
        <input type="text" name="phone" placeholder="07XXXXXXXX" required>

        <label>Amount (KES)</label>
        <input type="number" name="amount" min="1" required>

        <button type="submit">Send STK Push</button>
    </form>

    <?= $message ?>
</div>

</body>
</html>
