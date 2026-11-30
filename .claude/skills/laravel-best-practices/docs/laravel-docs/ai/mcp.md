# Laravel MCP

Source: [laravel.com/docs/master/mcp](https://laravel.com/docs/master/mcp), [raw mcp.md](https://raw.githubusercontent.com/laravel/docs/master/mcp.md). Context7: `/websites/laravel_master`. Package: [laravel/mcp](https://github.com/laravel/mcp). Protocol: [Model Context Protocol](https://modelcontextprotocol.io/docs/getting-started/intro).

## When to use

Use `laravel/mcp` when AI clients must call *your* Laravel app: tools (actions), prompts (templates), and resources (context). Web servers are HTTP POST for remote clients; local servers are Artisan stdio processes (the same shape Boost uses). Do not use this page for `laravel/ai` model calls ([ai-sdk.md](ai-sdk.md)) or Boost’s built-in coding MCP ([boost.md](boost.md)).

## Core API

| Piece | API |
| --- | --- |
| Install | `composer require laravel/mcp` |
| Routes | `php artisan vendor:publish --tag=ai-routes` → `routes/ai.php` |
| Server | `php artisan make:mcp-server WeatherServer` → `app/Mcp/Servers`, extends `Laravel\Mcp\Server` |
| Register | `Mcp::web('/mcp/weather', WeatherServer::class)`; `Mcp::local('weather', WeatherServer::class)` |
| Server attrs | `#[Name('Weather Server')]`, `#[Version('1.0.0')]`, `#[Instructions('…')]` |
| Registers | `$tools`, `$resources`, `$prompts` (class-string arrays) |
| Tool | `make:mcp-tool`; `schema()` / `outputSchema()`; `handle(Request): Response\|array\|Generator` |
| Prompt | `make:mcp-prompt`; `arguments()` (`new Argument(name:, description:, required:)`); `handle()` |
| Resource | `make:mcp-resource`; `#[Uri]`, `#[MimeType]`; templates: `HasUriTemplate` + `uriTemplate()` |
| Response | `text`, `error`, `image`, `audio`, `fromStorage`, `structured`, `blob`, `notification`, `make()->withStructuredContent` |
| Tool attrs | `#[Description]`, `#[Name]`, `#[Title]`, `#[IsReadOnly]`, `#[IsDestructive]`, `#[IsIdempotent]`, `#[IsOpenWorld]` |
| Resource attrs | `#[Audience(Role::User)]`, `#[Priority(0.9)]`, `#[LastModified('2025-01-12T15:00:58Z')]` |
| Auth web | `->middleware(...)`; Passport: `Mcp::oauthRoutes()` + `auth:api`; Sanctum: `auth:sanctum` |
| OAuth views | `php artisan vendor:publish --tag=mcp-views`; `Passport::authorizationView(...)` |
| Inspect | `php artisan mcp:inspector mcp/weather` (web path) or `mcp:inspector weather` (local name) |
| Tests | `WeatherServer::tool` / `prompt` / `resource`; `actingAs($user)` |

Default **name** / **title** come from the class (`CurrentWeatherTool` → `current-weather` / `Current Weather Tool`). **Description is not generated** — always set `#[Description]`. Default resource URI is `{scheme}://resources/{name}` (example: `weather://resources/weather-guidelines`); default MIME `text/plain`.

## Usage

1. Require the package and publish `routes/ai.php`.
2. `make:mcp-server`. Fill `$tools` / `$resources` / `$prompts`. Register `Mcp::web` (optional `->middleware(['throttle:mcp'])`) or `Mcp::local`. Do not normally run `mcp:start` yourself — the MCP client or Inspector starts the process.
3. **Tools:** `schema(JsonSchema)` (`string()`, `enum()`, `required()`, `default()`, `description()`). Optional `outputSchema()` for parseable results. Validate in `handle` with `$request->validate()` and **actionable** messages (clients see them). Container DI in the constructor or `handle()`. Hide with `shouldRegister(Request): bool`. Return one `Response`, `Response[]`, or a `Generator` that yields `Response::notification('processing/progress', [...])` then text (web opens SSE).
4. **Prompts:** `arguments()` then `handle`. Return one `Response` or a list. `->asAssistant()` marks assistant messages; other texts are user input.
5. **Resources:** no input schema. Static: `#[Uri]`, `#[MimeType]`, `handle` returns `text` / `blob` / `error`. Dynamic: `new UriTemplate('file://users/{userId}/files/{fileId}')`; variables land on `$request->get('userId')`; `$request->uri()` is the full URI.
6. **Metadata:** content `->withMeta(['source' => 'weather-api'])`; envelope `Response::make(...)->withMeta(['request_id' => '123'])`; class `protected ?array $meta`.
7. **Auth:** OAuth 2.1 via Passport is the MCP-spec path. `Mcp::oauthRoutes()`, publish `mcp-views`, `Passport::authorizationView(fn ($p) => view('mcp.authorize', $p))`, middleware `auth:api`. MCP advertises a single `mcp:use` scope. Already on Sanctum: `auth:sanctum` + `Authorization: Bearer`. Custom tokens: your middleware reading `Authorization`. Authorize in `handle` with `$request->user()->can(...)`.
8. **Test:** Inspector for interactive checks (include bearer headers if the web route is protected). Unit: `WeatherServer::actingAs($user)->tool($class, $args)`. Assert `assertOk`, `assertSee`, `assertHasErrors`, `assertHasNoErrors`, `assertName` / `assertTitle` / `assertDescription`, `assertSentNotification`, `assertNotificationCount`. `dd()` / `dump()` on the test response.

## Tips and tricks

- Type-hint repositories in `handle()`; tools, prompts, and resources are container-resolved.
- `Response::structured($array)` also sends JSON text for older clients. Pair with `outputSchema()`. Custom text + structured: `Response::make(Response::text('…'))->withStructuredContent([...])`.
- `Response::fromStorage('weather/radar.png', disk: 's3')` detects MIME; override with `mimeType:`. `image()` / `audio()` take raw bytes + MIME. Blob resources use the resource’s `#[MimeType]`.
- Local name (`weather`) is what clients and `mcp:inspector` use — keep it stable.
- Validation failures steer the model; include examples (`"New York City"`, `"celsius"` or `"fahrenheit"`).
- Annotation booleans can be explicit: `#[IsReadOnly(true)]`, `#[IsDestructive(false)]`.

## Pitfalls

- Creating a server class is not enough — register it in `routes/ai.php`.
- Web vs local is HTTP POST vs an Artisan stdio command. Boost-style IDE integrations use local/stdio.
- Missing `#[Description]` hurts selection. `shouldRegister` returning `false` hides the primitive completely.
- Resources cannot declare argument schemas; put IDs in URI templates.
- Passport vs Sanctum: docs recommend Passport when possible; stay on Sanctum until a client requires OAuth. Existing Passport: still only `mcp:use`. OAuth is a translation layer to the authenticatable model (scopes largely ignored). New Passport apps need an `OAuthenticatable` model, guard, and keys before MCP OAuth.
- Inspector against a protected web server needs the same `Authorization` header the client will send.
- Streaming requires `handle(): Generator`. A single `Response` does not open SSE.

## Short examples

```php
use Laravel\Mcp\Facades\Mcp;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

Mcp::web('/mcp/weather', WeatherServer::class)->middleware(['throttle:mcp']);
Mcp::local('weather', WeatherServer::class);
Mcp::oauthRoutes();
Mcp::web('/mcp/weather', WeatherServer::class)->middleware('auth:api');

#[Description('Fetches the current weather forecast for a specified location.')]
#[IsReadOnly]
class CurrentWeatherTool extends Tool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'location' => $schema->string()->description('The location to get the weather for.')->required(),
            'units' => $schema->string()->enum(['celsius', 'fahrenheit'])->default('celsius'),
        ];
    }
    public function handle(Request $request): Response
    {
        if (! $request->user()?->can('read-weather')) {
            return Response::error('Permission denied.');
        }
        return Response::structured(['temperature' => 22.5, 'conditions' => 'Sunny']);
    }
}

$response = WeatherServer::actingAs($user)->tool(CurrentWeatherTool::class, [
    'location' => 'New York City',
    'units' => 'fahrenheit',
]);
$response->assertOk()->assertSee('72°F');
```

```shell
php artisan mcp:inspector mcp/weather
php artisan mcp:inspector weather
```
