<?php
declare(strict_types=1);

/** @var string $title */
/** @var string $message */
/** @var string $variant neutral|warning|error|info */
/** @var string|null $shopUrl */

$shopUrl = $shopUrl ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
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
            --icon-bg: #f1f5f9;
            --icon-fg: #0f172a;
        }
        body.v-warning {
            --icon-bg: #fff7ed;
            --icon-fg: #c2410c;
        }
        body.v-error {
            --icon-bg: #fef2f2;
            --icon-fg: #b91c1c;
        }
        body.v-neutral {
            --icon-bg: #f8fafc;
            --icon-fg: #475569;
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
            margin-top: 10px;
            font-size: 0.8125rem;
            color: var(--muted);
            line-height: 1.55;
            max-width: 32ch;
            margin-left: auto;
            margin-right: auto;
        }
        .icon-wrap {
            margin: 26px auto 6px;
            width: 112px;
            height: 112px;
            border-radius: 50%;
            background: var(--icon-bg);
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .icon-wrap svg {
            width: 48px;
            height: 48px;
            color: var(--icon-fg);
        }
        .pill {
            display: inline-block;
            margin-top: 22px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--muted);
            background: var(--track);
            border: 1px solid var(--border);
            padding: 6px 12px;
            border-radius: 999px;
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
<body class="v-<?= e($variant) ?>">
<div class="shell">
    <div class="card" role="alert">
        <div class="icon-wrap" aria-hidden="true">
            <?php if ($variant === 'warning'): ?>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/>
                <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>
                <path d="m2 2 20 20"/>
            </svg>
            <?php elseif ($variant === 'error'): ?>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 9v4"/><path d="M12 17h.01"/>
                <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
            </svg>
            <?php elseif ($variant === 'neutral'): ?>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
                <path d="M8 11h6"/>
            </svg>
            <?php else: ?>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"/>
                <path d="M12 16v-4"/><path d="M12 8h.01"/>
            </svg>
            <?php endif; ?>
        </div>

        <h1><?= e($title) ?></h1>
        <p class="sub"><?= e($message) ?></p>
    </div>

    <?php require __DIR__ . '/back-shop.php'; ?>
</div>
</body>
</html>