<?php

namespace App\Services;

use App\Models\MasterCategory;
use Illuminate\Validation\ValidationException;

/**
 * Aturan hierarki kategori yang tidak bisa ditegakkan skema:
 *  1. Maksimal dua tingkat (main -> sub).
 *  2. parent_id harus menunjuk main category.
 *  3. Tidak boleh membentuk siklus.
 *  4. Main category yang sudah punya anak tidak boleh diubah menjadi subcategory.
 */
class CategoryService
{
    public function create(array $data, ?int $userId): MasterCategory
    {
        $parentId = $data['parent_id'] ?? null;
        $this->assertValidParent($parentId);

        return MasterCategory::create([
            'parent_id'  => $parentId,
            'name'       => $data['name'],
            'is_active'  => $data['is_active'] ?? true,
            'created_by' => $userId,
            'updated_by' => $userId,
        ]);
    }

    public function update(MasterCategory $category, array $data, ?int $userId): MasterCategory
    {
        // Rule 4: kategori yang punya anak tetap harus main category.
        if (array_key_exists('parent_id', $data)) {
            $newParent = $data['parent_id'];

            if ($newParent !== null && $category->children()->exists()) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Kategori yang sudah memiliki subkategori tidak dapat dijadikan subkategori.',
                ]);
            }

            // Rule 3: cegah siklus (diri sendiri atau keturunannya).
            if ($newParent !== null && $this->wouldCreateCycle($category, (int) $newParent)) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Relasi ini membentuk siklus kategori.',
                ]);
            }

            $this->assertValidParent($newParent, ignoreId: $category->id);
        }

        $category->fill($data);
        $category->updated_by = $userId;
        $category->save();

        return $category;
    }

    /** Rule 2: induk wajib ada dan merupakan main category. */
    private function assertValidParent(?int $parentId, ?int $ignoreId = null): void
    {
        if ($parentId === null) {
            return;
        }

        if ($parentId === $ignoreId) {
            throw ValidationException::withMessages([
                'parent_id' => 'Kategori tidak dapat menjadi induk dirinya sendiri.',
            ]);
        }

        $parent = MasterCategory::find($parentId);

        if (! $parent) {
            throw ValidationException::withMessages([
                'parent_id' => 'Kategori induk tidak ditemukan.',
            ]);
        }

        if ($parent->parent_id !== null) {
            throw ValidationException::withMessages([
                'parent_id' => 'Induk harus berupa main category (maksimal dua tingkat).',
            ]);
        }
    }

    /** True bila $parentId adalah $category sendiri atau salah satu keturunannya. */
    private function wouldCreateCycle(MasterCategory $category, int $parentId): bool
    {
        if ($parentId === $category->id) {
            return true;
        }

        return $category->children()->whereKey($parentId)->exists();
    }
}
