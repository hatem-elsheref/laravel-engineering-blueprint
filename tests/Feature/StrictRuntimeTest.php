<?php

use Best\Blueprint\BlueprintServiceProvider;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StrictRuntimeAuthor extends Model
{
    protected $table = 'strict_authors';

    protected $guarded = [];

    public $timestamps = false;

    public function posts(): HasMany
    {
        return $this->hasMany(StrictRuntimePost::class, 'author_id');
    }
}

class StrictRuntimePost extends Model
{
    protected $table = 'strict_posts';

    protected $guarded = [];

    public $timestamps = false;
}

// The provider reads config('blueprint.strict') in boot(), so each test boots it again with its own value.
function bootBlueprint(mixed $strict, string $environment = 'local'): void
{
    app()['env'] = $environment;
    config()->set('blueprint.strict', $strict);
    (new BlueprintServiceProvider(app()))->boot();
}

function readPostsOfEveryAuthor(): void
{
    Schema::create('strict_authors', fn (Blueprint $table) => $table->id());
    Schema::create('strict_posts', function (Blueprint $table) {
        $table->id();
        $table->foreignId('author_id');
    });
    StrictRuntimeAuthor::create()->posts()->create();
    StrictRuntimeAuthor::create()->posts()->create();

    StrictRuntimeAuthor::all()->each(fn (StrictRuntimeAuthor $author) => $author->posts->count());
}

afterEach(function () {
    Model::shouldBeStrict(false);
    DB::prohibitDestructiveCommands(false);
    Date::useDefault();
});

it('does nothing when strict is false', function () {
    bootBlueprint(false);

    readPostsOfEveryAuthor();

    expect(Model::preventsLazyLoading())->toBeFalse()
        ->and(now())->toBeInstanceOf(Carbon::class);
});

it('needs strict to be exactly true', function () {
    bootBlueprint('true');

    expect(Model::preventsLazyLoading())->toBeFalse();
});

it('throws on lazy loading when strict is true outside production', function () {
    bootBlueprint(true);

    readPostsOfEveryAuthor();
})->throws(LazyLoadingViolationException::class);

it('allows lazy loading in production and prohibits destructive commands there', function () {
    bootBlueprint(true, 'production');

    readPostsOfEveryAuthor();

    expect(Model::preventsLazyLoading())->toBeFalse();
    $this->artisan('db:wipe', ['--force' => true])->assertFailed();
});

it('uses immutable dates when strict', function () {
    bootBlueprint(true);

    expect(now())->toBeInstanceOf(CarbonImmutable::class)
        ->and(Model::preventsAccessingMissingAttributes())->toBeTrue()
        ->and(Model::preventsSilentlyDiscardingAttributes())->toBeTrue();
});
