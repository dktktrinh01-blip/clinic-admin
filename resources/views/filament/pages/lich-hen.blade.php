<x-filament-panels::page>
    <x-filament::section>
        <div class="flex flex-wrap items-center gap-2">
            <x-filament::button type="button" color="gray" size="sm" wire:click="doiNgay(-1)">‹ Hôm trước</x-filament::button>
            <x-filament::input.wrapper>
                <x-filament::input type="date" wire:model.live="ngay" aria-label="Ngày" />
            </x-filament::input.wrapper>
            <x-filament::button type="button" color="gray" size="sm" wire:click="doiNgay(1)">Hôm sau ›</x-filament::button>
            <x-filament::button type="button" size="sm" wire:click="homNay">Hôm nay</x-filament::button>
        </div>
        <p class="mt-2 text-xs text-gray-500">
            Dữ liệu chỉ đọc từ app nha khoa (từ hôm nay − 30 ngày), tên bệnh nhân đã che. Mỗi lần xem được ghi nhật ký.
        </p>
    </x-filament::section>

    <x-filament::section :heading="'Lịch hẹn ngày '.$ngayHienThi.' ('.$rows->count().')'">
        @if ($error)
            <p class="text-sm text-danger-600">{{ $error }}</p>
        @elseif ($rows->isEmpty())
            <p class="text-sm text-gray-500">Không có lịch hẹn.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-left text-gray-500">
                            <th class="py-2 pe-3">Giờ</th>
                            <th class="py-2 pe-3">Mã BN</th>
                            <th class="py-2 pe-3">Bệnh nhân</th>
                            <th class="py-2 pe-3">Loại hẹn</th>
                            <th class="py-2 pe-3">Bác sĩ</th>
                            <th class="py-2 pe-3">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $r)
                            <tr class="border-b last:border-0">
                                <td class="py-2 pe-3 whitespace-nowrap">
                                    {{ \Carbon\CarbonImmutable::parse($r->gio_bat_dau)->setTimezone('Asia/Ho_Chi_Minh')->format('H:i') }}–{{ \Carbon\CarbonImmutable::parse($r->gio_ket_thuc)->setTimezone('Asia/Ho_Chi_Minh')->format('H:i') }}
                                </td>
                                <td class="py-2 pe-3">{{ $r->ma_bn ?? '—' }}</td>
                                <td class="py-2 pe-3">{{ $r->ten_bn ?? '(lịch nội bộ)' }}</td>
                                <td class="py-2 pe-3">{{ $r->loai_hen }}</td>
                                <td class="py-2 pe-3">{{ $r->bac_si }}</td>
                                <td class="py-2 pe-3">{{ $r->trang_thai }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
