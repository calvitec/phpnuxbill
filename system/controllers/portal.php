<?php

/**
 *  PHP Mikrotik Billing (https://github.com/hotspotbilling/phpnuxbill/)
 *  by https://t.me/ibnux
 *
 *  Public captive portal: lists hotspot packages. No login needed to view.
 **/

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
$ui->assign('buy_url', getUrl('order/package'));
$ui->assign('login_url', getUrl('login'));
$ui->assign('register_url', getUrl('register'));
$ui->display('customer/portal.tpl');
