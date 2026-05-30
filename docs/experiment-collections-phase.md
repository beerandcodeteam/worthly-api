# Worthly — Experiment phase (token benchmark)

> This file contains **a single phase** (`## Phase 7`) designed to be
> executed by `ralph.sh`. The spec is **deterministic on purpose**: paths,
> class names, method signatures, and test names are fixed, so that the
> token difference between the "as it is today" execution and the "with caveman
> + rtk" execution reflects the tooling, not random model exploration.
>
> How to run it (isolated file, not `docs/project-phases.md`):
>
> ```bash
> ./ralph.sh --engine claude docs/experiment-collections-phase.md
> ```

## Phase 7 — Collections (organize analyses into folders)

**Objective:** allow a user to group their own `Analysis` records into
named collections (folders). **Many-to-many** relationship between `Collection` and
`Analysis`, both belonging to the same user. All reads/writes are scoped to the
owner (`auth`), following exactly the same pattern as `AnalysisController`
(private `ensureOwner` method + `abort(404)` for resources from another user).

**Scope restrictions (DO NOT deviate):**

- DO NOT touch anything inside `app/Ai/` or `app/Services/AnalyzeProductService.php`.
- DO NOT create an Enum for this domain (there is no enumerable concept here — do not invent one).
- DO NOT create a Policy or Gate; use the same private `ensureOwner` pattern from `AnalysisController`.
- Follow ALL conventions from `CLAUDE.md` (Sail in all commands, `$fillable`,
  inverse relationships, slim controllers, `Rule::` in FormRequests, no obvious docblocks,
  `{}` braces always, explicit return and parameter types).
- All `artisan`/test commands must run through `./vendor/bin/sail`.

---

### 7.1 — Migrations

- [ ] Create migration `create_collections_table` in `database/migrations/`.
    - `collections` table:
        - `id`
        - `foreignId('user_id')->constrained('users')->cascadeOnDelete()`
        - `string('name', 255)`
        - `text('description')->nullable()`
        - `timestamps()`
        - unique index: `$table->unique(['user_id', 'name'], 'collections_user_id_name_unique')`
    - `down()` runs `Schema::dropIfExists('collections')`.
- [ ] Create migration `create_analysis_collection_table` (pivot) in `database/migrations/`.
    - `analysis_collection` table:
        - `id`
        - `foreignId('collection_id')->constrained('collections')->cascadeOnDelete()`
        - `foreignId('analysis_id')->constrained('analyses')->cascadeOnDelete()`
        - `timestamps()`
        - unique index: `$table->unique(['collection_id', 'analysis_id'], 'analysis_collection_unique')`
    - `down()` runs `Schema::dropIfExists('analysis_collection')`.
- [ ] **IMPORTANT:** run `make:migration` in separate commands (never chained
  with `&&` or `;`) to avoid identical timestamps. Create the first one, wait until it finishes,
  then create the second one.

> Mirror the style of `database/migrations/2026_05_16_162227_create_similar_products_table.php`
> (anonymous class `return new class extends Migration`, `foreignId()->constrained()->cascadeOnDelete()`,
> explicitly named indexes).

### 7.2 — `Collection` Model

- [ ] Create `app/Models/Collection.php`.
    - `use HasFactory` (with docblock `/** @use HasFactory<CollectionFactory> */`).
    - `$fillable = ['user_id', 'name', 'description']`.
    - Relationships with explicit return types:
        - `user(): BelongsTo` → `belongsTo(User::class)`
        - `analyses(): BelongsToMany` → `belongsToMany(Analysis::class)->withTimestamps()`
          (the `analysis_collection` table follows Laravel's naming convention, so
          there is no need to pass the pivot table name).

### 7.3 — Inverse relationship in `Analysis` and `User`

- [ ] In `app/Models/Analysis.php`, add the inverse relationship:
    - `collections(): BelongsToMany` → `belongsToMany(Collection::class)->withTimestamps()`.
    - Add `use Illuminate\Database\Eloquent\Relations\BelongsToMany;`.
- [ ] In `app/Models/User.php`, add:
    - `collections(): HasMany` → `hasMany(Collection::class)`.

### 7.4 — Factory

- [ ] Create `database/factories/CollectionFactory.php` (mirror `AnalysisFactory`/`SimilarProductFactory`):
    - `definition()` returns:
        - `'user_id' => User::factory()`
        - `'name' => fake()->unique()->words(2, true)`
        - `'description' => fake()->optional()->sentence()`

