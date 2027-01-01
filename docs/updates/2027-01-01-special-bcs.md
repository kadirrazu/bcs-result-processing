# Special BCS workflow

Use **Examination → Add/Edit → Special BCS**. Apply the central migration with
`php artisan migrate`, then run
`php artisan examination:migrate <examination-slug>` before opening its workspace.
Run `php artisan optimize:clear` after replacing the files and restart any persistent import queue workers.

Use **Enable Non-Cadre Processing** under **Examination → Add/Edit** to show or
hide Non-Cadre Processing for that examination. It is enabled by default for
existing and new examinations. Turning it off also disables direct access to
Non-Cadre pages. Re-enabling it restores access to the existing records.

## Operator sequence

1. Import Registration and Preliminary marks, approve the cut-off and finalize Preliminary.
2. Map Viva candidates from the finalized Preliminary pass list. Import the Viva board marks,
   reconcile, process and finalize Viva.
3. If Mental Ability is enabled, download its candidate CSV after Preliminary is finalized.
   Use the `user,reg,mark` headers. Keep the user and registration numbers from the
   template. Enter a numeric mark or `ABS` as text for every finalized Preliminary
   passer, then upload the complete CSV. The Overview shows the status and totals
   for the current Preliminary finalization.
   Viva and Mental Ability can run independently in either order. Re-finalizing Preliminary
   creates a new population that requires its own Mental Ability CSV.
4. Finalize the Circular, Choice Validation, and Choice Optimization. Special BCS has
   no Written-track filter. Post eligibility uses the candidate's Bachelor Subject and the finalized
   allocation-ready choices.
5. Generate and review Merit. Generation prepares the score snapshot automatically, ranks
   Common Merit and the eligible candidates for each post, and leaves Merit finalization to the operator.
6. Finalize Merit, then use the existing Seat Breakup, Allocation, disposition and reporting steps.

For the initial 51st Special BCS Health reference, configure Assistant Surgeon and Assistant
Dental Surgeon in the Circular using the approved post codes, subjects, and vacancies.
The software ships configurable rules and does not seed examination-specific posts or candidates.
The defaults are in `config/special-bcs.php`. Total full mark is computed from the enabled tests.
Mental Ability fail and absent candidates are excluded from Merit and Allocation.
