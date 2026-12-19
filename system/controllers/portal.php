<?php

/**
 *  PHP Mikrotik Billing (https://github.com/hotspotbilling/phpnuxbill/)
 *  by https://t.me/ibnux
 *
 *  Public captive portal: lists hotspot packages. No login needed to view.
 **/

$action = $routes['1'] ?? '';
if ($action == 'buy') {
    $plan = ORM::for_table('tbl_plans')->where('type', 'Hotspot')->where('enabled', 1)->find_one((int) ($routes['2'] ?? 0));
    if (!$plan) {
        r2(getUrl('portal'), 'e', Lang::T('Package not found'));
    }
    if (_post('phone') !== '') {
        if (!Csrf::check(_post('csrf_token'))) {
            r2(getUrl('portal/buy/' . $plan['id']), 'e', Lang::T('Invalid or Expired CSRF Token'));
        }
        $phone = preg_replace('/\D/', '', _post('phone'));
        if (strlen($phone) == 10 && $phone[0] == '0') {
            $phone = '254' . substr($phone, 1);
        } elseif (strlen($phone) == 9) {
            $phone = '254' . $phone;
        }
        if (!preg_match('/^254[17]\d{8}$/', $phone)) {
            r2(getUrl('portal/buy/' . $plan['id']), 'e', Lang::T('Enter a valid Safaricom number, like 0712345678'));
        }
        $c = ORM::for_table('tbl_customers')->where('username', $phone)->find_one();
        if ($c && $c['fullname'] != 'Guest') {
            r2(getUrl('login'), 'w', Lang::T('You already have an account, please log in'));
        }
        if (!$c) {
            $c = ORM::for_table('tbl_customers')->create();
            $c->username = $phone;
            $c->password = bin2hex(random_bytes(8));
            $c->fullname = 'Guest';
            $c->phonenumber = $phone;
            $c->email = '';
            $c->service_type = 'Hotspot';
            $c->status = 'Active';
            $c->save();
        }
        $_SESSION['uid'] = $c['id'];
        $_SESSION['gateway'] = 'stkpay';
        r2(getUrl('order/buy/0/' . $plan['id']));
    }
    $ui->assign('_title', Lang::T('Pay with M-Pesa'));
    $ui->assign('plan_name', $plan['name_plan']);
    $ui->assign('plan_price', Lang::moneyFormat($plan['price']));
    $ui->assign('csrf_token', Csrf::generateAndStoreToken());
    $ui->assign('back_url', getUrl('portal'));
    $ui->display('customer/portal-pay.tpl');
    die();
}

$plans = ORM::for_table('tbl_plans')
    ->where('type', 'Hotspot')
    ->where('enabled', 1)
    ->where('prepaid', 'yes')
    ->order_by_expr('CAST(price AS UNSIGNED) ASC')
    ->find_many();

$bws = [];
foreach (ORM::for_table('tbl_bandwidth')->find_many() as $b) {
    $bws[$b['id']] = $b;
}

$items = [];
foreach ($plans as $p) {
    $speed = '';
    if (isset($bws[$p['id_bw']])) {
        $bw = $bws[$p['id_bw']];
        $speed = $bw['rate_down'] . ' ' . $bw['rate_down_unit'];
    }
    $data = '';
    if ($p['typebp'] == 'Limited' && $p['limit_type'] != 'Time_Limit' && $p['data_limit'] > 0) {
        $data = $p['data_limit'] . ' ' . $p['data_unit'];
    }
    $items[] = [
        'id' => $p['id'],
        'name' => $p['name_plan'],
        'price' => number_format((float) $p['price'], 0, $config['dec_point'], $config['thousands_sep']),
        'speed' => $speed,
        'data' => $data,
    ];
}
$ui->assign('currency', $config['currency_code']);
$ui->assign('popular', count($items) >= 3 ? (int) floor(count($items) / 2) : -1);

$ui->assign('_title', Lang::T('WiFi Packages'));
$ui->assign('items', $items);
$ui->assign('buy_url', getUrl('portal/buy/'));
$ui->assign('login_url', getUrl('login'));
$ui->assign('register_url', getUrl('register'));
$ui->display('customer/portal.tpl');
