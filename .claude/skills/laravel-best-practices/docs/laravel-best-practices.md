---
name: laravel-best-practices
description: >-
  Apply Laravel community best practices when writing, reviewing, or refactoring
  Laravel PHP code: thin controllers, FormRequests, Eloquent, services, naming,
  config/env, Blade, and standard Laravel tools. Use for Laravel controllers,
  models, requests, services, migrations, Blade, Eloquent queries, or when the
  user asks if code is idiomatic Laravel. Do not use for generic SOLID/DRY
  outside Laravel conventions, or for Clean Architecture feature-folder layering.
# Copy this frontmatter into SKILL.md when turning this file into a skill.
# Suggested: disable-model-invocation: true
---

# Laravel Best Practices

Source: [alexeymezenin/laravel-best-practices](https://github.com/alexeymezenin/laravel-best-practices).
Related: [laravel-realworld-example-app](https://github.com/alexeymezenin/laravel-realworld-example-app), [eloquent-sql-reference](https://github.com/alexeymezenin/eloquent-sql-reference).

This file is a skill-ready reference. When used as a skill, apply the rules below to Laravel application code. Prefer the project's existing conventions when they conflict with an example here. If the project uses Clean Architecture / feature folders, do not force fat Eloquent models — keep HTTP thin and put use cases in the project's domain/actions layer.

## How to apply

- **Guard-pass** (default): after Laravel code is written or edited, check the diff against the imperatives. Fix violations before presenting the work.
- **Live**: when invoked before writing Laravel code, follow the same rules while writing, then run the self-check.
- **Review**: when asked to review or audit Laravel code, report findings with file/line evidence. Do not edit unless asked.

## Always-applied imperatives

1. One responsibility per class. Controllers orchestrate; they do not validate, log, and persist in the same method.
2. One job per method. Extract named helpers instead of branching inside a method.
3. Controllers stay skinny. Query and persistence live on Eloquent models (or the project's equivalent query/repository layer).
4. Validation lives in FormRequest classes, never inline in the controller.
5. Business side effects (uploads, notifications, multi-step workflows) live in service classes.
6. Reuse with Eloquent scopes, Blade partials, and shared methods. Do not copy query fragments.
7. Prefer Eloquent and collections over Query Builder, raw SQL, and arrays.
8. Create/update through relationships and `$request->validated()`, not property-by-property assignment.
9. Never query in Blade. Eager-load relations in the PHP layer (`with()`, `load()`).
10. Chunk or cursor large datasets. Do not `get()` then loop over huge collections.
11. Names over comments. No comments that restate the next line. No DocBlocks that duplicate types.
12. No JS/CSS in Blade. No HTML in PHP classes. Pass data to JS with `@json` or a dedicated PHP-to-JS package.
13. Magic strings and user-facing copy go in constants, config, and `__()` language files.
14. Prefer first-party Laravel tools over third-party substitutes (see Standard tools).
15. Follow Laravel naming conventions and PSR-12. Convention over extra model config.
16. Use short Laravel helpers (`session()`, `back()`, `now()`, `latest()`) when they are clearer.
17. Inject dependencies through the container. Do not `new` Eloquent models or services in application code.
18. Read env only in config files. Application code uses `config()`.
19. Store dates as datetime; cast on the model; format in Blade. Pass Carbon instances between classes, not date strings.
20. No logic in route files. Minimal vanilla PHP in Blade. In-memory DB for tests. Do not override framework internals.

## Single responsibility

A class does one job. Split validation, logging, and persistence out of the controller.

Bad:

```php
public function update(Request $request): string
{
    $validated = $request->validate([
        'title' => 'required|max:255',
        'events' => 'required|array:date,type',
    ]);

    foreach ($request->events as $event) {
        $date = $this->carbon->parse($event['date'])->toString();
        $this->logger->log('Update event ' . $date . ' :: ' . $event);
    }

    $this->event->updateGeneralEvent($request->validated());

    return back();
}
```

Good:

```php
public function update(UpdateRequest $request): string
{
    $this->logService->logEvents($request->events);
    $this->event->updateGeneralEvent($request->validated());

    return back();
}
```

## Methods should do just one thing

Bad:

```php
public function getFullNameAttribute(): string
{
    if (auth()->user() && auth()->user()->hasRole('client') && auth()->user()->isVerified()) {
        return 'Mr. ' . $this->first_name . ' ' . $this->middle_name . ' ' . $this->last_name;
    }

    return $this->first_name[0] . '. ' . $this->last_name;
}
```

Good:

```php
public function getFullNameAttribute(): string
{
    return $this->isVerifiedClient() ? $this->getFullNameLong() : $this->getFullNameShort();
}

public function isVerifiedClient(): bool
{
    return auth()->user() && auth()->user()->hasRole('client') && auth()->user()->isVerified();
}

public function getFullNameLong(): string
{
    return 'Mr. ' . $this->first_name . ' ' . $this->middle_name . ' ' . $this->last_name;
}

public function getFullNameShort(): string
{
    return $this->first_name[0] . '. ' . $this->last_name;
}
```

## Fat models, skinny controllers

Put DB-related query logic on the Eloquent model (scopes, query methods). Controllers only return a response.

Bad:

```php
public function index()
{
    $clients = Client::verified()
        ->with(['orders' => function ($q) {
            $q->where('created_at', '>', Carbon::today()->subWeek());
        }])
        ->get();

    return view('index', ['clients' => $clients]);
}
```

Good:

```php
public function index()
{
    return view('index', ['clients' => $this->client->getWithNewOrders()]);
}

class Client extends Model
{
    public function getWithNewOrders(): Collection
    {
        return $this->verified()
            ->with(['orders' => function ($q) {
                $q->where('created_at', '>', Carbon::today()->subWeek());
            }])
            ->get();
    }
}
```

## Validation

Move rules into a FormRequest. The controller type-hints that request and uses `$request->validated()`.

Bad:

```php
public function store(Request $request)
{
    $request->validate([
        'title' => 'required|unique:posts|max:255',
        'body' => 'required',
        'publish_at' => 'nullable|date',
    ]);
}
```

Good:

```php
public function store(PostRequest $request)
{
    //
}

class PostRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => 'required|unique:posts|max:255',
            'body' => 'required',
            'publish_at' => 'nullable|date',
        ];
    }
}
```

## Business logic in service classes

Controllers do not handle uploads, notifications, or multi-step workflows inline.

Bad:

```php
public function store(Request $request)
{
    if ($request->hasFile('image')) {
        $request->file('image')->move(public_path('images') . 'temp');
    }
}
```

Good:

```php
public function store(Request $request)
{
    $this->articleService->handleUploadedImage($request->file('image'));
}

class ArticleService
{
    public function handleUploadedImage($image): void
    {
        if (!is_null($image)) {
            $image->move(public_path('images') . 'temp');
        }
    }
}
```

## DRY — scopes and reuse

Extract repeated query constraints into Eloquent scopes. Reuse Blade templates the same way.

Bad:

```php
public function getActive()
{
    return $this->where('verified', 1)->whereNotNull('deleted_at')->get();
}

public function getArticles()
{
    return $this->whereHas('user', function ($q) {
        $q->where('verified', 1)->whereNotNull('deleted_at');
    })->get();
}
```

Good:

```php
public function scopeActive($q)
{
    return $q->where('verified', true)->whereNotNull('deleted_at');
}

public function getActive(): Collection
{
    return $this->active()->get();
}

public function getArticles(): Collection
{
    return $this->whereHas('user', function ($q) {
        $q->active();
    })->get();
}
```

## Eloquent over Query Builder and raw SQL

Use relationships, scopes, and collections. Reach for raw SQL only when Eloquent cannot express the query clearly.

Bad:

```sql
SELECT *
FROM `articles`
WHERE EXISTS (
    SELECT * FROM `users`
    WHERE `articles`.`user_id` = `users`.`id`
      AND EXISTS (
          SELECT * FROM `profiles`
          WHERE `profiles`.`user_id` = `users`.`id`
      )
      AND `users`.`deleted_at` IS NULL
)
AND `verified` = '1'
AND `active` = '1'
ORDER BY `created_at` DESC
```

Good:

```php
Article::has('user.profile')->verified()->latest()->get();
```

## Mass assignment

Create through the relationship using validated data.

Bad:

```php
$article = new Article;
$article->title = $request->title;
$article->content = $request->content;
$article->verified = $request->verified;
$article->category_id = $category->id;
$article->save();
```

Good:

```php
$category->article()->create($request->validated());
```

## No queries in Blade — eager load (N+1)

For 100 users, `User::all()` plus `$user->profile` is 101 queries. `User::with('profile')->get()` is 2.

Bad:

```blade
@foreach (User::all() as $user)
    {{ $user->profile->name }}
@endforeach
```

Good:

```php
$users = User::with('profile')->get();
```

```blade
@foreach ($users as $user)
    {{ $user->profile->name }}
@endforeach
```

## Chunk data-heavy work

```php
// Bad
$users = $this->get();
foreach ($users as $user) {
    //
}

// Good
$this->chunk(500, function ($users) {
    foreach ($users as $user) {
        //
    }
});
```

## Names over comments — no DocBlocks

Prefer a method name and PHP type hints over a comment or DocBlock that restates them.

Bad:

```php
// Determine if there are any joins
if (count((array) $builder->getQuery()->joins) > 0)
```

Good:

```php
if ($this->hasJoins())
```

Bad:

```php
/**
 * The function checks if given string is a valid ASCII string
 *
 * @param string $string
 * @return bool
 */
public function checkString($string)
{
}
```

Good:

```php
public function isValidAsciiString(string $string): bool
{
}
```

## No JS/CSS in Blade, no HTML in PHP

Do not interpolate PHP into JS strings. Pass JSON via `@json` on a data attribute or hidden input, then read it from an external JS file. Prefer a dedicated PHP-to-JS package when the app passes a lot of data.

Bad:

```javascript
let article = `{{ json_encode($article) }}`;
```

Better:

```blade
<input id="article" type="hidden" value='@json($article)'>
<button class="js-fav-article" data-article='@json($article)'>{{ $article->name }}</button>
```

```javascript
let article = $('#article').val();
```

## Config, language files, constants

No raw status strings or user-facing sentences in PHP.

Bad:

```php
return $article->type === 'normal';
return back()->with('message', 'Your article has been added!');
```

Good:

```php
return $article->type === Article::TYPE_NORMAL;
return back()->with('message', __('app.article_added'));
```

## Standard Laravel tools

Prefer built-in Laravel tools. Third-party substitutes raise onboarding cost and cut community help.

| Task | Use | Avoid |
| --- | --- | --- |
| Authorization | Policies | Entrust, Sentinel |
| Assets | Vite (or Mix on older apps) | Grunt, Gulp |
| Dev environment | Sail, Homestead | Ad-hoc Docker unless the project already uses it |
| Deployment | Forge | One-off Deployer setups unless already chosen |
| Unit tests | PHPUnit, Mockery | Replacing PHPUnit without a project reason |
| Browser tests | Dusk | Codeception |
| DB access | Eloquent | Doctrine, ad-hoc SQL as the default |
| Templates | Blade | Twig |
| Data in PHP | Collections | Arrays as the default structure |
| Validation | FormRequest | Controller `validate()` / extra packages |
| Auth | Built-in | Custom auth stacks |
| API auth | Sanctum or Passport | One-off JWT packages |
| HTTP API | Built-in routing/resources | Dingo API |
| Schema | Migrations | Hand-editing production schema |
| Localization | Built-in `__()` / lang files | Extra i18n packages |
| Realtime | Echo, Pusher | Raw WebSocket clients |
| Test data | Seeders, factories, Faker | Manual fixture SQL |
| Scheduling | Task scheduler | Cron scripts |
| Database | MySQL, PostgreSQL, SQLite, SQL Server | MongoDB as a default Laravel store |

If the project already standardized on Pest, Sail+Docker, or another listed "avoid" tool, keep the project choice.

## Naming conventions

Follow [PSR-12](https://www.php-fig.org/psr/psr-12/). Then Laravel community names:

| What | How | Good | Bad |
| --- | --- | --- | --- |
| Controller | singular | `ArticleController` | `ArticlesController` |
| Route URI | plural | `articles/1` | `article/1` |
| Route name | snake_case + dots | `users.show_active` | `users.show-active` |
| Model | singular | `User` | `Users` |
| hasOne / belongsTo | singular | `articleComment` | `articleComments` |
| Other relations | plural | `articleComments` | `articleComment` |
| Table | plural snake_case | `article_comments` | `articleComments` |
| Pivot table | singular names, alphabetical | `article_user` | `user_article` |
| Column | snake_case, no model prefix | `meta_title` | `article_meta_title` |
| Model property | snake_case | `$model->created_at` | `$model->createdAt` |
| Foreign key | `{model}_id` | `article_id` | `id_article` |
| Primary key | `id` | `id` | `custom_id` |
| Migration | `create_*_table` | `2017_01_01_000000_create_articles_table` | `2017_01_01_000000_articles` |
| Method | camelCase | `getAll` | `get_all` |
| Resource controller method | Laravel verbs | `store` | `saveArticle` |
| Test method | camelCase | `testGuestCannotSeeArticle` | `test_guest_cannot_see_article` |
| Variable | camelCase | `$articlesWithAuthor` | `$articles_with_author` |
| Collection | descriptive plural | `$activeUsers` | `$data` |
| Object | descriptive singular | `$activeUser` | `$obj` |
| Lang/config key | snake_case | `articles_enabled` | `ArticlesEnabled` |
| View file | kebab-case | `show-filtered.blade.php` | `showFiltered.blade.php` |
| Config file | snake_case | `google_calendar.php` | `googleCalendar.php` |
| Interface | adjective or noun | `AuthenticationInterface` | `IAuthentication` |
| Trait | adjective | `Notifiable` | `NotificationTrait` |
| Enum | singular | `UserType` | `UserTypeEnum` |
| FormRequest | singular | `UpdateUserRequest` | `UserRequest` |
| Seeder | singular | `UserSeeder` | `UsersSeeder` |

## Convention over configuration

Default table `customers`, primary key `id`, timestamps `created_at`/`updated_at`. Do not redeclare Laravel defaults.

Bad:

```php
class Customer extends Model
{
    const CREATED_AT = 'created_at';
    const UPDATED_AT = 'updated_at';

    protected $table = 'Customer';
    protected $primaryKey = 'customer_id';

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_customer', 'customer_id', 'role_id');
    }
}
```

Good:

```php
class Customer extends Model
{
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }
}
```

## Shorter Laravel syntax

| Prefer this | Over this |
| --- | --- |
| `session('cart')` | `Session::get('cart')`, `$request->session()->get('cart')` |
| `session(['cart' => $data])` | `Session::put('cart', $data)` |
| `$request->name`, `request('name')` | `$request->input('name')`, `Request::get('name')` |
| `return back()` | `return Redirect::back()` |
| `$object->relation?->id` | `is_null($object->relation) ? null : $object->relation->id` |
| `return view('index', compact('title', 'client'))` | chained `->with()` |
| `$request->get('value', 'default')` | `$request->has('value') ? $request->value : 'default'` |
| `now()`, `today()` | `Carbon::now()`, `Carbon::today()` |
| `app(Class::class)` | `App::make('Class')` |
| `->where('column', 1)` | `->where('column', '=', 1)` |
| `->latest()` | `->orderBy('created_at', 'desc')` |
| `->latest('age')` | `->orderBy('age', 'desc')` |
| `->oldest()` | `->orderBy('created_at', 'asc')` |
| `->get(['id', 'name'])` | `->select('id', 'name')->get()` |
| `->value('name')` | `->first()->name` |

## IoC instead of `new`

`new Class` couples callers and hurts testing. Constructor-promote the dependency.

Bad:

```php
$user = new User;
$user->create($request->validated());
```

Good:

```php
public function __construct(protected User $user) {}

$this->user->create($request->validated());
```

## Never read `.env` in application code

`env()` belongs only in config files. After `config:cache`, `env()` outside config returns `null`.

Bad:

```php
$apiKey = env('API_KEY');
```

Good:

```php
// config/api.php
'key' => env('API_KEY'),

$apiKey = config('api.key');
```

## Dates as Carbon

Cast datetime columns on the model. Format in the view. Pass Carbon between classes.

Bad:

```blade
{{ Carbon::createFromFormat('Y-d-m H-i', $object->ordered_at)->toDateString() }}
```

Good:

```php
protected $casts = [
    'ordered_at' => 'datetime',
];
```

```blade
{{ $object->ordered_at->toDateString() }}
{{ $object->ordered_at->format('m-d') }}
```

## Other practices

- Stay inside Laravel-shaped patterns. Do not import Symfony/Spring layering into a Laravel app unless the project already chose that architecture.
- Never put logic in route files.
- Minimize vanilla PHP in Blade.
- Use an in-memory database for tests.
- Do not override framework internals; it breaks upgrades.
- Use modern PHP (typed properties, constructor promotion, return types) when it stays readable.
- Avoid View Composers unless there is a clear, repeated need. Prefer passing data from the controller.

## Self-check before delivery

1. Walk imperatives 1–20 against the diff.
2. New controller method: FormRequest? Service for side effects? Model/query method for DB work?
3. New query: Eloquent + eager load? Scope for repeated filters? Chunk if the set can be large?
4. New create/update: relationship `create()`/`update()` with `validated()`, not manual property sets?
5. New string/status/message: constant, config, or `__()`?
6. New class/method/table/route: matches the naming table?
7. Any `env()` outside `config/`? Any `new Model`? Any query or CSS/JS in Blade?
8. Dates: model cast, format in the view?
9. Types instead of DocBlocks?

If any check fails, fix it before presenting the change.