<?php

/**
 *  M-Pesa STK Push (Buy Goods / Till) payment gateway for PHPNuxBill.
 *
 *  Named "stkpay" on purpose: Safaricom rejects callback URLs that contain
 *  "mpesa", so the route callback/stkpay must not contain it.
 *
 *  All credentials come from environment variables, nothing is stored in code:
 *    MPESA_CONSUMER_KEY, MPESA_CONSUMER_SECRET, MPESA_PASSKEY,
 *    MPESA_SHORTCODE (store number), MPESA_TILL_NUMBER,
 *    MPESA_TRANSACTION_TYPE (default CustomerBuyGoodsOnline),
 *    MPESA_ENV (production | sandbox, default production)
 **/

function stkpay_env($k, $default = '')
{
    $v = getenv($k);
    return ($v === false || $v === '') ? $default : $v;
}

function stkpay_base()
{
    return stkpay_env('MPESA_ENV', 'production') == 'sandbox'
        ? 'https://sandbox.safaricom.co.ke'
        : 'https://api.safaricom.co.ke';
}

function stkpay_validate_config()
{
    foreach (['MPESA_CONSUMER_KEY', 'MPESA_CONSUMER_SECRET', 'MPESA_PASSKEY', 'MPESA_SHORTCODE', 'MPESA_TILL_NUMBER'] as $k) {
        if (stkpay_env($k) == '') {
            sendTelegram("M-Pesa is not configured: $k is missing");
            r2(getUrl('order/package'), 'e', Lang::T("Payment is not available right now"));
        }
    }
}

function stkpay_show_config()
{
    global $ui;
    $ui->assign('_title', 'M-Pesa STK Push');
    $ui->assign('shortcode', stkpay_env('MPESA_SHORTCODE'));
    $ui->assign('till', stkpay_env('MPESA_TILL_NUMBER'));
    $ui->assign('type', stkpay_env('MPESA_TRANSACTION_TYPE', 'CustomerBuyGoodsOnline'));
    $ui->assign('env', stkpay_env('MPESA_ENV', 'production'));
    $ui->assign('ready', stkpay_env('MPESA_CONSUMER_KEY') != '' && stkpay_env('MPESA_CONSUMER_SECRET') != '' && stkpay_env('MPESA_PASSKEY') != '');
    $ui->assign('callback', stkpay_callback_url());
    $ui->display('file:[pg]stkpay.tpl');
}

function stkpay_save_config()
{
    r2(getUrl('paymentgateway/stkpay'), 's', Lang::T('Credentials are set as environment variables'));
}

function stkpay_callback_token()
{
    return substr(hash_hmac('sha256', 'stkpay-callback', stkpay_env('MPESA_CONSUMER_SECRET')), 0, 24);
}

function stkpay_callback_url()
{
    return APP_URL . '/index.php?_route=callback/stkpay&k=' . stkpay_callback_token();
}

function stkpay_phone($phone)
{
    $p = preg_replace('/\D/', '', (string) $phone);
    if (strlen($p) == 10 && $p[0] == '0') {
        $p = '254' . substr($p, 1);
    } elseif (strlen($p) == 9 && ($p[0] == '7' || $p[0] == '1')) {
        $p = '254' . $p;
    } elseif (strlen($p) == 13 && substr($p, 0, 4) == '2540') {
        $p = '254' . substr($p, 4);
    }
    return $p;
}

function stkpay_request($method, $url, $headers, $body = null)
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 30,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $res = curl_exec($ch);
    curl_close($ch);
    return json_decode((string) $res, true) ?: [];
}

function stkpay_token()
{
    $auth = base64_encode(stkpay_env('MPESA_CONSUMER_KEY') . ':' . stkpay_env('MPESA_CONSUMER_SECRET'));
    $r = stkpay_request('GET', stkpay_base() . '/oauth/v1/generate?grant_type=client_credentials', ['Authorization: Basic ' . $auth]);
    return $r['access_token'] ?? '';
}

function stkpay_password($timestamp)
{
    return base64_encode(stkpay_env('MPESA_SHORTCODE') . stkpay_env('MPESA_PASSKEY') . $timestamp);
}

