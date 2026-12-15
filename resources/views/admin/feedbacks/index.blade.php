@extends('admin.layout.app')
@section('title', 'Feedbacks')
@section('content')

    <div class="page-content">
        <div class="content-card">
            <div class="card-header-custom">
                <h3 class="card-header-title">Feedbacks</h3>
            </div>

            <div class="card-body-custom border-bottom">
                <div class="row g-2">
                    <div class="col-md-12">
                        <label for="tableSearch" class="form-label">Search</label>
                        <input type="text" id="tableSearch" class="form-control form-control-md" placeholder="Search user or message...">
                    </div>
                </div>
            </div>

            <div class="card-body-custom p-0">
                <div class="table-scroll-wrap">
                    <table class="table table-custom table-stack-mobile mb-0" id="dataTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>User</th>
                                <th>Message</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="feedbackTableBody">
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">Loading feedbacks...</td>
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
            const fetchUrl = @json(route('feedbacks.fetch'));
            const destroyUrl = @json(url('/feedbacks'));
            const tableBody = document.getElementById('feedbackTableBody');
            const table = document.getElementById('dataTable');
            const tableSearch = document.getElementById('tableSearch');

            let currentPage = 1;

            function getCsrfToken() {
                const meta = document.querySelector('meta[name="csrf-token"]');
                return meta ? meta.getAttribute('content') : '';
            }

            function formatDate(dateString) {
                if (!dateString) return '-';
                return new Date(dateString).toLocaleDateString('en-US', {
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric',
                });
            }

            function escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text ?? '';
                return div.innerHTML;
            }

            function applyResponsiveLabels() {
                if (!table) return;
                const headers = Array.from(table.querySelectorAll('thead th')).map(th => th.textContent.trim());
                table.querySelectorAll('tbody tr').forEach(row => {
                    row.querySelectorAll('td').forEach((td, index) => {
                        if (headers[index]) td.setAttribute('data-label', headers[index]);
                    });
                });
            }

            function buildFetchUrl(page = 1) {
                const url = new URL(fetchUrl, window.location.origin);
                url.searchParams.set('page', page);
                if (tableSearch && tableSearch.value.trim() !== '') {
                    url.searchParams.set('search', tableSearch.value.trim());
                }
                return url.toString();
            }

            function renderRows(rows, page = 1, perPage = 10) {
                if (!rows.length) {
                    tableBody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted">No feedbacks found.</td></tr>';
                    return;
                }

                tableBody.innerHTML = rows.map((item, index) => `
                    <tr>
                        <td>${((page - 1) * perPage) + index + 1}</td>
                        <td>
                            <div class="fw-medium">${escapeHtml(item.user?.name || '-')}</div>
                            <small class="text-muted">${escapeHtml(item.user?.email || '')}</small>
                        </td>
                        <td>${escapeHtml(item.message || '-')}</td>
                        <td>${formatDate(item.created_at)}</td>
                        <td>
                            <div class="table-actions">
                                <button type="button" class="btn-action delete" title="Delete" data-id="${item.id}">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `).join('');

                tableBody.querySelectorAll('.btn-action.delete').forEach(btn => {
                    btn.addEventListener('click', function() {
                        deleteFeedback(this.dataset.id, this);
                    });
                });

                applyResponsiveLabels();
            }

            function loadFeedbacks(page = 1) {
                currentPage = page;
                tableBody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted">Loading feedbacks...</td></tr>';

                fetch(buildFetchUrl(page), {
                        method: 'GET',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    })
                    .then(res => res.json().then(data => {
                        if (!res.ok) throw data;
                        return data;
                    }))
                    .then(result => {
                        renderRows(result.data || [], result.current_page, result.per_page);
                        renderPagination(result, 'paginationWrapper', 'tableInfo', p => loadFeedbacks(p));
                    })
                    .catch(error => {
                        tableBody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-danger">Failed to load feedbacks.</td></tr>';
                        renderPagination({}, 'paginationWrapper', 'tableInfo');
                        console.error(error);
                    });
            }

            function deleteFeedback(id, btn) {
                Swal.fire({
                    title: 'Delete Feedback?',
                    text: 'This action cannot be undone.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, delete it',
                }).then((result) => {
                    if (!result.isConfirmed) return;
                    btn.disabled = true;

                    fetch(`${destroyUrl}/${id}`, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': getCsrfToken(),
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        })
                        .then(res => res.json().then(data => {
                            if (!res.ok) throw data;
                            return data;
                        }))
                        .then(res => {
                            toastr.success(res.message || 'Feedback deleted.');
                            loadFeedbacks(currentPage);
                        })
                        .catch(error => {
                            btn.disabled = false;
                            toastr.error(error?.message || 'Failed to delete feedback.');
                        });
                });
            }

            if (tableSearch) {
                let t;
                tableSearch.addEventListener('input', () => {
                    clearTimeout(t);
                    t = setTimeout(() => loadFeedbacks(1), 300);
                });
            }

            loadFeedbacks(1);
        });
    </script>
@endpush
