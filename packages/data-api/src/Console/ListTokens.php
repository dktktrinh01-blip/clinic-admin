<?php

namespace Infra\DataApi\Console;

use Illuminate\Console\Command;
use Infra\DataApi\Models\DataApiToken;

class ListTokens extends Command
{
    protected $signature = 'data-api:tokens';

    protected $description = 'Liệt kê token Data API (không in token)';

    public function handle(): int
    {
        $this->table(
            ['id', 'client', 'scopes', 'last_used_at', 'revoked_at'],
            DataApiToken::orderBy('id')->get()->map(fn ($t) => [
                $t->id, $t->client, implode(',', $t->scopes ?? []), $t->last_used_at, $t->revoked_at,
            ])
        );

        return self::SUCCESS;
    }
}
