@extends('admin.layout.app')
@section('title', "Today's Focus")
@section('content')

    <div class="page-content">
        <div class="content-card">
            <div class="card-header-custom">
                <div class="card-header-main">
                    <h3 class="card-header-title">Today's Focus</h3>
                </div>

                <div class="card-header-toolbar single-row-toolbar">
                    <div class="search-box-wrap">
                        <span class="search-box-icon">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" id="tableSearch" class="form-control form-control-sm search-box-input" placeholder="Search today's focus...">
                    </div>

                    <a href="{{ route('today-focus.create') }}" class="btn btn-sm btn-accent add-action-btn">
                        <i class="bi bi-plus-lg me-1"></i>
                        <span>Add Today's Focus</span>
                    </a>
                </div>
            </div>

            <div class="card-body-custom p-0">
                <div class="table-scroll-wrap">
                    <table class="table table-custom table-stack-mobile mb-0" id="dataTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Image</th>
                                <th>Title</th>
                                <th>Description</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="focusTableBody">
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Loading...</td>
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
            const fetchUrl = @json(route('today-focus.fetch'));
            const destroyUrl = @json(url('/today-focus'));
            const editUrl = @json(url('/today-focus'));
            const noImageUrl = @json(asset('images/no-image.png'));

            const tableBody = document.getElementById('focusTableBody');
            const table = document.getElementById('dataTable');
            const searchInput = document.getElementById('tableSearch');

            let currentPage = 1;
            let currentSearch = '';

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

            function applyResponsiveLabels() {
                if (!table) return;
                const headers = Array.from(table.querySelectorAll('thead th')).map(th => th.textContent.trim());
                table.querySelectorAll('tbody tr').forEach(row => {
                    row.querySelectorAll('td').forEach((td, index) => {
                        if (headers[index]) td.setAttribute('data-label', headers[index]);
                    });
                });
            }

            function renderRows(rows, page = 1, perPage = 10) {
                if (!rows.length) {
                    tableBody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">No records found.</td></tr>';
                    return;
                }

                tableBody.innerHTML = rows.map((item, index) => `
                    <tr data-id="${item.id}">
                        <td>${((page - 1) * perPage) + index + 1}</td>
                        <td>
                            ${item.image_url
                                ? `<img src="${escapeHtml(item.image_url)}" alt="${escapeHtml(item.title)}" width="40" height="40" style="object-fit:cover; border-radius:6px;" onerror="this.onerror=null;this.src='${noImageUrl}'">`
                                : '<span class="text-muted">-</span>'}
                        </td>
                        <td>${escapeHtml(item.title)}</td>
                        <td>${escapeHtml(truncateText(item.description, 80))}</td>
                        <td>${formatDate(item.focus_date)}</td>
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

                tableBody.querySelectorAll('.btn-action.delete').forEach(btn => {
                    btn.addEventListener('click', function() {
                        deleteItem(this.dataset.id, this);
                    });
                });

                applyResponsiveLabels();
            }

            function loadData(page = 1, search = '') {
                currentPage = page;
                currentSearch = search;

                const url = new URL(fetchUrl, window.location.origin);
                url.searchParams.set('page', page);
                if (search) url.searchParams.set('search', search);

                fetch(url.toString(), {
                        method: 'GET',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    })
                    .then(response => response.json().then(data => {
                        if (!response.ok) throw data;
                        return data;
                    }))
                    .then(result => {
                        renderRows(result.data || [], result.current_page, result.per_page);
                        renderPagination(result, 'paginationWrapper', 'tableInfo', page => loadData(page, currentSearch));
                    })
                    .catch(error => {
                        tableBody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-danger">Failed to load data.</td></tr>';
                        renderPagination({}, 'paginationWrapper', 'tableInfo');
                        showToast('Could not load data.', 'error');
                        console.error(error);
                    });
            }

            function deleteItem(id, btn) {
                Swal.fire({
                    title: "Delete Today's Focus?",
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

                    fetch(`${destroyUrl}/${id}`, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': getCsrfToken(),
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        })
                        .then(response => response.json().then(data => {
                            if (!response.ok) throw data;
                            return data;
                        }))
                        .then(res => {
                            showToast(res.message || 'Deleted successfully.', 'success');
                            loadData(currentPage, currentSearch);
                        })
                        .catch(error => {
                            btn.disabled = false;
                            showToast(error?.message || 'Failed to delete.', 'error');
                        });
                });
            }

            if (searchInput) {
                let searchTimeout;
                searchInput.addEventListener('input', function() {
                    const keyword = this.value.trim();
                    clearTimeout(searchTimeout);
                    searchTimeout = setTimeout(() => loadData(1, keyword), 300);
                });
            }

            loadData(1, '');
        });
    </script>
@endpush
