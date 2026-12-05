@extends('admin.layout.app')
@section('title', 'Edit Quote')
@section('content')

    <div class="page-content">
        <div class="content-card">
            <div class="card-header-custom">
                <h3 class="card-header-title">Edit Quote</h3>

                <div class="card-header-actions">
                    <a href="{{ route('quotes.index') }}" class="btn btn-sm btn-accent">
                        <i class="bi bi-arrow-left me-1"></i> Back to List
                    </a>
                </div>
            </div>

            <div class="card-body-custom">
                <form id="quoteForm" novalidate>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label for="religion_id" class="form-label-custom">Religion <span class="text-danger">*</span></label>
                            <select class="form-select form-control-custom" id="religion_id" name="religion_id" required>
                                <option value="">Select Religion</option>
                                @foreach ($religions as $religion)
                                    <option value="{{ $religion->id }}" {{ $quote->religion_id == $religion->id ? 'selected' : '' }}>
                                        {{ $religion->name }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback">Please select a religion.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="quote_date" class="form-label-custom">Date</label>
                            <input type="date" class="form-control form-control-custom" id="quote_date" name="quote_date"
                                   value="{{ $quote->quote_date ? $quote->quote_date->format('Y-m-d') : '' }}">
                        </div>

                        <div class="col-12">
                            <label for="quote" class="form-label-custom">Quote <span class="text-danger">*</span></label>
                            <textarea class="form-control form-control-custom" id="quote" name="quote" rows="4" placeholder="Enter quote here..." required>{{ $quote->quote }}</textarea>
                            <div class="invalid-feedback">Please enter a quote.</div>
                        </div>
                    </div>

                    <div class="form-actions mt-4">
                        <button type="submit" class="btn btn-primary-custom" id="submitBtn">
                            <i class="bi bi-check-lg me-1"></i> Update Quote
                        </button>
                        <a href="{{ route('quotes.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const updateUrl = @json(route('quotes.update', $quote->id));
            const indexUrl = @json(route('quotes.index'));
            const form = document.getElementById('quoteForm');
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
                        showToast(result.message || 'Quote updated successfully.', 'success');
                        setTimeout(() => {
                            window.location.href = indexUrl;
                        }, 1500);
                    })
                    .catch(error => {
                        let message = 'Failed to update quote.';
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
