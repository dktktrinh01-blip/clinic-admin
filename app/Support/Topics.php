<?php

namespace App\Support;

/** Topic `clinic-admin/*` – nguồn: infra/conventions/TOPICS.md (01/12/2026). */
final class Topics
{
    public const ALL = [
        'clinic-admin/clinical-operations' => 'Vận hành lâm sàng',
        'clinic-admin/staff-and-hr' => 'Nhân sự',
        'clinic-admin/finance-and-accounting' => 'Tài chính – kế toán',
        'clinic-admin/supplies-and-equipment' => 'Vật tư – thiết bị – labo',
        'clinic-admin/legal-and-compliance' => 'Pháp lý – tuân thủ',
        'clinic-admin/patients-and-marketing' => 'Khách hàng – marketing',
        'clinic-admin/quality-and-strategy' => 'Chất lượng – chiến lược',
        'clinic-admin/digital-systems' => 'Hệ thống số',
    ];

    public static function rule(): string
    {
        return 'in:'.implode(',', array_keys(self::ALL));
    }
}
