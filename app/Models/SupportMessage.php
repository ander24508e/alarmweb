<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportMessage extends Model
{
    public const STATUS_NEW = 'new';

    public const STATUS_REVIEW = 'review';

    public const STATUS_DONE = 'done';

    /** Estados del mensaje y su etiqueta en el panel. */
    public const STATUSES = [
        self::STATUS_NEW => 'Nuevo',
        self::STATUS_REVIEW => 'En revisión',
        self::STATUS_DONE => 'Atendido',
    ];

    /** Asuntos que la ciudadanía puede elegir en el formulario. */
    public const SUBJECTS = [
        'general' => 'Consulta general',
        'alarmas' => 'Alarmas comunitarias',
        'capacitaciones' => 'Capacitaciones',
        'pagina' => 'Problema con la página',
        'otro' => 'Otro',
    ];

    protected $fillable = ['name', 'email', 'phone', 'subject', 'message', 'ip_address'];

    protected $attributes = ['status' => self::STATUS_NEW];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_NEW);
    }

    public function subjectLabel(): string
    {
        return self::SUBJECTS[$this->subject] ?? ucfirst($this->subject);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function isNew(): bool
    {
        return $this->status === self::STATUS_NEW;
    }
}
