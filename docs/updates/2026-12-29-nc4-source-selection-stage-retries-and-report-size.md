# NC4 historical source selection, stage retries and report rendering

Apply this Paste & Replace update to `project-reference-bcs-rp-23-12-2026-11-16-PM.zip`. Run the examination migration for each examination where this update will be used.

```shell
php artisan examination:migrate
php artisan optimize:clear
php artisan queue:restart
```

## Previous BCS sources

Open **Non-Cadre → NC4 → Previous BCS Sources** and use **Include Selected**, **Exclude Selected** or **Include Selected Only**. An empty selection with **Include Selected Only** excludes all Previous BCS sources from future NC4 runs. The migration seeds each existing selection once from Cadre settings. New sources start excluded in NC4. Pulls and confirmed identity matches remain shared. A selected NC source must be pulled and its pending matches resolved before freezing.

The next NC4 Input Freeze records its source set. Changing the NC selection after an unfinished run was frozen requires a new NC4 Input Freeze. Finalized runs continue to use the source selection recorded by their run. Legacy runs retain their original Cadre-based selection rules. The Google Form screening rules and the finalized A5 exclusion still apply separately. NC Merit can rank a confirmed Previous BCS match even when it is excluded from NC4 Allocation.

## Stage recovery

Use **Retry NC4.x** on a failed run to requeue the affected stage on the same version. A Phase-2 failure keeps the saved Input Freeze and Phase-1 result. The worker checks the frozen authority again before it processes the stage. A change to required inputs still requires a new freeze. Completed-stage results, status and audit records are committed together.

## Reports

The NC5 merit, candidate and post HTML reports use 50 candidate rows per page. Post-wise Serial Merit shows one print-layout page at a time. PDF exports include the full report and feed mPDF bounded HTML batches to avoid its input-size limit. Finalization now inserts allocation rows in batches to avoid oversized database statements. The existing result-integrity hash is computed in batches without changing its format.
