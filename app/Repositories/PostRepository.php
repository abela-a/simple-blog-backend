<?php

namespace App\Repositories;

use App\Interfaces\PostRepositoryInterface;
use App\Models\Post;
use Illuminate\Support\Str;

class PostRepository implements PostRepositoryInterface
{
    protected $model;

    public function __construct(Post $model)
    {
        $this->model = $model;
    }

    public function all(array $filters = [])
    {
        $query = $this->model->with(['user:id,name,email']);

        $this->applyFilters($query, $filters);

        if (isset($filters['per_page'])) {
            return $query->paginate($filters['per_page']);
        }

        return $query->get();
    }

    public function findById($id)
    {
        return $this->model->with(['user:id,name,email'])->findOrFail($id);
    }

    public function findBySlug($slug)
    {
        return $this->model->with(['user:id,name,email'])->where('slug', $slug)->firstOrFail();
    }

    public function create(array $data)
    {
        return $this->model->create($data);
    }

    public function update($id, array $data)
    {
        $post = $this->findById($id);
        $post->update($data);

        return $post->fresh(['user:id,name,email']);
    }

    public function delete($id)
    {
        $post = $this->findById($id);

        return $post->delete();
    }

    public function publish($id)
    {
        $post = $this->findById($id);
        $post->update([
            'status' => 'published',
            'is_published' => true,
            'published_at' => now(),
        ]);

        return $post->fresh(['user:id,name,email']);
    }

    public function unpublish($id)
    {
        $post = $this->findById($id);
        $post->update([
            'status' => 'draft',
            'is_published' => false,
        ]);

        return $post->fresh(['user:id,name,email']);
    }

    public function getPublished(array $filters = [])
    {
        $query = $this->model->published()->with(['user:id,name,email']);

        $this->applyFilters($query, $filters);

        if (isset($filters['per_page'])) {
            return $query->paginate($filters['per_page']);
        }

        return $query->get();
    }

    public function getByUser($userId, array $filters = [])
    {
        $query = $this->model->where('user_id', $userId)->with(['user:id,name,email']);

        $this->applyFilters($query, $filters);

        if (isset($filters['per_page'])) {
            return $query->paginate($filters['per_page']);
        }

        return $query->get();
    }

    public function getByCategory($categoryCode, array $filters = [])
    {
        $query = $this->model->byCategory($categoryCode)->with(['user:id,name,email']);

        $this->applyFilters($query, $filters);

        if (isset($filters['per_page'])) {
            return $query->paginate($filters['per_page']);
        }

        return $query->get();
    }

    public function getByTag($tag, array $filters = [])
    {
        $query = $this->model->byTag($tag)->with(['user:id,name,email']);

        $this->applyFilters($query, $filters);

        if (isset($filters['per_page'])) {
            return $query->paginate($filters['per_page']);
        }

        return $query->get();
    }

    public function search($searchQuery, array $filters = [])
    {
        $query = $this->model->search($searchQuery)->with(['user:id,name,email']);

        $this->applyFilters($query, $filters);

        if (isset($filters['per_page'])) {
            return $query->paginate($filters['per_page']);
        }

        return $query->get();
    }

    private function applyFilters($query, array $filters)
    {
        // Filter by status
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Filter by category
        if (isset($filters['category'])) {
            $query->byCategory($filters['category']);
        }

        // Filter by tags
        if (isset($filters['tag'])) {
            $query->byTag($filters['tag']);
        }

        // Filter by published status
        if (isset($filters['published']) && $filters['published']) {
            $query->published();
        }

        // Filter by user
        if (isset($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        // Search filter
        if (isset($filters['search'])) {
            $query->search($filters['search']);
        }

        // Sort options
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortOrder = $filters['sort_order'] ?? 'desc';

        $query->orderBy($sortBy, $sortOrder);

        return $query;
    }

    public function generateUniqueSlug(string $baseSlug, ?Post $post = null): string
    {
        $baseSlug = Str::slug($baseSlug);

        $slug = $baseSlug;
        $counter = 1;

        $existingPost = Post::query()
            ->where('slug', $slug)
            ->when($post, fn ($query) => $query->where('id', '!=', $post->id))
            ->first();

        while ($existingPost) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;

            $existingPost = Post::query()
                ->where('slug', $slug)
                ->when($post, fn ($query) => $query->where('id', '!=', $post->id))
                ->first();
        }

        return $slug;
    }
}
