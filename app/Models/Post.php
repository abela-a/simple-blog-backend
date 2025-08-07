<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Post extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'title',
        'content',
        'excerpt',
        'tags',
        'category_code',
        'user_id',
        'is_published',
        'published_at',
        'featured_image',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'reading_time',
        'status',
    ];

    protected $casts = [
        'tags' => 'array',
        'meta_keywords' => 'array',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        'reading_time' => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($post) {
            if (empty($post->slug)) {
                $post->slug = Str::slug($post->title);
            }

            if (empty($post->excerpt) && ! empty($post->content)) {
                $post->excerpt = Str::limit(strip_tags($post->content), 150);
            }

            if (! empty($post->content)) {
                $wordCount = str_word_count(strip_tags($post->content));
                $post->reading_time = max(1, ceil($wordCount / 200));
            }
        });

        static::updating(function ($post) {
            if ($post->isDirty('title') && empty($post->getOriginal('slug'))) {
                $post->slug = Str::slug($post->title);
            }

            if ($post->isDirty('content') && empty($post->excerpt)) {
                $post->excerpt = Str::limit(strip_tags($post->content), 150);
            }

            if ($post->isDirty('content')) {
                $wordCount = str_word_count(strip_tags($post->content));
                $post->reading_time = max(1, ceil($wordCount / 200));
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true)
            ->where('status', 'published')
            ->whereNotNull('published_at');
    }

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    public function scopeByCategory($query, $categoryCode)
    {
        return $query->where('category_code', $categoryCode);
    }

    public function scopeByTag($query, $tag)
    {
        return $query->whereJsonContains('tags', $tag);
    }

    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('title', 'LIKE', "%{$search}%")
                ->orWhere('content', 'LIKE', "%{$search}%")
                ->orWhere('excerpt', 'LIKE', "%{$search}%");
        });
    }

    public function getIsPublishedAttribute($value)
    {
        return $value && $this->status === 'published' && $this->published_at !== null;
    }

    public function getRouteKeyName()
    {
        return 'slug';
    }

    public function setTitleAttribute($value)
    {
        $this->attributes['title'] = $value;

        if (empty($this->attributes['meta_title'])) {
            $this->attributes['meta_title'] = $value;
        }
    }

    public function setStatusAttribute($value)
    {
        $this->attributes['status'] = $value;

        if ($value === 'published' && ! $this->published_at) {
            $this->attributes['published_at'] = now();
            $this->attributes['is_published'] = true;
        }
    }
}
