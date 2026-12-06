<?php

namespace App\Services;

use App\Models\Section;
use Illuminate\Validation\ValidationException;

class SectionService
{
    public function create(array $data): Section
    {
        return Section::create([
            'domain_id' => $data['domain_id'],
            'name' => $data['name'],
        ]);
    }

    public function update(Section $section, array $data): Section
    {
        $section->update([
            'domain_id' => $data['domain_id'],
            'name' => $data['name'],
        ]);

        return $section->fresh();
    }

    public function delete(Section $section): void
    {
        if ($section->users()->exists()) {
            throw ValidationException::withMessages([
                'section' => 'Impossible de supprimer cette section : des professeurs y sont encore rattachés.',
            ]);
        }

        $section->delete();
    }
}
