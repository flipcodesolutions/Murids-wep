@extends('admin.layout.app')
@section('title', 'Change Password')
@section('content')

    <div class="page-content">
        <div class="content-card">
            <div class="card-header-custom">
                <h3 class="card-header-title">Change Password</h3>
            </div>

            <div class="card-body-custom">
                <form id="changePasswordForm" novalidate>
                    <div class="row g-4" style="max-width: 560px;">
                        <div class="col-12">
                            <label for="current_password" class="form-label-custom">Current Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control form-control-custom" id="current_password" name="current_password" required>
                            <div class="invalid-feedback">Please enter your current password.</div>
                        </div>

                        <div class="col-12">
                            <label for="new_password" class="form-label-custom">New Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control form-control-custom" id="new_password" name="new_password" minlength="6" required>
                            <div class="invalid-feedback">Please enter a new password (min 6 characters).</div>
                        </div>

                        <div class="col-12">
                            <label for="new_password_confirmation" class="form-label-custom">Confirm New Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control form-control-custom" id="new_password_confirmation" name="new_password_confirmation" minlength="6" required>
                            <div class="invalid-feedback">Please confirm your new password.</div>
                        </div>
                    </div>

                    <div class="form-actions mt-4">
                        <button type="submit" class="btn btn-primary-custom" id="submitBtn">
                            <i class="bi bi-check-lg me-1"></i> Update Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const updateUrl = @json(route('password.update'));
            const form = document.getElementById('changePasswordForm');
            const submitBtn = document.getElementById('submitBtn');

            function getCsrfToken() {
                const meta = document.querySelector('meta[name="csrf-token"]');
                return meta ? meta.getAttribute('content') : '';
            }

            form.addEventListener('submit', function(e) {
                e.preventDefault();

                if (!form.checkValidity()) {
                    form.classList.add('was-validated');
                    toastr.warning('Please fill in all required fields.');
                    return;
                }

                const originalText = submitBtn.innerHTML;
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1 text-white"></span> Updating...';

                fetch(updateUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken(),
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({
                            current_password: document.getElementById('current_password').value,
                            new_password: document.getElementById('new_password').value,
                            new_password_confirmation: document.getElementById('new_password_confirmation').value,
                        }),
                    })
                    .then(res => res.json().then(data => {
                        if (!res.ok) throw data;
                        return data;
                    }))
                    .then(result => {
                        toastr.success(result.message || 'Password updated successfully.');
                        form.reset();
                        form.classList.remove('was-validated');
                    })
                    .catch(error => {
                        let msg = 'Failed to update password.';
                        if (error?.errors) msg = Object.values(error.errors).flat().join(' ');
                        else if (error?.message) msg = error.message;
                        toastr.error(msg);
                    })
                    .finally(() => {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalText;
                    });
            });
        });
    </script>
@endpush
