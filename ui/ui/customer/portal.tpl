{include file="customer/header-public.tpl"}
<div class="row" style="margin-top:30px">
    <div class="col-sm-8 col-sm-offset-2">
        <h3 class="text-center">{Lang::T('Choose a WiFi package')}</h3>
        <p class="text-center text-muted">{Lang::T('Pick a package, pay, and you are connected.')}</p>
    </div>
</div>
<div class="row">
    {foreach $items as $i}
        <div class="col-sm-4 col-xs-12">
            <div class="panel panel-primary text-center">
                <div class="panel-heading"><b>{$i.name}</b></div>
                <div class="panel-body">
                    <h2 style="margin-top:0">{$i.price}</h2>
                    <p>{$i.duration}{if $i.data} &bull; {$i.data}{/if}</p>
                    <a href="{$buy_url}" class="btn btn-success btn-block">{Lang::T('Buy')}</a>
                </div>
            </div>
        </div>
    {foreachelse}
        <div class="col-sm-8 col-sm-offset-2">
            <div class="alert alert-info text-center">{Lang::T('No packages available yet.')}</div>
        </div>
    {/foreach}
</div>
<p class="text-center">
    <a href="{$login_url}">{Lang::T('Login')}</a> &bull; <a href="{$register_url}">{Lang::T('Register')}</a>
</p>
{include file="customer/footer-public.tpl"}
