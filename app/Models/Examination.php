<?php

namespace App\Models;

use App\Enums\ExaminationStatus;
use App\Enums\ExaminationType;
use App\Enums\ResultVisibilityModule;
use Database\Factories\ExaminationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Central registry entry for one physically isolated BCS examination database.
 */
class Examination extends Model
{
    /** @use HasFactory<ExaminationFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'bcs_number',
        'name',
        'slug',
        'database_name',
        'bcs_type',
        'special_bcs_settings',
        'non_cadre_enabled',
        'advertisement_date',
        'age_calculation_date',
        'status',
        'is_enabled',
        'is_completed',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'bcs_number' => 'integer',
            'status' => ExaminationStatus::class,
            'bcs_type' => ExaminationType::class,
            'special_bcs_settings' => 'array',
            'non_cadre_enabled' => 'boolean',
            'advertisement_date' => 'date',
            'age_calculation_date' => 'date',
            'is_enabled' => 'boolean',
            'is_completed' => 'boolean',
            'written_final_decoded' => 'boolean',
            'cadre_disposition_decoded' => 'boolean',
            'database_checked_at' => 'datetime',
            'database_migration_batch' => 'integer',
        ];
    }

    public function hasNonCadreProcessing(): bool
    {
        return $this->non_cadre_enabled ?? true;
    }

    public function isDecoded(ResultVisibilityModule $module): bool
    {
        return (bool) $this->getAttribute($module->column());
    }

    public function isSelectable(): bool
    {
        return $this->is_enabled && $this->status !== ExaminationStatus::Archived;
    }

    public function databaseIsConnected(): bool
    {
        return $this->database_health_status === 'connected';
    }
}
