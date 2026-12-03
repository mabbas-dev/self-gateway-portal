<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/config/gateway.php';

$pageTitle = 'Developer Area';
require __DIR__ . '/../layout/header.php';

$gatewayBase = rtrim(gateway_app_url(), '/');
$apiEndpoint = $gatewayBase . '/api/v1/payments';
$statusEndpoint = $gatewayBase . '/api/v1/payments/status';
$publicKey = e((string)($user['public_key'] ?? 'pk_live_xxx'));
$maskedSecret = 'sk_live_••••••••••••••••••••••••';
$callbackConfigured = trim((string)($user['callback_url'] ?? '')) !== '';
$successConfigured = trim((string)($user['success_url'] ?? '')) !== '';

/**
 * @param array<int, string> $langs
 */
$renderSnippetTabs = static function (string $id, array $langs, array $codes): void {
    echo '<div class="snippet-block border border-[#3c3c3c] rounded-xl overflow-hidden bg-[#1e1e1e] shadow-sm" data-snippet-id="' . e($id) . '">';
    echo '<div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 bg-[#252526] border-b border-[#3c3c3c]">';
    echo '<div class="flex flex-wrap gap-1" role="tablist">';
    foreach ($langs as $i => $lang) {
        $active = $i === 0 ? ' bg-white text-slate-900' : ' text-slate-400 hover:text-white';
        echo '<button type="button" class="snippet-tab text-[10px] font-semibold uppercase tracking-wider px-2.5 py-1 rounded-md transition-colors' . $active . '" data-lang="' . e($lang) . '">' . e($lang) . '</button>';
    }
    echo '</div>';
    echo '<button type="button" class="snippet-copy text-[10px] font-medium text-slate-400 hover:text-white px-2 py-1" data-copy-target="' . e($id) . '">Copy</button>';
    echo '</div>';
    foreach ($langs as $i => $lang) {
        $hidden = $i === 0 ? '' : ' hidden';
        $code = $codes[$lang] ?? '';
        $grammar = match (strtolower($lang)) {
            'php' => 'php',
            'node.js' => 'javascript',
            'python' => 'python',
            'curl' => 'bash',
            'c#' => 'csharp',
            default => 'clike',
        };
        echo '<pre class="snippet-pane m-0 p-4 overflow-x-auto text-xs leading-relaxed' . $hidden . '" data-lang-pane="' . e($lang) . '"><code class="language-' . e($grammar) . '">' . e($code) . '</code></pre>';
    }
    echo '</div>';
};

$sampleBody = json_encode([
    'name'            => 'John Doe',
    'email'           => 'customer@example.com',
    'phone'           => '923001234567',
    'amount'          => 1500,
    'client_order_id' => 'ORD9X2K1',
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

$phpSnippet = <<<'PHP'
<?php
$apiUrl    = '{API}';
$publicKey = '{PK}';
$secretKey = 'YOUR_SECRET_KEY';

$body = [
    'name'            => 'John Doe',
    'email'           => 'customer@example.com',
    'phone'           => '923001234567',
    'amount'          => 1500,
    'client_order_id' => 'ORD9X2K1',
];
$jsonBody  = json_encode($body, JSON_UNESCAPED_UNICODE);
$timestamp = (string) time();
$signature = hash_hmac('sha256', $timestamp . '.' . $jsonBody, $secretKey);

$ch = curl_init($apiUrl);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $jsonBody,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'X-Public-Key: ' . $publicKey,
        'X-Timestamp: ' . $timestamp,
        'X-Signature: ' . $signature,
    ],
]);
$response = curl_exec($ch);
$data = json_decode($response, true);
// Redirect customer: header('Location: ' . $data['checkout_url']);
PHP;

$nodeSnippet = <<<'JS'
const crypto = require('crypto');

const apiUrl = '{API}';
const publicKey = '{PK}';
const secretKey = 'YOUR_SECRET_KEY';

