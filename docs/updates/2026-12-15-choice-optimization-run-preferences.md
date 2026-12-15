# Choice Optimization run preferences

Secondary Choice has an examination-level On/Off setting. Existing examinations start with the source enabled. Turning it off makes the source unavailable for the next run. Previously approved batches remain available for review, and the results of earlier runs keep their recorded source selections.

After a run is queued, the form remembers the selections for Secondary Choice, Previous BCS Repository and Google Form for that examination. A source must be enabled and have the data required by the run before it can be selected. The mandatory Written-track Filter runs last.

Allocation Reporting → Candidate Search shows the final ordered choices frozen for the Allocation run, including empty lists. Secondary choices excluded from that run appear as reference data. Earlier source metadata is used only when it can be matched to the frozen run.

Run `php artisan examination:migrate` for each examination that will use this update. Then clear Laravel caches and restart the queue workers.
