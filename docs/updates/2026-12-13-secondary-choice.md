# Secondary Choice per optimization run

Secondary Choice accepts a candidate's revised ordered choice list from Viva OMR, an online re-choice collection, or another source using the existing XLSX or CSV template. Upload, review, validation, and approval use the existing workflow.

In **Choice Optimization Run**, leave **Use approved Secondary Choice** checked to use the existing effective-choice rules. Clear it to start directly from current Finalized Choice Validation. The run stores this selection and uses it again during finalization. Previously approved batches remain available for use in later runs.

For a run using specific earlier BCS records, select **Use Only Selected** for the historical sources and enable **Previous BCS Repository**. Clear **Latest valid Google Form dataset** when the run should use the selected repository records only. The Written-track Filter still runs last. After finalizing a new optimization result, follow the existing Allocation readiness and input freeze steps.

Restart the Laravel queue worker after deployment so jobs can use the new run setting. The database schema is unchanged.