const body = {
  name: 'John Doe',
  email: 'customer@example.com',
  phone: '923001234567',
  amount: 1500,
  client_order_id: 'ORD9X2K1',
};
const jsonBody = JSON.stringify(body);
const timestamp = String(Math.floor(Date.now() / 1000));
const signature = crypto
  .createHmac('sha256', secretKey)
  .update(`${timestamp}.${jsonBody}`)
  .digest('hex');

const res = await fetch(apiUrl, {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
    'X-Public-Key': publicKey,
    'X-Timestamp': timestamp,
    'X-Signature': signature,
  },
  body: jsonBody,
});
const data = await res.json();
// res.redirect(data.checkout_url); // Express
JS;

$pythonSnippet = <<<'PY'
import hashlib, hmac, json, time, urllib.request

api_url = "{API}"
public_key = "{PK}"
secret_key = b"YOUR_SECRET_KEY"

body = {
    "name": "John Doe",
    "email": "customer@example.com",
    "phone": "923001234567",
    "amount": 1500,
    "client_order_id": "ORD9X2K1",
}
json_body = json.dumps(body, separators=(",", ":"))
timestamp = str(int(time.time()))
sig = hmac.new(
    secret_key,
    f"{timestamp}.{json_body}".encode(),
    hashlib.sha256,
).hexdigest()

req = urllib.request.Request(
    api_url,
    data=json_body.encode(),
    headers={
        "Content-Type": "application/json",
        "X-Public-Key": public_key,
        "X-Timestamp": timestamp,
        "X-Signature": sig,
    },
    method="POST",
)
with urllib.request.urlopen(req) as resp:
    data = json.loads(resp.read().decode())
    print(data["checkout_url"])
PY;

$curlSnippet = <<<'CURL'
curl -X POST "{API}" \
  -H "Content-Type: application/json" \
  -H "X-Public-Key: {PK}" \
  -H "X-Timestamp: $(date +%s)" \
  -H "X-Signature: SIGNATURE_HEX" \
  -d '{"name":"John Doe","email":"customer@example.com","phone":"923001234567","amount":1500,"client_order_id":"ORD9X2K1"}'
# Signature = HMAC-SHA256(secret, timestamp + '.' + raw_json_body)
CURL;

$csharpSnippet = <<<'CS'
using System.Net.Http;
using System.Security.Cryptography;
using System.Text;
using System.Text.Json;

var apiUrl = "{API}";
var publicKey = "{PK}";
var secretKey = "YOUR_SECRET_KEY";

var body = new {
    name = "John Doe",
    email = "customer@example.com",
    phone = "923001234567",
    amount = 1500,
    client_order_id = "ORD9X2K1"
};
var jsonBody = JsonSerializer.Serialize(body);
var timestamp = DateTimeOffset.UtcNow.ToUnixTimeSeconds().ToString();
using var hmac = new HMACSHA256(Encoding.UTF8.GetBytes(secretKey));
var sig = Convert.ToHexString(hmac.ComputeHash(
    Encoding.UTF8.GetBytes(timestamp + "." + jsonBody))).ToLowerInvariant();

var client = new HttpClient();
client.DefaultRequestHeaders.Add("X-Public-Key", publicKey);
client.DefaultRequestHeaders.Add("X-Timestamp", timestamp);
client.DefaultRequestHeaders.Add("X-Signature", sig);
var response = await client.PostAsync(apiUrl,
    new StringContent(jsonBody, Encoding.UTF8, "application/json"));
CS;

$replaceKeys = static fn (string $s): string => str_replace(
    ['{API}', '{PK}'],
    [$apiEndpoint, (string)($user['public_key'] ?? 'pk_live_xxx')],
    $s
);

$langs = ['cURL', 'PHP', 'Node.js', 'Python', 'C#'];
$codes = [
    'cURL'     => $replaceKeys($curlSnippet),
    'PHP'      => $replaceKeys($phpSnippet),
    'Node.js'  => $replaceKeys($nodeSnippet),
    'Python'   => $replaceKeys($pythonSnippet),
    'C#'       => $replaceKeys($csharpSnippet),
];

