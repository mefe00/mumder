<?php

use App\Models\User;
use App\Policies\ResourcePolicy;
use Illuminate\Support\Facades\Gate;
use Tests\Fixtures\Article;

function postPolicy(): ResourcePolicy
{
    return new class extends ResourcePolicy
    {
        protected string $resource = 'posts';
    };
}

it('maps every ability to its resource permission', function () {
    Gate::define('posts.view_any', fn () => true);
    Gate::define('posts.publish', fn () => true);
    $user = User::factory()->create();
    $policy = postPolicy();
    $article = new Article;

    expect($policy->viewAny($user))->toBeTrue()
        ->and($policy->publish($user, $article))->toBeTrue()
        ->and($policy->update($user, $article))->toBeFalse()
        ->and($policy->delete($user, $article))->toBeFalse()
        ->and($policy->forceDeleteAny($user))->toBeFalse()
        ->and($policy->export($user))->toBeFalse();
});
