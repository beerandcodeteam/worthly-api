# Worthly — Fase de experimento (benchmark de tokens)

> Este arquivo contém **uma única fase** (`## Phase 7`) projetada para ser
> executada pelo `ralph.sh`. O spec é **deterministico de propósito**: caminhos,
> nomes de classe, assinaturas de método e nomes de teste são fixos, para que a
> diferença de tokens entre a execução "como está hoje" e a execução "com caveman
> + rtk" reflita o tooling, e não exploração aleatória do modelo.
>
> Como rodar (arquivo isolado, não o `docs/project-phases.md`):
>
> ```bash
> ./ralph.sh --engine claude docs/experiment-collections-phase.md
> ```

## Phase 7 — Collections (organizar análises em pastas)

**Objetivo:** permitir que um usuário agrupe suas próprias `Analysis` em
coleções nomeadas (pastas). Relação **many-to-many** entre `Collection` e
`Analysis`, ambas pertencentes ao mesmo usuário. Toda a leitura/escrita é
escopada ao dono (`auth`), seguindo exatamente o padrão de `AnalysisController`
(método privado `ensureOwner` + `abort(404)` para recursos de outro usuário).

**Restrições de escopo (NÃO desviar):**

- NÃO tocar em nada dentro de `app/Ai/` nem em `app/Services/AnalyzeProductService.php`.
- NÃO criar Enum para este domínio (não há conceito enumerável aqui — não invente um).
- NÃO criar Policy nem Gate; use o mesmo padrão `ensureOwner` privado do `AnalysisController`.
- Seguir TODAS as convenções do `CLAUDE.md` (Sail em todos os comandos, `$fillable`,
  inverso das relações, controllers slim, `Rule::` nos FormRequests, sem docblocks óbvios,
  chaves `{}` sempre, tipos de retorno e de parâmetros explícitos).
- Todos os comandos `artisan`/teste via `./vendor/bin/sail`.

---

### 7.1 — Migrations

- [ ] Criar migration `create_collections_table` em `database/migrations/`.
  - Tabela `collections`:
    - `id`
    - `foreignId('user_id')->constrained('users')->cascadeOnDelete()`
    - `string('name', 255)`
    - `text('description')->nullable()`
    - `timestamps()`
    - índice único: `$table->unique(['user_id', 'name'], 'collections_user_id_name_unique')`
  - `down()` faz `Schema::dropIfExists('collections')`.
- [ ] Criar migration `create_analysis_collection_table` (pivot) em `database/migrations/`.
  - Tabela `analysis_collection`:
    - `id`
    - `foreignId('collection_id')->constrained('collections')->cascadeOnDelete()`
    - `foreignId('analysis_id')->constrained('analyses')->cascadeOnDelete()`
    - `timestamps()`
    - índice único: `$table->unique(['collection_id', 'analysis_id'], 'analysis_collection_unique')`
  - `down()` faz `Schema::dropIfExists('analysis_collection')`.
- [ ] **IMPORTANTE:** rode `make:migration` em comandos separados (nunca encadeados
  com `&&` ou `;`) para evitar timestamps idênticos. Crie a primeira, espere terminar,
  depois crie a segunda.

> Espelhe o estilo de `database/migrations/2026_05_16_162227_create_similar_products_table.php`
> (classe anônima `return new class extends Migration`, `foreignId()->constrained()->cascadeOnDelete()`,
> índices nomeados explicitamente).

### 7.2 — Model `Collection`

- [ ] Criar `app/Models/Collection.php`.
  - `use HasFactory` (com docblock `/** @use HasFactory<CollectionFactory> */`).
  - `$fillable = ['user_id', 'name', 'description']`.
  - Relações com tipos de retorno explícitos:
    - `user(): BelongsTo` → `belongsTo(User::class)`
    - `analyses(): BelongsToMany` → `belongsToMany(Analysis::class)->withTimestamps()`
      (a tabela `analysis_collection` segue a convenção de nome do Laravel, então
      não precisa passar o nome do pivot).

### 7.3 — Inverso em `Analysis` e em `User`

- [ ] Em `app/Models/Analysis.php`, adicionar a relação inversa:
  - `collections(): BelongsToMany` → `belongsToMany(Collection::class)->withTimestamps()`.
  - Adicionar `use Illuminate\Database\Eloquent\Relations\BelongsToMany;`.
- [ ] Em `app/Models/User.php`, adicionar:
  - `collections(): HasMany` → `hasMany(Collection::class)`.

### 7.4 — Factory

- [ ] Criar `database/factories/CollectionFactory.php` (espelhe `AnalysisFactory`/`SimilarProductFactory`):
  - `definition()` retorna:
    - `'user_id' => User::factory()`
    - `'name' => fake()->unique()->words(2, true)`
    - `'description' => fake()->optional()->sentence()`

