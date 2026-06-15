<?php

namespace Database\Seeders;

use App\Models\Subject;
use Illuminate\Database\Seeder;

class SubjectSeeder extends Seeder
{
    public function run(): void
    {
        $subjects = [
            [
                'name' => 'SVT',
                'name_ar' => 'علوم الحياة والأرض',
                'slug' => 'svt',
                'description' => 'Génétique, immunologie, géologie et raisonnement scientifique — Bac SVT',
                'icon' => 'leaf',
                'color' => '#0F766E',
                'tracks' => ['BAC_PC'],
                'sort_order' => 1,
            ],
            [
                'name' => 'Physique-Chimie',
                'name_ar' => 'الفيزياء والكيمياء',
                'slug' => 'pc',
                'description' => 'Mécanique, électricité, chimie organique et transformations — Bac',
                'icon' => 'atom',
                'color' => '#7C3AED',
                'tracks' => ['BAC_PC'],
                'sort_order' => 2,
            ],
            [
                'name' => 'Mathématiques',
                'name_ar' => 'الرياضيات',
                'slug' => 'math',
                'description' => 'Analyse, algèbre, probabilités et raisonnement logique — Bac',
                'icon' => 'function-square',
                'color' => '#1D4ED8',
                'tracks' => ['BAC_PC'],
                'sort_order' => 3,
            ],
            [
                'name' => 'Français',
                'name_ar' => 'الفرنسية',
                'slug' => 'francais',
                'description' => 'Langue française — commun à tous les Bac',
                'icon' => 'book-open',
                'color' => '#BE185D',
                'tracks' => null,
                'sort_order' => 4,
            ],
            [
                'name' => 'Arabe',
                'name_ar' => 'اللغة العربية',
                'slug' => 'arabe',
                'description' => 'اللغة العربية — مشترك لجميع شعب الباكالوريا',
                'icon' => 'languages',
                'color' => '#B45309',
                'tracks' => null,
                'sort_order' => 5,
            ],
            [
                'name' => 'Éducation Islamique',
                'name_ar' => 'التربية الإسلامية',
                'slug' => 'islamic',
                'description' => 'التربية الإسلامية — الامتحان الجهوي',
                'icon' => 'mosque',
                'color' => '#047857',
                'tracks' => ['regional'],
                'sort_order' => 6,
            ],
            [
                'name' => 'Histoire-Géographie',
                'name_ar' => 'التاريخ والجغرافيا',
                'slug' => 'histoire-geographie',
                'description' => 'Histoire et géographie — examen régional 1ère Bac',
                'icon' => 'globe-2',
                'color' => '#DC2626',
                'tracks' => ['regional'],
                'sort_order' => 7,
            ],
            [
                'name' => 'Anglais',
                'name_ar' => 'اللغة الإنجليزية',
                'slug' => 'anglais',
                'description' => 'English language — all Bac tracks',
                'icon' => 'globe',
                'color' => '#15803D',
                'tracks' => null,
                'sort_order' => 8,
            ],
            [
                'name' => 'Philosophie',
                'name_ar' => 'الفلسفة',
                'slug' => 'philo',
                'description' => 'Philosophie — commun à tous les Bac',
                'icon' => 'brain',
                'color' => '#4338CA',
                'tracks' => null,
                'sort_order' => 9,
            ],
            [
                'name' => 'Informatique',
                'name_ar' => 'الإعلاميات',
                'slug' => 'informatique',
                'description' => 'Algorithmique et bases informatiques — candidats officiels',
                'icon' => 'laptop',
                'color' => '#0369A1',
                'tracks' => ['regional'],
                'sort_order' => 10,
            ],
        ];

        foreach ($subjects as $data) {
            Subject::updateOrCreate(
                ['slug' => $data['slug']],
                array_merge($data, ['is_active' => true])
            );
        }

        Subject::query()
            ->whereIn('slug', ['physique', 'chimie', 'mathematiques', 'svt-notions', 'philosophie'])
            ->update(['is_active' => false]);
    }
}
