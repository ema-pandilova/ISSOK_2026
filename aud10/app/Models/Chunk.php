<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\AsVector;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Chunk extends Model
{
    protected $fillable = ['document_id', 'position', 'heading', 'anchor', 'content', 'tokens', 'embedding'];

    protected $hidden = ['embedding'];

    protected function casts(): array
    {
        return [
            'embedding' => AsVector::class,
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * Where a citation points: the docs page section, or our own chunk viewer.
     */
    public function link(): string
    {
        return $this->document->url
            ? $this->document->url.($this->anchor ? "#{$this->anchor}" : '')
            : route('documents.show', $this->document).'#chunk-'.$this->position;
    }

    /** "Validation › Form Request Validation" */
    public function label(): string
    {
        return $this->heading
            ? "{$this->document->title} › {$this->heading}"
            : $this->document->title;
    }
}
