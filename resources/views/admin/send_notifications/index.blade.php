@extends('admin.layout.app')
@section('title', 'Send Notification')
@section('content')

    <div class="page-content">
        <div class="content-card">
            <div class="card-header-custom">
                <h3 class="card-header-title">Send Notification</h3>
            </div>

            <div class="card-body-custom border-bottom">
                <form id="sendNotificationForm" novalidate>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="title" class="form-label-custom">Notification Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-custom" id="title" name="title"
                                   value="Murids Notification" placeholder="Enter notification title..." required>
                            <div class="invalid-feedback">Please enter a title.</div>
                        </div>

                        <div class="col-md-6 d-flex align-items-end justify-content-md-end">
                            <button type="submit" class="btn btn-primary-custom" id="sendBtn">
                                <i class="bi bi-send me-1"></i> Send Notification
                            </button>
                        </div>

                        <div class="col-12">
                            <label for="message" class="form-label-custom">Notification Message <span class="text-danger">*</span></label>
                            <textarea class="form-control form-control-custom" id="message" name="message" rows="3"
                                      placeholder="Write notification message here..." required></textarea>
                            <div class="invalid-feedback">Please enter a message.</div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="card-body-custom border-bottom py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-semibold">Select Users</span>
                <div class="d-flex align-items-center gap-2">
                    <input type="text" id="userSearch" class="form-control form-control-sm" style="width: 240px;" placeholder="Search name, email, religion...">
                    <span class="badge-status active" id="selectedCountBadge">0 Selected</span>
                </div>
            </div>

            <div class="card-body-custom p-0">
                <div class="table-scroll-wrap">
                    <table class="table table-custom table-stack-mobile mb-0">
                        <thead>
                            <tr>
                                <th style="width: 45px;">
                                    <input class="form-check-input" type="checkbox" id="selectAllUsers" style="cursor: pointer;">
                                </th>
                                <th>#</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Religion</th>
                                <th>Device Token</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($users as $index => $user)
                                <tr>
                                    <td>
                                        <input class="form-check-input user-checkbox" type="checkbox"
                                               value="{{ $user->id }}" style="cursor: pointer;">
                                    </td>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $user->name }}</td>
                                    <td>{{ $user->email }}</td>
                                    <td>{{ $user->profile?->religion?->name ?? '-' }}</td>
                                    <td>
                                        @if ($user->profile?->device_token)
                                            <span class="badge-status active">Ready</span>
                                        @else
                                            <span class="badge-status inactive">No Token</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">No users found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card-body-custom border-top table-footer">
                <div class="table-footer-inner">
                    <span class="text-muted table-footer-info" id="tableInfo">Showing 0 entries</span>
                    <div id="paginationWrapper" class="theme-pagination"></div>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sendUrl = @json(route('send-notifications.send'));
            const form = document.getElementById('sendNotificationForm');
            const sendBtn = document.getElementById('sendBtn');
            const selectAll = document.getElementById('selectAllUsers');
            const selectedCountBadge = document.getElementById('selectedCountBadge');
            const userSearch = document.getElementById('userSearch');
            const tableInfo = document.getElementById('tableInfo');
            const paginationWrapper = document.getElementById('paginationWrapper');
            const allRows = Array.from(document.querySelectorAll('tbody tr')).filter(r => r.querySelector('.user-checkbox'));
            const perPage = 10;
            let currentPage = 1;

            function getFilteredRows() {
                const q = userSearch ? userSearch.value.trim().toLowerCase() : '';
                if (!q) return allRows;
                return allRows.filter(row => row.textContent.toLowerCase().includes(q));
            }

            function renderTablePage(page = 1) {
                const filtered = getFilteredRows();
                const total = filtered.length;
                const totalPages = Math.max(1, Math.ceil(total / perPage));
                currentPage = Math.min(Math.max(1, page), totalPages);

                const startIdx = (currentPage - 1) * perPage;
                const endIdx = startIdx + perPage;

                allRows.forEach(r => (r.style.display = 'none'));
                filtered.slice(startIdx, endIdx).forEach(r => (r.style.display = ''));

                if (tableInfo) {
                    const from = total === 0 ? 0 : startIdx + 1;
                    const to = Math.min(endIdx, total);
                    tableInfo.textContent = `Showing ${from} to ${to} of ${total} entries`;
                }

                if (paginationWrapper) {
                    if (totalPages <= 1) {
                        paginationWrapper.innerHTML = '';
                    } else {
                        let html = '<ul class="pagination pagination-sm mb-0">';
                        html += `<li class="page-item ${currentPage === 1 ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${currentPage - 1}">&laquo;</a></li>`;
                        for (let p = 1; p <= totalPages; p++) {
                            html += `<li class="page-item ${p === currentPage ? 'active' : ''}"><a class="page-link" href="#" data-page="${p}">${p}</a></li>`;
                        }
                        html += `<li class="page-item ${currentPage === totalPages ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${currentPage + 1}">&raquo;</a></li>`;
                        html += '</ul>';
                        paginationWrapper.innerHTML = html;

                        paginationWrapper.querySelectorAll('a.page-link').forEach(a => {
                            a.addEventListener('click', function(e) {
                                e.preventDefault();
                                const target = parseInt(this.dataset.page, 10);
                                if (!isNaN(target) && target >= 1 && target <= totalPages) {
                                    renderTablePage(target);
                                }
                            });
                        });
                    }
                }
            }

            if (userSearch) {
                userSearch.addEventListener('input', function() {
                    renderTablePage(1);
                });
            }

            renderTablePage(1);

            function getCsrfToken() {
                const meta = document.querySelector('meta[name="csrf-token"]');
                return meta ? meta.getAttribute('content') : '';
            }

            function updateSelectedCount() {
                const count = document.querySelectorAll('.user-checkbox:checked').length;
                selectedCountBadge.textContent = `${count} Selected`;
            }

            if (selectAll) {
                selectAll.addEventListener('change', function() {
                    document.querySelectorAll('.user-checkbox').forEach(cb => {
                        cb.checked = selectAll.checked;
                    });
                    updateSelectedCount();
                });
            }

            document.querySelectorAll('.user-checkbox').forEach(cb => {
                cb.addEventListener('change', updateSelectedCount);
            });

            form.addEventListener('submit', function(e) {
                e.preventDefault();

                if (!form.checkValidity()) {
                    form.classList.add('was-validated');
                    toastr.warning('Please enter notification title and message.');
                    return;
                }

                const userIds = Array.from(document.querySelectorAll('.user-checkbox:checked')).map(cb => cb.value);
                if (userIds.length === 0) {
                    toastr.warning('Please select at least one user.');
                    return;
                }

                const originalText = sendBtn.innerHTML;
                sendBtn.disabled = true;
                sendBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1 text-white"></span> Sending...';

                fetch(sendUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken(),
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({
                            user_ids: userIds,
                            title: document.getElementById('title').value.trim(),
                            message: document.getElementById('message').value.trim(),
                        }),
                    })
                    .then(res => res.json().then(data => {
                        if (!res.ok) throw data;
                        return data;
                    }))
                    .then(result => {
                        toastr.success(result.message || 'Notification sent.');
                        document.getElementById('message').value = '';
                        form.classList.remove('was-validated');
                        if (selectAll) selectAll.checked = false;
                        document.querySelectorAll('.user-checkbox').forEach(cb => {
                            cb.checked = false;
                        });
                        updateSelectedCount();
                    })
                    .catch(error => {
                        let msg = 'Failed to send notification.';
                        if (error?.errors) msg = Object.values(error.errors).flat().join(' ');
                        else if (error?.message) msg = error.message;
                        toastr.error(msg);
                    })
                    .finally(() => {
                        sendBtn.disabled = false;
                        sendBtn.innerHTML = originalText;
                    });
            });
        });
    </script>
@endpush
