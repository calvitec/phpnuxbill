<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$_title} - {$_c['CompanyName']}</title>
<link rel="shortcut icon" href="{$app_url}/ui/ui/images/logo.png" type="image/x-icon">
{include file="customer/portal-style.tpl"}
</head>
<body>
<div class="wrap">
    <header>
        <div class="brand">{$_c['CompanyName']}</div>
        <h1>{Lang::T('Get Online')}</h1>
        <p class="sub">{Lang::T('Pick a package, pay, and you are connected.')}</p>
    </header>
    {if isset($notify)}<div class="note">{$notify}</div>{/if}
    <div class="grid">
        {foreach $items as $k => $i}
            <div class="card{if $k == $popular} pop{/if}">
                {if $k == $popular}<span class="tag">{Lang::T('POPULAR')}</span>{/if}
                <div class="name">{$i.name}</div>
                <div class="price"><small>{$currency}</small>{$i.price}</div>
                <div class="feat">{if $i.speed}<b>{$i.speed}</b>{/if}{if $i.speed && $i.data} &middot; {/if}{if $i.data}<b>{$i.data}</b>{/if}</div>
                <a class="btn" href="{$buy_url}{$i.id}">{Lang::T('Connect')}</a>
            </div>
        {foreachelse}
            <div class="empty">{Lang::T('No packages available yet.')}</div>
        {/foreach}
    </div>
    <footer><a href="{$login_url}">{Lang::T('Login')}</a> &nbsp;&bull;&nbsp; <a href="{$register_url}">{Lang::T('Register')}</a></footer>
</div>
</body>
</html>
