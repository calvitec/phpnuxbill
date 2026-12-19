{include file="sections/header.tpl"}
<div class="row">
    <div class="col-md-6 col-md-offset-3">
        <div class="panel panel-primary panel-hovered">
            <div class="panel-heading">M-Pesa STK Push (Till)</div>
            <table class="table table-striped">
                <tr><td>Status</td><td>{if $ready}Configured{else}<b class="text-danger">Missing MPESA_* variables</b>{/if}</td></tr>
                <tr><td>Environment</td><td>{$env}</td></tr>
                <tr><td>Shortcode</td><td>{$shortcode}</td></tr>
                <tr><td>Till number</td><td>{$till}</td></tr>
                <tr><td>Transaction type</td><td>{$type}</td></tr>
                <tr><td>Callback URL</td><td style="word-break:break-all">{$callback}</td></tr>
            </table>
            <div class="panel-body text-muted">Credentials are service environment variables, not stored in the database.</div>
        </div>
    </div>
</div>
{include file="sections/footer.tpl"}
