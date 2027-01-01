<h2>{{ $exam?->name }}</h2>
<h3>Special BCS Candidate Result</h3>
@include('special-bcs._individual-scores', ['merit' => $result instanceof \App\Models\MeritResult ? $result : null])
