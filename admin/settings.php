<?php
include '_layout_top.php';
require_once '../includes/ozow_client.php';
ozowEnsureTables($pdo);
verify_csrf();

$defaultProviders = [
    'airtime' => [
        'provider_name' => 'SIMcloud',
        'api_base_url' => 'https://simcloud.co.za/api/airtime.php',
        'api_username' => '',
        'api_key' => 'YOUR_SIMCLOUD_BEARER_TOKEN',
        'mode' => 'mock',
        'status' => 'active',
    ],
    'data' => [
        'provider_name' => 'SIMcloud',
        'api_base_url' => 'https://simcloud.co.za/api/data.php',
        'api_username' => '',
        'api_key' => 'YOUR_SIMCLOUD_BEARER_TOKEN',
        'mode' => 'mock',
        'status' => 'active',
    ],
    'sms' => [
        'provider_name' => 'SIMcloud',
        'api_base_url' => 'https://simcloud.co.za/api/sms.php',
        'api_username' => '',
        'api_key' => 'YOUR_SIMCLOUD_BEARER_TOKEN',
        'mode' => 'mock',
        'status' => 'active',
    ],
    'network_lookup' => [
        'provider_name' => 'SIMcloud',
        'api_base_url' => 'https://simcloud.co.za/api/network.php',
        'api_username' => '',
        'api_key' => 'YOUR_SIMCLOUD_BEARER_TOKEN',
        'mode' => 'mock',
        'status' => 'active',
    ],
    'electricity' => [
        'provider_name' => 'MockEskomXMLVend',
        'api_base_url' => 'mock://xmlvend',
        'api_username' => '',
        'api_key' => '',
        'mode' => 'mock',
        'status' => 'active',
    ],
    'dstv' => [
        'provider_name' => 'MockDStvProvider',
        'api_base_url' => 'mock://dstv',
        'api_username' => '',
        'api_key' => '',
        'mode' => 'mock',
        'status' => 'active',
    ],
];

function ensureProviderRow(PDO $pdo, string $serviceType, array $defaults): void
{
    $stmt = $pdo->prepare('SELECT id FROM provider_settings WHERE service_type = ? LIMIT 1');
    $stmt->execute([$serviceType]);
    if (!$stmt->fetch()) {
        $insert = $pdo->prepare('INSERT INTO provider_settings (provider_name, service_type, api_base_url, api_username, api_key, mode, status) VALUES (?,?,?,?,?,?,?)');
        $insert->execute([
            $defaults['provider_name'],
            $serviceType,
            $defaults['api_base_url'],
            $defaults['api_username'],
            $defaults['api_key'],
            $defaults['mode'],
            $defaults['status'],
        ]);
    }
}

foreach ($defaultProviders as $serviceType => $defaults) {
    ensureProviderRow($pdo, $serviceType, $defaults);
}

$messages = [];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_provider') {
        $id = (int)($_POST['id'] ?? 0);
        $providerName = clean($_POST['provider_name'] ?? '');
        $serviceType = clean($_POST['service_type'] ?? '');
        $apiBaseUrl = clean($_POST['api_base_url'] ?? '');
        $apiUsername = clean($_POST['api_username'] ?? '');
        $apiKey = trim((string)($_POST['api_key'] ?? ''));
        $mode = $_POST['mode'] ?? 'mock';
        $status = $_POST['status'] ?? 'active';

        if ($id <= 0 || $providerName === '' || $serviceType === '') {
            $errors[] = 'Provider name and service type are required.';
        } elseif (!in_array($mode, ['mock', 'sandbox', 'live'], true) || !in_array($status, ['active', 'inactive'], true)) {
            $errors[] = 'Invalid mode or status selected.';
        } else {
            $current = $pdo->prepare('SELECT api_key FROM provider_settings WHERE id = ?');
            $current->execute([$id]);
            $existing = $current->fetch();
            if (!$existing) {
                $errors[] = 'Provider setting was not found.';
            } else {
                // Leaving the secret blank keeps the existing API key/token/password safely unchanged.
                $finalApiKey = $apiKey !== '' ? $apiKey : (string)$existing['api_key'];

                $update = $pdo->prepare('UPDATE provider_settings SET provider_name=?, service_type=?, api_base_url=?, api_username=?, api_key=?, mode=?, status=? WHERE id=?');
                $update->execute([$providerName, $serviceType, $apiBaseUrl, $apiUsername, $finalApiKey, $mode, $status, $id]);
                $messages[] = ucfirst(str_replace('_', ' ', $serviceType)) . ' API settings updated successfully.';
            }
        }
    }

    if ($action === 'save_system') {
        $allowed = ['app_name', 'company_name', 'support_email', 'platform_mode', 'sms_price_per_credit', 'ozow_enabled', 'ozow_mode', 'ozow_site_code', 'ozow_private_key', 'ozow_api_key', 'ozow_endpoint', 'ozow_bank_reference_prefix'];
        foreach ($allowed as $key) {
            $value = trim((string)($_POST[$key] ?? ''));
            $stmt = $pdo->prepare('UPDATE system_settings SET setting_value = ? WHERE setting_key = ?');
            $stmt->execute([$value, $key]);
            if ($stmt->rowCount() === 0) {
                $insert = $pdo->prepare('INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?)');
                $insert->execute([$key, $value]);
            }
        }
        $messages[] = 'System settings updated successfully.';
    }
}

