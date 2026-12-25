<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The twelve SQI items and the two separate turnover items, word for word from the research plan.
 * The satisfaction scale is still empty: its items are added after the supervisor approves one.
 */
class SurveyItemSeeder extends Seeder
{
    private const SQI = [
        'minimum_effort' => [
            'أقتصر على تنفيذ الحد الأدنى المطلوب من مهامي دون سعي لتحسينها',
            'أتجنب أي مهام إضافية حتى لو كانت ضمن قدراتي ووقتي',
            'أكتفي بإنهاء المطلوب مني ولا أبادر بمساعدة زملائي عند الحاجة',
        ],
        'emotional_detachment' => [
            'لم أعد أشعر بأثر نفسي عند نجاح فريقي أو تعثره',
            'أجد صعوبة في الارتباط برؤية الشركة وأولوياتها',
            'أشعر أنني منفصل نفسياً عن بيئة عملي رغم حضوري اليومي',
        ],
        'initiative_decline' => [
            'توقفت عن طرح مقترحات تطويرية في عملي',
            'تراجع اهتمامي باكتساب مهارات جديدة تتجاوز متطلبات عملي المباشرة',
            'لا أشارك في حل مشكلات الفريق إلا إذا طُلب مني ذلك صراحة',
        ],
        'behavioural_withdrawal' => [
            'أؤدي عملي بآلية ودون حماس يُذكر',
            'أتجنب الاجتماعات والأنشطة الجماعية متى ما أمكن',
            'أحرص على إنهاء يومي في موعده تماماً دون أي انخراط إضافي في شؤون العمل',
        ],
    ];

    private const TURNOVER = [
        'أفكر جدياً في ترك عملي الحالي خلال الأشهر الستة القادمة',
        'أبحث فعلياً عن فرص عمل بديلة في الوقت الحالي',
    ];

    public function run(): void
    {
        $position = 0;
        foreach (self::SQI as $dimension => $items) {
            foreach ($items as $text) {
                $this->add('sqi', $dimension, ++$position, $text);
            }
        }
        foreach (self::TURNOVER as $i => $text) {
            $this->add('turnover', null, $i + 1, $text);
        }
    }

    private function add(string $scale, ?string $dimension, int $position, string $text): void
    {
        DB::table('survey_items')->insert([
            'scale' => $scale, 'dimension' => $dimension, 'position' => $position, 'text_ar' => $text,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
