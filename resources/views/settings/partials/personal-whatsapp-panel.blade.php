<style>
    .personal-wa-page { --wa-ink:#15304c; --wa-muted:#64748b; --wa-line:#dce7ed; --wa-green:#16a765; --wa-green-dark:#078a50; --wa-green-wash:#edfaf3; --wa-orange:#e98110; color:var(--wa-ink); }
    .personal-wa-page .wa-muted { color:var(--wa-muted); }
    .personal-wa-page .wa-connection-card { border:1px solid #ccebd9; border-radius:15px; background:#fff; box-shadow:0 8px 24px rgba(20,90,61,.055); overflow:hidden; }
    .personal-wa-page .wa-connection-top { align-items:center; background:linear-gradient(100deg,#f0fbf5 0%,#fff 68%); border-bottom:1px solid #e0f0e7; display:flex; gap:14px; padding:19px 22px; }
    .personal-wa-page .wa-icon { align-items:center; background:#dff7e9; border:1px solid #c4efd4; border-radius:12px; color:var(--wa-green-dark); display:flex; flex:0 0 44px; height:44px; justify-content:center; font-size:1.25rem; }
    .personal-wa-page .wa-connection-top h2 { font-size:1.04rem; font-weight:750; margin:0; }
    .personal-wa-page .wa-connection-top p { color:var(--wa-muted); font-size:.85rem; margin:.2rem 0 0; }
    .personal-wa-page .wa-badge { border-radius:999px; display:inline-flex; font-size:.72rem; font-weight:750; gap:6px; padding:6px 10px; white-space:nowrap; }
    .personal-wa-page .wa-badge.online { background:#dcf8e8; color:#087b46; }
    .personal-wa-page .wa-badge.offline { background:#fee8e5; color:#bd392f; }
    .personal-wa-page .wa-connection-body { padding:20px 22px 22px; }
    .personal-wa-page .wa-usage { align-items:center; background:#fbfefc; border:1px solid var(--wa-line); border-radius:12px; display:grid; gap:15px; grid-template-columns:minmax(180px,1fr) minmax(220px,1.6fr) auto; margin-bottom:19px; padding:15px 17px; }
    .personal-wa-page .wa-usage-title { font-size:.88rem; font-weight:750; }
    .personal-wa-page .wa-usage-sub { color:var(--wa-muted); font-size:.75rem; margin-top:2px; }
    .personal-wa-page .wa-usage-track { background:#e8edf1; border-radius:8px; height:8px; margin-top:7px; overflow:hidden; }
    .personal-wa-page .wa-usage-track span { background:linear-gradient(90deg,#1ebc72,#0d9957); border-radius:8px; display:block; height:100%; transition:width .25s ease; }
    .personal-wa-page .wa-usage-number { color:var(--wa-ink); font-size:.86rem; font-weight:650; }
    .personal-wa-page .wa-remaining { background:#e5f8ed; border-radius:10px; color:#087b46; min-width:126px; padding:9px 13px; text-align:center; }
    .personal-wa-page .wa-remaining strong { font-size:1.25rem; margin-right:3px; }
    .personal-wa-page .wa-connect-layout { align-items:stretch; display:grid; gap:16px; grid-template-columns:minmax(0,.9fr) minmax(0,1.1fr); }
    .personal-wa-page .wa-connect-box,.personal-wa-page .wa-qr-box { border:1px solid var(--wa-line); border-radius:12px; min-height:120px; padding:17px; }
    .personal-wa-page .wa-connect-box { align-items:center; background:#fff; display:flex; gap:14px; }
    .personal-wa-page .wa-connect-box .wa-icon { background:#1ebc72; border:0; color:#fff; flex-basis:42px; height:42px; }
    .personal-wa-page .wa-connect-title { font-size:.88rem; font-weight:750; margin:0 0 3px; }
    .personal-wa-page .wa-connect-copy { color:var(--wa-muted); font-size:.77rem; line-height:1.45; margin:0; }
    .personal-wa-page .wa-connect-actions { display:flex; flex-wrap:wrap; gap:8px; margin-top:11px; }
    .personal-wa-page .btn-wa-connect { background:var(--wa-green-dark); border:1px solid var(--wa-green-dark); color:#fff; font-size:.8rem; font-weight:700; padding:7px 12px; }
    .personal-wa-page .btn-wa-connect:hover { background:#06713f; color:#fff; }
    .personal-wa-page .wa-qr-box { align-items:center; background:#fbfefc; display:flex; gap:16px; justify-content:center; }
    .personal-wa-page .wa-qr-empty { color:var(--wa-muted); font-size:.82rem; text-align:center; }
    .personal-wa-page #wa-qr { border:1px solid #d7e5dd; border-radius:9px; max-height:172px; max-width:172px; padding:6px; }
    .personal-wa-page .wa-qr-copy { color:var(--wa-muted); font-size:.77rem; max-width:190px; }
    .personal-wa-page .wa-document-editor { background:#fff; border:1px solid var(--wa-line); border-radius:12px; margin-top:16px; padding:16px 17px; }
    .personal-wa-page .wa-document-editor h3 { color:var(--wa-ink); font-size:.9rem; font-weight:760; margin:0; }
    .personal-wa-page .wa-token { background:#eef2ff; border:1px solid #dce3ff; border-radius:999px; color:#4b5a99; display:inline-block; font-size:.7rem; margin:5px 3px 0 0; padding:4px 8px; }
    .personal-wa-page .wa-document-editor textarea { border-color:#d9e2eb; font-size:.82rem; min-height:120px; }
    .personal-wa-page .wa-document-editor .form-check-label { color:#334a62; font-size:.8rem; font-weight:650; }
    .personal-wa-page .wa-section-head { align-items:end; display:flex; justify-content:space-between; margin:27px 0 13px; }
    .personal-wa-page .wa-section-head h2 { color:var(--wa-ink); font-size:1.1rem; font-weight:760; margin:0; }
    .personal-wa-page .wa-event-card { background:#fff; border:1px solid var(--wa-line); border-left:3px solid var(--wa-orange); border-radius:11px; height:100%; overflow:hidden; }
    .personal-wa-page .wa-event-head { align-items:center; background:#fbfcfe; border-bottom:1px solid #e8edf2; display:flex; justify-content:space-between; min-height:54px; padding:11px 14px; }
    .personal-wa-page .wa-event-title { color:var(--wa-ink); font-size:.86rem; font-weight:750; margin:0; }
    .personal-wa-page .wa-event-body { padding:14px; }
    .personal-wa-page .wa-event-body label { color:#334a62; font-size:.77rem; font-weight:700; margin-bottom:6px; }
    .personal-wa-page .wa-event-body textarea,.personal-wa-page .wa-event-body select,.personal-wa-page .wa-event-body input { border-color:#d9e2eb; font-size:.81rem; }
    .personal-wa-page .wa-event-body textarea { min-height:96px; resize:vertical; }
    .personal-wa-page .wa-channel-toggle { align-items:center; background:#f7fafc; border:1px solid #e4ebf1; border-radius:8px; display:flex; gap:8px; margin-top:9px; min-height:38px; padding:7px 9px; }
    .personal-wa-page .wa-channel-toggle .form-check-input { float:none; margin:0; }
    .personal-wa-page .wa-channel-toggle span { color:#42576c; font-size:.75rem; }
    .personal-wa-page .wa-token-help { color:var(--wa-muted); font-size:.73rem; line-height:1.5; margin:0; }
    .personal-wa-page .wa-save-bar { align-items:center; background:linear-gradient(90deg,#fff,#f5f9ff); border:1px solid var(--wa-line); border-radius:12px; display:flex; justify-content:space-between; margin-top:16px; padding:13px 16px; }
    .personal-wa-page .wa-save-bar p { color:var(--wa-muted); font-size:.78rem; margin:0; }
    .personal-wa-page .wa-save-button,
    .personal-wa-page .wa-save-button:focus,
    .personal-wa-page .wa-save-button:active { background:#ed8a0c; border-color:#ed8a0c; color:#fff; font-weight:700; }
    .personal-wa-page .wa-save-button:hover { background:#d87500; border-color:#d87500; color:#fff; }
    .personal-wa-page .wa-alert { border-radius:9px; font-size:.82rem; }
    [data-theme="dark"] .personal-wa-page { --wa-ink:#f1f5f9; --wa-muted:#94a3b8; --wa-line:rgba(255,255,255,.1); --wa-green:#22c55e; --wa-green-dark:#16a34a; --wa-green-wash:rgba(34,197,94,.14); --wa-orange:#f59e0b; color:var(--wa-ink); }
    [data-theme="dark"] .personal-wa-page .wa-connection-card { background:#0f172a; border-color:rgba(34,197,94,.28); box-shadow:0 10px 28px rgba(0,0,0,.35); }
    [data-theme="dark"] .personal-wa-page .wa-connection-top { background:linear-gradient(100deg,rgba(22,167,101,.16) 0%,#1e293b 70%); border-bottom-color:rgba(255,255,255,.08); }
    [data-theme="dark"] .personal-wa-page .wa-connection-top h2,
    [data-theme="dark"] .personal-wa-page .wa-usage-title,
    [data-theme="dark"] .personal-wa-page .wa-connect-title,
    [data-theme="dark"] .personal-wa-page .wa-document-editor h3,
    [data-theme="dark"] .personal-wa-page .wa-section-head h2,
    [data-theme="dark"] .personal-wa-page .wa-event-title { color:#f8fafc; }
    [data-theme="dark"] .personal-wa-page .wa-icon { background:rgba(22,167,101,.18); border-color:rgba(34,197,94,.35); color:#4ade80; }
    [data-theme="dark"] .personal-wa-page .wa-badge.online { background:rgba(34,197,94,.18); border:1px solid rgba(34,197,94,.32); color:#4ade80; }
    [data-theme="dark"] .personal-wa-page .wa-badge.offline { background:rgba(239,68,68,.18); border:1px solid rgba(239,68,68,.35); color:#fca5a5; }
    [data-theme="dark"] .personal-wa-page .wa-usage,
    [data-theme="dark"] .personal-wa-page .wa-connect-box,
    [data-theme="dark"] .personal-wa-page .wa-qr-box,
    [data-theme="dark"] .personal-wa-page .wa-document-editor,
    [data-theme="dark"] .personal-wa-page .wa-channel-toggle { background:#1e293b; border-color:var(--wa-line); }
    [data-theme="dark"] .personal-wa-page .wa-usage-track { background:rgba(255,255,255,.1); }
    [data-theme="dark"] .personal-wa-page .wa-usage-number,
    [data-theme="dark"] .personal-wa-page .wa-document-editor .form-check-label,
    [data-theme="dark"] .personal-wa-page .wa-channel-toggle span { color:#e2e8f0; }
    [data-theme="dark"] .personal-wa-page .wa-remaining { background:rgba(34,197,94,.16); border:1px solid rgba(34,197,94,.3); color:#4ade80; }
    [data-theme="dark"] .personal-wa-page .wa-connect-box .wa-icon { background:#16a34a; border:0; color:#fff; }
    [data-theme="dark"] .personal-wa-page .btn-wa-connect { background:#16a34a; border-color:#16a34a; color:#fff; }
    [data-theme="dark"] .personal-wa-page .btn-wa-connect:hover:not(:disabled),
    [data-theme="dark"] .personal-wa-page .btn-wa-connect:focus { background:#15803d; border-color:#15803d; color:#fff; }
    [data-theme="dark"] .personal-wa-page .btn-wa-connect:disabled { background:#15803d; border-color:#15803d; color:#ecfdf5; opacity:.78; }
    [data-theme="dark"] .personal-wa-page #wa-logout { background:rgba(255,255,255,.04); border-color:rgba(255,255,255,.22); color:#e2e8f0; }
    [data-theme="dark"] .personal-wa-page #wa-logout:hover:not(:disabled) { background:rgba(239,68,68,.18); border-color:rgba(239,68,68,.5); color:#fecaca; }
    [data-theme="dark"] .personal-wa-page #wa-logout:disabled { background:transparent; border-color:rgba(255,255,255,.1); color:#64748b; opacity:.7; }
    [data-theme="dark"] .personal-wa-page #wa-qr { background:#fff; border-color:rgba(255,255,255,.22); }
    [data-theme="dark"] .personal-wa-page .wa-qr-empty strong { color:#e2e8f0; }
    [data-theme="dark"] .personal-wa-page .wa-token { background:rgba(99,102,241,.18); border-color:rgba(129,140,248,.35); color:#c7d2fe; }
    [data-theme="dark"] .personal-wa-page .wa-event-card { background:#0f172a; border-color:var(--wa-line); border-left:3px solid var(--wa-orange); }
    [data-theme="dark"] .personal-wa-page .wa-event-head { background:#1e293b; border-bottom-color:rgba(255,255,255,.08); }
    [data-theme="dark"] .personal-wa-page .wa-event-body label { color:#cbd5e1; }
    [data-theme="dark"] .personal-wa-page .wa-event-body .border-top { border-top-color:var(--wa-line) !important; }
    [data-theme="dark"] .personal-wa-page textarea,
    [data-theme="dark"] .personal-wa-page select,
    [data-theme="dark"] .personal-wa-page input:not([type="checkbox"]) { background-color:#111827; border-color:rgba(255,255,255,.14); color:#f1f5f9; }
    [data-theme="dark"] .personal-wa-page textarea:focus,
    [data-theme="dark"] .personal-wa-page select:focus,
    [data-theme="dark"] .personal-wa-page input:not([type="checkbox"]):focus { background-color:#0f172a; border-color:#f59e0b; color:#f8fafc; box-shadow:0 0 0 .2rem rgba(245,158,11,.2); }
    [data-theme="dark"] .personal-wa-page select option { background:#111827; color:#f1f5f9; }
    [data-theme="dark"] .personal-wa-page .form-check-input:not(:checked) { background-color:#334155; border-color:rgba(255,255,255,.25); }
    [data-theme="dark"] .personal-wa-page .btn-outline-primary { background-color:rgba(245,158,11,.14) !important; border-color:rgba(245,158,11,.55) !important; color:#fbbf24 !important; }
    [data-theme="dark"] .personal-wa-page .btn-outline-primary:hover,
    [data-theme="dark"] .personal-wa-page .btn-outline-primary:focus { background:#f59e0b !important; border-color:#f59e0b !important; color:#fff !important; }
    [data-theme="dark"] .personal-wa-page .alert-success { background:rgba(22,163,74,.16); border-color:rgba(34,197,94,.35); color:#bbf7d0; }
    [data-theme="dark"] .personal-wa-page .alert-info { background:rgba(56,189,248,.14); border-color:rgba(56,189,248,.32); color:#bae6fd; }
    [data-theme="dark"] .personal-wa-page .alert-danger { background:rgba(239,68,68,.16); border-color:rgba(248,113,113,.35); color:#fecaca; }
    [data-theme="dark"] .personal-wa-page code { background:rgba(245,158,11,.14); border-radius:4px; color:#fde68a; padding:1px 5px; }
    [data-theme="dark"] .personal-wa-page .wa-save-bar { background:linear-gradient(90deg,#0f172a,#1e293b); border-color:var(--wa-line); }
    [data-theme="dark"] .personal-wa-page .wa-save-button,
    [data-theme="dark"] .personal-wa-page .wa-save-button:focus,
    [data-theme="dark"] .personal-wa-page .wa-save-button:active { background:#f59e0b; border-color:#f59e0b; color:#fff; }
    [data-theme="dark"] .personal-wa-page .wa-save-button:hover { background:#d97706; border-color:#d97706; color:#fff; }
    @media (max-width: 767.98px) {
        .personal-wa-page .wa-usage { grid-template-columns:1fr; }
        .personal-wa-page .wa-remaining { justify-self:start; }
        .personal-wa-page .wa-connect-layout { grid-template-columns:1fr; }
        .personal-wa-page .wa-section-head { align-items:flex-start; flex-direction:column; gap:4px; }
        .personal-wa-page .wa-save-bar { align-items:flex-start; flex-direction:column; gap:10px; }
    }
</style>

@php
    $usage = \App\Services\PersonalWhatsAppQuota::usage((int) $personal->branch_id);
    $sentToday = (int) ($usage['sent'] ?? 0);
    $remainingToday = (int) ($usage['remaining'] ?? 100);
    $usedPercent = min(100, (int) round(($sentToday / 100) * 100));
    $bridgeOnline = (bool) ($status['bridge_online'] ?? false);
    $connected = (bool) ($status['connected'] ?? false);
    $connectedPhoneDigits = preg_replace('/\D+/', '', (string) ($status['phone'] ?? $personal->connected_phone ?? ''));
    $connectedPhoneLabel = $connectedPhoneDigits !== '' ? '+' . $connectedPhoneDigits : null;
@endphp
<div class="personal-wa-page">
    @if(session('success'))
        <div class="alert alert-success wa-alert" role="status">{{ session('success') }}</div>
    @endif

    <section class="wa-connection-card" aria-labelledby="personal-wa-connection-heading">
        <div class="wa-connection-top">
            <span class="wa-icon" aria-hidden="true"><i class="bi bi-whatsapp"></i></span>
            <div class="flex-grow-1">
                <h2 id="personal-wa-connection-heading">Personal WhatsApp</h2>
                <p id="wa-connected-number">{{ $connected ? ($connectedPhoneLabel ? 'Connected number: ' . $connectedPhoneLabel . ' · ' : '') . 'Personal WhatsApp sends up to 100 messages per day.' : 'Scan the QR code to link your phone. Personal WhatsApp sends up to 100 messages per day.' }}</p>
            </div>
            <span id="wa-state" class="wa-badge {{ $connected ? 'online' : 'offline' }}" aria-live="polite">
                <i class="bi {{ $connected ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill' }}"></i>
                {{ $connected ? 'Connected' : ($bridgeOnline ? 'Disconnected' : 'Bridge Offline') }}
            </span>
        </div>
        <div class="wa-connection-body">
            <div class="wa-usage" aria-label="Personal WhatsApp daily usage">
                <div>
                    <div class="wa-usage-title"><i class="bi bi-chat-dots me-1 text-success"></i>Daily message usage</div>
                    <div class="wa-usage-sub"><i class="bi bi-clock me-1"></i>Resets {{ $usage['resets_at'] ?? 'at midnight UTC' }}</div>
                </div>
                <div>
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <span class="wa-usage-number"><strong>{{ $sentToday }} of 100</strong> sent today</span>
                        <span class="wa-usage-sub">{{ $usedPercent }}% used</span>
                    </div>
                    <div class="wa-usage-track" role="progressbar" aria-valuenow="{{ $sentToday }}" aria-valuemin="0" aria-valuemax="100" aria-label="Daily message limit used">
                        <span style="width:{{ $usedPercent }}%"></span>
                    </div>
                </div>
                <div class="wa-remaining"><strong>{{ $remainingToday }}</strong> remaining</div>
            </div>

            <div class="wa-connect-layout">
                <section class="wa-connect-box" aria-label="Connect Personal WhatsApp">
                    <span class="wa-icon" aria-hidden="true"><i class="bi bi-whatsapp"></i></span>
                    <div class="flex-grow-1">
                        <p class="wa-connect-title">Send via Personal WhatsApp</p>
                        <p class="wa-connect-copy" id="wa-connect-copy">{{ $connected ? 'Your Personal WhatsApp account is linked.' : ($bridgeOnline ? 'Connect and scan the QR code using WhatsApp > Linked devices.' : 'The local WhatsApp bridge is offline. Start it, then try connecting again.') }}</p>
                        <div class="wa-connect-actions">
                            <button type="button" class="btn btn-wa-connect" id="wa-connect" @disabled($connected)><i class="bi {{ $connected ? 'bi-check-circle-fill' : 'bi-qr-code-scan' }} me-1"></i>{{ $connected ? 'Connected' : 'Connect / show QR' }}</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="wa-logout" {{ $connected ? '' : 'disabled' }}>Disconnect</button>
                        </div>
                    </div>
                </section>
                <section class="wa-qr-box" aria-label="WhatsApp QR code">
                    <div class="wa-qr-empty" id="wa-qr-empty">Click <strong>Connect / show QR</strong> to display the link code here.</div>
                    <img id="wa-qr" style="display:none" alt="Scan this QR code with WhatsApp on your phone">
                    <div class="wa-qr-copy" id="wa-qr-copy" style="display:none">On your phone, open WhatsApp > Linked devices > Link a device.</div>
                </section>
            </div>
            <section class="wa-document-editor" aria-labelledby="wa-document-template-heading">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                    <div>
                        <h3 id="wa-document-template-heading">Invoice / Policy document message template</h3>
                        <p class="wa-muted small mb-0 mt-1">Personal WhatsApp uses this message when sending a document with its PDF.</p>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="wa-document-enabled" name="document_enabled" value="1" @checked($personal->document_enabled ?? true)>
                        <label class="form-check-label" for="wa-document-enabled">Enabled</label>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-1 mb-2" aria-label="Available message placeholders">
                    @foreach(['{Firm_Name}', '{Transaction_Type}', '{Invoice_Amount}', '{Transaction_Balance}', '{Invoice_No}', '{Customer_Name}'] as $token)
                        <span class="wa-token">{{ $token }}</span>
                    @endforeach
                </div>
                <label class="visually-hidden" for="wa-document-message">Invoice and policy document message</label>
                <textarea class="form-control" id="wa-document-message" name="message_template" maxlength="4000">{{ $personal->templateText() }}</textarea>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
                    <span class="wa-muted small">Templates are saved for Personal WhatsApp document sends.</span>
                    <button type="button" class="btn btn-sm wa-save-button" id="wa-document-save"><i class="bi bi-check2 me-1"></i>Save document template</button>
                </div>
            </section>
            <div id="wa-request-error" class="alert alert-danger wa-alert mt-3 mb-0" role="alert" style="display:none"></div>
        </div>
    </section>

    <form method="POST" action="{{ route('whatsapp.automations.save') }}" class="mt-4">
        @csrf
        <div class="wa-section-head">
            <div><h2>Notification templates</h2><div class="wa-muted small mt-1">Choose the event, message text, and channels that should send it.</div></div>
            <span class="wa-muted small">Meta sends require an approved template</span>
        </div>

        <div class="row g-3">
            @foreach(\App\Models\WhatsappEventAutomation::EVENTS as $key => $label)
                @php($row = $rules[$key])
                <div class="col-12 col-xl-6">
                    <article class="wa-event-card">
                        <header class="wa-event-head">
                            <h3 class="wa-event-title">{{ $label }}</h3>
                            <label class="form-check form-switch mb-0" aria-label="Enable {{ $label }}">
                                <input class="form-check-input" type="checkbox" name="events[{{ $key }}][enabled]" value="1" @checked($row->is_enabled)>
                            </label>
                        </header>
                        <div class="wa-event-body">
                            <div class="row g-3">
                                <div class="col-12">
                                    @if($key === 'policy_created')
                                        <div class="alert alert-success wa-alert mb-2"><i class="bi bi-file-earmark-pdf me-1"></i>This event message is sent with the policy PDF attached. The Personal WhatsApp document switch above must be enabled.</div>
                                    @endif
                                    <div class="d-flex justify-content-between align-items-center gap-2"><label for="wa-personal-{{ $key }}">Personal WhatsApp message</label><button type="button" class="btn btn-sm btn-outline-primary" data-create-meta-template="{{ $key }}">Create Meta template from this</button></div>
                                    <textarea class="form-control" id="wa-personal-{{ $key }}" rows="5" name="events[{{ $key }}][personal_template]">{{ $row->personal_template ?: \App\Models\WhatsappEventAutomation::defaults($key)[0] }}</textarea>
                                    <label class="wa-channel-toggle" for="wa-personal-enabled-{{ $key }}">
                                        <input class="form-check-input" id="wa-personal-enabled-{{ $key }}" type="checkbox" name="events[{{ $key }}][personal_enabled]" value="1" @checked($row->personal_enabled)>
                                        <span>Send through Personal WhatsApp</span>
                                    </label>
                                </div>
                                <div class="col-12">
                                    <label for="wa-meta-{{ $key }}">Approved Meta template</label>
                                    <select class="form-select wa-event-meta-template" id="wa-meta-{{ $key }}" name="events[{{ $key }}][meta_template_name]">
                                        <option value="">Select an approved template</option>
                                        @foreach($templates as $tpl)
                                            <option value="{{ $tpl->name }}" @selected($row->meta_template_name === $tpl->name)>{{ $tpl->name }} Â· {{ $tpl->language }}</option>
                                        @endforeach
                                    </select>
                                    <label class="wa-channel-toggle" for="wa-meta-enabled-{{ $key }}">
                                        <input class="form-check-input" id="wa-meta-enabled-{{ $key }}" type="checkbox" name="events[{{ $key }}][meta_enabled]" value="1" @checked($row->meta_enabled)>
                                        <span>Send through Meta WhatsApp</span>
                                    </label>
                                </div>
                                @if(in_array($key, ['followup_created', 'meeting_created'], true))
                                    <div class="col-12 border-top pt-3 mt-1">
                                        <div class="alert alert-info wa-alert mb-2"><i class="bi bi-people me-1"></i>Separate message for the assigned staff/sub-agent and active admins. Each recipient gets their own name and the client/lead details.</div>
                                        <div class="d-flex justify-content-between align-items-center gap-2"><label for="wa-staff-{{ $key }}">Staff, sub-agent and admin Personal WhatsApp message</label><button type="button" class="btn btn-sm btn-outline-primary" data-create-meta-template="{{ $key }}" data-template-audience="staff">Create team Meta template from this</button></div>
                                        <textarea class="form-control" id="wa-staff-{{ $key }}" rows="6" name="events[{{ $key }}][staff_template]">{{ $row->staff_template ?: \App\Models\WhatsappEventAutomation::teamDefaults($key)[0] }}</textarea>
                                        <label for="wa-meta-staff-{{ $key }}" class="mt-3">Approved Meta template for staff, sub-agents and admins</label>
                                        <select class="form-select wa-event-meta-template" id="wa-meta-staff-{{ $key }}" name="events[{{ $key }}][meta_staff_template_name]">
                                            <option value="">Select an approved team template</option>
                                            @foreach($templates as $tpl)
                                                <option value="{{ $tpl->name }}" @selected($row->meta_staff_template_name === $tpl->name)>{{ $tpl->name }} · {{ $tpl->language }}</option>
                                            @endforeach
                                        </select>
                                        <p class="wa-token-help mt-2 mb-0">Team fields: @foreach(\App\Models\WhatsappEventAutomation::teamPlaceholders($key) as $placeholder)<code>{!! e($placeholder) !!}</code>@if(!$loop->last), @endif @endforeach</p>
                                    </div>
                                @endif
                                <div class="col-12"><p class="wa-token-help mb-0">Available fields: @foreach(\App\Models\WhatsappEventAutomation::placeholders($key) as $placeholder)<code>{!! e($placeholder) !!}</code>@if(!$loop->last), @endif @endforeach @if($key === 'policy_created') Policy-created Meta templates need a Document header to attach the PDF.@endif</p></div>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
        <div class="wa-save-bar">
            <p>Changes apply to matching CRM events. Disabled events do not send messages. Birthday, anniversary, and policy expiry checks run after the first successful staff/admin login each India day. Expiry reminders cover 10 through 1 days remaining. No WhatsApp scheduler cron is required.</p>
            <button class="btn wa-save-button"><i class="bi bi-check2-circle me-1"></i>Save notification templates</button>
        </div>
    </form>
</div>

<script>
(() => {
    const connectButton = document.getElementById('wa-connect');
    const logoutButton = document.getElementById('wa-logout');
    const badge = document.getElementById('wa-state');
    const qr = document.getElementById('wa-qr');
    const qrEmpty = document.getElementById('wa-qr-empty');
    const qrCopy = document.getElementById('wa-qr-copy');
    const errorBox = document.getElementById('wa-request-error');
    const connectCopy = document.getElementById('wa-connect-copy');
    const connectedNumber = document.getElementById('wa-connected-number');
    const endpoint = @json(route('whatsapp.automations.personal'));
    const csrf = @json(csrf_token());
    let statusPoll = null;
    let statusPollBusy = false;

    // Match the ERP QR flow: session initialization can take longer on shared
    // hosting, so do not abort the connect request after a short 20 seconds.
    async function sendAction(action, extra = {}, timeoutMs = 120000) {
        errorBox.style.display = 'none';
        const controller = new AbortController();
        const timeout = window.setTimeout(() => controller.abort(), timeoutMs);
        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
                body: JSON.stringify({action, ...extra}),
                signal: controller.signal
            });
            let payload = {};
            try { payload = await response.json(); } catch (_) {}
            if (!response.ok || payload.status === false || payload.success === false) throw new Error(payload.message || 'WhatsApp connection request failed.');
            return payload;
        } catch (error) {
            if (error.name === 'AbortError') throw new Error('The WhatsApp bridge did not respond in time. Start the Node bridge on the live server, then try again.');
            throw error;
        } finally {
            window.clearTimeout(timeout);
        }
    }

    function setStateBadge(online, label) {
        if (!badge) return;
        badge.className = `wa-badge ${online ? 'online' : 'offline'}`;
        badge.innerHTML = `<i class="bi ${online ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill'}"></i> ${label}`;
    }

    function showQrImage(image) {
        qr.src = image.startsWith('data:') ? image : `data:image/png;base64,${image}`;
        qr.style.display = 'block';
        qrEmpty.style.display = 'none';
        qrCopy.style.display = 'block';
    }

    function stopConnectionPoll() {
        if (statusPoll) {
            window.clearInterval(statusPoll);
            statusPoll = null;
        }
    }

    function pollConnectionStatus(initialHasQr = false) {
        stopConnectionPoll();
        let attempts = 0;
        let hasRenderedQr = initialHasQr;
        statusPoll = window.setInterval(async () => {
            if (statusPollBusy) return;
            attempts++;
            statusPollBusy = true;
            try {
                // Like the ERP product, initialize once and then only read the
                // bridge status. Re-initializing while Baileys is reconnecting
                // can close its socket before the QR arrives.
                const response = await sendAction('status', {}, 15000);
                const data = response.data || response;

                if (data.connected) {
                    stopConnectionPoll();
                    setStateBadge(true, 'Connected');
                    connectButton.dataset.connected = '1';
                    connectButton.disabled = true;
                    connectButton.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>Connected';
                    const phone = String(data.connected_phone || data.phone || '').replace(/\D/g, '');
                    connectedNumber.textContent = `${phone ? `Connected number: +${phone} · ` : ''}Personal WhatsApp sends up to 100 messages per day.`;
                    connectCopy.textContent = 'Your Personal WhatsApp account is linked.';
                    qr.removeAttribute('src');
                    qr.style.display = 'none';
                    qrCopy.style.display = 'none';
                    qrEmpty.textContent = 'This WhatsApp account is connected.';
                    qrEmpty.style.display = 'block';
                    logoutButton.disabled = false;
                } else if (data.qr) {
                    hasRenderedQr = true;
                    showQrImage(data.qr);
                    setStateBadge(true, 'QR ready');
                } else if (data.state === 'error' || data.state === 'bridgeOffline' || (data.state === 'disconnected' && !hasRenderedQr && attempts >= 3)) {
                    stopConnectionPoll();
                    const message = data.message || 'Could not generate WhatsApp QR. Click Connect / show QR to try again.';
                    errorBox.textContent = message;
                    errorBox.style.display = 'block';
                    qrEmpty.textContent = message;
                    qrEmpty.style.display = 'block';
                    setStateBadge(false, data.state === 'bridgeOffline' ? 'Bridge Offline' : 'Disconnected');
                } else if (!hasRenderedQr && attempts >= 10) {
                    stopConnectionPoll();
                    const message = 'QR code is taking too long. Click Connect / show QR to try again.';
                    errorBox.textContent = message;
                    errorBox.style.display = 'block';
                    qrEmpty.textContent = message;
                    qrEmpty.style.display = 'block';
                    setStateBadge(false, 'Disconnected');
                }
            } catch (error) {
                if (!hasRenderedQr && attempts >= 5) {
                    stopConnectionPoll();
                    errorBox.textContent = error.message || 'Could not load WhatsApp QR code.';
                    errorBox.style.display = 'block';
                    setStateBadge(false, 'Connection error');
                }
            } finally {
                statusPollBusy = false;
            }
            if (attempts >= 40 && statusPoll) {
                stopConnectionPoll();
                qr.removeAttribute('src');
                qr.style.display = 'none';
                qrCopy.style.display = 'none';
                qrEmpty.textContent = 'QR code expired. Click Connect / show QR to generate a new code.';
                qrEmpty.style.display = 'block';
                setStateBadge(false, 'QR expired');
            }
        }, 3000);
    }

    document.querySelector('button[data-bs-target="#personal-whatsapp"]')?.addEventListener('hidden.bs.tab', stopConnectionPoll);
    window.addEventListener('beforeunload', stopConnectionPoll);

    connectButton?.addEventListener('click', async () => {
        stopConnectionPoll();
        connectButton.disabled = true;
        connectButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Connecting...';
        setStateBadge(false, 'Connecting');
        errorBox.style.display = 'none';
        try {
            const data = await sendAction('connect', {}, 120000);
            const image = data.qr || data.live?.qr || null;
            if (image) {
                showQrImage(image);
            } else {
                qr.removeAttribute('src');
                qr.style.display = 'none';
                qrEmpty.textContent = data.connected || data.live?.connected ? 'This WhatsApp account is already connected.' : (data.message || 'Generating WhatsApp QR code... please wait.');
                qrEmpty.style.display = 'block';
                qrCopy.style.display = 'none';
            }
            const isConnected = Boolean(data.connected || data.live?.connected);
            if (isConnected) {
                const phone = String(data.phone || data.live?.phone || data.connected_phone || '').replace(/\D/g, '');
                connectedNumber.textContent = `${phone ? `Connected number: +${phone} · ` : ''}Personal WhatsApp sends up to 100 messages per day.`;
                connectButton.dataset.connected = '1';
                connectButton.disabled = true;
                connectButton.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>Connected';
            } else {
                connectedNumber.textContent = 'Scan the QR code to link your phone. Personal WhatsApp sends up to 100 messages per day.';
            }
            setStateBadge(isConnected || Boolean(image), isConnected ? 'Connected' : (image ? 'QR ready' : (data.message || 'Waiting for QR')));
            connectCopy.textContent = isConnected ? 'Your Personal WhatsApp account is linked.' : 'Scan this QR from WhatsApp > Linked devices.';
            logoutButton.disabled = !isConnected;
            // The bridge may return before Baileys has produced the QR. Keep
            // polling like the ERP product even when the initial payload has no QR.
            if (!isConnected) pollConnectionStatus(Boolean(image));
        } catch (error) {
            errorBox.textContent = error.message || 'Could not connect Personal WhatsApp.';
            errorBox.style.display = 'block';
            setStateBadge(false, 'Connection error');
            qrEmpty.textContent = errorBox.textContent;
            qrEmpty.style.display = 'block';
            qr.style.display = 'none';
            qrCopy.style.display = 'none';
        } finally {
            if (connectButton.dataset.connected !== '1') {
                connectButton.disabled = false;
                connectButton.innerHTML = '<i class="bi bi-qr-code-scan me-1"></i>Connect / show QR';
            }
        }
    });

    logoutButton?.addEventListener('click', async () => {
        logoutButton.disabled = true;
        try {
            await sendAction('logout');
            if (statusPoll) window.clearInterval(statusPoll);
            statusPoll = null;
            window.location.reload();
        } catch (error) {
            errorBox.textContent = error.message || 'Could not disconnect WhatsApp.';
            errorBox.style.display = 'block';
            logoutButton.disabled = false;
        }
    });

    document.getElementById('wa-document-save')?.addEventListener('click', async (event) => {
        const button = event.currentTarget;
        button.disabled = true;
        errorBox.style.display = 'none';
        const originalText = button.innerHTML;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Saving...';
        try {
            await sendAction('save_template', {
                message_template: document.getElementById('wa-document-message').value,
                document_enabled: document.getElementById('wa-document-enabled').checked ? 1 : 0
            });
            button.innerHTML = '<i class="bi bi-check2-circle me-1"></i>Saved';
            window.setTimeout(() => { button.innerHTML = originalText; }, 1800);
        } catch (error) {
            errorBox.textContent = error.message || 'Could not save the Personal WhatsApp template.';
            errorBox.style.display = 'block';
            button.innerHTML = originalText;
        } finally {
            button.disabled = false;
        }
    });

    document.querySelectorAll('[data-create-meta-template]').forEach((button) => {
        button.addEventListener('click', () => {
            const eventKey = button.dataset.createMetaTemplate;
            const audience = button.dataset.templateAudience || 'client';
            const body = document.getElementById(`wa-${audience === 'staff' ? 'staff' : 'personal'}-${eventKey}`)?.value
                || (eventKey === 'policy_created' ? document.getElementById('wa-document-message')?.value : '');
            const mainTab = document.querySelector('button[data-bs-target="#whatsapp-configure"]');
            const templateTab = document.getElementById('wa-templates-tab');
            mainTab?.click();
            window.setTimeout(() => {
                templateTab?.click();
                const details = document.getElementById('wa-meta-template-create-form')?.closest('details');
                if (details) details.open = true;
                const nameField = document.getElementById('wa-meta-template-name');
                const bodyField = document.getElementById('wa-meta-template-body');
                const documentHeader = document.getElementById('wa-meta-document-header');
                const categoryField = document.getElementById('wa-meta-template-category');
                const baseName = `riskon_${eventKey}${audience === 'staff' ? '_team' : ''}`;
                const existingNames = Array.from(document.querySelectorAll('.wa-event-meta-template option')).map((o) => o.value);
                let suggestedName = baseName;
                if (existingNames.includes(suggestedName)) {
                    let version = 2;
                    while (existingNames.includes(`${baseName}_v${version}`)) version += 1;
                    suggestedName = `${baseName}_v${version}`;
                }
                if (nameField) nameField.value = suggestedName;
                if (bodyField && body) bodyField.value = body;
                if (documentHeader) documentHeader.checked = eventKey === 'policy_created';
                if (categoryField) categoryField.value = ['birthday', 'anniversary'].includes(eventKey) ? 'MARKETING' : 'UTILITY';
                details?.scrollIntoView({behavior:'smooth', block:'start'});
            }, 180);
        });
    });
})();
</script>
