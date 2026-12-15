@extends('admin.layout.app')
@section('title', 'Questions')
@section('content')

    <div class="page-content">
        <div class="content-card">
            <div class="card-header-custom">
                <h3 class="card-header-title">Reminder Messages</h3>

                <div class="card-header-actions">
                    <a href="{{ route('questions.create') }}" class="btn btn-sm btn-accent">
                        <i class="bi bi-plus me-1"></i> Reminder Messages
                    </a>
                </div>
            </div>

            <div class="card-body-custom border-bottom">
                <div class="row g-2">
                    <div class="col-md-4">
                        <label for="religionFilter" class="form-label">Religion</label>
                        <select id="religionFilter" class="form-select form-select-md">
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="defaultFilter" class="form-label">Default</label>
                        <select id="defaultFilter" class="form-select form-select-md">
                            <option value="">All</option>
                            <option value="1">Yes</option>
                            <option value="0">No</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="statusFilter" class="form-label">Status</label>
                        <select id="statusFilter" class="form-select form-select-md">
                            <option value="">All Status</option>
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="card-body-custom p-0">
                <div class="table-scroll-wrap">
                    <table class="table table-custom table-stack-mobile mb-0" id="dataTable">
                        <thead>
                            <tr>
                                <th style="width: 36px;"></th>
                                <th>Image</th>
                                <th>Religion</th>
                                <th>Default</th>
                                <th>Question</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="questionTableBody">
                            <tr id="loadingRow">
                                <td colspan="8" class="text-center py-4 text-muted">Loading questions...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card-body-custom border-top table-footer">
                <div class="table-footer-inner">
                    <span class="text-muted table-footer-info" id="tableInfo">Loading...</span>
                    <div id="paginationWrapper" class="theme-pagination"></div>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const fetchUrl = @json(route('questions.fetch'));
            const reorderUrl = @json(route('questions.reorder'));
            const destroyUrl = @json(url('/questions'));
            const editUrl = @json(url('/questions'));
            const religionsUrl = @json(route('religions.fetch'));
            const noImageUrl = @json(asset('images/no-image.png'));
            const imagesBaseUrl = @json(asset('images'));

            const tableBody = document.getElementById('questionTableBody');
            const table = document.getElementById('dataTable');
            const religionFilter = document.getElementById('religionFilter');
            const defaultFilter = document.getElementById('defaultFilter');
            const statusFilter = document.getElementById('statusFilter');

            let currentPage = 1;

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

            function formatDate(dateString) {
                if (!dateString) return '-';
                return new Date(dateString).toLocaleDateString('en-US', {
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric',
                });
            }

            function truncateText(text, maxLength) {
                if (!text) return '-';
                text = String(text);
                return text.length > maxLength ? text.substring(0, maxLength) + '...' : text;
            }

            function escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text ?? '';
                return div.innerHTML;
            }

            function getStatusBadge(status) {
                return status ?
                    '<span class="badge-status active">Active</span>' :
                    '<span class="badge-status inactive">Inactive</span>';
            }

            function applyResponsiveLabels() {
                if (!table) return;

                const headers = Array.from(table.querySelectorAll('thead th')).map(th => th.textContent.trim());

                table.querySelectorAll('tbody tr').forEach(row => {
                    row.querySelectorAll('td').forEach((td, index) => {
                        if (headers[index]) {
                            td.setAttribute('data-label', headers[index]);
                        }
                    });
                });
            }

            function populateReligionsFilter() {
                fetch(`${religionsUrl}?per_page=100`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(res => res.json())
                .then(result => {
                    const religions = result.data || [];
                    religionFilter.innerHTML = religions.map(r => `<option value="${r.id}">${escapeHtml(r.name)}</option>`).join('');
                    loadQuestions(1);
                })
                .catch(err => console.error(err));
            }

            function buildFetchUrl(page = 1) {
                const url = new URL(fetchUrl, window.location.origin);
                url.searchParams.set('page', page);

                if (religionFilter && religionFilter.value) {
                    url.searchParams.set('religion_id', religionFilter.value);
                }
                if (defaultFilter && defaultFilter.value !== '') {
                    url.searchParams.set('is_default', defaultFilter.value);
                }
                if (statusFilter && statusFilter.value !== '') {
                    url.searchParams.set('status', statusFilter.value);
                }

                return url.toString();
            }

            function renderRows(questions, page = 1, perPage = 10) {
                if (!questions.length) {
                    tableBody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">No questions found.</td></tr>';
                    return;
                }

                tableBody.innerHTML = questions.map((item, index) => `
                    <tr data-id="${item.id}" draggable="true">
                        <td class="text-muted" style="cursor: grab;" title="Drag to reorder">
                            <i class="bi bi-three-dots-vertical"></i>
                        </td>
                        <td>
                            ${item.image
                                ? `<img src="${imagesBaseUrl}/${escapeHtml(item.image.replace(/^\/+/, ''))}" alt="Question" width="40" height="40" style="object-fit:cover; border-radius:6px;" onerror="this.onerror=null;this.src='${noImageUrl}'">`
                                : '<span class="text-muted">-</span>'}
                        </td>
                        <td>${escapeHtml(item.religion?.name || '-')}</td>
                        <td>
                            <div class="form-check form-switch d-inline-flex align-items-center gap-2 mb-0">
                                <input class="form-check-input toggle-default-switch" type="checkbox" role="switch"
                                    id="defaultSwitch_${item.id}" data-id="${item.id}" ${item.is_default ? 'checked' : ''}
                                    style="cursor: pointer;">
                                <label class="form-check-label small fw-semibold ${item.is_default ? 'text-success' : 'text-muted'}" for="defaultSwitch_${item.id}" style="cursor: pointer;">
                                    ${item.is_default ? 'Yes' : 'No'}
                                </label>
                            </div>
                        </td>
                        <td>${escapeHtml(truncateText(item.question, 80))}</td>
                        <td>${getStatusBadge(item.status)}</td>
                        <td>${formatDate(item.created_at)}</td>
                        <td>
                            <div class="table-actions">
                                <a href="${editUrl}/${item.id}/edit" class="btn-action edit" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button type="button" class="btn-action delete" title="Delete" data-id="${item.id}">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `).join('');

                tableBody.querySelectorAll('.toggle-default-switch').forEach(toggle => {
                    toggle.addEventListener('change', function() {
                        toggleDefault(this.dataset.id, this);
                    });
                });

                tableBody.querySelectorAll('.btn-action.delete').forEach(btn => {
                    btn.addEventListener('click', function() {
                        deleteQuestion(this.dataset.id, this);
                    });
                });

                applyResponsiveLabels();
            }

            function loadQuestions(page = 1) {
                currentPage = page;
                tableBody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">Loading questions...</td></tr>';

                fetch(buildFetchUrl(page), {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                })
                .then(async response => {
                    const data = await response.json();
                    if (!response.ok) throw data;
                    return data;
                })
                .then(result => {
                    renderRows(result.data || [], result.current_page, result.per_page);
                    renderPagination(result, 'paginationWrapper', 'tableInfo', page => loadQuestions(page));
                })
                .catch(error => {
                    tableBody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-danger">Failed to load questions.</td></tr>';
                    renderPagination({}, 'paginationWrapper', 'tableInfo');
                    showToast('Could not load questions.', 'error');
                    console.error(error);
                });
            }

            function deleteQuestion(id, btn) {
                Swal.fire({
                    title: 'Delete Question?',
                    text: 'This action cannot be undone.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, delete it',
                    cancelButtonText: 'Cancel',
                }).then((result) => {
                    if (!result.isConfirmed) return;

                    btn.disabled = true;

                    fetch(destroyUrl + '/' + id, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': getCsrfToken(),
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        })
                        .then(async response => {
                            const data = await response.json();
                            if (!response.ok) throw data;
                            return data;
                        })
                        .then(result => {
                            showToast(result.message || 'Question deleted successfully.', 'success');
                            loadQuestions(currentPage);
                        })
                        .catch(error => {
                            btn.disabled = false;
                            const message = error?.message || 'Failed to delete question.';
                            showToast(message, 'error');
                        });
                });
            }

            function toggleDefault(id, checkbox) {
                const newValue = checkbox.checked ? 1 : 0;
                const label = checkbox.nextElementSibling;
                checkbox.disabled = true;

                fetch(`${destroyUrl}/${id}/toggle-default`, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken(),
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({ is_default: newValue }),
                    })
                    .then(async response => {
                        const data = await response.json();
                        if (!response.ok) throw data;
                        return data;
                    })
                    .then(result => {
                        const isDefault = !!result.is_default;
                        checkbox.checked = isDefault;
                        if (label) {
                            label.textContent = isDefault ? 'Yes' : 'No';
                            label.className = `form-check-label small fw-semibold ${isDefault ? 'text-success' : 'text-muted'}`;
                        }
                        showToast(result.message || 'Default status updated successfully.', 'success');
                    })
                    .catch(error => {
                        checkbox.checked = !checkbox.checked;
                        const message = error?.message || 'Failed to update default status.';
                        showToast(message, 'error');
                    })
                    .finally(() => {
                        checkbox.disabled = false;
                    });
            }

            if (religionFilter) religionFilter.addEventListener('change', () => loadQuestions(1));
            if (defaultFilter) defaultFilter.addEventListener('change', () => loadQuestions(1));
            if (statusFilter) statusFilter.addEventListener('change', () => loadQuestions(1));

            // Drag-and-drop row reordering
            let draggedRow = null;
            tableBody.addEventListener('dragstart', function(e) {
                draggedRow = e.target.closest('tr[data-id]');
                if (draggedRow) draggedRow.style.opacity = '0.5';
            });
            tableBody.addEventListener('dragend', function() {
                if (draggedRow) draggedRow.style.opacity = '1';
                draggedRow = null;
            });
            tableBody.addEventListener('dragover', function(e) {
                e.preventDefault();
                const target = e.target.closest('tr[data-id]');
                if (!target || !draggedRow || target === draggedRow) return;
                const rect = target.getBoundingClientRect();
                const next = (e.clientY - rect.top) / (rect.bottom - rect.top) > 0.5;
                tableBody.insertBefore(draggedRow, next ? target.nextSibling : target);
            });
            tableBody.addEventListener('drop', function(e) {
                e.preventDefault();
                const order = Array.from(tableBody.querySelectorAll('tr[data-id]')).map(r => parseInt(r.dataset.id, 10));
                if (!order.length) return;

                fetch(reorderUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken(),
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({ order }),
                    })
                    .then(res => res.json())
                    .then(res => {
                        if (res.success) showToast(res.message || 'Order updated successfully.', 'success');
                    })
                    .catch(() => showToast('Failed to save order.', 'error'));
            });

            populateReligionsFilter();
        });
    </script>
@endpush
