@extends('admin.layout.app')
@section('title', 'Edit Question')
@section('content')

    <div class="page-content">
        <div class="content-card">

            <div class="card-header-custom">
                <h3 class="card-header-title">Edit Question</h3>

                <div class="card-header-actions">
                    <a href="{{ route('questions.index') }}" class="btn btn-sm btn-accent">
                        <i class="bi bi-arrow-left me-1"></i> Back to List
                    </a>
                </div>
            </div>

            <div class="card-body-custom">
                <form id="questionForm" novalidate enctype="multipart/form-data">
                    <div class="row g-4">

                        <div class="col-md-6">
                            <label for="religion_id" class="form-label-custom">Religion <span class="text-danger">*</span></label>
                            <select class="form-select form-control-custom" id="religion_id" name="religion_id" required>
                                <option value="">Select Religion</option>
                                @foreach ($religions as $religion)
                                    <option value="{{ $religion->id }}" {{ $question->religion_id == $religion->id ? 'selected' : '' }}>
                                        {{ $religion->name }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback">Please select a religion.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="is_default" class="form-label-custom">Default</label>
                            <select class="form-select form-control-custom" id="is_default" name="is_default">
                                <option value="0" {{ !$question->is_default ? 'selected' : '' }}>No</option>
                                <option value="1" {{ $question->is_default ? 'selected' : '' }}>Yes</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="image" class="form-label-custom">Image <span class="text-muted small">(Optional)</span></label>
                            <input type="file" class="form-control form-control-custom" id="image" name="image" accept="image/*">
                            <div class="invalid-feedback">Please upload a valid image file.</div>
                            @if ($question->image)
                                <div class="mt-2">
                                    <img src="{{ asset('images/' . ltrim($question->image, '/')) }}" alt="Question Image" class="rounded border" style="max-height: 80px; max-width: 120px; object-fit: cover;">
                                    <small class="d-block text-muted mt-1">Current image</small>
                                </div>
                            @endif
                        </div>

                        <div class="col-12">
                            <label for="question" class="form-label-custom">Question <span class="text-danger">*</span></label>
                            <textarea class="form-control form-control-custom" id="question" name="question" rows="4" placeholder="Enter question here..." required>{{ $question->question }}</textarea>
                            <div class="invalid-feedback">Please enter a question.</div>
                        </div>

                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="status" name="status" value="1" {{ $question->status ? 'checked' : '' }}>
                                <label class="form-check-label" for="status">Active</label>
                            </div>
                        </div>

                    </div>

                    <div class="form-actions mt-4">
                        <button type="submit" class="btn btn-primary-custom" id="submitBtn">
                            <i class="bi bi-check-lg me-1"></i> Update Question
                        </button>
                        <a href="{{ route('questions.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const updateUrl = @json(route('questions.update', $question->id));
            const indexUrl = @json(route('questions.index'));
            const form = document.getElementById('questionForm');
            const submitBtn = document.getElementById('submitBtn');

            function getCsrfToken() {
                const meta = document.querySelector('meta[name="csrf-token"]');
                return meta ? meta.getAttribute('content') : '';
            }

            function showToast(message, type) {
                if (type === 'success') {
                    toastr.success(message);
                } else if (type === 'error') {
                    toastr.error(message);
                } else if (type === 'warning') {
                    toastr.warning(message);
                } else {
                    toastr.info(message);
                }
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

                if (!formData.has('status')) {
                    formData.append('status', '0');
                }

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
                        showToast(result.message || 'Question updated successfully.', 'success');
                        setTimeout(() => {
                            window.location.href = indexUrl;
                        }, 1500);
                    })
                    .catch(error => {
                        let message = 'Failed to update question.';

                        if (error?.errors) {
                            message = Object.values(error.errors).flat().join(' ');
                        } else if (error?.message) {
                            message = error.message;
                        }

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