### 7.5 — FormRequests

- [ ] Criar `app/Http/Requests/Api/StoreCollectionRequest.php`:
  - `authorize(): bool` → `return true;`
  - `rules()`:
    - `'name' => ['required', 'string', 'max:255', Rule::unique('collections', 'name')->where(fn ($query) => $query->where('user_id', $this->user()->id))]`
    - `'description' => ['nullable', 'string', 'max:1000']`
- [ ] Criar `app/Http/Requests/Api/UpdateCollectionRequest.php`:
  - `authorize(): bool` → `return true;`
  - `rules()`:
    - `'name' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('collections', 'name')->where(fn ($query) => $query->where('user_id', $this->user()->id))->ignore($this->route('collection'))]`
    - `'description' => ['sometimes', 'nullable', 'string', 'max:1000']`

> Use `Rule` como em `app/Http/Requests/Api/StoreAnalysisRequest.php`.

### 7.6 — Resources

- [ ] Criar `app/Http/Resources/CollectionResource.php` (com `/** @mixin Collection */`):
  - `toArray()`:
    - `'id' => $this->id`
    - `'name' => $this->name`
    - `'description' => $this->description`
    - `'analyses_count' => $this->whenCounted('analyses')`
    - `'analyses' => AnalysisListResource::collection($this->whenLoaded('analyses'))`
    - `'created_at' => $this->created_at`
- [ ] Criar `app/Http/Resources/CollectionListResource.php` (com `/** @mixin Collection */`):
  - `toArray()`:
    - `'id' => $this->id`
    - `'name' => $this->name`
    - `'description' => $this->description`
    - `'analyses_count' => $this->whenCounted('analyses')`
    - `'created_at' => $this->created_at`

### 7.7 — Controllers

- [ ] Criar `app/Http/Controllers/Api/CollectionController.php` (estende `App\Http\Controllers\Controller`),
  espelhando o estilo de `AnalysisController` (slim, `ensureOwner` privado, sem service pois não há LLM aqui):
  - `index(Request $request): AnonymousResourceCollection`
    - `Collection::query()->where('user_id', $request->user()->id)->withCount('analyses')->orderByDesc('created_at')->orderByDesc('id')->paginate(15)`
    - retorna `CollectionListResource::collection(...)`.
  - `store(StoreCollectionRequest $request): CollectionResource`
    - cria a coleção com `user_id` do usuário autenticado + `validated()`.
    - retorna `CollectionResource::make($collection->loadCount('analyses'))` com status `201`
      (use `->response()->setStatusCode(201)` OU retorne `CollectionResource` e deixe que o
      teste valide `assertCreated()` — implemente de forma que o status seja 201).
  - `show(Request $request, Collection $collection): CollectionResource`
    - `ensureOwner(...)`, depois `$collection->load('analyses')->loadCount('analyses')`, retorna `CollectionResource::make($collection)`.
  - `update(UpdateCollectionRequest $request, Collection $collection): CollectionResource`
    - `ensureOwner(...)`, `$collection->update($request->validated())`, retorna `CollectionResource::make($collection->loadCount('analyses'))`.
  - `destroy(Request $request, Collection $collection): Response`
    - `ensureOwner(...)`, `$collection->delete()`, `return response()->noContent();` (204).
  - `private function ensureOwner(Request $request, Collection $collection): void`
    - `if ($collection->user_id !== $request->user()->id) { abort(404); }`
- [ ] Criar `app/Http/Controllers/Api/CollectionAnalysisController.php` (attach/detach):
  - `store(Request $request, Collection $collection, Analysis $analysis): CollectionResource`
    - `ensureOwner($request, $collection, $analysis)` (valida que **ambos** pertencem ao usuário; senão `abort(404)`).
    - `$collection->analyses()->syncWithoutDetaching([$analysis->id]);` (idempotente).
    - retorna `CollectionResource::make($collection->load('analyses')->loadCount('analyses'))` (200).
  - `destroy(Request $request, Collection $collection, Analysis $analysis): Response`
    - `ensureOwner($request, $collection, $analysis)`.
    - `$collection->analyses()->detach($analysis->id);`
    - `return response()->noContent();` (204).
  - `private function ensureOwner(Request $request, Collection $collection, Analysis $analysis): void`
    - `if ($collection->user_id !== $request->user()->id || $analysis->user_id !== $request->user()->id) { abort(404); }`

### 7.8 — Rotas

