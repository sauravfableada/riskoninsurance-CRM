@extends('layouts.app')

@section('page_title', 'Meetings')

@section('content')
<div class="container-fluid p-0">

    <div class="card border-0 shadow-sm overflow-hidden" id="googleCalendarSection">
        <div class="card-header bg-white border-bottom-0 py-3 px-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
                <div class="d-flex align-items-center gap-3">
                    <h4 class="fw-bold mb-0">Manage Meetings</h4>
                </div>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    @include('crm.partials.module-access-bar', [
                        'module' => 'meetings',
                        'actions' => ['create', 'edit', 'delete', 'export'],
                    ])
                    <span data-crm-perm-wrap="1" data-module="meetings" data-action="export" class="d-inline-flex align-items-center">
                        <span class="crm-perm-allowed {{ auth()->user()?->hasMatrixPermission('export_meetings') ? '' : 'd-none' }}">
                            <a href="{{ route('meetings.export') }}" class="btn btn-outline-dark-blue">
                                <i class="fa-solid fa-download me-1"></i>Export
                            </a>
                        </span>
                        <span class="crm-perm-restricted d-none"></span>
                    </span>
                    <span data-crm-perm-wrap="1" data-module="meetings" data-action="create" class="d-inline-flex align-items-center">
                        <span class="crm-perm-allowed {{ auth()->user()?->hasMatrixPermission('create_meetings') ? '' : 'd-none' }}">
                            <a href="{{ route('meetings.create') }}" class="btn btn-dark-blue">
                                <i class="bi bi-plus-lg me-1"></i>Add Meeting
                            </a>
                        </span>
                        <span class="crm-perm-restricted d-none"></span>
                    </span>
                </div>
            </div>
            
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: 250px;">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" id="meetingsSearch" class="form-control border-start-0" placeholder="Search meetings...">
                    </div>
                    <button class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1 bg-white" type="button" data-bs-toggle="collapse" data-bs-target="#filterCollapse" aria-expanded="true" aria-controls="filterCollapse">
                        <i class="fa fa-filter"></i> Filters
                    </button>
                </div>
                <div class="d-flex align-items-center gap-2 small">
                    <span class="text-muted">Show per page:</span>
                    <select id="perPageSelect" class="form-select form-select-sm" style="width: 70px;">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
            </div>

            <div class="collapse show mt-3" id="filterCollapse">
                <div class="card card-body bg-light border-0 rounded-3 p-2 p-md-3">
                    <div class="row g-2 g-md-3 align-items-end">
                        <div class="col-6 col-md-3">
                            <label class="form-label small text-muted mb-1">Meeting Type</label>
                            <select id="filterMeetingType" class="form-select form-select-sm">
                                <option value="">Select Meeting Type</option>
                                <option value="online">Online</option>
                                <option value="offline">Offline</option>
                                <option value="phone">Phone Call</option>
                                <option value="video">Video Conference</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small text-muted mb-1">Created By</label>
                            <select id="filterCreatedBy" class="form-select form-select-sm">
                                <option value="">All Users</option>
                                @foreach($users ?? [] as $user)
                                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small text-muted mb-1">Status</label>
                            <select id="filterStatus" class="form-select form-select-sm">
                                <option value="">All Statuses</option>
                                <option value="pending">Pending</option>
                                <option value="resheduled">Rescheduled</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small text-muted mb-1">Start Date</label>
                            <input type="date" id="filterFromDate" class="form-control form-control-sm" name="from_date" placeholder="dd-mm-yyyy">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small text-muted mb-1">End Date</label>
                            <input type="date" id="filterToDate" class="form-control form-control-sm" name="to_date" placeholder="dd-mm-yyyy">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small text-muted mb-1">Date Range</label>
                            <select id="filterDateRange" class="form-select form-select-sm">
                                <option value="">Custom</option>
                                <option value="today">Today</option>
                                <option value="this_week">This Week</option>
                                <option value="this_month">This Month</option>
                                <option value="this_year">This Year</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <button type="button" id="clearFiltersBtn" class="btn btn-sm btn-dark text-white px-3 w-100" style="background-color: #0f172a; border-color: #0f172a;">Clear</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 responsive-table">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4 d-none d-md-table-cell">Sr.No</th>
                            <th class="ps-4">Title & Customer / Lead</th>
                            <th class="text-start">Scheduled At</th>
                            <th class="d-none d-md-table-cell">Location</th>
                            <th class="d-none d-md-table-cell">Staff</th>
                            <th class="d-none d-md-table-cell">Calendar</th>
                            <th class="d-none d-md-table-cell">Status</th>
                            <th class="text-end pe-4 d-none d-md-table-cell" style="width: 120px;">Actions</th>
                            <th class="text-center d-md-none" style="width: 80px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Data will be loaded via AJAX -->
                    </tbody>
                </table>
            </div>
            
            <div id="meetingPaginationContainer" class="px-4 pb-3 pt-0"></div>
        </div>
    </div>
</div>
@endsection

@push('styles')
    <link rel="stylesheet"
        href="{{ (config('app.public_path') ? '/' . trim(config('app.public_path'), '/') . '/css/main.css' : '/css/main.css') }}?v={{ filemtime(public_path('css/main.css')) }}.css') }}?v={{ filemtime(public_path('css/main.css')) }}">
@endpush

@push('scripts')
    @include('crm.partials.module-permissions', [
        'module' => 'meetings',
        'permissions' => [
            'view' => auth()->user()?->hasMatrixPermission('view_meetings'),
            'create' => auth()->user()?->hasMatrixPermission('create_meetings'),
            'edit' => auth()->user()?->hasMatrixPermission('edit_meetings'),
            'delete' => auth()->user()?->hasMatrixPermission('delete_meetings'),
        ],
    ])
    <script src="{{ (config('app.public_path') ? '/' . trim(config('app.public_path'), '/') . '/js/meeting.js' : '/js/meeting.js') }}"></script>
@endpush