$verifyPhp = <<<'PHP'
$rawBody = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_GATEWAY_SIGNATURE'] ?? '';
$expected = hash_hmac('sha256', $rawBody, 'YOUR_SECRET_KEY');
if (!hash_equals($expected, $signature)) {
    http_response_code(401);
    exit('Invalid signature');
}
$payload = json_decode($rawBody, true);
// event, client_order_id, status, amount, ...
PHP;

$statusPhp = <<<'PHP'
$apiUrl    = '{STATUS_API}';
$publicKey = '{PK}';
$secretKey = 'YOUR_SECRET_KEY';

$body = ['client_order_id' => 'ORD9X2K1'];
$jsonBody  = json_encode($body, JSON_UNESCAPED_UNICODE);
$timestamp = (string) time();
$signature = hash_hmac('sha256', $timestamp . '.' . $jsonBody, $secretKey);

$ch = curl_init($apiUrl);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $jsonBody,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'X-Public-Key: ' . $publicKey,
        'X-Timestamp: ' . $timestamp,
        'X-Signature: ' . $signature,
    ],
]);
$response = curl_exec($ch);
$data = json_decode($response, true);
// $data['status'], $data['event'] === 'order.status'
PHP;

$statusCurl = <<<'CURL'
curl -X POST "{STATUS_API}" \
  -H "Content-Type: application/json" \
  -H "X-Public-Key: {PK}" \
  -H "X-Timestamp: TIMESTAMP" \
  -H "X-Signature: SIGNATURE_HEX" \
  -d '{"client_order_id":"ORD9X2K1"}'
# Or: {"basket_id":"GT2612031517556428"} — not both
CURL;

$statusSnippets = [
    'cURL' => str_replace(['{STATUS_API}', '{PK}'], [$statusEndpoint, (string)($user['public_key'] ?? 'pk_live_xxx')], $statusCurl),
    'PHP'  => str_replace(['{STATUS_API}', '{PK}'], [$statusEndpoint, (string)($user['public_key'] ?? 'pk_live_xxx')], $statusPhp),
];

