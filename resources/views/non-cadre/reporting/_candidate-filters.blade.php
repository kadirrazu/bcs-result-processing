<form method="get" action="{{ url()->current() }}" class="card card-body mb-3 no-print">
    <div class="row g-2 align-items-end">
        @if($mode === 'booklet')
            <div class="col-sm">
                <label class="form-label" for="nc-registration">Registration / Roll</label>
                <input id="nc-registration" name="registration" class="form-control" type="search" maxlength="20" value="{{ request('registration') }}">
            </div>
            <div class="col-sm">
                <label class="form-label" for="nc-candidate-name">Candidate Name</label>
                <input id="nc-candidate-name" name="candidate_name" class="form-control" type="search" maxlength="100" value="{{ request('candidate_name') }}" placeholder="Full or partial name">
            </div>
        @endif
        <div class="col-sm">
            <label class="form-label" for="nc-report-merit">{{ $filterMeritLabel }} Position</label>
            <input id="nc-report-merit" name="merit_position" class="form-control" type="number" min="1" value="{{ request('merit_position') }}">
        </div>
        <div class="col-sm">
            <label class="form-label" for="nc-report-post">Allocated Post Code</label>
            <input id="nc-report-post" name="allocated_post" class="form-control" type="search" maxlength="50" value="{{ request('allocated_post') }}">
        </div>
        @if(!($allocatedOnly ?? false))
            <div class="col-sm">
                <label class="form-label" for="nc-report-status">Allocation Status</label>
                <select id="nc-report-status" name="allocation_status" class="form-select">
                    <option value="">All statuses</option>
                    <option value="ALLOCATED" @selected(request('allocation_status') === 'ALLOCATED')>Allocated</option>
                    <option value="NOT_ALLOCATED" @selected(request('allocation_status') === 'NOT_ALLOCATED')>Not Allocated</option>
                </select>
            </div>
        @endif
        <div class="col-auto btn-list">
            <button class="btn btn-primary">Search</button>
            <a class="btn btn-outline-secondary" href="{{ url()->current() }}">Reset</a>
        </div>
    </div>
</form>
