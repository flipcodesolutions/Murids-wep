@extends('admin.layout.app')
@section('title', 'Add Scheduler Notification')
@section('content')

    <div class="page-content">
        <div class="content-card">
            <div class="card-header-custom">
                <h3 class="card-header-title">Add Scheduler Notification</h3>

                <div class="card-header-actions">
                    <a href="{{ route('scheduler-notifications.index') }}" class="btn btn-sm btn-accent">
                        <i class="bi bi-arrow-left me-1"></i> Back to List
                    </a>
                </div>
            </div>

            <div class="card-body-custom">
                <form id="scheduleForm" novalidate>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label for="start_date" class="form-label-custom">Start Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-custom" id="start_date" name="start_date" min="{{ date('Y-m-d') }}" required>
                            <div class="invalid-feedback">Please select a start date.</div>
                        </div>

                        <div class="col-md-4">
                            <label for="end_date" class="form-label-custom">End Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-custom" id="end_date" name="end_date" min="{{ date('Y-m-d') }}" required>
                            <div class="invalid-feedback">Please select an end date.</div>
                        </div>

                        <div class="col-md-4">
                            <label for="religion_id" class="form-label-custom">Religion <span class="text-danger">*</span></label>
                            <select class="form-select form-control-custom" id="religion_id" name="religion_id" required>
                                <option value="">Select Religion</option>
                                @foreach ($religions as $religion)
                                    <option value="{{ $religion->id }}">{{ $religion->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <label class="form-label-custom mb-0">Select Reminder Messages (Max 8) <span class="text-danger">*</span></label>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <div id="religionCountBadges" class="d-flex flex-wrap align-items-center gap-1"></div>
                            <span class="badge-status active" id="selectedCountBadge">0 / 8 Selected</span>
                        </div>
                    </div>

                    <div id="questionList" class="list-group mb-4">
                        @forelse ($questions as $q)
                            <div class="list-group-item d-flex align-items-center justify-content-between gap-3 question-item"
                                 draggable="true"
                                 data-id="{{ $q->id }}"
                                 data-religion-id="{{ $q->religion_id }}"
                                 data-religion-name="{{ $q->religion?->name ?? 'Other' }}">
                                <div class="d-flex align-items-center gap-3 flex-grow-1">
                                    <span class="drag-handle text-muted" title="Drag to reorder" style="cursor: grab;">
                                        <i class="bi bi-three-dots-vertical fs-5"></i>
                                    </span>
                                    <input class="form-check-input question-checkbox mt-0" type="checkbox"
                                           value="{{ $q->id }}" id="q_{{ $q->id }}" style="cursor: pointer;">
                                    <label class="form-check-label mb-0 flex-grow-1" for="q_{{ $q->id }}" style="cursor: pointer;">
                                        <span class="fw-medium">{{ $q->question }}</span>
                                        <small class="d-block text-muted">{{ $q->religion?->name ?? '-' }}</small>
                                    </label>
                                </div>
                            </div>
                        @empty
                            <div class="list-group-item text-center text-muted py-4">No reminder messages found.</div>
                        @endforelse
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary-custom" id="submitBtn">
                            <i class="bi bi-check-lg me-1"></i> Save Schedule
                        </button>
                        <a href="{{ route('scheduler-notifications.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const storeUrl = @json(route('scheduler-notifications.store'));
            const byDateUrl = @json(route('scheduler-notifications.questions-by-date'));
            const indexUrl = @json(route('scheduler-notifications.index'));

            const form = document.getElementById('scheduleForm');
            const submitBtn = document.getElementById('submitBtn');
            const startDateInput = document.getElementById('start_date');
            const endDateInput = document.getElementById('end_date');
            const religionSelect = document.getElementById('religion_id');
            const questionList = document.getElementById('questionList');
            const selectedCountBadge = document.getElementById('selectedCountBadge');
            const religionCountBadges = document.getElementById('religionCountBadges');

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

            function updateSelectedCount() {
                const checkedBoxes = Array.from(questionList.querySelectorAll('.question-checkbox:checked'));
                selectedCountBadge.textContent = `${checkedBoxes.length} / 8 Selected`;

                const counts = {};
                checkedBoxes.forEach(cb => {
                    const item = cb.closest('.question-item');
                    const name = item?.dataset.religionName || 'Other';
                    counts[name] = (counts[name] || 0) + 1;
                });

                religionCountBadges.innerHTML = Object.entries(counts)
                    .map(([name, count]) => `<span class="badge bg-secondary">${name}: ${count}</span>`)
                    .join('');
            }

            function moveSelectedToTop() {
                const items = Array.from(questionList.querySelectorAll('.question-item'));
                const checked = items.filter(item => item.querySelector('.question-checkbox')?.checked);
                const unchecked = items.filter(item => !item.querySelector('.question-checkbox')?.checked);
                [...checked, ...unchecked].forEach(item => questionList.appendChild(item));
            }

            function filterQuestionsByReligion() {
                const selectedReligion = religionSelect.value;
                questionList.querySelectorAll('.question-item').forEach(item => {
                    const match = !selectedReligion || item.dataset.religionId === selectedReligion;
                    item.classList.toggle('d-none', !match);
                    item.classList.toggle('d-flex', match);

                    if (selectedReligion && item.dataset.religionId !== selectedReligion) {
                        const cb = item.querySelector('.question-checkbox');
                        if (cb && cb.checked) cb.checked = false;
                    }
                });
                updateSelectedCount();
            }

            function loadExistingByDate() {
                const start = startDateInput.value;
                const end = endDateInput.value;
                if (!start || !end || end < start) return;

                const url = new URL(byDateUrl, window.location.origin);
                url.searchParams.set('start_date', start);
                url.searchParams.set('end_date', end);
                if (religionSelect.value) {
                    url.searchParams.set('religion_id', religionSelect.value);
                }

                fetch(url.toString(), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(res => res.json())
                .then(data => {
                    const ids = (data.question_ids || []).map(String);
                    if (!ids.length) return;

                    questionList.querySelectorAll('.question-checkbox').forEach(cb => {
                        cb.checked = ids.includes(cb.value);
                    });

                    // Reorder pre-selected items to top in saved order
                    ids.slice().reverse().forEach(id => {
                        const item = questionList.querySelector(`.question-item[data-id="${id}"]`);
                        if (item) questionList.prepend(item);
                    });

                    updateSelectedCount();
                    showToast('Loaded existing schedule for selected dates.', 'info');
                })
                .catch(err => console.error(err));
            }

            // Max 8 checkbox enforcement & require religion selection
            questionList.addEventListener('change', function(e) {
                if (!e.target.classList.contains('question-checkbox')) return;

                if (!religionSelect.value) {
                    e.target.checked = false;
                    showToast('Please select a Religion first before selecting reminder messages.', 'warning');
                    return;
                }

                const checkedCount = questionList.querySelectorAll('.question-checkbox:checked').length;
                if (checkedCount > 8) {
                    e.target.checked = false;
                    showToast('You can select a maximum of 8 questions.', 'warning');
                    return;
                }
                moveSelectedToTop();
                updateSelectedCount();
            });

            // Drag and drop reordering
            let draggedItem = null;
            questionList.addEventListener('dragstart', function(e) {
                draggedItem = e.target.closest('.question-item');
                if (draggedItem) draggedItem.style.opacity = '0.5';
            });
            questionList.addEventListener('dragend', function() {
                if (draggedItem) draggedItem.style.opacity = '1';
                draggedItem = null;
            });
            questionList.addEventListener('dragover', function(e) {
                e.preventDefault();
                const target = e.target.closest('.question-item');
                if (!target || !draggedItem || target === draggedItem) return;
                const rect = target.getBoundingClientRect();
                const next = (e.clientY - rect.top) / (rect.bottom - rect.top) > 0.5;
                questionList.insertBefore(draggedItem, next ? target.nextSibling : target);
            });

            religionSelect.addEventListener('change', filterQuestionsByReligion);
            startDateInput.addEventListener('change', loadExistingByDate);
            endDateInput.addEventListener('change', loadExistingByDate);

            form.addEventListener('submit', function(e) {
                e.preventDefault();

                if (!form.checkValidity()) {
                    form.classList.add('was-validated');
                    showToast('Please select start date and end date.', 'warning');
                    return;
                }

                if (!religionSelect.value) {
                    showToast('Please select a Religion first.', 'warning');
                    return;
                }

                const selectedIds = Array.from(questionList.querySelectorAll('.question-checkbox:checked'))
                    .map(cb => cb.value);

                if (selectedIds.length !== 8) {
                    showToast('Please select exactly 8 reminder messages.', 'warning');
                    return;
                }

                const originalText = submitBtn.innerHTML;
                submitBtn.disabled = true;
                submitBtn.innerHTML =
                    '<span class="spinner-border spinner-border-sm me-1 text-white" style="color: white;"></span> <span class="text-white">Saving...</span>';

                fetch(storeUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken(),
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({
                            start_date: startDateInput.value,
                            end_date: endDateInput.value,
                            religion_id: religionSelect.value || null,
                            questions: selectedIds,
                        }),
                    })
                    .then(response => response.json().then(data => {
                        if (!response.ok) throw data;
                        return data;
                    }))
                    .then(result => {
                        showToast(result.message || 'Scheduler notification saved successfully.', 'success');
                        setTimeout(() => {
                            window.location.href = indexUrl;
                        }, 1500);
                    })
                    .catch(error => {
                        let message = 'Failed to save schedule.';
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
