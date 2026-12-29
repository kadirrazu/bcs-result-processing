@extends('layouts.app')
@section('title', 'NC3 Manual Choice Adjustment')

@section('page-header')
    <div class="d-flex align-items-center justify-content-between gap-3">
        <div>
            <div class="page-pretitle">NC3 Choice Dataset v{{ $record->version }}</div>
            <h2 class="page-title">Manual Choice Adjustment</h2>
        </div>
        <a class="btn btn-outline-secondary" href="{{ route('non-cadre.choice.version', $record->id) }}">Back to Dataset</a>
    </div>
@endsection

@section('content')
    @if($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    <form method="get" class="card mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-lg-4">
                    <label class="form-label" for="nc3-mode">Apply to</label>
                    <select class="form-select" id="nc3-mode" name="mode">
                        <option value="candidate" @selected($filters['mode'] === 'candidate')>One registration</option>
                        <option value="holders" @selected($filters['mode'] === 'holders')>Candidates with the selected choice</option>
                        <option value="subjects" @selected($filters['mode'] === 'subjects')>Selected Bachelor Subjects</option>
                        <option value="except_subjects" @selected($filters['mode'] === 'except_subjects')>All except selected Bachelor Subjects</option>
                    </select>
                    <div class="mt-3" data-nc3-registration>
                        <label class="form-label" for="nc3-reg">Registration</label>
                        <input class="form-control" id="nc3-reg" name="reg" maxlength="20" value="{{ $filters['reg'] }}">
                    </div>
                </div>
                <div class="col-lg-4">
                    <label class="form-label" for="nc3-posts">Choice codes to remove</label>
                    <select class="form-select" id="nc3-posts" name="posts[]" required multiple size="6">
                        @foreach($posts as $post)
                            <option value="{{ $post->post_code }}" @selected(in_array((string) $post->post_code, $filters['posts'], true))>{{ $post->post_code }} · {{ $post->post_title }}</option>
                        @endforeach
                    </select>
                    <div class="form-hint">Select multiple codes for one registration. For a group, select one code.</div>
                </div>
                <div class="col-lg-4" data-nc3-subjects>
                    <label class="form-label" for="nc3-subjects">Bachelor Subjects</label>
                    <select class="form-select" id="nc3-subjects" name="subjects[]" multiple size="6">
                        @foreach($subjects as $code => $name)
                            <option value="{{ $code }}" @selected(in_array((string) $code, $filters['subjects'], true))>{{ $code }} · {{ $name }}</option>
                        @endforeach
                    </select>
                    <div class="form-hint">With “All except”, candidates without a recorded subject are included in the preview.</div>
                </div>
            </div>
        </div>
        <div class="card-footer">
            <button class="btn btn-primary" name="preview" value="1">Preview Exclusions</button>
        </div>
    </form>

    @if($preview)
        <form method="post" class="card" action="{{ route('non-cadre.choice.adjust.apply', $record->id) }}">
            @csrf
            <input type="hidden" name="mode" value="{{ $filters['mode'] }}">
            <input type="hidden" name="reg" value="{{ $filters['reg'] }}">
            <input type="hidden" name="revision" value="{{ $preview['revision'] }}">
            @foreach($filters['posts'] as $code)
                <input type="hidden" name="posts[]" value="{{ $code }}">
            @endforeach
            @foreach($filters['subjects'] as $code)
                <input type="hidden" name="subjects[]" value="{{ $code }}">
            @endforeach
            <div class="card-header">
                <div>
                    <h3 class="card-title">Preview · {{ number_format($preview['count']) }} matching candidates</h3>
                    @if($preview['empty'])
                        <p class="text-danger mb-0">{{ number_format($preview['empty']) }} would have no effective choice and would be excluded from NC4 consideration.</p>
                    @endif
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter mb-0">
                    <thead><tr><th>Select</th><th>Registration</th><th>Bachelor Subject</th><th>Current Effective Choice</th><th>After Exclusion</th></tr></thead>
                    <tbody>
                        @forelse($preview['items'] as $item)
                            <tr>
                                <td><input class="form-check-input" type="checkbox" name="selected[]" value="{{ $item->id }}" aria-label="Select {{ $item->reg }}"></td>
                                <td><a href="{{ route('non-cadre.choice.item.show', $item->id) }}">{{ $item->reg }}</a></td>
                                <td>{{ $item->bachelor_subject_code ?: '—' }} @if($item->bachelor_subject_code)<div class="text-secondary">{{ $subjects->get($item->bachelor_subject_code, 'Subject name unavailable') }}</div>@endif</td>
                                <td>@include('non-cadre.choice.partials.choice-lane', ['codes' => $item->before, 'badgeClass' => 'bg-azure-lt'])</td>
                                <td>
                                    @if($item->after)
                                        @include('non-cadre.choice.partials.choice-lane', ['codes' => $item->after, 'badgeClass' => 'bg-green-lt'])
                                    @else
                                        <span class="badge bg-red-lt">No Effective Choice</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-secondary py-4">No matching effective choices.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @include('components.report-pagination', ['paginator' => $preview['items']])
            @if($preview['count'])
                <div class="card-body">
                    <label class="form-label" for="nc3-reason">Adjustment reason</label>
                    <textarea class="form-control" id="nc3-reason" name="reason" required minlength="3" maxlength="2000" rows="2">{{ old('reason') }}</textarea>
                    <label class="form-check mt-3">
                        <input class="form-check-input" type="checkbox" name="confirm" value="1" required>
                        <span class="form-check-label">I reviewed the preview and confirm that candidates left with no effective choice will be excluded from NC4 consideration.</span>
                    </label>
                    <div class="btn-list">
                        <button class="btn btn-outline-danger" type="submit" name="scope" value="selected">Exclude for Selected Rows</button>
                        <button class="btn btn-danger" type="submit" name="scope" value="all">Exclude for All {{ number_format($preview['count']) }} Matches</button>
                    </div>
                </div>
            @endif
        </form>
    @endif
@endsection

@push('scripts')
<script>
(() => {
    const mode = document.getElementById('nc3-mode');
    const registration = document.querySelector('[data-nc3-registration]');
    const subjects = document.querySelector('[data-nc3-subjects]');
    const update = () => {
        registration.hidden = mode.value !== 'candidate';
        registration.querySelector('input').disabled = registration.hidden;
        subjects.hidden = !['subjects', 'except_subjects'].includes(mode.value);
        subjects.querySelector('select').disabled = subjects.hidden;
    };
    mode.addEventListener('change', update);
    update();
})();
</script>
@endpush
