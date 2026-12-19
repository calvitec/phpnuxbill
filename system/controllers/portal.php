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
    ->order_by_asc('price')
    ->find_many();

$items = [];
foreach ($plans as $p) {
    if ($p['typebp'] == 'Limited' && $p['limit_type'] != 'Data_Limit' && $p['time_limit'] > 0) {
        $duration = $p['time_limit'] . ' ' . ($p['time_unit'] == 'Hrs' ? Lang::T('Hrs') : Lang::T('Mins'));
    } else {
        $duration = $p['validity'] . ' ' . Lang::T($p['validity_unit']);
    }
    $data = '';
    if ($p['typebp'] == 'Limited' && $p['limit_type'] != 'Time_Limit' && $p['data_limit'] > 0) {
        $data = $p['data_limit'] . ' ' . $p['data_unit'];
    }
    $items[] = [
        'id' => $p['id'],
        'name' => $p['name_plan'],
        'price' => Lang::moneyFormat($p['price']),
        'duration' => $duration,
        'data' => $data,
    ];
}

$ui->assign('_title', Lang::T('WiFi Packages'));
$ui->assign('items', $items);
$ui->assign('buy_url', getUrl('order/package'));
$ui->assign('login_url', getUrl('login'));
$ui->assign('register_url', getUrl('register'));
$ui->display('customer/portal.tpl');
