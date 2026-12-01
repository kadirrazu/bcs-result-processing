# Result visibility trial

The two examination settings cover Written result output and Cadre Allocation from A4 through A8, including candidate-bearing Cadre Reports. The Administrator can change each setting independently through the Written Final Result or A7 screen. Existing examinations start Decoded after migration. Examinations created afterwards start Coded.

Create the separate verification accounts from **Decode Credentials** before trying the switches. Successful changes are recorded in the database and in daily files under `storage/logs/result-visibility/`. The on-screen history shows changes made with a Chairman or Member and an IT Representative. IT-only changes remain in the database and file logs. New Decode Credentials require a designation. Existing credentials can keep a blank designation. The switch changes presentation and generated output only. Processing, finalization, filters and publication dispositions continue using original values. Registration and the Dynamic Query Builder retain their existing access and output behavior. This trial offers masking on specified output, with existing routes and search still capable of showing or correlating information.

Generate a fresh A8 export or Cadre report after changing visibility when the previous file's visibility differs. Files already downloaded retain the data they were generated with. The coded DBF leaves the numeric cadre code column blank, preserving compatibility with the original DBF schema.

## Test and restore the baseline

- Use the verified baseline commit `72161f88b26ac3cc8dd993f8ff23a7bde331cac5`. Keep the trial changes in dedicated commits.
- Run `php artisan migrate` against the central database. The trial has no examination-database migration. Run `php artisan test` on the disposable validation environment before release.
- Before the trial, back up the central database and record the trial migrations' batch. For a disposable environment that must return to its exact pre-trial data state, also snapshot the examination databases and generated-file storage. The trial migrations add two visibility columns and the Decode credentials and audit tables, including the designation field.
- To remove the trial, stop web requests and queue workers. Back up the Decode audit if it needs to be retained. Roll back only the trial migrations, in reverse order, while the trial code is still present. If they share the latest deployment batch, use the command below. If the designation migration ran in a separate batch, roll it back first with its own path and batch number, then roll back the two original migrations with their paths and batch number. Check the pending operations with `--pretend` first.

```console
php artisan migrate:rollback --path=database/migrations/2026_12_01_220200_add_designation_to_decode_credentials.php --path=database/migrations/2026_12_01_220100_create_decode_credentials_and_audit.php --path=database/migrations/2026_12_01_220000_add_result_visibility_to_examinations.php
```

- Revert the trial commits in reverse order. If the test branch has no later changes, returning its deployment to the baseline commit restores the original source tree exactly. Clear application caches with `php artisan optimize:clear` and resume queue workers with the restored code.
- Trial-era user records, candidate input, marks, and decisions made through the existing workflows remain in their existing tables. For an exact disposable test rollback, restore the pre-trial database and generated-file snapshots together. For a live deployment, replace trial-generated masked exports through the original reporting workflow as needed. Preserve any records produced after the trial by using targeted schema rollback instead of restoring an older database backup.
