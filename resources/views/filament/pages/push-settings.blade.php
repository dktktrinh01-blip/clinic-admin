<x-filament-panels::page>
    <x-filament::section heading="Thông báo đẩy trên thiết bị này">
        @if (! $enabled)
            <p class="text-sm text-gray-500">Máy chủ chưa cấu hình khoá VAPID – thông báo đẩy đang tắt.</p>
        @else
            <p class="text-sm">Số thiết bị đã bật thông báo: <strong>{{ $devices }}</strong>.</p>
            <div class="mt-4 flex flex-wrap gap-2">
                <x-filament::button type="button" onclick="window.clinicPush && window.clinicPush.subscribe()">Bật thông báo</x-filament::button>
                <x-filament::button type="button" color="gray" onclick="window.clinicPush && window.clinicPush.unsubscribe()">Tắt trên thiết bị này</x-filament::button>
            </div>
            <p id="push-status" class="mt-2 text-sm text-gray-500"></p>
        @endif
    </x-filament::section>

    <x-filament::section heading="Cài app lên màn hình điện thoại">
        <ul class="list-disc ps-5 text-sm space-y-1">
            <li>Android (Chrome): menu ⋮ → <em>Thêm vào màn hình chính / Cài đặt ứng dụng</em>.</li>
            <li>iPhone (Safari, iOS 16.4+): nút Chia sẻ → <em>Thêm vào MH chính</em>; mở app từ màn hình rồi mới bật thông báo.</li>
        </ul>
    </x-filament::section>
</x-filament-panels::page>
