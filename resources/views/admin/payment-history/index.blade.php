<x-app-layout title="Payment history">
    <div class="container-fluid px-3 px-md-4 payment-history-page">
        <header class="payment-history-header">
            <div>
                <h1 class="portal-page-title mb-0">Payment History</h1>
                <p class="header-note">{{ $isAdmin ? 'Application, confirmation, and school fee payments' : 'Your application, confirmation, and school fee payments' }}</p>
            </div>
            <div class="history-actions">
                <div class="record-count"><strong id="history-total">{{ $payments->total() }}</strong><span>transactions</span></div>
                <form id="recheck-pending" data-url="{{ route($isAdmin ? 'payment-history.pending-rechecks' : 'my-payment-history.pending-rechecks') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">Recheck all pending payments</button>
                </form>
            </div>
        </header>

        <p class="text-muted mt-3 mb-0">Rechecks all pending payments {{ $isAdmin ? 'in the selected session' : 'in your history' }}, including those hidden by filters. Keep this page open until finished.</p>
        <p id="recheck-feedback" role="status" aria-live="polite"></p>
        <noscript><p class="text-danger">JavaScript is required to recheck pending payments.</p></noscript>

        <form method="GET" action="{{ route($isAdmin ? 'payment-history.index' : 'my-payment-history.index') }}" class="history-filters">
            @if($isAdmin)
                <p class="mb-0">
                    Session: {{ $viewingSession ? $viewingSession->label : 'None selected' }}
                    @if(auth()->user()->canAccessAdminMenu('admin.settings'))
                        &middot; <a href="{{ route('admin.registration.index') }}">Change in Settings</a>
                    @endif
                </p>
            @endif
            <label class="history-search">
                <span>Search payments</span>
                <input type="search" name="search" class="form-control" value="{{ $search }}" maxlength="200" placeholder="Name, email, matric number or reference" autocomplete="off" aria-controls="history-results">
            </label>
            <label>
                <span>Payment type</span>
                <select name="type" class="form-select">
                    <option value="">All payment types</option>
                    <option value="application" {{ $type === 'application' ? 'selected' : '' }}>Application fee</option>
                    <option value="confirmation" {{ $type === 'confirmation' ? 'selected' : '' }}>Confirmation fee</option>
                    <option value="tuition" {{ $type === 'tuition' ? 'selected' : '' }}>School fees</option>
                </select>
            </label>
            <label>
                <span>Status</span>
                <select name="status" class="form-select">
                    <option value="">All statuses</option>
                    <option value="success" {{ $status === 'success' ? 'selected' : '' }}>Paid</option>
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="failed" {{ $status === 'failed' ? 'selected' : '' }}>Failed</option>
                </select>
            </label>
            <button class="btn btn-dark" type="submit"><i class="fas fa-filter me-2"></i>Filter</button>
            <a class="btn btn-light history-clear" href="{{ route($isAdmin ? 'payment-history.index' : 'my-payment-history.index') }}">Clear</a>
        </form>

        @if(session('success')) <div class="alert alert-success" role="status">{{ session('success') }}</div> @endif
        @if(session('error')) <div class="alert alert-danger" role="alert">{{ session('error') }}</div> @endif
        <p id="history-feedback" role="status" aria-live="polite" class="text-muted"></p>
        <div id="history-results" aria-busy="false">
            @include('admin.payment-history.results')
        </div>
    </div>
    <style>
        .history-search { flex:1; min-width:280px !important; }
        .pagination-wrap .pagination { margin-bottom:0; }
        #history-results[aria-busy="true"] { opacity:0.6; }
        .payment-history-page { max-width: 1500px; padding-top: 24px; padding-bottom: 36px; }
        .payment-history-header { display:flex; align-items:end; justify-content:space-between; gap:20px; padding:0 0 22px; border-bottom:1px solid var(--portal-border); }
        .header-note { margin:6px 0 0; color:var(--portal-muted); font-size:14px; }
        .record-count { display:flex; align-items:baseline; gap:8px; color:var(--portal-muted); font-size:13px; }
        .record-count strong { color:var(--portal-ink); font-size:22px; }
        .history-actions { display:flex; flex-wrap:wrap; align-items:center; gap:16px; }
        .history-filters { display:flex; align-items:end; flex-wrap:wrap; gap:12px; padding:18px 0; }
        .history-filters label { display:grid; gap:5px; min-width:190px; margin:0; color:var(--portal-muted); font-size:12px; font-weight:600; }
        .history-filters .form-select { min-height:38px; }
        .history-table-wrap { border:1px solid var(--portal-border); border-radius:var(--portal-radius); background:var(--portal-surface); overflow:hidden; }
        .history-table-wrap table { min-width:950px; }
        .history-table-wrap thead th { padding:12px 14px; border-bottom:1px solid var(--portal-border); font-size:11px; font-weight:700; text-transform:uppercase; white-space:nowrap; }
        .history-table-wrap tbody td { padding:13px 14px; border-color:var(--portal-border); color:var(--portal-ink); font-size:13px; }
        .applicant-name { font-weight:600; }
        .applicant-email { margin-top:3px; color:var(--portal-muted); font-size:11px; }
        .type-label,.status-label { display:inline-block; padding:4px 8px; border-radius:4px; font-size:11px; font-weight:600; white-space:nowrap; }
        .type-application { color:#285f50; background:#e7f2ed; }
        .type-confirmation { color:#355d75; background:#e9f0f5; }
        .status-success { color:#216b48; background:#e6f4ec; }
        .status-pending { color:#806416; background:#fff4d7; }
        .status-failed { color:#963f3f; background:#f9e9e8; }
        .amount-cell { font-weight:700; white-space:nowrap; }
        .reference-cell { max-width:190px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-family:monospace; font-size:12px !important; }
        .receipt-link { display:inline-flex; width:32px; height:32px; align-items:center; justify-content:center; border:1px solid #cbd9d5; border-radius:4px; color:#176c59; }
        .receipt-link:hover { color:#fff; background:#176c59; border-color:#176c59; }
        .empty-state { padding:40px !important; color:#687b77 !important; text-align:center; }
        .pagination-wrap { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; padding:14px; border-top:1px solid #edf1f0; }
        @media (max-width:700px) { .payment-history-header { align-items:start; flex-direction:column; } .history-filters label { min-width:100%; } }
    </style>
    <script>
        (() => {
            const form = document.querySelector('.history-filters');
            const results = document.getElementById('history-results');
            const feedback = document.getElementById('history-feedback');
            const search = form.elements.search;
            const recheckForm = document.getElementById('recheck-pending');
            const recheckButton = recheckForm.querySelector('button');
            const recheckFeedback = document.getElementById('recheck-feedback');
            let rechecking = false;
            let timer;
            let controller;
            let version = 0;

            function cancelPending() {
                clearTimeout(timer);
                version++;
                if (controller) controller.abort();
            }

            function filterUrl() {
                const url = new URL(form.action);
                new FormData(form).forEach((value, key) => {
                    if (value) url.searchParams.set(key, value);
                });
                return url;
            }

            async function load(url, updateHistory = true) {
                cancelPending();
                const requestVersion = version;
                controller = new AbortController();
                results.setAttribute('aria-busy', 'true');
                feedback.textContent = 'Loading payments…';
                try {
                    const response = await fetch(url, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                        signal: controller.signal,
                    });
                    if (!response.ok) throw new Error('Unable to load payments');
                    const data = await response.json();
                    if (requestVersion !== version) return;
                    results.innerHTML = data.html;
                    document.getElementById('history-total').textContent = data.total;
                    feedback.textContent = data.total + ' matching transactions.';
                    if (updateHistory) window.history.pushState({}, '', url);
                } catch (error) {
                    if (requestVersion !== version || error.name === 'AbortError') return;
                    feedback.textContent = 'Could not update payments. Please press Filter to try again.';
                } finally {
                    if (requestVersion === version) results.setAttribute('aria-busy', 'false');
                }
            }

            recheckForm.addEventListener('submit', async event => {
                event.preventDefault();
                if (rechecking) return;
                rechecking = true;
                recheckButton.disabled = true;
                recheckFeedback.textContent = 'Finding pending payments…';
                const counts = { success: 0, pending: 0, failed: 0, skipped: 0 };
                const errors = [];
                let processed = 0;
                let total = 0;
                let stopped = '';
                try {
                    const response = await fetch(recheckForm.dataset.url, { headers: { 'Accept': 'application/json' } });
                    if (!response.ok) throw new Error('Could not load pending payments.');
                    const data = await response.json();
                    if (!Array.isArray(data.payments)) throw new Error('Invalid pending payment list.');
                    total = data.payments.length;
                    for (const payment of data.payments) {
                        recheckFeedback.textContent = `Rechecking ${processed + 1} of ${total}. Keep this page open.`;
                        let result;
                        try {
                            result = await fetch(payment.url, {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': recheckForm.elements._token.value,
                                },
                                body: JSON.stringify({ pending_only: true }),
                            });
                        } catch (error) {
                            stopped = 'Connection lost. Run the recheck again for remaining payments.';
                            break;
                        }
                        if ([401, 403, 419, 429].includes(result.status) || result.redirected) {
                            stopped = 'Recheck stopped due to a session or rate-limit error. Please try again.';
                            break;
                        }
                        const outcome = await result.json().catch(() => ({}));
                        if (!result.ok || !Object.prototype.hasOwnProperty.call(counts, outcome.status)) {
                            errors.push(`${payment.reference}: ${outcome.message || 'Could not verify this payment.'}`);
                        } else {
                            counts[outcome.status]++;
                        }
                        processed++;
                        if (processed < total) await new Promise(resolve => setTimeout(resolve, 650));
                    }
                } catch (error) {
                    stopped = error.message || 'Could not recheck pending payments.';
                } finally {
                    rechecking = false;
                    recheckButton.disabled = false;
                    const summary = `Checked ${processed} of ${total}. Paid: ${counts.success}, still pending: ${counts.pending}, failed: ${counts.failed}, skipped: ${counts.skipped}, errors: ${errors.length}.`;
                    recheckFeedback.textContent = [summary, stopped, ...errors.slice(0, 5), errors.length > 5 ? `${errors.length - 5} more errors; retry pending payments or contact support.` : ''].filter(Boolean).join(' ');
                    load(window.location.href, false);
                }
            });
            window.addEventListener('beforeunload', event => {
                if (rechecking) {
                    event.preventDefault();
                    event.returnValue = '';
                }
            });

            search.addEventListener('input', () => {
                cancelPending();
                results.setAttribute('aria-busy', 'true');
                feedback.textContent = 'Searching payments…';
                timer = setTimeout(() => load(filterUrl()), 300);
            });
            form.addEventListener('submit', event => {
                event.preventDefault();
                load(filterUrl());
            });
            form.querySelectorAll('select').forEach(select => {
                select.addEventListener('change', () => load(filterUrl()));
            });
            function normalClick(event) {
                return event.button === 0 && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey;
            }
            form.querySelector('.history-clear').addEventListener('click', event => {
                if (!normalClick(event)) return;
                event.preventDefault();
                search.value = '';
                form.elements.type.value = '';
                form.elements.status.value = '';
                load(filterUrl());
            });
            results.addEventListener('click', event => {
                const link = event.target.closest('.pagination a');
                if (!link || !normalClick(event)) return;
                event.preventDefault();
                load(link.href);
            });
            window.addEventListener('popstate', () => {
                const url = new URL(window.location.href);
                ['search', 'type', 'status'].forEach(name => {
                    form.elements[name].value = url.searchParams.get(name) || '';
                });
                load(url, false);
            });
        })();
    </script>
</x-app-layout>