function stkpay_create_transaction($trx, $user)
{
    $phone = stkpay_phone(!empty($user['phonenumber']) ? $user['phonenumber'] : $user['username']);
    if (strlen($phone) != 12 || substr($phone, 0, 3) != '254') {
        r2(getUrl('order/package'), 'e', Lang::T('Your phone number must be a valid Kenyan number, update it in your profile'));
    }
    $token = stkpay_token();
    if ($token == '') {
        r2(getUrl('order/package'), 'e', Lang::T('Could not reach M-Pesa, try again'));
    }
    $ts = gmdate('YmdHis', time() + 3 * 3600); // Nairobi time
    $payload = [
        'BusinessShortCode' => stkpay_env('MPESA_SHORTCODE'),
        'Password' => stkpay_password($ts),
        'Timestamp' => $ts,
        'TransactionType' => stkpay_env('MPESA_TRANSACTION_TYPE', 'CustomerBuyGoodsOnline'),
        'Amount' => (int) ceil((float) $trx['price']),
        'PartyA' => $phone,
        'PartyB' => stkpay_env('MPESA_TILL_NUMBER'),
        'PhoneNumber' => $phone,
        'CallBackURL' => stkpay_callback_url(),
        'AccountReference' => 'WIFI' . $trx['id'],
        'TransactionDesc' => substr($trx['plan_name'], 0, 20),
    ];
    $r = stkpay_request('POST', stkpay_base() . '/mpesa/stkpush/v1/processrequest', [
        'Authorization: Bearer ' . $token,
        'Content-Type: application/json',
    ], json_encode($payload));

    $trx->pg_request = json_encode($r);
    if (($r['ResponseCode'] ?? '') === '0' && !empty($r['CheckoutRequestID'])) {
        $trx->gateway_trx_id = $r['CheckoutRequestID'];
        $trx->payment_method = 'M-Pesa';
        $trx->payment_channel = 'STK Push';
        $trx->pg_url_payment = getUrl('order/view/' . $trx['id']);
        $trx->expired_date = date('Y-m-d H:i:s', time() + 300);
        $trx->save();
        r2(getUrl('order/view/' . $trx['id']), 's', Lang::T('Check your phone and enter your M-Pesa PIN, then press Check Payment'));
    }
    $trx->status = 3;
    $trx->save();
    _log('STK push failed: ' . ($r['errorMessage'] ?? $r['ResponseDescription'] ?? 'unknown'));
    r2(getUrl('order/package'), 'e', Lang::T('Could not start M-Pesa payment, try again'));
}

function stkpay_complete($trx, $response)
{
    if ($trx['status'] == 2) {
        return true;
    }
    $user = ORM::for_table('tbl_customers')->find_one($trx['user_id']);
    if (!$user) {
        $user = ORM::for_table('tbl_customers')->where('username', $trx['username'])->find_one();
    }
    if (!$user) {
        return false;
    }
    $trx->pg_paid_response = json_encode($response);
    $trx->payment_method = 'M-Pesa';
    $trx->payment_channel = 'STK Push';
    $trx->paid_date = date('Y-m-d H:i:s');
    $trx->status = 2;
    $trx->save();
    Package::rechargeUser($user['id'], $trx['routers'], $trx['plan_id'], $trx['gateway'], 'M-Pesa');
    return true;
}

function stkpay_get_status($trx, $user)
{
    if ($trx['status'] == 1 && !empty($trx['gateway_trx_id'])) {
        $token = stkpay_token();
        $ts = gmdate('YmdHis', time() + 3 * 3600);
        $r = stkpay_request('POST', stkpay_base() . '/mpesa/stkpushquery/v1/query', [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json',
        ], json_encode([
            'BusinessShortCode' => stkpay_env('MPESA_SHORTCODE'),
            'Password' => stkpay_password($ts),
            'Timestamp' => $ts,
            'CheckoutRequestID' => $trx['gateway_trx_id'],
        ]));
        if (isset($r['ResultCode'])) {
            if ((string) $r['ResultCode'] === '0') {
                stkpay_complete($trx, $r);
                r2(getUrl('order/view/' . $trx['id']), 's', Lang::T('Payment received, you are connected'));
            }
            $trx->status = 3;
            $trx->pg_paid_response = json_encode($r);
            $trx->save();
            r2(getUrl('order/view/' . $trx['id']), 'e', Lang::T('Payment failed or was cancelled'));
        }
        r2(getUrl('order/view/' . $trx['id']), 'w', Lang::T('Payment still pending, try again in a few seconds'));
    }
    r2(getUrl('order/view/' . $trx['id']), 's', '');
}

function stkpay_payment_notification()
{
    header('Content-Type: application/json');
    $ok = json_encode(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    $k = $_GET['k'] ?? '';
    if (stkpay_env('MPESA_CONSUMER_SECRET') == '' || !hash_equals(stkpay_callback_token(), (string) $k)) {
        http_response_code(403);
        die('{}');
    }
    $in = json_decode(file_get_contents('php://input'), true);
    $cb = $in['Body']['stkCallback'] ?? null;
    if (!$cb || empty($cb['CheckoutRequestID'])) {
        die($ok);
    }
    $trx = ORM::for_table('tbl_payment_gateway')
        ->where('gateway', 'stkpay')
        ->where('gateway_trx_id', $cb['CheckoutRequestID'])
        ->find_one();
    if (!$trx || $trx['status'] != 1) {
        die($ok);
    }
    if ((string) $cb['ResultCode'] === '0') {
        $amount = 0;
        foreach (($cb['CallbackMetadata']['Item'] ?? []) as $item) {
            if (($item['Name'] ?? '') == 'Amount') {
                $amount = (float) $item['Value'];
            }
        }
        if ($amount >= (int) ceil((float) $trx['price'])) {
            stkpay_complete($trx, $in);
        } else {
            $trx->pg_paid_response = json_encode($in);
            $trx->status = 3;
            $trx->save();
        }
    } else {
        $trx->pg_paid_response = json_encode($in);
        $trx->status = 3;
        $trx->save();
    }
    die($ok);
}
