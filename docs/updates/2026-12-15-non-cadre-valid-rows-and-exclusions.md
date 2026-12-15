# Non-Cadre valid-row finalization and eligibility exclusions

## NC3 — Choice Validation & Adjustment

Open the existing **Needs Review** dataset. Review the valid and invalid row totals, confirm the exclusion, and select **Finalize Valid Rows Only**. The action needs at least one valid row and works with the previously validated upload. Invalid rows remain available under **Invalid Candidate / Identity**. Finalization audits both accepted and excluded counts. NC4 uses only valid candidate rows with an eligible population status and an effective choice list.

## NC4 — Non-Cadre Allocation

NC4 excludes candidates with a passing allocation in the current finalized Cadre Allocation A5 run. It also excludes candidates whose identity has a confirmed match in any **Included** Previous BCS Repository source, independent of the components selected for the Choice Optimization run. Pull included sources and resolve pending match reviews before starting NC4. The existing rules for accepted Google Form evidence continue to apply.

Start a fresh **Input Freeze** if NC4 was already frozen with included historical sources before this update. If an older finalized run has an allocation for an excluded candidate, NC5 requires a new NC4 Input Freeze and finalization before reporting.

## Installation

Extract the Paste & Replace ZIP into the existing project root and replace matching files. Run `php artisan optimize:clear`. Run `php artisan queue:restart` if a queue worker is running. The patch uses existing tables and needs no migration.
