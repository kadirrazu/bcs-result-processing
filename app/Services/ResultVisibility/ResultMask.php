<?php

namespace App\Services\ResultVisibility;

use App\Enums\ResultVisibilityModule;
use App\Models\ReportingExportRun;
use App\Support\Examinations\ExaminationContext;

final readonly class ResultMask
{
    public function __construct(private ExaminationContext $context)
    {
    }

    public function coded(ResultVisibilityModule $module): bool
    {
        return ! ($this->context->current()?->isDecoded($module) ?? true);
    }

    public function allocationExportMatches(ReportingExportRun $run): bool
    {
        $snapshot = (array) $run->source_snapshot;

        return (bool) ($snapshot['result_coded'] ?? false) === $this->coded(ResultVisibilityModule::CadreDisposition);
    }
}
