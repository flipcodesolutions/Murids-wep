@extends('admin.layout.app')
@section('title', "Edit Today's Focus")
@section('content')

    <div class="page-content">
        <div class="content-card">
            <div class="card-header-custom">
                <h3 class="card-header-title">Edit Today's Focus</h3>

                <div class="card-header-actions">
                    <a href="{{ route('today-focus.index') }}" class="btn btn-sm btn-accent">
                        <i class="bi bi-arrow-left me-1"></i> Back to List
                    </a>
                </div>
            </div>

            <div class="card-body-custom">
                <form id="focusForm" novalidate enctype="multipart/form-data">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label for="title" class="form-label-custom">Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-custom" id="title" name="title" value="{{ $todayFocus->title }}" placeholder="Enter title..." required>
                            <div class="invalid-feedback">Please enter a title.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="focus_date" class="form-label-custom">Date</label>
                            <input type="date" class="form-control form-control-custom" id="focus_date" name="focus_date"
                                   value="{{ $todayFocus->focus_date ? $todayFocus->focus_date->format('Y-m-d') : '' }}">
                        </div>

                        <div class="col-12">
                            <label for="image" class="form-label-custom">Image <span class="text-muted small">(Optional)</span></label>
                            <input type="file" class="form-control form-control-custom" id="image" name="image" accept="image/*">
                            @if ($todayFocus->image_url)
                                <div class="mt-2">
                                    <img src="{{ $todayFocus->image_url }}" alt="{{ $todayFocus->title }}" class="rounded border" style="max-height: 80px; max-width: 120px; object-fit: cover;">
                                    <small class="d-block text-muted mt-1">Current image</small>
                                </div>
                            @endif
                        </div>

                        <div class="col-12">
                            <label for="description" class="form-label-custom">Description <span class="text-danger">*</span></label>
                            <textarea class="form-control form-control-custom" id="description" name="description" rows="4" placeholder="Enter description..." required>{{ $todayFocus->description }}</textarea>
                            <div class="invalid-feedback">Please enter a description.</div>
                        </div>
                    </div>

                    <div class="form-actions mt-4">
                        <button type="submit" class="btn btn-primary-custom" id="submitBtn">
                            <i class="bi bi-check-lg me-1"></i> Update
                        </button>
                        <a href="{{ route('today-focus.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const updateUrl = @json(route('today-focus.update', $todayFocus->id));
            const indexUrl = @json(route('today-focus.index'));
            const form = document.getElementById('focusForm');
            const submitBtn = document.getElementById('submitBtn');

            function getCsrfToken() {
                const meta = document.querySelector('meta[name="csrf-token"]');
                return meta ? meta.getAttribute('content') : '';
            }

            function showToast(message, type) {
                if (type === 'success') toastr.success(message);
                else if (type === 'error') toastr.error(message);
                else if (type === 'warning') toastr.warning(message);
                else toastr.info(message);
            }

            form.addEventListener('submit', function(e) {
                e.preventDefault();

                if (!form.checkValidity()) {
                    form.classList.add('was-validated');
                    showToast('Please fill in all required fields correctly.', 'warning');
                    return;
                }

                const originalText = submitBtn.innerHTML;
                submitBtn.disabled = true;
                submitBtn.innerHTML =
                    '<span class="spinner-border spinner-border-sm me-1 text-white" style="color: white;"></span> <span class="text-white">Updating...</span>';

                const formData = new FormData(form);

                fetch(updateUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken(),
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: formData,
                    })
                    .then(response => response.json().then(data => {
                        if (!response.ok) throw data;
                        return data;
                    }))
                    .then(result => {
                        showToast(result.message || 'Updated successfully.', 'success');
                        setTimeout(() => {
                            window.location.href = indexUrl;
                        }, 1500);
                    })
                    .catch(error => {
                        let message = 'Failed to update.';
                        if (error?.errors) message = Object.values(error.errors).flat().join(' ');
                        else if (error?.message) message = error.message;
                        showToast(message, 'error');
                    })
                    .finally(() => {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalText;
                    });
            });
        });
    </script>
@endpush
