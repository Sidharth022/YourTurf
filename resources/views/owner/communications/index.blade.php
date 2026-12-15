@extends('layouts.dashboard')

@section('title', 'Email & WhatsApp Communications')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Communications</li></ol></nav>
            <h1 class="h3 mb-0">Email (SMTP) &amp; WhatsApp Cloud API</h1>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs" role="tablist">
                <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabEmail" type="button"><i class="bi bi-envelope me-1"></i>Email (SMTP / Gmail)</button></li>
                <li class="nav-item">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabWhatsapp" type="button">
                        <i class="bi bi-whatsapp text-success me-1"></i>WhatsApp Cloud API
                        @unless ($whatsappAllowed)
                            <span class="badge bg-dark ms-1">Pro ₹1,999</span>
                        @endunless
                    </button>
                </li>
            </ul>
        </div>
        <div class="card-body p-4">
            <div class="tab-content">
                <!-- EMAIL TAB -->
                <div class="tab-pane fade show active" id="tabEmail">
                    <form method="POST" action="{{ route('owner.communications.smtp') }}" class="mb-4 pb-4 border-bottom">
                        @csrf
                        @method('PUT')
                        <div class="row g-3 small" style="max-width:850px;">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Provider</label>
                                <select name="email_provider" class="form-select">
                                    @foreach (['Gmail SMTP', 'Custom SMTP', 'SES / Mailgun'] as $prov)
                                        <option value="{{ $prov }}" @selected($commSetting->email_provider === $prov)>{{ $prov }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-5"><label class="form-label fw-semibold">SMTP Host *</label><input type="text" name="smtp_host" class="form-control" value="{{ $commSetting->smtp_host }}" required></div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Port / Encryption *</label>
                                <div class="input-group">
                                    <input type="number" name="smtp_port" class="form-control" value="{{ $commSetting->smtp_port }}" required>
                                    <select name="smtp_encryption" class="form-select">
                                        @foreach (['tls', 'ssl', 'none'] as $enc)
                                            <option value="{{ $enc }}" @selected($commSetting->smtp_encryption === $enc)>{{ strtoupper($enc) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4"><label class="form-label fw-semibold">From Email / Username</label><input type="email" name="from_email" class="form-control" value="{{ $commSetting->from_email }}"></div>
                            <div class="col-md-4"><label class="form-label fw-semibold">SMTP Username</label><input type="text" name="smtp_username" class="form-control" value="{{ $commSetting->smtp_username }}"></div>
                            <div class="col-md-4"><label class="form-label fw-semibold">App Password (Encrypted)</label><input type="password" name="smtp_password" class="form-control" placeholder="{{ $commSetting->smtp_password ? 'Saved (leave blank to keep)' : 'Enter app password' }}"></div>
                            <div class="col-12 d-flex flex-wrap gap-2">
                                <button type="submit" class="btn btn-primary btn-sm">Save SMTP Config</button>
                            </div>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('owner.communications.test-email') }}" class="mb-4 pb-4 border-bottom">
                        @csrf
                        <div class="row g-2 align-items-end small" style="max-width:520px;">
                            <div class="col-8"><label class="form-label fw-semibold">Send Test Email To</label><input type="email" name="test_email" class="form-control form-control-sm" value="{{ $owner->email }}"></div>
                            <div class="col-4"><button type="submit" class="btn btn-outline-primary btn-sm w-100">Send Test Email</button></div>
                        </div>
                    </form>

                    <h6 class="fw-bold mb-2">Email Notification Templates</h6>
                    <div class="table-responsive mb-4">
                        <table class="table table-turfsaas mb-0 align-middle">
                            <thead><tr><th>Template Name</th><th>Subject Line</th><th>Status</th><th>Action</th></tr></thead>
                            <tbody>
                                @foreach ($emailTemplates as $tpl)
                                    <tr>
                                        <td class="fw-semibold">{{ $tpl->name }}</td>
                                        <td class="small">{{ $tpl->subject }}</td>
                                        <td><span class="badge badge-{{ $tpl->is_active ? 'active' : 'draft' }}">{{ $tpl->is_active ? 'Active' : 'Inactive' }}</span></td>
                                        <td><button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#tplModal{{ $tpl->id }}">Edit</button></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <h6 class="fw-bold mb-2">Recent Email Delivery Logs</h6>
                    <div class="table-responsive">
                        <table class="table table-turfsaas mb-0 align-middle">
                            <thead><tr><th>Recipient</th><th>Template</th><th>Status</th><th>Timestamp (24h)</th></tr></thead>
                            <tbody>
                                @forelse ($emailLogs as $log)
                                    <tr>
                                        <td>{{ $log->recipient }}</td>
                                        <td>{{ $log->template_name }}</td>
                                        <td><span class="badge badge-paid">{{ ucfirst($log->status) }}</span></td>
                                        <td class="small text-muted">{{ $log->sent_at?->format('d M Y, H:i') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-3">No email logs yet. Click <strong>Send Test Email</strong> above to test.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- WHATSAPP TAB -->
                <div class="tab-pane fade" id="tabWhatsapp">
                    @if (! $whatsappAllowed)
                        <div class="alert alert-warning d-flex justify-content-between align-items-center">
                            <div>
                                <strong>Pro Scale Module Locked:</strong> Automated WhatsApp Cloud API notifications are included in the <strong>Pro Scale (₹1,999/mo)</strong> plan.
                            </div>
                            <a href="{{ route('owner.subscription.index') }}" class="btn btn-dark btn-sm">Upgrade Plan</a>
                        </div>
                    @else
                        <form method="POST" action="{{ route('owner.communications.whatsapp') }}" class="mb-4 pb-4 border-bottom">
                            @csrf
                            @method('PUT')
                            <div class="row g-3 small" style="max-width:850px;">
                                <div class="col-md-6"><label class="form-label fw-semibold">Phone Number ID *</label><input type="text" name="whatsapp_phone_number_id" class="form-control" value="{{ $commSetting->whatsapp_phone_number_id }}" required></div>
                                <div class="col-md-6"><label class="form-label fw-semibold">WhatsApp Business Account ID *</label><input type="text" name="whatsapp_waba_id" class="form-control" value="{{ $commSetting->whatsapp_waba_id }}" required></div>
                                <div class="col-md-6"><label class="form-label fw-semibold">Permanent Access Token</label><input type="password" name="whatsapp_access_token" class="form-control" placeholder="{{ $commSetting->whatsapp_access_token ? 'Saved (leave blank to keep)' : 'EAAG...' }}"></div>
                                <div class="col-md-6"><label class="form-label fw-semibold">Webhook Verify Token</label><input type="text" name="whatsapp_verify_token" class="form-control" value="{{ $commSetting->whatsapp_verify_token ?: 'turfsaas_wa_verify' }}"></div>
                                <div class="col-12">
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" name="whatsapp_enabled" value="1" id="waEnabled" @checked($commSetting->whatsapp_enabled)>
                                        <label class="form-check-label fw-semibold" for="waEnabled">Enable WhatsApp Cloud API</label>
                                    </div>
                                    <button type="submit" class="btn btn-success btn-sm">Save WhatsApp Config</button>
                                </div>
                            </div>
                        </form>

                        <form method="POST" action="{{ route('owner.communications.test-whatsapp') }}" class="mb-4 pb-4 border-bottom">
                            @csrf
                            <div class="row g-2 align-items-end small" style="max-width:520px;">
                                <div class="col-8"><label class="form-label fw-semibold">Test Mobile Number</label><input type="text" name="test_phone" class="form-control form-control-sm" value="{{ $owner->phone }}"></div>
                                <div class="col-4"><button type="submit" class="btn btn-outline-success btn-sm w-100">Send Test WhatsApp</button></div>
                            </div>
                        </form>

                        <h6 class="fw-bold mb-2">WhatsApp Delivery Logs</h6>
                        <div class="table-responsive">
                            <table class="table table-turfsaas mb-0 align-middle">
                                <thead><tr><th>Recipient</th><th>Template</th><th>Status</th><th>Timestamp (24h)</th></tr></thead>
                                <tbody>
                                    @forelse ($whatsappLogs as $log)
                                        <tr>
                                            <td>{{ $log->recipient }}</td>
                                            <td><code>{{ $log->template_name }}</code></td>
                                            <td><span class="badge badge-paid">{{ ucfirst($log->status) }}</span></td>
                                            <td class="small text-muted">{{ $log->sent_at?->format('d M Y, H:i') }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center text-muted py-3">No WhatsApp messages logged yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Template Edit Modals -->
    @foreach ($emailTemplates as $tpl)
        <div class="modal fade" id="tplModal{{ $tpl->id }}" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title">Edit Template: {{ $tpl->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <form method="POST" action="{{ route('owner.communications.templates.update', $tpl) }}">
                        @csrf
                        @method('PUT')
                        <div class="modal-body small">
                            <div class="mb-2"><label class="form-label fw-semibold">Subject Line</label><input type="text" name="subject" class="form-control" value="{{ $tpl->subject }}"></div>
                            <div class="mb-2"><label class="form-label fw-semibold">Message Body *</label><textarea name="body" class="form-control" rows="4" required>{{ $tpl->body }}</textarea></div>
                            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="tplAct{{ $tpl->id }}" @checked($tpl->is_active)><label class="form-check-label fw-semibold" for="tplAct{{ $tpl->id }}">Active</label></div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary btn-sm">Save Template</button></div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
@endsection
