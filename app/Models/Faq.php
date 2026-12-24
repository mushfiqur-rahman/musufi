<?php

namespace App\Models;

use App\Enums\FaqTopic;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A question on the /faq page, written in Admin > FAQ. */
class Faq extends Model
{
    protected $fillable = ['topic', 'question', 'answer', 'is_published', 'sort'];

    protected function casts(): array
    {
        return ['topic' => FaqTopic::class, 'is_published' => 'boolean'];
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort')->orderBy('id');
    }
}
