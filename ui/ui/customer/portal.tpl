<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$_title} - {$_c['CompanyName']}</title>
<link rel="shortcut icon" href="{$app_url}/ui/ui/images/logo.png" type="image/x-icon">
{literal}
<style>
:root{--bg:#070b14;--card:#0e1626;--line:#1c2b45;--cyan:#00e5ff;--mag:#ff2bd6;--text:#e6f1ff;--mute:#7e93b2}
*{box-sizing:border-box;margin:0;padding:0}
body{min-height:100vh;background:radial-gradient(1200px 600px at 50% -10%,#10294d 0,transparent 60%),var(--bg);color:var(--text);font-family:"Segoe UI",system-ui,-apple-system,Roboto,sans-serif;padding:32px 16px 48px}
body:before{content:"";position:fixed;inset:0;background-image:linear-gradient(var(--line) 1px,transparent 1px),linear-gradient(90deg,var(--line) 1px,transparent 1px);background-size:48px 48px;opacity:.18;pointer-events:none;mask-image:radial-gradient(circle at 50% 0,#000,transparent 70%);-webkit-mask-image:radial-gradient(circle at 50% 0,#000,transparent 70%)}
.wrap{position:relative;max-width:1080px;margin:0 auto}
header{text-align:center;margin-bottom:36px}
.brand{font-size:14px;letter-spacing:.35em;text-transform:uppercase;color:var(--cyan);text-shadow:0 0 12px var(--cyan)}
h1{font-size:clamp(28px,5vw,44px);margin:10px 0 8px;font-weight:800;background:linear-gradient(90deg,var(--cyan),var(--mag));-webkit-background-clip:text;background-clip:text;color:transparent}
.sub{color:var(--mute)}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:18px}
.card{position:relative;background:linear-gradient(180deg,#101b30,var(--card));border:1px solid var(--line);border-radius:16px;padding:26px 20px;text-align:center;transition:.2s;display:flex;flex-direction:column;gap:14px}
.card:hover{transform:translateY(-4px);border-color:var(--cyan);box-shadow:0 0 24px rgba(0,229,255,.25)}
.card.pop{border-color:var(--mag);box-shadow:0 0 28px rgba(255,43,214,.3)}
.tag{position:absolute;top:-11px;left:50%;transform:translateX(-50%);background:var(--mag);color:#fff;font-size:11px;font-weight:700;letter-spacing:.12em;padding:3px 12px;border-radius:99px}
.name{font-size:15px;color:var(--mute);text-transform:uppercase;letter-spacing:.14em}
.price{font-size:46px;font-weight:800;line-height:1}
.price small{display:block;font-size:13px;font-weight:600;color:var(--cyan);letter-spacing:.2em;margin-bottom:6px}
.feat{color:var(--mute);font-size:14px;min-height:20px}
.feat b{color:var(--text)}
.btn{margin-top:auto;display:block;padding:12px;border-radius:10px;font-weight:700;text-decoration:none;color:#001018;background:linear-gradient(90deg,var(--cyan),#5bffd0);transition:.2s}
.btn:hover{box-shadow:0 0 18px var(--cyan)}
.pop .btn{background:linear-gradient(90deg,var(--mag),#ff7a59);color:#fff}
.pop .btn:hover{box-shadow:0 0 18px var(--mag)}
.empty{grid-column:1/-1;text-align:center;color:var(--mute);padding:40px;border:1px dashed var(--line);border-radius:16px}
footer{margin-top:34px;text-align:center;color:var(--mute);font-size:14px}
footer a{color:var(--cyan);text-decoration:none}
footer a:hover{text-decoration:underline}
</style>
{/literal}
</head>
<body>
<div class="wrap">
    <header>
        <div class="brand">{$_c['CompanyName']}</div>
        <h1>{Lang::T('Get Online')}</h1>
        <p class="sub">{Lang::T('Pick a package, pay, and you are connected.')}</p>
    </header>
    <div class="grid">
        {foreach $items as $k => $i}
            <div class="card{if $k == $popular} pop{/if}">
                {if $k == $popular}<span class="tag">{Lang::T('POPULAR')}</span>{/if}
                <div class="name">{$i.name}</div>
                <div class="price"><small>{$currency}</small>{$i.price}</div>
                <div class="feat">{if $i.speed}<b>{$i.speed}</b>{/if}{if $i.speed && $i.data} &middot; {/if}{if $i.data}<b>{$i.data}</b>{/if}</div>
                <a class="btn" href="{$buy_url}">{Lang::T('Connect')}</a>
            </div>
        {foreachelse}
            <div class="empty">{Lang::T('No packages available yet.')}</div>
        {/foreach}
    </div>
    <footer><a href="{$login_url}">{Lang::T('Login')}</a> &nbsp;&bull;&nbsp; <a href="{$register_url}">{Lang::T('Register')}</a></footer>
</div>
</body>
</html>
