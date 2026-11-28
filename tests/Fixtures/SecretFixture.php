<?php

namespace Tests\Fixtures;

use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Model;

/**
 * Test-only model with an encrypted attribute.
 */
class SecretFixture extends Model
{
    use LogsChanges;

    protected $table = 'fixture_secrets';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'secret' => 'encrypted',
        ];
    }
}
