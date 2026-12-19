<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$_title} - {$_c['CompanyName']}</title>
{include file="customer/portal-style.tpl"}
</head>
<body>
<div class="wrap pay">
    <header>
        <div class="brand">{$_c['CompanyName']}</div>
        <h1>{Lang::T('Pay with M-Pesa')}</h1>
    </header>
    {if isset($notify)}<div class="note">{$notify}</div>{/if}
    <form class="card" method="post" action="">
        <input type="hidden" name="csrf_token" value="{$csrf_token}">
        <div class="sum"><span class="name">{$plan_name}</span><b>{$plan_price}</b></div>
        <div>
            <label for="phone">{Lang::T('Safaricom number')}</label>
            <input id="phone" name="phone" type="tel" inputmode="tel" placeholder="07XX XXX XXX" required autofocus>
        </div>
        <button class="btn" type="submit">{Lang::T('Send M-Pesa prompt')}</button>
    </form>
    <a class="back" href="{$back_url}">&larr; {Lang::T('All packages')}</a>
</div>
</body>
</html>
