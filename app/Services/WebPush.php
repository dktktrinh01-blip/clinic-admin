<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush as WebPushClient;
use Throwable;

/** Gửi thông báo đẩy web tới mọi thiết bị đã đăng ký của người dùng. Thiếu VAPID → bỏ qua. */
class WebPush
{
    public function enabled(): bool
    {
        return filled(config('webpush.public_key')) && filled(config('webpush.private_key')) && filled(config('webpush.subject'));
    }

    /** @param Collection<int, User> $users  @return int số thông báo gửi thành công */
    public function sendToUsers(Collection $users, string $title, string $body, string $url): int
    {
        if (! $this->enabled() || $users->isEmpty()) {
            return 0;
        }

        $subs = PushSubscription::whereIn('user_id', $users->modelKeys())->get();
        if ($subs->isEmpty()) {
            return 0;
        }

        try {
            $client = new WebPushClient(['VAPID' => [
                'subject' => config('webpush.subject'),
                'publicKey' => config('webpush.public_key'),
                'privateKey' => config('webpush.private_key'),
            ]]);
            $payload = json_encode(['title' => $title, 'body' => $body, 'url' => $url], JSON_UNESCAPED_UNICODE);
            foreach ($subs as $sub) {
                $client->queueNotification(Subscription::create([
                    'endpoint' => $sub->endpoint,
                    'publicKey' => $sub->public_key,
                    'authToken' => $sub->auth_token,
                    'contentEncoding' => $sub->content_encoding,
                ]), $payload);
            }

            $ok = 0;
            foreach ($client->flush() as $report) {
                if ($report->isSuccess()) {
                    $ok++;
                } elseif ($report->isSubscriptionExpired()) {
                    PushSubscription::where('endpoint_hash', hash('sha256', $report->getEndpoint()))->delete();
                }
            }

            return $ok;
        } catch (Throwable $e) {
            Log::warning('Gửi push lỗi: '.$e->getMessage());

            return 0;
        }
    }
}
