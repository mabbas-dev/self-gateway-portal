<?php
declare(strict_types=1);

/** @var array<string, string> $formParams */
/** @var string $postUrl */
/** @var string|null $shopUrl */

$visualSteps = 5;
$shopUrl = $shopUrl ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Redirecting to payment gateway</title>
    <meta name="color-scheme" content="light">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #fcfcfc;
            --card: #ffffff;
            --border: #e2e8f0;
            --text: #0f172a;
            --muted: #64748b;
            --accent: #0f172a;
            --track: #f1f5f9;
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
        .shell { width: 100%; max-width: 400px; }
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06), 0 12px 40px rgba(15, 23, 42, 0.04);
            padding: 32px 28px 28px;
            text-align: center;
        }
        h1 {
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--text);
            letter-spacing: -0.02em;
            line-height: 1.4;
        }
        .sub {
            margin-top: 8px;
            font-size: 0.8125rem;
            color: var(--muted);
            line-height: 1.5;
        }
        .count-wrap {
            margin: 28px auto 8px;
            position: relative;
            width: 112px;
            height: 112px;
        }
        .count-ring {
            transform: rotate(-90deg);
            width: 112px;
            height: 112px;
        }
        .count-ring circle.track { fill: none; stroke: var(--track); stroke-width: 5; }
        .count-ring circle.progress {
            fill: none;
            stroke: var(--accent);
            stroke-width: 5;
            stroke-linecap: round;
            stroke-dasharray: 283;
            stroke-dashoffset: 0;
            transition: stroke-dashoffset 0.22s ease-out;
        }
        .count-num {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            color: var(--text);
        }
        .count-label {
            font-size: 0.75rem;
            color: var(--muted);
            font-weight: 500;
        }
        .progress-line {
            margin-top: 24px;
            height: 4px;
            border-radius: 999px;
            background: var(--track);
            overflow: hidden;
        }
        .progress-line > span {
            display: block;
            height: 100%;
            width: 0%;
            background: var(--accent);
            border-radius: 999px;
            transition: width 0.22s ease-out;
        }
        .shop-back {
            text-align: center;
            margin-top: 18px;
        }
        .back-shop {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 18px;
            font-size: 0.8125rem;
            font-weight: 500;
            color: var(--text);
            text-decoration: none;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 10px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        .back-shop:hover {
            background: var(--track);
        }
    </style>
</head>
<body>
<div class="shell">
    <div class="card">
        <h1>Redirecting to Payment Gateway</h1>
        <p class="sub">Please wait while we connect you to a secure payment page.</p>

        <div class="count-wrap" aria-live="polite">
            <svg class="count-ring" viewBox="0 0 100 100" aria-hidden="true">
                <circle class="track" cx="50" cy="50" r="45"></circle>
                <circle class="progress" id="ringProgress" cx="50" cy="50" r="45"></circle>
            </svg>
            <div class="count-num" id="countdown"><?= (int)$visualSteps ?></div>
        </div>
        <p class="count-label" id="countLabel">Please wait…</p>

        <div class="progress-line" aria-hidden="true"><span id="barProgress"></span></div>
    </div>

    <?php require __DIR__ . '/back-shop.php'; ?>
</div>

<form id="payfastForm" action="<?= e($postUrl) ?>" method="post" class="hidden">
    <?php foreach ($formParams as $key => $value): ?>
        <input type="hidden" name="<?= e($key) ?>" value="<?= e((string)$value) ?>">
    <?php endforeach; ?>
</form>

<script>
(function () {
    var total = <?= (int)$visualSteps ?>;
    var step = total;
    var countdownEl = document.getElementById('countdown');
    var labelEl = document.getElementById('countLabel');
    var barEl = document.getElementById('barProgress');
    var ringEl = document.getElementById('ringProgress');
    var form = document.getElementById('payfastForm');
    var circumference = 283;
    var submitted = false;
    var visualIntervalMs = 220;

    function ringAt(progress) {
        var p = Math.min(1, Math.max(0, progress));
        ringEl.style.strokeDashoffset = String(circumference * (1 - p));
        barEl.style.width = (p * 100) + '%';
    }

    function submitForm() {
        if (submitted || !form) return;
        submitted = true;
        countdownEl.textContent = '…';
        labelEl.textContent = 'Opening payment gateway…';
        form.submit();
    }

    function visualTick() {
        if (submitted) return;
        countdownEl.textContent = String(step);
        ringAt((total - step) / total);
        step -= 1;
        if (step >= 1) {
            setTimeout(visualTick, visualIntervalMs);
        }
    }

    ringAt(0);
    labelEl.textContent = 'Connecting securely to payment gateway…';
    visualTick();
    submitForm();
})();
</script>
<noscript>
    <p style="text-align:center;font-family:system-ui;padding:24px;color:#b91c1c">JavaScript is required for secure redirect. Please enable it and reload.</p>
</noscript>
</body>
</html>