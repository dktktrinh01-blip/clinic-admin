<?php

namespace Infra\DataApi\Console;

use Illuminate\Console\Command;
use Infra\DataApi\Models\DataApiToken;

class RevokeToken extends Command
{
    protected $signature = 'data-api:revoke {id}';

    protected $description = 'Thu hồi token Data API (giữ dòng để còn nhật ký)';

    public function handle(): int
    {
        $token = DataApiToken::find($this->argument('id'));
        if (! $token) {
            $this->error('Không thấy token');

            return self::FAILURE;
        }
        $token->forceFill(['revoked_at' => now()])->save();
        $this->info("Đã thu hồi id={$token->id} ({$token->client})");

        return self::SUCCESS;
    }
}
