<?php

namespace App\Interfaces;

interface PostRepositoryInterface
{
    public function all(array $filters = []);

    public function findById($id);

    public function findBySlug($slug);

    public function create(array $data);

    public function update($id, array $data);

    public function delete($id);

    public function publish($id);

    public function unpublish($id);

    public function getPublished(array $filters = []);

    public function getByUser($userId, array $filters = []);

    public function getByCategory($categoryCode, array $filters = []);

    public function getByTag($tag, array $filters = []);

    public function search($query, array $filters = []);

    public function generateUniqueSlug(string $baseSlug): string;
}
