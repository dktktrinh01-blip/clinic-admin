<?php

namespace Infra\DataApi\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Infra\DataApi\Models\DataApiToken;

class IssueToken extends Command
{
    protected $signature = 'data-api:token {client : tên bên gọi, vd. n8n} {--scope=* : read:<tai-nguyen> | write:<lenh>}';

    protected $description = 'Cấp token Data API cho một bên gọi (token chỉ in 1 lần)';

    public function handle(): int
    {
        $scopes = array_values(array_unique($this->option('scope')));
        foreach ($scopes as $s) {
            if (! preg_match('/^(read|write):[a-z0-9._-]+$/', $s)) {
                $this->error("Scope sai khuôn: {$s}");

                return self::FAILURE;
            }
        }

        $plain = Str::random(48);
        $token = DataApiToken::create([
            'client' => $this->argument('client'),
            'token_hash' => DataApiToken::hash($plain),
            'scopes' => $scopes,
        ]);

        $this->line("id={$token->id} client={$token->client} scopes=".implode(',', $scopes));
        $this->line($plain);
        $this->warn('Token chỉ hiện 1 lần – đưa thẳng vào nơi giữ bí mật của bên gọi, không ghi vào git / nhật ký.');

        return self::SUCCESS;
    }
}