### 7.5 — FormRequests

- [ ] Create `app/Http/Requests/Api/StoreCollectionRequest.php`:
    - `authorize(): bool` → `return true;`
    - `rules()`:
        - `'name' => ['required', 'string', 'max:255', Rule::unique('collections', 'name')->where(fn ($query) => $query->where('user_id', $this->user()->id))]`
        - `'description' => ['nullable', 'string', 'max:1000']`
- [ ] Create `app/Http/Requests/Api/UpdateCollectionRequest.php`:
    - `authorize(): bool` → `return true;`
    - `rules()`:
        - `'name' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('collections', 'name')->where(fn ($query) => $query->where('user_id', $this->user()->id))->ignore($this->route('collection'))]`
        - `'description' => ['sometimes', 'nullable', 'string', 'max:1000']`

> Use `Rule` as in `app/Http/Requests/Api/StoreAnalysisRequest.php`.

### 7.6 — Resources

- [ ] Create `app/Http/Resources/CollectionResource.php` (with `/** @mixin Collection */`):
    - `toArray()`:
        - `'id' => $this->id`
        - `'name' => $this->name`
        - `'description' => $this->description`
        - `'analyses_count' => $this->whenCounted('analyses')`
        - `'analyses' => AnalysisListResource::collection($this->whenLoaded('analyses'))`
        - `'created_at' => $this->created_at`
- [ ] Create `app/Http/Resources/CollectionListResource.php` (with `/** @mixin Collection */`):
    - `toArray()`:
        - `'id' => $this->id`
        - `'name' => $this->name`
        - `'description' => $this->description`
        - `'analyses_count' => $this->whenCounted('analyses')`
        - `'created_at' => $this->created_at`

### 7.7 — Controllers

- [ ] Create `app/Http/Controllers/Api/CollectionController.php` (extends `App\Http\Controllers\Controller`),
  mirroring the style of `AnalysisController` (slim, private `ensureOwner`, no service because there is no LLM here):
    - `index(Request $request): AnonymousResourceCollection`
        - `Collection::query()->where('user_id', $request->user()->id)->withCount('analyses')->orderByDesc('created_at')->orderByDesc('id')->paginate(15)`
        - returns `CollectionListResource::collection(...)`.
    - `store(StoreCollectionRequest $request): CollectionResource`
        - creates the collection with the authenticated user's `user_id` + `validated()`.
        - returns `CollectionResource::make($collection->loadCount('analyses'))` with status `201`
          (use `->response()->setStatusCode(201)` OR return `CollectionResource` and let the
          test validate `assertCreated()` — implement it in a way that the status is 201).
    - `show(Request $request, Collection $collection): CollectionResource`
        - `ensureOwner(...)`, then `$collection->load('analyses')->loadCount('analyses')`, returns `CollectionResource::make($collection)`.
    - `update(UpdateCollectionRequest $request, Collection $collection): CollectionResource`
        - `ensureOwner(...)`, `$collection->update($request->validated())`, returns `CollectionResource::make($collection->loadCount('analyses'))`.
    - `destroy(Request $request, Collection $collection): Response`
        - `ensureOwner(...)`, `$collection->delete()`, `return response()->noContent();` (204).
    - `private function ensureOwner(Request $request, Collection $collection): void`
        - `if ($collection->user_id !== $request->user()->id) { abort(404); }`
- [ ] Create `app/Http/Controllers/Api/CollectionAnalysisController.php` (attach/detach):
    - `store(Request $request, Collection $collection, Analysis $analysis): CollectionResource`
        - `ensureOwner($request, $collection, $analysis)` (validates that **both** belong to the user; otherwise `abort(404)`).
        - `$collection->analyses()->syncWithoutDetaching([$analysis->id]);` (idempotent).
        - returns `CollectionResource::make($collection->load('analyses')->loadCount('analyses'))` (200).
    - `destroy(Request $request, Collection $collection, Analysis $analysis): Response`
        - `ensureOwner($request, $collection, $analysis)`.
        - `$collection->analyses()->detach($analysis->id);`
        - `return response()->noContent();` (204).
    - `private function ensureOwner(Request $request, Collection $collection, Analysis $analysis): void`
        - `if ($collection->user_id !== $request->user()->id || $analysis->user_id !== $request->user()->id) { abort(404); }`

### 7.8 — Routes

