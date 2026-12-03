<?php
declare(strict_types=1);

/** @var array<string, mixed> $order */
/** @var string|null $redirectUrl */
/** @var string|null $homeUrl */

$homeUrl = $homeUrl ?? null;
$display = (string)($display ?? '');
if ($display === '') {
    $display = (string)($order['status_normalized'] ?? 'pending_gateway');
    if ($display === 'success' || $display === 'failed') {
        // keep
    } else {
        $display = 'pending';
    }
}
$isSuccess = $display === 'success';
$isFailed = $display === 'failed';
$awaitingIpn = !empty($awaitingIpn);
$pollBasketId = isset($pollBasketId) ? (string)$pollBasketId : '';
$tryAgainUrl = ($isFailed && !empty($homeUrl)) ? (string)$homeUrl : null;
$brandName = trim((string)($order['merchant_brand_name'] ?? ''));
if ($brandName === '') {
    $brandName = trim((string)($order['merchant_name'] ?? 'Merchant'));
}
$amount = (string)($order['amount'] ?? '—');
$currency = (string)($order['transaction_currency'] ?? 'PKR');
$redirectSeconds = 4;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $isSuccess ? 'Payment successful' : 'Payment result' ?> — <?= e($brandName) ?></title>
    <?php if (!empty($redirectUrl) && !$awaitingIpn && ($isSuccess || $isFailed)): ?>
        <meta http-equiv="refresh" content="<?= (int)$redirectSeconds ?>;url=<?= e($redirectUrl) ?>">
    <?php endif; ?>
    <meta name="color-scheme" content="light">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #fafafa;
            --card: #ffffff;
            --border: #e2e8f0;
            --text: #0f172a;
            --muted: #64748b;
            --track: #f1f5f9;
            --accent: #0f172a;
            --ok-bg: #ecfdf5;
            --ok-border: #a7f3d0;
            --ok-icon: #047857;
            --fail-bg: #fef2f2;
            --fail-border: #fecaca;
            --fail-icon: #b91c1c;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: Inter, -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            color: var(--text);
            -webkit-font-smoothing: antialiased;
        }
        .shell { width: 100%; max-width: 420px; }
        .brand-top {
            text-align: center;
            margin-bottom: 16px;
            animation: fadeUp 0.45s ease both;
        }
        .brand-top h1 {
            font-size: 1.5rem;
            font-weight: 700;
            letter-spacing: -0.03em;
            color: var(--text);
            line-height: 1.25;
        }
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06), 0 12px 40px rgba(15, 23, 42, 0.04);
            overflow: hidden;
            animation: fadeUp 0.5s ease 0.05s both;
        }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .hero {
            padding: 28px 24px 20px;
            text-align: center;
            border-bottom: 1px solid var(--border);
        }
        .icon-wrap {
            width: 72px;
            height: 72px;
            margin: 0 auto 16px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--border);
            animation: iconIn 0.35s ease 0.15s both;
        }
        @keyframes iconIn {
            from { opacity: 0; transform: scale(0.88); }
            to { opacity: 1; transform: scale(1); }
        }
        .hero.ok .icon-wrap {
            background: var(--ok-bg);
            border-color: var(--ok-border);
            color: var(--ok-icon);
        }
        .hero.fail .icon-wrap {
            background: var(--fail-bg);
            border-color: var(--fail-border);
            color: var(--fail-icon);
        }
        .icon-wrap svg {
            width: 32px;
            height: 32px;
        }
        .hero h2 {
            font-size: 1.0625rem;
            font-weight: 600;
            letter-spacing: -0.02em;
        }
        .hero p {
            margin-top: 6px;
            font-size: 0.8125rem;
            color: var(--muted);
            line-height: 1.5;
        }
        .body { padding: 20px 24px 24px; }
        .rows { display: grid; gap: 0; }
        .row {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            font-size: 0.8125rem;
            padding: 12px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .row:last-child { border-bottom: 0; }
        .row dt { color: var(--muted); font-weight: 500; }
        .row dd {
            margin: 0;
            font-weight: 600;
            text-align: right;
            word-break: break-all;
            max-width: 55%;
        }
        .row .amount { font-size: 1.0625rem; }
        .redirect-block {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #f1f5f9;
            text-align: center;
        }
        .redirect-block p {
            font-size: 0.8125rem;
            color: var(--muted);
            font-weight: 500;
        }
        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            width: 100%;
            margin-top: 14px;
            padding: 11px 18px;
            border: none;
            border-radius: 10px;
            font-family: inherit;
            font-size: 0.875rem;
            font-weight: 500;
            color: #fff;
            background: var(--accent);
            text-decoration: none;
            cursor: pointer;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
            transition: background 0.15s ease;
        }
        .btn-primary:hover { background: #1e293b; }
        .secure {
            margin-top: 18px;
            text-align: center;
            font-size: 0.625rem;
            font-weight: 600;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #94a3b8;
        }
    </style>
</head>
<body>
<div class="shell">
    <div class="brand-top">
        <h1><?= e($brandName) ?></h1>
    </div>

    <div class="card">
        <div class="hero <?= $isSuccess ? 'ok' : ($isFailed ? 'fail' : '') ?>">
            <div class="icon-wrap" aria-hidden="true">
                <?php if ($isSuccess): ?>
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 13l4 4L19 7"/>
                    </svg>
                <?php else: ?>
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 6 6 18M6 6l12 12"/>
                    </svg>
                <?php endif; ?>
            </div>
            <h2><?= $isSuccess ? 'Payment successful' : ($isFailed ? 'Payment failed' : 'Confirming payment') ?></h2>
            <p><?php if ($isSuccess && $awaitingIpn): ?>Payment approved. Finalizing with the bank — you will be redirected shortly.<?php elseif ($isSuccess): ?>Your transaction has been processed.<?php elseif ($isFailed): ?>Your payment could not be completed.<?php else: ?>Please wait while we confirm your payment.<?php endif; ?></p>
        </div>

        <div class="body">
            <dl class="rows">
                <div class="row">
                    <dt>Amount</dt>
                    <dd class="amount"><?= e($currency) ?> <?= e($amount) ?></dd>
                </div>
                <div class="row">
                    <dt>Order Id</dt>
                    <dd><?= e((string)($order['client_order_id'] ?? '—')) ?></dd>
                </div>
            </dl>

            <?php if (($isSuccess && ($awaitingIpn || !empty($redirectUrl))) || ($isFailed && !empty($redirectUrl))): ?>
                <div class="redirect-block">
                    <p id="redirect-countdown"><?= $awaitingIpn ? 'Preparing your store redirect…' : ('Redirecting to the store in ' . (int)$redirectSeconds . 's …') ?></p>
                    <?php if (!empty($redirectUrl) && !$awaitingIpn): ?>
                        <a class="btn-primary" id="redirect-now" href="<?= e($redirectUrl) ?>">Return to store</a>
                    <?php else: ?>
                        <span class="btn-primary" style="opacity:0.7;pointer-events:none" id="redirect-now">Return to store</span>
                    <?php endif; ?>
                </div>
            <?php elseif ($tryAgainUrl !== null && empty($redirectUrl)): ?>
                <div class="redirect-block">
                    <a class="btn-primary" href="<?= e($tryAgainUrl) ?>">Try again</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <p class="secure">Secured by Pride Bazar</p>
</div>
<?php if ($isSuccess || ($isFailed && !empty($redirectUrl))): ?>
<script>
(function () {
    var redirectUrl = <?= json_encode($redirectUrl ?? '', JSON_UNESCAPED_SLASHES) ?>;
    var awaiting = <?= $awaitingIpn ? 'true' : 'false' ?>;
    var basketId = <?= json_encode($pollBasketId, JSON_UNESCAPED_SLASHES) ?>;
    var seconds = <?= (int)$redirectSeconds ?>;
    var el = document.getElementById('redirect-countdown');
    var btn = document.getElementById('redirect-now');

    function go(url) {
        if (!url) return;
        window.location.href = url;
    }

    function enableButton(url) {
        if (!btn || !url) return;
        btn.style.opacity = '1';
        btn.style.pointerEvents = 'auto';
        if (btn.tagName === 'SPAN') {
            var a = document.createElement('a');
            a.className = btn.className;
            a.id = 'redirect-now';
            a.href = url;
            a.textContent = 'Redirect now';
            btn.replaceWith(a);
            btn = a;
        } else {
            btn.href = url;
        }
    }

    if (!awaiting && redirectUrl) {
        var left = seconds;
        var tick = setInterval(function () {
            left -= 1;
            if (left < 0) {
                clearInterval(tick);
                return;
            }
            if (el) el.textContent = 'Redirecting to the store in ' + left + 's …';
        }, 1000);
        setTimeout(function () {
            clearInterval(tick);
            go(redirectUrl);
        }, seconds * 1000);
        return;
    }

    if (!<?= $isSuccess ? 'true' : 'false' ?> || !awaiting || !basketId) return;

    var polls = 0;
    var maxPolls = 20;
    var pollTimer = setInterval(function () {
        polls += 1;
        fetch('/payment/return/poll?basket_id=' + encodeURIComponent(basketId), { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.status === 'success' && data.redirect_url) {
                    clearInterval(pollTimer);
                    redirectUrl = data.redirect_url;
                    if (el) el.textContent = 'Redirecting to the store in ' + seconds + 's …';
                    enableButton(redirectUrl);
                    var left = seconds;
                    var tick = setInterval(function () {
                        left -= 1;
                        if (left < 0) { clearInterval(tick); return; }
                        if (el) el.textContent = 'Redirecting to the store in ' + left + 's …';
                    }, 1000);
                    setTimeout(function () { clearInterval(tick); go(redirectUrl); }, seconds * 1000);
                } else if (data.status === 'failed') {
                    clearInterval(pollTimer);
                    window.location.reload();
                }
            })
            .catch(function () { /* retry */ });
        if (polls >= maxPolls) {
            clearInterval(pollTimer);
            if (el) el.textContent = 'Still finalizing. Please refresh this page in a moment.';
        }
    }, 1000);
})();
</script>
<?php endif; ?>
</body>
</html>