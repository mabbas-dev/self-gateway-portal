<?php
declare(strict_types=1);

use App\ReturnVisitorCapture;

if (!function_exists('order_has_return_visitor')) {
    function order_has_return_visitor(array $order): bool
    {
        return !empty($order['return_visitor_ip']) || ReturnVisitorCapture::decodeOrderMeta($order) !== null;
    }
}

if (!function_exists('return_visitor_payload_json')) {
    function return_visitor_payload_json(array $order): string
    {
        $meta = ReturnVisitorCapture::decodeOrderMeta($order) ?? [];
        $primary = ReturnVisitorCapture::primaryVisitFromOrder($order) ?? [];
        $payload = [
            'ip'           => (string)($order['return_visitor_ip'] ?? $primary['ip'] ?? ''),
            'country_code' => (string)($order['return_visitor_country_code'] ?? ($primary['geo']['countryCode'] ?? '')),
            'captured_at'  => (string)($order['return_visitor_captured_at'] ?? $primary['captured_at'] ?? ''),
            'meta'         => $meta,
            'visits'       => is_array($meta['visits'] ?? null) ? $meta['visits'] : null,
            'primary'      => $primary,
        ];

        return json_encode($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE)
            ?: '{}';
    }
}

if (!function_exists('render_return_visitor_chip')) {
    function render_return_visitor_chip(array $order): void
    {
        if (!order_has_return_visitor($order)) {
            echo '<span class="text-slate-400">—</span>';

            return;
        }

        $code = (string)($order['return_visitor_country_code'] ?? '');
        $flag = ReturnVisitorCapture::countryFlag($code !== '' ? $code : null);
        $ip = (string)($order['return_visitor_ip'] ?? '');
        $json = return_visitor_payload_json($order);
        ?>
        <div class="inline-flex items-center gap-1.5">
            <span class="text-base leading-none" title="<?= $code !== '' ? e($code) : 'Unknown region' ?>"><?= $flag ?></span>
            <?php if ($ip !== ''): ?>
                <span class="font-mono text-[10px] text-slate-500 hidden sm:inline max-w-[88px] truncate" title="<?= e($ip) ?>"><?= e($ip) ?></span>
            <?php endif; ?>
            <button type="button"
                    class="return-visitor-eye p-1 rounded-md text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition-colors"
                    title="View browser &amp; location"
                    data-visitor="<?= e($json) ?>"
                    onclick="openReturnVisitorModal(this)"
                    aria-label="View checkout visitor details">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                </svg>
            </button>
        </div>
        <?php
    }
}

if (!function_exists('render_return_visitor_visit_block')) {
    function render_return_visitor_visit_block(string $heading, array $visit): void
    {
        $geo = is_array($visit['geo'] ?? null) ? $visit['geo'] : [];
        $code = (string)($geo['countryCode'] ?? '');

        $row = static function (string $label, mixed $val): void {
            $empty = $val === null || $val === '';
            echo '<div class="min-w-0"><dt class="text-[10px] uppercase tracking-wider text-slate-500">' . e($label) . '</dt>';
            echo '<dd class="mt-0.5 text-xs font-medium text-slate-900 break-all">';
            echo $empty ? '<span class="text-slate-400 font-normal">—</span>' : e((string)$val);
            echo '</dd></div>';
        };
        ?>
        <section class="rounded-lg border border-slate-100 bg-slate-50/50 p-4 mb-3 last:mb-0">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-600 mb-3 flex items-center gap-2">
                <span class="text-base"><?= ReturnVisitorCapture::countryFlag($code !== '' ? $code : null) ?></span>
                <?= e($heading) ?>
            </p>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <?php
                $row('IP address', $visit['ip'] ?? null);
                $row('Captured at', $visit['captured_at'] ?? null);
                $row('Country', ($geo['country'] ?? '') !== '' ? ($geo['country'] ?? '') . ($code !== '' ? " ($code)" : '') : ($code !== '' ? $code : null));
                $row('City', $geo['city'] ?? null);
                $row('Region', $geo['region'] ?? null);
                $row('Browser', trim(($visit['browser'] ?? '') . ' ' . ($visit['browser_version'] ?? '')));
                $row('Operating system', $visit['os'] ?? null);
                $row('Device', ucfirst((string)($visit['device_type'] ?? 'unknown')));
                $row('Accept language', $visit['accept_language'] ?? null);
                $row('Referer', $visit['referer'] ?? null);
                $row('User agent', $visit['user_agent'] ?? null);
                ?>
            </dl>
        </section>
        <?php
    }
}

if (!function_exists('render_return_visitor_detail')) {
    function render_return_visitor_detail(array $order): void
    {
        if (!order_has_return_visitor($order)) {
            echo '<p class="text-xs text-slate-500">No data yet. Saved when the customer opens the <strong>checkout</strong> link (<code class="font-mono text-[10px]">/checkout/…</code>) and PayFast redirect starts — even if they close payment without paying.</p>';

            return;
        }

        $meta = ReturnVisitorCapture::decodeOrderMeta($order) ?? [];
        $visits = is_array($meta['visits'] ?? null) ? $meta['visits'] : null;

        if ($visits !== null) {
            if (!empty($visits['checkout']) && is_array($visits['checkout'])) {
                render_return_visitor_visit_block('Checkout open (payment redirect)', $visits['checkout']);

                return;
            }
            if (!empty($visits['return']) && is_array($visits['return'])) {
                render_return_visitor_visit_block('Checkout visit (legacy)', $visits['return']);

                return;
            }
        }

        $primary = ReturnVisitorCapture::primaryVisitFromOrder($order);
        if ($primary !== null) {
            render_return_visitor_visit_block('Customer visit', $primary);
        }
    }
}