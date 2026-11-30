# Database: Pagination

Source: [Laravel master — Pagination](https://laravel.com/docs/master/pagination) · [raw](https://raw.githubusercontent.com/laravel/docs/master/pagination.md)

## When to use

Paging query-builder or Eloquent results in HTTP UIs or JSON APIs. Default HTML is Tailwind. Use `simplePaginate` when you only need Next/Prev. Use `cursorPaginate` for large sets or infinite scroll. Zero extra config: `page` query string is detected and written into links.

## Core API

| Method | Class | Extra count query | Page numbers | Query style |
| --- | --- | --- | --- | --- |
| `paginate($perPage)` | `LengthAwarePaginator` | Yes (total + last page) | Yes | `LIMIT` + `OFFSET` |
| `simplePaginate($perPage)` | `Paginator` | No | Next/Prev only | `LIMIT` + `OFFSET` |
| `cursorPaginate($perPage)` | `CursorPaginator` | No | Next/Prev only | `WHERE` on ordered columns |

Signature: `paginate($perPage = 15, $columns = ['*'], $pageName = 'page')` (same extra args on `simplePaginate` / `cursorPaginate`). Multiple paginators on one screen: pass a distinct `$pageName`.

**URL helpers:** `withPath($uri)`, `appends([...])`, `withQueryString()`, `fragment('users')`, `onEachSide($n)` (link window around current page).

**JSON:** returning a paginator from a route/controller implements `Jsonable`. Keys include `total`, `per_page`, `current_page`, `last_page`, `data`, URL fields. `simplePaginate` / cursor omit total/last-page style fields.

**Views:** `{{ $users->links() }}` or `links('view.name', $data)`. Publish: `php artisan vendor:publish --tag=laravel-pagination` → `resources/views/vendor/pagination` (`tailwind.blade.php` is default). `Paginator::defaultView` / `defaultSimpleView` in `AppServiceProvider`. Bootstrap: `Paginator::useBootstrapFour()` or `useBootstrapFive()`.

**Manual:** `new LengthAwarePaginator` / `Paginator` / `CursorPaginator`. You must `array_slice` the items yourself.

### LengthAwarePaginator / Paginator

| Method | Notes |
| --- | --- |
| `count` / `items` / `through($cb)` | Current page items; map items |
| `currentPage` / `perPage` / `firstItem` / `lastItem` | Window |
| `hasPages` / `hasMorePages` / `onFirstPage` / `onLastPage` | Flags |
| `lastPage` / `total` | **Not** on `simplePaginate` |
| `url($page)` / `nextPageUrl` / `previousPageUrl` / `getUrlRange` | URLs |
| `getPageName` / `setPageName` | Query-string key |

### CursorPaginator

| Method | Notes |
| --- | --- |
| `cursor` / `nextCursor` / `previousCursor` | Cursor objects |
| `url($cursor)` / `nextPageUrl` / `previousPageUrl` | Cursor query string (encoded location + direction) |
| `getCursorName` / `setCursorName` | Query-string key |
| `count` / `items` / `perPage` / `hasPages` / `hasMorePages` / `onFirstPage` / `onLastPage` | Same idea as offset paginators |

Cursor query string looks like `?cursor=eyJpZCI6MTUsIl9wb2ludHNUb05leHRJdGVtcyI6dHJ1ZX0`.

## Usage

```php
DB::table('users')->paginate(15);
User::where('votes', '>', 100)->paginate(15);
User::where('votes', '>', 100)->simplePaginate(15);
User::where('votes', '>', 100)->cursorPaginate(15);

User::paginate($perPage = 15, $columns = ['*'], $pageName = 'users');

$users->withPath('/admin/users');
$users->appends(['sort' => 'votes']);
User::paginate(15)->withQueryString();
```

Blade: loop the paginator (it is iterable), then `{{ $users->links() }}`. Tailwind 4 apps already `@source` pagination views in `resources/css/app.css`.

Cursor SQL vs offset (page 2, order by `id`):

```sql
select * from users order by id asc limit 15 offset 15;   -- offset
select * from users where id > 15 order by id asc limit 15; -- cursor
```

## Tips and tricks

- Cursor pagination is faster on large indexed `ORDER BY` columns; offset must scan skipped rows.
- Cursor also avoids skipped/duplicated rows when the set is written during paging.
- `onEachSide(5)` widens numbered links (offset `paginate` only).
- `through($callback)` transforms current-page items.

## Pitfalls

- Cursor **requires** `orderBy`. Ordered columns must belong to the paginated table.
- Cursor needs a unique column (or unique combination). `NULL` order columns are unsupported.
- Cursor `ORDER BY` expressions must be aliased **and** in `SELECT`. Expressions with parameters are unsupported.
- Cursor / `simplePaginate` cannot render numbered page links.
- Two paginators sharing `page` fight — set `$pageName`.
- Manual paginators: slice the array yourself or page contents are wrong.

## Short examples

```blade
@foreach ($users as $user)
    {{ $user->name }}
@endforeach
{{ $users->onEachSide(5)->links() }}
```

```php
Route::get('/users', fn () => User::paginate()); // JSON: data + meta

Paginator::useBootstrapFive(); // AppServiceProvider::boot
```
