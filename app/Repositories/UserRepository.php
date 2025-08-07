<?php

namespace App\Repositories;

use App\Interfaces\UserRepositoryInterface;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class UserRepository implements UserRepositoryInterface
{
    public function index($query)
    {
        $params = [
            'search' => $query['search'] ?? null,
            'is_active' => $query['is_active'] ?? null,
            'paginate' => [
                'perPage' => $query['perPage'] ?? 15,
                'columns' => $query['columns'] ?? ['*'],
                'pageName' => $query['pageName'] ?? 'page',
                'page' => $query['page'] ?? null,
            ],
        ];

        $cacheKey = 'users:index|'.serialize($params);

        return Cache::remember($cacheKey, 60, function () use ($params) {
            return User::query()
                ->search($params['search'])
                ->when($params['is_active'] !== null, fn ($query) => $query->where('is_active', $params['is_active']))
                ->simplePaginate(
                    $params['paginate']['perPage'],
                    $params['paginate']['columns'],
                    $params['paginate']['pageName'],
                    $params['paginate']['page']
                );
        });
    }

    public function show($id)
    {
        return Cache::remember('users:'.$id, 60, function () use ($id) {
            return User::findOrFail($id);
        });
    }

    public function store(array $data)
    {
        return User::create($data);
    }

    public function update(array $data, $id)
    {
        $user = User::findOrFail($id);

        if (isset($data['password']) && empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        Cache::forget('users:'.$id);

        return $user;
    }

    public function delete($id)
    {
        $user = User::findOrFail($id);
        $user->delete();

        Cache::forget('users:'.$id);
    }
}
