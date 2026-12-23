@extends('layouts.dashboard')

@section('title', 'Email Communications')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item active">Communications</li></ol></nav>
            <h1 class="h3 mb-0">Email Notifications (SMTP)</h1>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs" role="tablist">
                <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabEmail" type="button"><i class="bi bi-envelope me-1"></i>Email (SMTP / Gmail)</button></li>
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