$statusRequestJson = json_encode(['client_order_id' => 'ORD9X2K1'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
?>
<link href="https://cdn.jsdelivr.net/npm/prism-themes@1.9.0/themes/prism-vsc-dark-plus.min.css" rel="stylesheet">
<style>
    .dev-docs pre[class*="language-"],
    .dev-docs pre code[class*="language-"] {
        background: transparent !important;
        text-shadow: none;
    }
    .dev-docs .snippet-block pre,
    .dev-docs .snippet-block code {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
    }
    .dev-docs pre code { color: #d4d4d4; }
    .dev-docs .token.comment,
    .dev-docs .token.prolog,
    .dev-docs .token.doctype,
    .dev-docs .token.cdata { color: #6a9955; }
    .dev-docs .token.punctuation { color: #d4d4d4; }
    .dev-docs .token.property,
    .dev-docs .token.tag,
    .dev-docs .token.boolean,
    .dev-docs .token.number,
    .dev-docs .token.constant,
    .dev-docs .token.symbol { color: #b5cea8; }
    .dev-docs .token.selector,
    .dev-docs .token.attr-name,
    .dev-docs .token.string,
    .dev-docs .token.char,
    .dev-docs .token.builtin { color: #ce9178; }
    .dev-docs .token.operator,
    .dev-docs .token.entity,
    .dev-docs .token.url,
    .dev-docs .token.variable { color: #9cdcfe; }
    .dev-docs .token.atrule,
    .dev-docs .token.attr-value,
    .dev-docs .token.function,
    .dev-docs .token.class-name { color: #dcdcaa; }
    .dev-docs .token.keyword { color: #569cd6; }
    .dev-docs .token.regex,
    .dev-docs .token.important { color: #d16969; }
</style>
<div class="min-h-screen flex bg-white dev-docs">
    <?php require __DIR__ . '/../layout/sidebar.php'; ?>
    <div class="flex-1 flex flex-col min-w-0 bg-[#fcfcfc]">
        <header class="h-16 border-b border-slate-200 bg-white px-4 sm:px-6 flex items-center gap-3 sticky top-0 z-30">
            <button type="button" onclick="toggleSidebar()" class="p-2 rounded-lg text-slate-600 hover:bg-slate-100" aria-label="Menu">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
            </button>
            <div>
                <h1 class="text-sm font-semibold text-slate-900">Developer Area</h1>
                <p class="text-[10px] text-slate-500">Pride Bazar integration — payments, webhooks, redirects</p>
            </div>
        </header>

        <main class="app-main flex flex-col lg:flex-row gap-8 pb-16">
            <nav class="lg:w-52 shrink-0 lg:sticky lg:top-20 self-start space-y-1 text-xs">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 px-2 mb-2">On this page</p>
                <?php
                $anchors = [
                    'overview' => 'A. Overview',
                    'auth' => 'B. Authentication',
                    'create-payment' => 'C. Create payment',
                    'fields' => 'D. Request fields',
                    'responses' => 'E. Responses & errors',
                    'checkout' => 'F. Checkout flow',
                    'webhook' => 'G. Webhook callback',
                    'redirect' => 'H. Browser redirect',
                    'verify' => 'I. Verify signatures',
                    'samples' => 'J. Code samples',
                    'testing' => 'K. Testing checklist',
                    'gateway-confirmation' => 'L. Pride Bazar confirmation',
                    'order-status' => 'M. Order status API',
                ];
                foreach ($anchors as $id => $label): ?>
                    <a href="#<?= e($id) ?>" class="block px-2 py-1.5 rounded-md text-slate-600 hover:bg-slate-100 hover:text-slate-900"><?= e($label) ?></a>
                <?php endforeach; ?>
            </nav>

            <div class="flex-1 min-w-0 space-y-10 text-sm text-slate-700 max-w-3xl">

                <section id="overview" class="scroll-mt-24">
                    <h2 class="text-lg font-semibold text-slate-900">A. Overview</h2>
                    <p class="mt-2 leading-relaxed">Your server calls the <strong>Pride Bazar</strong> API with a signed JSON body. We return a <code class="text-xs bg-slate-100 px-1 rounded">checkout_url</code> — send the customer there to pay on Pride Bazar hosted checkout. Poll live status with <a class="text-blue-600" href="#order-status">Order status API</a>. When payment completes, Pride Bazar POSTs a webhook to your <code class="text-xs bg-slate-100 px-1 rounded">callback_url</code> and can redirect the customer to your success/fail URLs.</p>
                    <dl class="mt-4 grid sm:grid-cols-2 gap-3 text-xs">
                        <div class="rounded-lg border border-slate-200 bg-white p-3">
                            <dt class="text-slate-500 font-medium">Your public key</dt>
                            <dd class="mt-1 font-mono text-[11px] break-all text-slate-900"><?= $publicKey ?></dd>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-white p-3">
                            <dt class="text-slate-500 font-medium">Secret key</dt>
                            <dd class="mt-1 font-mono text-[11px] text-slate-900"><?= e($maskedSecret) ?> <a class="text-blue-600 font-sans" href="<?= portal_url('/settings/api') ?>">View in API Keys</a></dd>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-white p-3 sm:col-span-2">
                            <dt class="text-slate-500 font-medium">API base (this environment)</dt>
                            <dd class="mt-1 font-mono text-[11px] break-all"><?= e($gatewayBase) ?></dd>
                        </div>
                    </dl>
                </section>

                <section id="auth" class="scroll-mt-24">
                    <h2 class="text-lg font-semibold text-slate-900">B. Authentication</h2>
                    <p class="mt-2">Every request must include these headers:</p>
                    <ul class="mt-2 list-disc pl-5 space-y-1 text-xs">
                        <li><code>X-Public-Key</code> — your public key</li>
                        <li><code>X-Timestamp</code> — Unix time (±5 minutes)</li>
                        <li><code>X-Signature</code> — <code>HMAC-SHA256(secret, timestamp + '.' + raw_json_body)</code></li>
                    </ul>
                </section>

                <section id="create-payment" class="scroll-mt-24">
                    <h2 class="text-lg font-semibold text-slate-900">C. Create payment</h2>
                    <p class="mt-2"><span class="inline-flex items-center px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 text-[10px] font-bold uppercase">POST</span> <code class="text-xs font-mono bg-slate-100 px-1.5 py-0.5 rounded ml-1"><?= e($apiEndpoint) ?></code></p>
                    <div class="mt-3 snippet-block border border-[#3c3c3c] rounded-xl overflow-hidden bg-[#1e1e1e] shadow-sm">
                        <div class="px-3 py-2 bg-[#252526] border-b border-[#3c3c3c] text-[10px] text-[#858585]">Request body (JSON)</div>
                        <pre class="m-0 p-4 overflow-x-auto text-xs leading-relaxed"><code class="language-json"><?= e($sampleBody) ?></code></pre>
                    </div>
                    <p class="mt-3 text-xs text-slate-600"><strong>201</strong> example:</p>
                    <div class="mt-2 snippet-block border border-[#3c3c3c] rounded-xl overflow-hidden bg-[#1e1e1e] shadow-sm">
                        <div class="px-3 py-2 bg-[#252526] border-b border-[#3c3c3c] text-[10px] text-[#858585]">201 response</div>
                        <pre class="m-0 p-4 overflow-x-auto text-xs leading-relaxed"><code class="language-json">{
  "checkout_url": "<?= e($gatewayBase) ?>/checkout/…",
  "basket_id": "GT…",
  "client_order_id": "ORD9X2K1",
  "amount": 1500,
  "currency": "PKR",
  "expires_at": "…"
}</code></pre>
                    </div>
                </section>

                <section id="fields" class="scroll-mt-24">
                    <h2 class="text-lg font-semibold text-slate-900">D. Request fields</h2>
                    <div class="mt-3 overflow-x-auto rounded-xl border border-slate-200">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-slate-50 text-slate-600"><tr><th class="px-3 py-2">Field</th><th class="px-3 py-2">Rules</th></tr></thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <tr><td class="px-3 py-2 font-mono">name</td><td class="px-3 py-2">2–100 chars, letters and spaces only</td></tr>
                                <tr><td class="px-3 py-2 font-mono">email</td><td class="px-3 py-2">Valid email</td></tr>
                                <tr><td class="px-3 py-2 font-mono">phone</td><td class="px-3 py-2">Digits only, 7–15 (no <code>+</code>)</td></tr>
                                <tr><td class="px-3 py-2 font-mono">amount</td><td class="px-3 py-2">Min 1 PKR, max 2 decimal places</td></tr>
                                <tr><td class="px-3 py-2 font-mono">client_order_id</td><td class="px-3 py-2">6–10 alphanumeric — unique per merchant (idempotent)</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section id="responses" class="scroll-mt-24">
                    <h2 class="text-lg font-semibold text-slate-900">E. Responses &amp; errors</h2>
                    <p class="mt-1 text-xs text-slate-500">Create-payment and <a class="text-blue-600" href="#order-status">order status</a> share the same auth headers.</p>
                    <ul class="mt-2 space-y-1 text-xs">
                        <li><strong>201</strong> — created; use <code>checkout_url</code></li>
                        <li><strong>200</strong> — existing open order (same <code>client_order_id</code>) or order status payload</li>
                        <li><strong>401</strong> — bad key, signature, or timestamp</li>
                        <li><strong>404</strong> — order not found (status API; no cross-merchant lookup)</li>
                        <li><strong>409</strong> — duplicate <code>client_order_id</code> already completed</li>
                        <li><strong>422</strong> — validation failed</li>
                        <li><strong>429</strong> — rate limit</li>
                        <li><strong>503</strong> — gateway not configured</li>
                    </ul>
                </section>

                <section id="checkout" class="scroll-mt-24">
                    <h2 class="text-lg font-semibold text-slate-900">F. Checkout flow</h2>
                    <ol class="mt-2 list-decimal pl-5 space-y-1 text-xs">
                        <li>Redirect customer to <code>checkout_url</code> (valid ~30 minutes).</li>
                        <li>They complete payment on Pride Bazar hosted checkout.</li>
                        <li>Pride Bazar confirms via <strong>browser return</strong> (fast) and a <strong>server notification</strong> (backup). See <a class="text-blue-600" href="#gateway-confirmation">L. Pride Bazar confirmation</a>.</li>
                        <li>Your <code>callback_url</code> receives the Pride Bazar webhook when payment is verified.</li>
                        <li>Track status in <a class="text-blue-600" href="<?= portal_url('/orders') ?>">Orders</a>.</li>
                    </ol>
                </section>

                <section id="webhook" class="scroll-mt-24">
                    <h2 class="text-lg font-semibold text-slate-900">G. Webhook callback</h2>
                    <?php if (!$callbackConfigured): ?>
                        <p class="mt-2 text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">Set your <code>callback_url</code> via your provider (admin user profile).</p>
                    <?php endif; ?>
                    <p class="mt-2 text-xs">We POST JSON to your callback URL when payment is final. Header <code>X-Gateway-Signature</code> = HMAC-SHA256 of raw body with your secret key. Header <code>X-Gateway-Event: payment.notification</code>.</p>
                    <div class="mt-3 snippet-block border border-[#3c3c3c] rounded-xl overflow-hidden bg-[#1e1e1e] shadow-sm">
                        <div class="px-3 py-2 bg-[#252526] border-b border-[#3c3c3c] text-[10px] text-[#858585]">Webhook body</div>
                        <pre class="m-0 p-4 overflow-x-auto text-xs leading-relaxed"><code class="language-json">{
  "event": "payment.notification",
  "client_order_id": "ORD9X2K1",
  "basket_id": "GT…",
  "amount": "1500",
  "status": "success",
  "transaction_id": "…",
  "err_code": "000",
  "err_msg": "Success"
}</code></pre>
                    </div>
                    <p class="mt-2 text-xs">Return HTTP 2xx. If delivery fails, Pride Bazar retries automatically for <strong>30 minutes</strong> (cron every ~5 min), then stops. Your provider can use <strong>Send merchant callback</strong> on the order to try again.</p>
                </section>

                <section id="redirect" class="scroll-mt-24">
                    <h2 class="text-lg font-semibold text-slate-900">H. Browser redirect</h2>
                    <?php if (!$successConfigured): ?>
                        <p class="mt-2 text-xs text-slate-600">Configure <code>success_url</code> / <code>fail_url</code> for customer redirect after payment.</p>
                    <?php endif; ?>
                    <p class="mt-2 text-xs">GET query params: <code>client_order_id</code>, <code>basket_id</code>, <code>amount</code>, <code>status</code>, <code>transaction_id</code>, <code>err_code</code>, <code>err_msg</code>, <code>signature</code> (HMAC over sorted params).</p>
                </section>

                <section id="verify" class="scroll-mt-24">
                    <h2 class="text-lg font-semibold text-slate-900">I. Verify webhook signature</h2>
                    <div class="mt-3">
                        <?php $renderSnippetTabs('verify-webhook', ['PHP'], ['PHP' => $verifyPhp]); ?>
                    </div>
                </section>

                <section id="samples" class="scroll-mt-24">
                    <h2 class="text-lg font-semibold text-slate-900">J. Code samples — create payment</h2>
                    <p class="mt-1 text-xs text-slate-500">Replace <code>YOUR_SECRET_KEY</code> with your private key from API Keys.</p>
                    <div class="mt-4">
                        <?php $renderSnippetTabs('create-payment', $langs, $codes); ?>
                    </div>
                </section>

                <section id="gateway-confirmation" class="scroll-mt-24">
                    <h2 class="text-lg font-semibold text-slate-900">L. Pride Bazar confirmation</h2>
                    <p class="mt-2 text-xs leading-relaxed">After checkout, Pride Bazar confirms payment on <strong>two channels</strong> (customer return + server notification). We only mark the order paid, call your webhook, and send receipt email when our internal verification passes. If the browser briefly shows failure but the backup notification confirms success, the order is still treated as <strong>paid</strong>.</p>

                    <div class="mt-4 rounded-xl border border-slate-200 bg-white p-4 sm:p-5 shadow-sm overflow-x-auto">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-3">Flow diagram</p>
                        <pre class="mermaid text-xs leading-snug"><?php echo <<<'MERM'
sequenceDiagram
    participant C as Customer
    participant PB as Pride Bazar checkout
    participant GW as Pride Bazar Gateway
    participant You as Your server
    C->>PB: Pay
    par Fast path
        PB->>C: Return to Pride Bazar
        C->>GW: Signed return data
        GW->>GW: Verify signature
        alt Verified
            GW->>You: Webhook once
        else Pending
            GW->>C: Show processing UI
        end
    and Backup
        GW->>GW: Server notification
        GW->>GW: Verify signature
        GW->>You: Webhook if needed
    end
MERM; ?></pre>
                    </div>

                    <div class="mt-5 grid sm:grid-cols-2 gap-4 text-xs">
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4">
                            <p class="font-semibold text-emerald-900">Browser return</p>
                            <p class="mt-1 text-emerald-800/90">Customer returns to Pride Bazar right after payment. Fast UI and an early webhook when verification succeeds.</p>
                        </div>
                        <div class="rounded-xl border border-blue-200 bg-blue-50/50 p-4">
                            <p class="font-semibold text-blue-900">Server notification</p>
                            <p class="mt-1 text-blue-800/90">Automatic backup from Pride Bazar (may arrive shortly after the return). Reconciles edge cases; confirmed success here wins over a failed redirect screen.</p>
                        </div>
                    </div>

                    <p class="mt-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500">What you receive on your webhook (same as section G)</p>
                    <div class="mt-2 snippet-block border border-[#3c3c3c] rounded-xl overflow-hidden bg-[#1e1e1e] shadow-sm">
                        <div class="px-3 py-2 bg-[#252526] border-b border-[#3c3c3c] text-[10px] text-[#858585]">JSON</div>
                        <pre class="m-0 p-4 overflow-x-auto text-xs leading-relaxed"><code class="language-json">{
  "event": "payment.notification",
  "client_order_id": "ORD9X2K1",
  "basket_id": "GT2612031517556428",
  "amount": "1500",
  "status": "success",
  "transaction_id": "…",
  "err_code": "000",
  "err_msg": "Success"
}</code></pre>
                    </div>

                    <p class="mt-4 text-xs text-slate-600">You only verify the <strong>Pride Bazar webhook signature</strong> (<a class="text-blue-600" href="#verify">section I</a>). You do not need acquirer-side verification logic in your app.</p>
                </section>

                <section id="order-status" class="scroll-mt-24">
                    <h2 class="text-lg font-semibold text-slate-900">M. Order status API</h2>
                    <p class="mt-2 text-xs leading-relaxed">Server-to-server lookup for <strong>your</strong> orders only. Same authentication as create payment (<a class="text-blue-600" href="#auth">section B</a>). Use this after checkout, on your thank-you page, or for reconciliation if a webhook was missed.</p>
                    <p class="mt-3"><span class="inline-flex items-center px-2 py-0.5 rounded bg-blue-50 text-blue-800 text-[10px] font-bold uppercase">POST</span> <code class="text-xs font-mono bg-slate-100 px-1.5 py-0.5 rounded ml-1"><?= e($statusEndpoint) ?></code></p>

                    <div class="mt-3 snippet-block border border-[#3c3c3c] rounded-xl overflow-hidden bg-[#1e1e1e] shadow-sm">
                        <div class="px-3 py-2 bg-[#252526] border-b border-[#3c3c3c] text-[10px] text-[#858585]">Request body (one lookup field)</div>
                        <pre class="m-0 p-4 overflow-x-auto text-xs leading-relaxed"><code class="language-json"><?= e($statusRequestJson) ?></code></pre>
                    </div>
                    <p class="mt-2 text-xs text-slate-600">Alternatively send <code class="bg-slate-100 px-1 rounded">basket_id</code> from the create-payment response — never send both in one request.</p>

                    <p class="mt-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500">200 response</p>
                    <div class="mt-2 snippet-block border border-[#3c3c3c] rounded-xl overflow-hidden bg-[#1e1e1e] shadow-sm">
                        <div class="px-3 py-2 bg-[#252526] border-b border-[#3c3c3c] text-[10px] text-[#858585]">JSON</div>
                        <pre class="m-0 p-4 overflow-x-auto text-xs leading-relaxed"><code class="language-json">{
  "event": "order.status",
  "client_order_id": "ORD9X2K1",
  "basket_id": "GT…",
  "amount": "1500",
  "currency": "PKR",
  "status": "success",
  "transaction_id": "…",
  "err_code": "000",
  "err_msg": "Success",
  "merchant_callback_status": "success",
  "created_at": "…",
  "updated_at": "…"
}</code></pre>
                    </div>

                    <p class="mt-3 text-xs text-slate-600"><code>status</code> uses the same values as your webhook (<code>created</code>, <code>pending_gateway</code>, <code>success</code>, <code>failed</code>, <code>cancelled</code>). Only approved merchants; 404 when the order is missing or belongs to another merchant.</p>

                    <h3 class="mt-6 text-sm font-semibold text-slate-900">Code samples — order status</h3>
                    <div class="mt-3">
                        <?php $renderSnippetTabs('order-status', ['cURL', 'PHP'], $statusSnippets); ?>
                    </div>
                </section>

                <section id="testing" class="scroll-mt-24">
                    <h2 class="text-lg font-semibold text-slate-900">K. Testing checklist</h2>
                    <ul class="mt-2 list-disc pl-5 space-y-1 text-xs">
                        <li>Keys from <a href="<?= portal_url('/settings/api') ?>" class="text-blue-600">API Keys</a></li>
                        <li>Use a unique <code>client_order_id</code> per test</li>
                        <li>Open <code>checkout_url</code> within 30 minutes</li>
                        <li>Use a small live amount for an end-to-end check in production</li>
                        <li>Confirm webhook in Orders → View more → Callbacks</li>
                        <li>Call <a class="text-blue-600" href="#order-status">Order status API</a> for the same <code>client_order_id</code></li>
                    </ul>
                </section>
            </div>
        </main>
    </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/prism.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/prism-php.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/prism-javascript.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/prism-python.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/prism-bash.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/prism-csharp.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/prism-json.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/mermaid@10/dist/mermaid.min.js"></script>
<script>
    if (window.mermaid) {
        mermaid.initialize({ startOnLoad: true, theme: 'base', themeVariables: { fontSize: '12px' } });
    }
</script>
<script>
(function () {
    document.querySelectorAll('.snippet-block').forEach(function (block) {
        var tabs = block.querySelectorAll('.snippet-tab');
        var panes = block.querySelectorAll('.snippet-pane');
        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                var lang = tab.getAttribute('data-lang');
                tabs.forEach(function (t) { t.classList.remove('bg-white', 'text-slate-900'); t.classList.add('text-slate-400'); });
                tab.classList.add('bg-white', 'text-slate-900');
                tab.classList.remove('text-slate-400');
                panes.forEach(function (p) {
                    p.classList.toggle('hidden', p.getAttribute('data-lang-pane') !== lang);
                });
                if (window.Prism) Prism.highlightAllUnder(block);
            });
        });
    });
    document.querySelectorAll('.snippet-copy').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var block = btn.closest('.snippet-block');
            var pane = block && block.querySelector('.snippet-pane:not(.hidden)');
            if (!pane) return;
            var text = pane.textContent || '';
            navigator.clipboard.writeText(text).then(function () {
                var o = btn.textContent;
                btn.textContent = 'Copied';
                setTimeout(function () { btn.textContent = o; }, 1500);
            });
        });
    });
    function highlightDevDocs() {
        if (!window.Prism) return;
        document.querySelectorAll('.dev-docs pre code[class*="language-"]').forEach(function (code) {
            window.Prism.highlightElement(code);
        });
    }
    highlightDevDocs();
    window.addEventListener('load', highlightDevDocs);
})();
</script>
<?php require __DIR__ . '/../layout/footer.php'; ?>