- [ ] In `routes/api.php`, inside the `Route::middleware('auth:sanctum')->group(...)` group,
  add the following (after the `analyses` routes), and import the controllers at the top:
  ```php
  Route::get('/collections', [CollectionController::class, 'index'])->name('collections.index');
  Route::post('/collections', [CollectionController::class, 'store'])->name('collections.store');
  Route::get('/collections/{collection}', [CollectionController::class, 'show'])->name('collections.show');
  Route::match(['put', 'patch'], '/collections/{collection}', [CollectionController::class, 'update'])->name('collections.update');
  Route::delete('/collections/{collection}', [CollectionController::class, 'destroy'])->name('collections.destroy');

  Route::post('/collections/{collection}/analyses/{analysis}', [CollectionAnalysisController::class, 'store'])->name('collections.analyses.attach');
  Route::delete('/collections/{collection}/analyses/{analysis}', [CollectionAnalysisController::class, 'destroy'])->name('collections.analyses.detach');
  ```

### 7.9 — Tests (Pest) — `tests/Feature/Api/Collections/`

Create one file per endpoint. Use `RefreshDatabase` (already the project default via
`tests/Pest.php`). For attach/detach tests, create `Analysis` with
`Analysis::factory()` (the factory resolves `InputType`/`RecommendationDecision` via
`firstOrCreate`, so a seeder is **not** needed). Create each test with
`./vendor/bin/sail artisan make:test --pest Api/Collections/<Name>`.

- [ ] `IndexCollectionsTest`
    - lists only the authenticated user's collections, paginated, with `analyses_count`.
    - does not include collections from another user.
    - `401` when unauthenticated.
- [ ] `StoreCollectionTest`
    - `201` creates a collection and persists it with the authenticated user's `user_id`; validates the `CollectionResource` structure.
    - `422` when `name` is missing.
    - `422` when `name` is duplicated **for the same user**.
    - allows the same `name` for **different users** (does not return 422).
- [ ] `ShowCollectionTest`
    - `200` returns the owner's collection with the `analyses` list and `analyses_count`.
    - `404` when trying to view another user's collection.
    - `401` when unauthenticated.
- [ ] `UpdateCollectionTest`
    - `200` updates the owner's `name`/`description`.
    - `422` when renaming to a `name` already used by another collection from the same user.
    - allows keeping the same `name` (the `ignore` rule for the same record does not trigger 422).
    - `404` when updating another user's collection.
- [ ] `DestroyCollectionTest`
    - `204` deletes the owner's collection; confirms removal from the database.
    - deleting the collection removes pivot links by cascade but does **not** delete the `Analysis` records.
    - `404` when deleting another user's collection.
- [ ] `AttachAnalysisTest`
    - `200` links one of the user's analyses to one of the user's collections; pivot now has 1 row.
    - repeated attach is **idempotent** (still 1 row, no error).
    - `404` when the collection belongs to another user.
    - `404` when the analysis belongs to another user.
- [ ] `DetachAnalysisTest`
    - `204` unlinks the analysis; pivot returns to 0 rows; the `Analysis` still exists.
    - detaching something that is not linked does not break (still 204 / 0 rows).
    - `404` when the collection or analysis belongs to another user.

### 7.10 — Wrap-up

- [ ] Run the full suite via the `test-runner` subagent and ensure it is green.
- [ ] Run `./vendor/bin/sail bin pint --dirty --format agent` to format.
- [ ] Confirm that NOTHING in `app/Ai/` or `AnalyzeProductService.php` was changed.

---

#### Expected file layout at the end of the phase

```
app/
  Http/
    Controllers/Api/
      CollectionController.php            (new)
      CollectionAnalysisController.php    (new)
    Requests/Api/
      StoreCollectionRequest.php          (new)
      UpdateCollectionRequest.php         (new)
    Resources/
      CollectionResource.php              (new)
      CollectionListResource.php          (new)
  Models/
    Collection.php                        (new)
    Analysis.php                          (edited: collections() relationship)
    User.php                              (edited: collections() relationship)
database/
  factories/CollectionFactory.php         (new)
  migrations/<ts>_create_collections_table.php           (new)
  migrations/<ts>_create_analysis_collection_table.php   (new)
routes/
  api.php                                 (edited: 7 routes + imports)
tests/Feature/Api/Collections/
  IndexCollectionsTest.php                (new)
  StoreCollectionTest.php                 (new)
  ShowCollectionTest.php                  (new)
  UpdateCollectionTest.php                (new)
  DestroyCollectionTest.php               (new)
  AttachAnalysisTest.php                  (new)
  DetachAnalysisTest.php                  (new)
```