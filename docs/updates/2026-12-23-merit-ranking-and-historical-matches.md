# Examination merit settings and historical allocation checks

Apply the Paste & Replace ZIP to GitHub baseline `b3219bec45482f93db69ad2a1053dfd93b20b028`. Select the examination database and run the existing examination migration command. For every existing examination that will use the update, migrate that database through the normal examination migration workflow.

```shell
php artisan examination:migrate
php artisan optimize:clear
php artisan queue:restart
```

## Merit Generation

An administrator can edit General, Technical and Common Merit from **Merit Settings**. Each run records its effective criteria. The Technical Cadre-wise list follows the Technical Merit order after applying the existing track and Circular eligibility checks. Existing Merit runs without a saved rules snapshot retain legacy ranking and Tie Review behavior.

## Non-Cadre Merit

An administrator can edit the criteria and choose **NC Merit** or **Common Merit** in **Non-Cadre → Merit & Allocation Settings**. The default for a new freeze is NC Merit. NC Merit is generated during the next NC4 Input Freeze for all remaining merit-eligible candidates. A finalized Cadre A5 allocation excludes the candidate from this list even when Publication Control marks it Withheld or Cancelled. Confirmed historical exclusions retain their NC Merit positions and remain excluded from NC4 Allocation.

The default NC Merit ranking order is higher Grand Total, higher age, higher Written Total, higher Preliminary Mark, then earlier Graduation Year. Tie Review uses all five criteria. Remaining ties are ordered by registration/roll and then the internal registration ID. Common and NC Merit use the higher eligible Grand Total for the GT track, with General selected on an equal Grand Total.

Use **NC Merit & Tie Review** after freezing the inputs. Each new NC4 run records the selected source. NC5 uses the source recorded by the run. Existing completed and frozen NC4 outputs retain their legacy Common Merit position semantics. The existing XLSX and DBF field names stay available for Common Merit exports. NC Merit exports use `nc_merit_position` or `NC_MERIT`.

## Historical Source Match Report

Open **Historical Source Matches** from Cadre Allocation Reporting or NC5. The report uses the finalized allocation and the current Historical Previous BCS source inclusion flags. It counts confirmed matches per candidate, splits them into Included only, Not Included only, and Both, and allows filtering by source. The report shows the current publication status on Cadre results and respects the existing result visibility setting. Sources without current pulled data are identified as coverage gaps.
