<?php

namespace App\Support;

/**
 * Vai trò phòng khám (nháp clinic-admin-bootstrap mục 2, system-allocation "Phân quyền clinic-admin").
 * - Chủ: tất cả (Gate::before), kể cả phần CHỈ CHỦ (tài khoản, phân quyền, lương người khác, hồ sơ nhân sự chi tiết).
 * - Thư ký/Điều phối/Quản lý: chỉ có quyền module Chủ tick (MODULE_PERMISSIONS) – mở dần.
 * - Lễ tân: xem Lịch hẹn (portal). Bác sĩ · Phụ tá: không quyền module. Mọi người thấy việc giao cho mình.
 */
final class Roles
{
    public const CHU = 'chu';

    public const THU_KY = 'thu-ky';

    public const LE_TAN = 'le-tan';

    public const BAC_SI = 'bac-si';

    public const PHU_TA = 'phu-ta';

    public const LABELS = [
        self::CHU => 'Chủ',
        self::THU_KY => 'Thư ký / Điều phối / Quản lý',
        self::LE_TAN => 'Lễ tân',
        self::BAC_SI => 'Bác sĩ',
        self::PHU_TA => 'Phụ tá',
    ];

    /** Quyền module Chủ có thể bật cho vai trò khác. Phần "chỉ Chủ" KHÔNG nằm ở đây → không gán được. */
    public const MODULE_PERMISSIONS = [
        'tasks.view_all' => 'Việc – xem việc của mọi người',
        'tasks.manage' => 'Việc – tạo / giao / sửa / huỷ',
        'documents.view' => 'Giấy tờ & hạn – xem',
        'documents.manage' => 'Giấy tờ & hạn – nhập / sửa / nhập hàng loạt',
        'recipients.manage' => 'Người nhận tin – quản lý',
        'lich_hen.view' => 'Lịch hẹn (đọc từ app nha khoa, có nhật ký xem) – xem',
    ];

    /** Bật sẵn cho Thư ký khi khởi tạo (mở dần: việc + điều phối trước). */
    public const THU_KY_DEFAULT = ['tasks.view_all', 'tasks.manage'];

    /** Bật sẵn cho Lễ tân (migration 2026_12_05_100200): xem lịch hẹn từ portal (ADR-002). */
    public const LE_TAN_DEFAULT = ['lich_hen.view'];
}