- [ ] Em `routes/api.php`, dentro do grupo `Route::middleware('auth:sanctum')->group(...)`,
  adicionar (após as rotas de `analyses`), e importar os controllers no topo:
  ```php
  Route::get('/collections', [CollectionController::class, 'index'])->name('collections.index');
  Route::post('/collections', [CollectionController::class, 'store'])->name('collections.store');
  Route::get('/collections/{collection}', [CollectionController::class, 'show'])->name('collections.show');
  Route::match(['put', 'patch'], '/collections/{collection}', [CollectionController::class, 'update'])->name('collections.update');
  Route::delete('/collections/{collection}', [CollectionController::class, 'destroy'])->name('collections.destroy');

  Route::post('/collections/{collection}/analyses/{analysis}', [CollectionAnalysisController::class, 'store'])->name('collections.analyses.attach');
  Route::delete('/collections/{collection}/analyses/{analysis}', [CollectionAnalysisController::class, 'destroy'])->name('collections.analyses.detach');
  ```

### 7.9 — Testes (Pest) — `tests/Feature/Api/Collections/`

Crie um arquivo por endpoint. Use `RefreshDatabase` (já é padrão do projeto via
`tests/Pest.php`). Para os testes de attach/detach, crie `Analysis` com
`Analysis::factory()` (a factory resolve `InputType`/`RecommendationDecision` via
`firstOrCreate`, então **não** precisa de seeder). Crie cada teste com
`./vendor/bin/sail artisan make:test --pest Api/Collections/<Nome>`.

- [ ] `IndexCollectionsTest`
  - lista só as coleções do usuário autenticado, paginadas, com `analyses_count`.
  - não inclui coleções de outro usuário.
  - `401` quando não autenticado.
- [ ] `StoreCollectionTest`
  - `201` cria coleção e persiste com `user_id` do autenticado; valida estrutura do `CollectionResource`.
  - `422` quando `name` ausente.
  - `422` quando `name` duplicado **para o mesmo usuário**.
  - permite o mesmo `name` para **usuários diferentes** (não dá 422).
- [ ] `ShowCollectionTest`
  - `200` retorna a coleção do dono com a lista `analyses` e `analyses_count`.
  - `404` ao tentar ver coleção de outro usuário.
  - `401` quando não autenticado.
- [ ] `UpdateCollectionTest`
  - `200` atualiza `name`/`description` do dono.
  - `422` ao renomear para um `name` já usado por outra coleção do mesmo usuário.
  - permite manter o mesmo `name` (regra `ignore` do próprio registro não dispara 422).
  - `404` ao atualizar coleção de outro usuário.
- [ ] `DestroyCollectionTest`
  - `204` apaga a coleção do dono; confirma remoção no banco.
  - apagar a coleção remove os vínculos do pivot (cascade) **mas não** apaga as `Analysis`.
  - `404` ao apagar coleção de outro usuário.
- [ ] `AttachAnalysisTest`
  - `200` vincula uma análise do usuário à coleção do usuário; pivot passa a ter 1 linha.
  - attach repetido é **idempotente** (continua 1 linha, sem erro).
  - `404` quando a coleção é de outro usuário.
  - `404` quando a análise é de outro usuário.
- [ ] `DetachAnalysisTest`
  - `204` desvincula a análise; pivot volta a 0 linhas; a `Analysis` continua existindo.
  - detach de algo não vinculado não quebra (continua 204 / 0 linhas).
  - `404` quando coleção ou análise é de outro usuário.

### 7.10 — Fechamento

- [ ] Rodar a suíte completa via subagent `test-runner` e garantir verde.
- [ ] Rodar `./vendor/bin/sail bin pint --dirty --format agent` para formatar.
- [ ] Confirmar que NADA em `app/Ai/` nem em `AnalyzeProductService.php` foi alterado.

---

#### Layout de arquivos esperado ao final da fase

```
app/
  Http/
    Controllers/Api/
      CollectionController.php            (novo)
      CollectionAnalysisController.php    (novo)
    Requests/Api/
      StoreCollectionRequest.php          (novo)
      UpdateCollectionRequest.php         (novo)
    Resources/
      CollectionResource.php              (novo)
      CollectionListResource.php          (novo)
  Models/
    Collection.php                        (novo)
    Analysis.php                          (editado: relação collections())
    User.php                              (editado: relação collections())
database/
  factories/CollectionFactory.php         (novo)
  migrations/<ts>_create_collections_table.php           (novo)
  migrations/<ts>_create_analysis_collection_table.php   (novo)
routes/
  api.php                                 (editado: 7 rotas + imports)
tests/Feature/Api/Collections/
  IndexCollectionsTest.php                (novo)
  StoreCollectionTest.php                 (novo)
  ShowCollectionTest.php                  (novo)
  UpdateCollectionTest.php                (novo)
  DestroyCollectionTest.php               (novo)
  AttachAnalysisTest.php                  (novo)
  DetachAnalysisTest.php                  (novo)
```
