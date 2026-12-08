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

            <div class="card-body-custom border-bottom py-2 d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Select Users</span>
                <span class="badge-status active" id="selectedCountBadge">0 Selected</span>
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
