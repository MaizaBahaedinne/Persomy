<?php

namespace Database\Seeders;

use App\Models\PipelineStage;
use Illuminate\Database\Seeder;

/** Étapes par défaut du pipeline (créées une seule fois ; modifiables ensuite). */
class PipelineSeeder extends Seeder
{
    public function run(): void
    {
        if (PipelineStage::query()->exists()) {
            return;
        }
        $stages = [
            ['Nouveau', 'New', 'جديد', 10, 'open'],
            ['Qualifié', 'Qualified', 'مؤهَّل', 25, 'open'],
            ['Proposition envoyée', 'Proposal sent', 'تم إرسال العرض', 50, 'open'],
            ['Négociation', 'Negotiation', 'تفاوض', 75, 'open'],
            ['Gagné', 'Won', 'مكسوب', 100, 'won'],
            ['Perdu', 'Lost', 'خاسر', 0, 'lost'],
        ];
        foreach ($stages as $i => [$fr, $en, $ar, $p, $kind]) {
            PipelineStage::query()->create(['name_fr' => $fr, 'name_en' => $en, 'name_ar' => $ar, 'probability' => $p, 'kind' => $kind, 'sort_order' => ($i + 1) * 10]);
        }
    }
}
