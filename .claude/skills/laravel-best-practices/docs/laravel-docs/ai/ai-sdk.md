# Laravel AI SDK

Source: [laravel.com/docs/master/ai-sdk](https://laravel.com/docs/master/ai-sdk), [raw ai-sdk.md](https://raw.githubusercontent.com/laravel/docs/master/ai-sdk.md). Context7: `/websites/laravel_master`. Package: [laravel/ai](https://github.com/laravel/ai).

## When to use

Use `laravel/ai` when the application must call model providers through one Laravel API: agents (instructions, history, tools, schemas), images, TTS, STT, embeddings, reranking, provider file stores, and vector stores. Do not use this page for coding-agent guidelines (see [boost.md](boost.md)) or for exposing *your* app as an MCP server (see [mcp.md](mcp.md)).

## Core API

| Piece | API |
| --- | --- |
| Install | `composer require laravel/ai` |
| Publish | `php artisan vendor:publish --provider="Laravel\Ai\AiServiceProvider"` |
| Migrate | `php artisan migrate` → `agent_conversations`, `agent_conversation_messages` |
| Config | `config/ai.php`; env: `OPENAI_API_KEY`, `ANTHROPIC_API_KEY`, `GEMINI_API_KEY`, `XAI_API_KEY`, `MISTRAL_API_KEY`, `OLLAMA_API_KEY`, `COHERE_API_KEY`, `ELEVENLABS_API_KEY`, `JINA_API_KEY`, `VOYAGEAI_API_KEY` |
| Base URL | provider `'url' => env('OPENAI_BASE_URL')` (and Anthropic/Gemini/Groq/Cohere/DeepSeek/xAI/OpenRouter) |
| Enum | `Laravel\Ai\Enums\Lab` (`Lab::OpenAI`, `Lab::Anthropic`, `Lab::Gemini`, …) |
| Agent | `php artisan make:agent Name` (`--structured`); trait `Promptable`; `prompt()` / `stream()` / `queue()` |
| Interfaces | `Agent`, `Conversational`, `HasTools`, `HasStructuredOutput`, `HasMiddleware` |
| History | `messages()` returning `Message` rows, or `RemembersConversations` + `forUser($user)` / `continue($id, as: $user)` |
| Tools | `php artisan make:tool` → `app/Ai/Tools`; `description()`, `schema()`, `handle(Request)` |
| RAG tool | `SimilaritySearch::usingModel($model, $column, minSimilarity:, limit:, query:)` or `new SimilaritySearch(using:)` |
| Provider tools | `WebSearch`, `WebFetch`, `FileSearch` — executed by the vendor, not PHP |
| Middleware | `php artisan make:agent-middleware`; `handle(AgentPrompt $prompt, Closure $next)`; `->then()` after the response |
| Ad-hoc | `agent(instructions:, messages:, tools:, schema:)` |
| Attributes | `Provider`, `Model`, `MaxSteps`, `MaxTokens`, `Temperature` (0–1), `Timeout` (default 60), `UseCheapestModel`, `UseSmartestModel` |
| Images | `Image::of($prompt)->square()/portrait()/landscape()->quality('high'|'medium'|'low')->attachments()->generate()`; `store()` / `storeAs` / `storePublicly` |
| Audio | `Audio::of($text)->male()/female()/voice($id)->instructions($coach)->generate()` |
| STT | `Transcription::fromPath/fromStorage/fromUpload()->diarize()->generate()` |
| Embeddings | `Str::of($text)->toEmbeddings()`; `Embeddings::for([...])->dimensions(1536)->generate($lab, $model)` |
| Rerank | `Reranking::of($docs)->limit(5)->rerank($query)`; collection `->rerank('body', $query)` |
| Files | `Document`/`Image` `fromPath`/`fromStorage`/`fromUrl`/`fromString`/`fromUpload` → `put()` / `get()` / `delete()` / `fromId()` |
| Stores | `Stores::create($name, description:, expiresWhenIdleFor:)`; `get`/`delete`; `$store->add($file, metadata:)`; `remove($id, deleteFile:)` |
| Tests | `SalesCoach::fake()`, `Image::fake()`, `Audio::fake()`, `Transcription::fake()`, `Embeddings::fake()`, `Reranking::fake()` + `preventStray*` |
| Events | `PromptingAgent`, `AgentPrompted`, `InvokingTool`, `ToolInvoked`, `GeneratingImage`, `ImageGenerated`, `EmbeddingsGenerated`, … |

**Text:** OpenAI, Anthropic, Gemini, Azure, Groq, xAI, DeepSeek, Mistral, Ollama. **Images:** OpenAI, Gemini, xAI. **TTS:** OpenAI, ElevenLabs. **STT:** OpenAI, ElevenLabs, Mistral. **Embeddings:** OpenAI, Gemini, Azure, Cohere, Mistral, Jina, VoyageAI. **Reranking:** Cohere, Jina. **Files:** OpenAI, Anthropic, Gemini.

## Usage

1. Require the package, publish the provider, migrate if you persist conversations.
2. Put API keys in `.env`. Set default text/image/audio/transcription/embedding models in `config/ai.php`. Add a provider `url` when routing through a proxy (LiteLLM, Azure OpenAI Gateway).
3. `make:agent`; implement `instructions()`. Add `Conversational` + `messages()`, or `RemembersConversations`. Add `HasTools` + `tools()`, `HasStructuredOutput` + `schema(JsonSchema $schema)` (access `$response['score']`). `SalesCoach::make(user: $user)` uses the container.
4. `prompt($text, provider:, model:, timeout:, attachments:)`. Attach `Files\Document` / `Files\Image`. Stream: return `stream()` from a route (SSE), `usingVercelDataProtocol()`, `then(StreamedAgentResponse)`, or `foreach ($stream as $event)`. `$event->broadcast($channel)` or `broadcastOnQueue($prompt, $channel)`. `queue($prompt)->then()->catch()`.
5. Tools live in `app/Ai/Tools`. Similarity search needs a `vector` column. Provider tools: `WebSearch` (Anthropic, OpenAI, Gemini) with `max()`, `allow()`, `location(city, region, country)`; `WebFetch` (Anthropic, Gemini); `FileSearch(stores:, where:)` (OpenAI, Gemini) — `where` as equality array or `FileSearchQuery` closure.
6. Images/audio/transcription/embeddings/rerank are fluent builders; most support `queue()->then()`. Failover: `provider: [Lab::OpenAI, Lab::Anthropic]` (same pattern on `Image::generate`).
7. Tests: `Agent::fake()` auto-fills structured schemas; `assertPrompted` / `assertQueued` / `assertNeverPrompted`. `preventStrayPrompts()` throws if a call has no fake.

## Tips and tricks

- `#[UseCheapestModel]` / `#[UseSmartestModel]` pick Haiku- vs Opus-class models without a hard-coded name.
- Embedding cache: `ai.caching.embeddings.cache` + `store` (30 days; key is provider+model+dimensions+input) or `->cache(seconds: 3600)` / `toEmbeddings(cache: true|seconds)`.
- Vectors: `Schema::ensureVectorExtensionExists()`; `$table->vector('embedding', dimensions: 1536)->index()` (HNSW, cosine). Cast to `array`. `whereVectorSimilarTo` accepts floats or a string (auto-embeds). Lower-level: `selectVectorDistance`, `whereVectorDistanceLessThan`, `orderByVectorDistance`.
- Stored files: `put()` once, then `fromId($id)` in `attachments`. Store both file ID and vector-store document ID. Metadata on `add()` feeds `FileSearch` filters (`whereNot`, `whereIn`).
- Middleware can log `$prompt->prompt` and `$response->text` via `then()`. Listen to the listed events for usage accounting.

## Pitfalls

- `RemembersConversations` needs the published migrations. Persist `$response->conversationId` to `continue()`.
- Vector queries are PostgreSQL + `pgvector` only.
- Provider tools never hit your `handle()`. Custom `url` is not documented for every driver. Files default to `config/ai.php`’s default provider unless you pass `provider:`.
- `$store->remove($id)` does not delete provider file storage unless `deleteFile: true`.
- Anonymous `agent()` is not a reusable class. `Timeout` default is 60s. Structured `fake()` synthesizes schema-shaped data — assert prompts, not exact JSON, unless you pass explicit fakes.

## Short examples

```php
use Laravel\Ai\Attributes\Provider;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Image;
use Laravel\Ai\Providers\Tools\WebSearch;
use Laravel\Ai\Tools\SimilaritySearch;
use function Laravel\Ai\agent;

#[Provider(Lab::Anthropic)]
class SalesCoach implements Agent, Conversational, HasTools, HasStructuredOutput
{
    use Promptable, RemembersConversations;
    public function schema(JsonSchema $schema): array
    {
        return ['feedback' => $schema->string()->required(), 'score' => $schema->integer()->min(1)->max(10)->required()];
    }
    public function tools(): iterable
    {
        return [new WebSearch, SimilaritySearch::usingModel(Document::class, 'embedding')];
    }
}

$response = SalesCoach::make(user: $user)->prompt('Analyze…', provider: Lab::Anthropic, timeout: 120);
(new SalesCoach)->forUser($user)->prompt('Hello!');
(new SalesCoach)->continue($response->conversationId, as: $user)->prompt('More.');

Route::get('/coach', fn () => (new SalesCoach)->stream($prompt)->usingVercelDataProtocol());

$image = Image::of('A donut on a counter')->quality('high')->landscape()->generate();
$docs = Document::query()->whereVectorSimilarTo('embedding', 'Napa wineries', minSimilarity: 0.4)->limit(10)->get();
$store = Stores::create('Knowledge Base');
$store->add(Document::fromPath('/docs/manual.pdf'), metadata: ['year' => 2026]);

SalesCoach::fake(['ok'])->preventStrayPrompts();
(new SalesCoach)->prompt('Analyze this…');
SalesCoach::assertPrompted(fn (AgentPrompt $p) => $p->contains('Analyze'));
```
