<?php

namespace App\Models;

use App\Enums\ReportPriority;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// status und user_id sind nicht fillable: Die setzt nur der Server.
#[Fillable(['type', 'priority', 'latitude', 'longitude', 'description'])]
class Report extends Model
{
    /** @use HasFactory<ReportFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'open',
        'priority' => 'medium',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ReportType::class,
            'priority' => ReportPriority::class,
            'status' => ReportStatus::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'resolved_at' => 'datetime',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function statusChanges(): HasMany
    {
        return $this->hasMany(ReportStatusChange::class)->latest('id');
    }

    // Filter aus der Anfrage (?status=...&type=...&priority=...), unbekannte Werte werden ignoriert.
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $status = ReportStatus::tryFrom($filters['status'] ?? '');
        $type = ReportType::tryFrom($filters['type'] ?? '');
        $priority = ReportPriority::tryFrom($filters['priority'] ?? '');

        return $query
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($priority, fn ($q) => $q->where('priority', $priority));
    }

    // Daten für die Karte: nur das, was der Browser wirklich braucht.
    public function toMapArray(): array
    {
        return [
            'id' => $this->id,
            'lat' => $this->latitude,
            'lng' => $this->longitude,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'priority' => $this->priority->value,
            'priority_label' => $this->priority->label(),
            'weight' => $this->priority->weight(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'description' => str($this->description)->limit(120)->toString(),
            'created_at' => $this->created_at->format('d.m.Y H:i'),
            'url' => route('reports.show', $this),
        ];
    }
}