$providers = $pdo->query("SELECT * FROM provider_settings ORDER BY FIELD(service_type,'airtime','data','sms','network_lookup','electricity','dstv'), service_type, id")->fetchAll();
$systemRows = $pdo->query('SELECT setting_key, setting_value FROM system_settings ORDER BY setting_key')->fetchAll();
$systemSettings = [];
foreach ($systemRows as $row) {
    $systemSettings[$row['setting_key']] = $row['setting_value'];
}

function secretPreview($value): string
{
    $value = (string)$value;
    if ($value === '') return 'Not set';
    if (strlen($value) <= 8) return str_repeat('•', strlen($value));
    return substr($value, 0, 4) . str_repeat('•', max(4, strlen($value) - 8)) . substr($value, -4);
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold mb-1">API & System Settings</h2>
        <p class="text-muted mb-0">Update SIMcloud, Freepaid, SMS, network lookup, Ozow wallet top-up and other provider credentials used by the whole system.</p>
    </div>
    <a href="api-logs.php" class="btn btn-outline-primary rounded-pill"><i class="bi bi-code-square me-2"></i>View API Logs</a>
</div>

<?php foreach ($messages as $msg): ?>
    <div class="alert alert-success rounded-4 shadow-sm"><?= e($msg) ?></div>
<?php endforeach; ?>
<?php foreach ($errors as $err): ?>
    <div class="alert alert-danger rounded-4 shadow-sm"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="alert alert-info rounded-4 border-0 shadow-sm">
    <strong>Important:</strong> To go live, set the relevant service to <strong>Live</strong>, choose the provider name, paste the real token/password in the secret field, and save. Leaving the secret field blank keeps the existing saved credential.
</div>

<div class="row g-4">
    <div class="col-12 col-xl-8">
        <div class="row g-4">
            <?php foreach ($providers as $p): ?>
                <?php
                    $serviceLabel = ucwords(str_replace('_', ' ', $p['service_type']));
                    $isSimcloud = strtolower((string)$p['provider_name']) === 'simcloud';
                    $isLiveReady = strtolower((string)$p['mode']) === 'live' && !empty($p['api_key']);
                ?>
                <div class="col-12 col-lg-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                                <div>
                                    <span class="badge text-bg-light border mb-2"><?= e($serviceLabel) ?></span>
                                    <h5 class="fw-bold mb-0"><?= e($p['provider_name']) ?></h5>
                                    <small class="text-muted">Secret: <?= e(secretPreview($p['api_key'] ?? '')) ?></small>
                                </div>
                                <span class="badge <?= $isLiveReady ? 'bg-success' : 'bg-warning text-dark' ?> rounded-pill">
                                    <?= $isLiveReady ? 'Live Ready' : e(ucfirst($p['mode'])) ?>
                                </span>
                            </div>

                            <form method="post" class="api-settings-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="save_provider">
                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                <input type="hidden" name="service_type" value="<?= e($p['service_type']) ?>">

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Provider Name</label>
                                    <select name="provider_name" class="form-select rounded-3">
                                        <?php foreach (['SIMcloud', 'Freepaid', 'MockMobileProvider', 'MockEskomXMLVend', 'MockDStvProvider'] as $providerOption): ?>
                                            <option value="<?= e($providerOption) ?>" <?= $p['provider_name'] === $providerOption ? 'selected' : '' ?>><?= e($providerOption) ?></option>
                                        <?php endforeach; ?>
                                        <?php if (!in_array($p['provider_name'], ['SIMcloud', 'Freepaid', 'MockMobileProvider', 'MockEskomXMLVend', 'MockDStvProvider'], true)): ?>
                                            <option value="<?= e($p['provider_name']) ?>" selected><?= e($p['provider_name']) ?></option>
                                        <?php endif; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">API Base URL</label>
                                    <input type="text" name="api_base_url" value="<?= e($p['api_base_url']) ?>" class="form-control rounded-3" placeholder="https://simcloud.co.za/api/airtime.php">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">API Username / User Number</label>
                                    <input type="text" name="api_username" value="<?= e($p['api_username']) ?>" class="form-control rounded-3" placeholder="Required for Freepaid, optional for SIMcloud">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">API Token / Password / Secret</label>
                                    <input type="password" name="api_key" value="" class="form-control rounded-3" autocomplete="new-password" placeholder="Leave blank to keep existing secret">
                                    <small class="text-muted"><?= $isSimcloud ? 'SIMcloud uses a Bearer token here.' : 'Freepaid uses the account password/API password here.' ?></small>
                                </div>

                                <div class="row g-3">
                                    <div class="col-6">
                                        <label class="form-label fw-semibold">Mode</label>
                                        <select name="mode" class="form-select rounded-3">
                                            <?php foreach (['mock', 'sandbox', 'live'] as $mode): ?>
                                                <option value="<?= e($mode) ?>" <?= $p['mode'] === $mode ? 'selected' : '' ?>><?= e(ucfirst($mode)) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label fw-semibold">Status</label>
                                        <select name="status" class="form-select rounded-3">
                                            <?php foreach (['active', 'inactive'] as $status): ?>
                                                <option value="<?= e($status) ?>" <?= $p['status'] === $status ? 'selected' : '' ?>><?= e(ucfirst($status)) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <button class="btn btn-primary w-100 rounded-pill mt-4" type="submit">
                                    <i class="bi bi-save me-2"></i>Save <?= e($serviceLabel) ?> Settings
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">System Settings</h5>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="save_system">
                    <?php foreach (['app_name' => 'App Name', 'company_name' => 'Company Name', 'support_email' => 'Support Email', 'platform_mode' => 'Platform Mode', 'sms_price_per_credit' => 'SMS Price Per Credit'] as $key => $label): ?>
                        <div class="mb-3">
                            <label class="form-label fw-semibold"><?= e($label) ?></label>
                            <input type="text" name="<?= e($key) ?>" value="<?= e($systemSettings[$key] ?? '') ?>" class="form-control rounded-3">
                        </div>
                    <?php endforeach; ?>

                    <hr class="my-4">
                    <h6 class="fw-bold mb-3"><i class="bi bi-bank me-2"></i>Ozow Wallet Top-up</h6>

                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Ozow Enabled</label>
                            <select name="ozow_enabled" class="form-select rounded-3">
                                <option value="1" <?= ($systemSettings['ozow_enabled'] ?? '1') === '1' ? 'selected' : '' ?>>Enabled</option>
                                <option value="0" <?= ($systemSettings['ozow_enabled'] ?? '1') === '0' ? 'selected' : '' ?>>Disabled</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Ozow Mode</label>
                            <select name="ozow_mode" class="form-select rounded-3">
                                <option value="sandbox" <?= ($systemSettings['ozow_mode'] ?? 'sandbox') === 'sandbox' ? 'selected' : '' ?>>Sandbox / Test</option>
                                <option value="live" <?= ($systemSettings['ozow_mode'] ?? 'sandbox') === 'live' ? 'selected' : '' ?>>Live</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3 mt-3">
                        <label class="form-label fw-semibold">Ozow Endpoint</label>
                        <input type="text" name="ozow_endpoint" value="<?= e($systemSettings['ozow_endpoint'] ?? 'https://pay.ozow.com/') ?>" class="form-control rounded-3">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ozow Site Code</label>
                        <input type="text" name="ozow_site_code" value="<?= e($systemSettings['ozow_site_code'] ?? 'SANDBOX_SITE_CODE') ?>" class="form-control rounded-3" placeholder="Paste sandbox Site Code">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ozow Private Key</label>
                        <input type="text" name="ozow_private_key" value="<?= e($systemSettings['ozow_private_key'] ?? 'SANDBOX_PRIVATE_KEY') ?>" class="form-control rounded-3" placeholder="Paste sandbox Private Key">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ozow API Key</label>
                        <input type="text" name="ozow_api_key" value="<?= e($systemSettings['ozow_api_key'] ?? 'SANDBOX_API_KEY') ?>" class="form-control rounded-3" placeholder="Paste sandbox API Key">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Bank Reference Prefix</label>
                        <input type="text" name="ozow_bank_reference_prefix" value="<?= e($systemSettings['ozow_bank_reference_prefix'] ?? 'LULAVEND') ?>" class="form-control rounded-3">
                    </div>
                    <button class="btn btn-dark w-100 rounded-pill" type="submit"><i class="bi bi-save me-2"></i>Save System Settings</button>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Recommended Live Setup</h5>
                <div class="small text-muted">
                    <p><strong>SIMcloud:</strong> Airtime, Data, SMS and Network Lookup should use the SIMcloud endpoint for each service and your Bearer token in the secret field.</p>
                    <p><strong>Freepaid:</strong> Airtime/Data can use the Freepaid SOAP endpoint. Put your Freepaid user number in username and password in the secret field.</p>
                    <p><strong>Ozow:</strong> Wallet top-ups are set to Sandbox by default. Add your Ozow sandbox Site Code, Private Key and API Key under System Settings, then test from the customer wallet.</p>
                    <p class="mb-0"><strong>Mock mode:</strong> Keeps the system testable without charging real airtime/data/SMS.</p>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include '_layout_bottom.php'; ?>
