<?php

namespace Database\Seeders;

use App\Enums\DocumentType;
use App\Models\Document;
use App\Models\Recipient;
use App\Models\RecipientGroup;
use App\Models\User;
use App\Services\TaskWorkflow;
use App\Support\Roles;
use App\Support\RoleSync;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * DỮ LIỆU GIẢ cho dev (VM 220). Không dữ liệu bệnh nhân. Không chạy ở production.
 *
 * Mật khẩu mọi tài khoản giả: "password". Email *@dev.local.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Không seed dữ liệu giả ở production.');
        }
        RoleSync::sync();

        $staff = [
            ['chu@dev.local', 'Chủ (dev)', Roles::CHU],
            ['thuky@dev.local', 'Thư ký Mai (giả)', Roles::THU_KY],
            ['letan1@dev.local', 'Lễ tân Lan (giả)', Roles::LE_TAN],
            ['letan2@dev.local', 'Lễ tân Hoa (giả)', Roles::LE_TAN],
            ['bacsi1@dev.local', 'BS. Nam (giả)', Roles::BAC_SI],
            ['bacsi2@dev.local', 'BS. Hùng (giả)', Roles::BAC_SI],
            ['phuta1@dev.local', 'Phụ tá Thảo (giả)', Roles::PHU_TA],
            ['phuta2@dev.local', 'Phụ tá Vy (giả)', Roles::PHU_TA],
        ];
        $users = [];
        foreach ($staff as [$email, $name, $role]) {
            $u = User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => 'password', 'is_active' => true]);
            $u->syncRoles([$role]);
            $users[$email] = $u;
        }

        $groups = [];
        foreach ([Roles::LE_TAN => 'Lễ tân', Roles::BAC_SI => 'Bác sĩ', Roles::PHU_TA => 'Phụ tá'] as $slug => $name) {
            $groups[$slug] = RecipientGroup::updateOrCreate(['slug' => $slug], ['name' => $name, 'chat_space' => 'spaces/DEV-'.strtoupper($slug)]);
        }
        foreach ($users as $email => $u) {
            $r = Recipient::updateOrCreate(['user_id' => $u->id], ['name' => $u->name, 'chat_email' => str_replace('@dev.local', '.chat@dev.local', $email)]);
            $role = $u->getRoleNames()->first();
            if (isset($groups[$role])) {
                $r->groups()->syncWithoutDetaching([$groups[$role]->id]);
            }
        }

        if (Document::count() === 0) {
            $chu = $users['chu@dev.local'];
            $docs = [
                ['Giấy phép hoạt động KCB (giả)', DocumentType::GiayPhepHoatDong, 'Sở Y tế', 400],
                ['Chứng chỉ hành nghề BS. Nam (giả)', DocumentType::ChungChiHanhNghe, 'Sở Y tế', 85],
                ['Giấy phép an toàn bức xạ (giả)', DocumentType::AnToanBucXa, 'Sở KH&CN', 25],
                ['Hợp đồng thu gom rác thải y tế (giả)', DocumentType::MoiTruong, 'Công ty môi trường', 6],
                ['Biên bản kiểm tra PCCC (giả)', DocumentType::PhongChayChuaChay, 'Công an PCCC', -3],
            ];
            foreach ($docs as [$name, $type, $issuer, $days]) {
                Document::create([
                    'name' => $name, 'type' => $type, 'issuer' => $issuer,
                    'issued_on' => today()->subYear(), 'expires_on' => today()->addDays($days),
                    'owner_id' => $chu->id, 'topic' => 'clinic-admin/legal-and-compliance',
                ]);
            }

            $flow = app(TaskWorkflow::class);
            $by = $users['chu@dev.local'];
            $tasks = [
                ['Kiểm tra tủ thuốc cấp cứu', ['letan1@dev.local'], 0, 'dinh_ky', 'tuan', 'cao'],
                ['Gọi labo hỏi tiến độ mão sứ (mã hồ sơ, không tên)', ['letan1@dev.local'], 1, 'dot_xuat', null, 'thuong'],
                ['Đặt thêm găng tay size M', ['letan2@dev.local'], -1, 'dot_xuat', null, 'khan'],
                ['Hấp tiệt trùng – ghi sổ theo dõi', ['phuta1@dev.local', 'phuta2@dev.local'], 0, 'dinh_ky', 'ngay', 'thuong'],
                ['Cập nhật CME quý 4', ['bacsi1@dev.local', 'bacsi2@dev.local'], 20, 'dot_xuat', null, 'thap'],
                ['Đối chiếu sổ quỹ tháng', ['thuky@dev.local'], 5, 'dinh_ky', 'thang', 'thuong'],
            ];
            foreach ($tasks as [$title, $to, $days, $kind, $rec, $urg]) {
                $flow->create([
                    'title' => $title, 'topic' => 'clinic-admin/clinical-operations',
                    'due_at' => today()->addDays($days)->setTime(17, 0),
                    'kind' => $kind, 'recurrence' => $rec, 'urgency' => $urg,
                ], collect($to)->map(fn ($e) => $users[$e]->id)->all(), $by);
            }
        }
    }
}
