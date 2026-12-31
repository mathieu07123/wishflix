## Séance 2 — Sous le capot

Tous les chemins sont relatifs à `vendor/laravel/framework/src/Illuminate/`.

### C1 — Ce que devient mon `{{ ... }}`

**Q1.** Chemin : `storage/framework/views/` → le fichier `41f25ebff72585d7ac3bd1f66d8e6fb6.php` (sa dernière ligne contient `/**PATH /var/www/html/resources/views/home.blade.php ENDPATH**/`).
Ma ligne `{{ $game['title'] }}` est devenue :

```php
<?php echo e($game['title']); ?>
```

**Q2.** Le fichier compilé est du **PHP pur** : il n'y a plus de Blade. Mon `@forelse` est devenu un `foreach` PHP classique (avec `$__empty_1 = true/false`), et le `@empty` est devenu un `if ($__empty_1):` placé après le `endforeach`.

**Q3.** Chemin : `Support/helpers.php` → fonction `e`. La fonction PHP native qui termine son `return` est **`htmlspecialchars()`**.

**Q4.** Chemin : `View/Compilers/Concerns/CompilesEchos.php` → `compileRegularEchos` (pour `{{ }}`) et `compileRawEchos` (pour `{!! !!}`) ; le format `e(%s)` est la constante `DEFAULT_ECHO_FORMAT` de `View/Compilers/BladeCompiler.php`.
- Avec `{{ }}` : la page affiche le texte `<script>alert('XSS')</script>` tel quel. Le HTML source contient `&lt;script&gt;alert(&#039;XSS&#039;)&lt;/script&gt;` : les caractères spéciaux sont transformés en entités, le navigateur n'exécute rien.
- Avec `{!! !!}` : le HTML source contient `<script>alert('XSS')</script>` brut, donc le navigateur l'exécute (alert JavaScript) → faille XSS.
- Différence : `{{ }}` passe par `e()` / `htmlspecialchars` (échappement), `{!! !!}` n'échappe rien. `{!! !!}` ne doit s'utiliser que pour du HTML de confiance.

**Q5.** Après `sail artisan view:clear`, `storage/framework/views/` est vide (48 fichiers avant, 0 après). Après avoir rechargé l'accueil, 3 fichiers sont réapparus (la vue `home` et les vues qu'elle utilise : layout et navbar). Laravel compile donc **à la demande, à la première utilisation d'une vue** (puis réutilise le fichier compilé), et pas au démarrage.

### C2 — Qui répond à `->whereNumber('id')`

**Q6.** Chemin : `Routing/CreatesRegularExpressionRouteConstraints.php` → méthode `whereNumber`. Le mot-clé **`trait`** remplace `class`. La regex associée à `whereNumber` est `[0-9]+` (au moins un chiffre).

**Q7.** Chemin : même fichier → `assignExpressionToParameters`. Elle appelle en fin de compte **`$this->where(...)`**, avec un tableau qui associe le paramètre `id` à la regex : `where(['id' => '[0-9]+'])`.

**Q8.** Chemin : `Routing/Route.php`, ligne 37, dans la classe `Route` :
`use Conditionable, CreatesRegularExpressionRouteConstraints, FiltersControllerMiddleware, Macroable, ResolvesRouteDependencies;`

**Q9.** Chemin : `Routing/Route.php` → méthode `where`. Elle range la contrainte dans la propriété **`$this->wheres`** (`$this->wheres[$name] = $expression`).

**Q10.** Chemin : `Routing/CreatesRegularExpressionRouteConstraints.php` → `whereAlpha`, `whereAlphaNumeric`.
- `whereAlpha` → `[a-zA-Z]+` : `/game/abc` serait accepté (mais pas `/game/12`).
- `whereAlphaNumeric` → `[a-zA-Z0-9]+` : `/game/abc12` serait accepté (mais pas `/game/ab-12`).
- `whereNumber` → `[0-9]+` : `/game/12`.
- Les voisines `whereUuid` et `whereUlid` ont des regex plus longues (formats précis d'identifiants), et `whereIn` construit la regex en collant les valeurs autorisées avec `|` (`a|b|c`). Toutes passent par `assignExpressionToParameters`.

**Q11.** Avec `->where('id', '[0-9]+')` : `/game/1` → 200, `/game/abc` → 404, `/game/999` → 404. Le comportement est identique : `whereNumber('id')` n'est qu'un **raccourci** pour `where('id', '[0-9]+')`.

### C3 — De `abort(404)` à ma page 404

**Q12.** Chemin : `Foundation/helpers.php` → fonction `abort`. Pour un code comme `404`, elle appelle `app()->abort($code, $message, $headers)`, c'est-à-dire la méthode `abort` de l'objet **Application**.

**Q13.** Chemin : `Foundation/Application.php` → méthode `abort`. Si le code vaut 404, elle `throw` une **`NotFoundHttpException`** ; pour tout autre code, elle `throw` une **`HttpException($code, ...)`**.

**Q14.** Chemin : `Foundation/Exceptions/Handler.php` → `renderHttpException` puis `getHttpExceptionView`. Avant de produire la réponse : (1) `$this->registerErrorViewPaths()` (enregistrer les dossiers `errors::`), (2) `$this->getHttpExceptionView($e)` (chercher la vue d'erreur). Le nom de vue construit pour un 404 est **`errors::404`**.

**Q15.** Chemin : `Handler.php` → `getHttpExceptionView`. La ligne `substr($view, 0, -2).'xx'` transforme `errors::404` en `errors::4xx`. Si `errors::404` n'existe pas, `errors::4xx` est essayé ; si celle-ci n'existe pas non plus, la méthode renvoie `null` et `renderHttpException` retombe sur `convertExceptionToResponse` (page d'erreur par défaut).

**Q16.** Chemin : `Foundation/Exceptions/RegisterErrorViewPaths.php` → `__invoke`. Le préfixe `errors::` pointe vers, dans l'ordre : (1) `resources/views/errors` (chaque chemin de `config('view.paths')` + `/errors`), puis (2) le dossier `Foundation/Exceptions/views` du framework (ajouté avec `push`, donc en dernier). Mon `resources/views/errors/404.blade.php` l'emporte parce que mon dossier est **en premier** dans la liste : Laravel prend la première vue trouvée.

**Q17.** Chemin : `Routing/AbstractRouteCollection.php` → méthode `handleMatchedRoute`, qui lance `throw new NotFoundHttpException(sprintf('The route %s could not be found.', $request->path()))`. C'est la **même exception** que celle d'`abort(404)` : le Handler les traite donc de la même façon.

**Q18.** Avec `abort(403)` sur `/game/999`, la page affichée est la page **« Forbidden » de Laravel** (`<title>Forbidden</title>`, « 403 Forbidden »), et pas ma page WishFlix. Raison : le Handler cherche `errors::403` ; je n'ai pas de `resources/views/errors/403.blade.php`, donc la recherche passe au 2ᵉ dossier, celui du framework (`Foundation/Exceptions/views/403.blade.php`), où la vue existe. Ma `404.blade.php` ne sert que pour le code 404.

**Q19.** `abort(404)` (helper `Foundation/helpers.php`) délègue à `Application::abort` (`Foundation/Application.php`), qui lance une `NotFoundHttpException`. Pour une URL sans route, c'est `AbstractRouteCollection::handleMatchedRoute` (`Routing/AbstractRouteCollection.php`) qui lance la même exception. Elle remonte jusqu'à `Handler::renderHttpException` (`Foundation/Exceptions/Handler.php`), qui enregistre les dossiers `errors::` via `RegisterErrorViewPaths::__invoke`, puis `getHttpExceptionView` construit `errors::404`. Comme `resources/views/errors` est en tête de la liste, c'est mon `404.blade.php` qui est rendu, avec le code HTTP 404.

---

## Séance 3 — Sous le capot

Tous les chemins sont dans `vendor/laravel/framework/src/Illuminate/`.

### C1 — Comment `Game` devine sa table

**Q1.** J'ai ouvert `Database/Eloquent/Model.php` et cherché la méthode `getTable`. Son `return` est :

```php
return $this->table ?? Str::snake(Str::pluralStudly(class_basename($this)));
```

Le `??` veut dire « prends ce qu'il y a à gauche si ça existe, sinon ce qu'il y a à droite ». Dans mon modèle `Game`, je n'ai jamais écrit de propriété `$table`, donc la partie gauche est vide et Laravel passe à la droite : il calcule lui-même le nom de la table à partir du nom de la classe.

**Q2.** Chemin : `Database/Eloquent/Model.php` → méthode `getTable`, puis test dans Tinker. Les trois étapes donnent :

- `class_basename(App\Models\Game::class)` → `Game` (il enlève le namespace `App\Models\`)
- `Str::pluralStudly('Game')` → `Games` (il met au pluriel)
- `Str::snake('Games')` → `games` (il passe en minuscules, avec des `_` entre les mots)

Et `(new App\Models\Game)->getTable()` renvoie bien `games`, le résultat complet.

**Q3.** Ma prédiction : `GameReview` donnerait `game_reviews`. J'ai vérifié avec les mêmes étapes : `class_basename` → `GameReview`, `pluralStudly` → `GameReviews` (seul le dernier mot passe au pluriel), `snake` → `game_reviews`. C'était bon.

**Q4.** D'après le `??`, il suffit de définir la propriété `$table` dans le modèle, et elle prend le dessus sur le calcul automatique :

```php
protected $table = 'mon_autre_table';
```

### C2 — Comment `belongsToMany` devine la table pivot

**Q5.** Chemin : `Database/Eloquent/Concerns/HasRelationships.php` → méthode `belongsToMany`. Quand je ne donne pas de nom de table, `is_null($table)` est vrai et Laravel fait `$table = $this->joiningTable($related, $instance);`. C'est donc la méthode `joiningTable` qui est appelée.

**Q6.** Chemin : même fichier → `joiningTable`. Le commentaire du framework dit que le nom de la table pivot est « les deux noms de modèles en snake_case, triés par ordre alphabétique et collés avec un underscore ». Quand l'appel vient de `Game::platforms()`, les deux morceaux dans `$segments` sont `platform` (le modèle lié, via `$instance->joiningTableSegment()`) et `game` (le modèle courant, via `$this->joiningTableSegment()`).

**Q7.** Chemin : `joiningTable`. `sort($segments)` range les deux morceaux dans l'ordre alphabétique : `['game', 'platform']`. Ensuite `strtolower(implode('_', $segments))` les colle avec un `_` et met tout en minuscules, ce qui donne `game_platform`.

**Q8.** Depuis `Platform::games()`, le modèle courant est `Platform` et le modèle lié est `Game`. Les segments sont donc, **avant** le `sort` : `['game', 'platform']` (le lié d'abord, puis le courant). **Après** le `sort` : `['game', 'platform']`, pareil. Depuis `Game::platforms()`, c'était l'inverse avant le tri : `['platform', 'game']`, qui devenait `['game', 'platform']` après. Le tri alphabétique est indispensable parce que, sans lui, un côté de la relation chercherait `platform_game` et l'autre `game_platform` : deux noms différents pour la même table. Avec le tri, les deux côtés tombent toujours sur `game_platform`.

**Q9.** Dans Tinker, `(new App\Models\Game)->joiningTable(App\Models\Platform::class)` renvoie `game_platform`. C'est exactement le nom de ma table pivot.

**Q10.** Pour `User` et `Game`, les segments sont `user` et `game`. Une fois triés par ordre alphabétique : `['game', 'user']`, donc la table pivot attendue est **`game_user`**. Je l'ai vérifié dans Tinker avec `(new App\Models\User)->joiningTable(App\Models\Game::class)`, qui renvoie `game_user`.

### C3 — `$game->title` et `$game->category` : deux lectures, deux chemins

**Q11.** Chemin : `Database/Eloquent/Model.php` → méthode `__get`. `Game` n'a pas besoin d'un `public $title` parce que PHP appelle automatiquement la méthode magique `__get` quand on lit une propriété qui n'existe pas dans l'objet. Cette méthode redirige la lecture vers `getAttribute($key)` :

```php
public function __get($key)
{
    return $this->getAttribute($key);
}
```

**Q12.** Chemin : `Database/Eloquent/Concerns/HasAttributes.php` → méthode `getAttribute`. Le test qui trie les deux cas est `if ($this->hasAttribute($key))` :
- si c'est une colonne (ou un attribut avec un cast ou un mutateur), elle appelle `getAttributeValue($key)`, qui lit la valeur avec `getAttributeFromArray`. Les valeurs des colonnes sont stockées dans le tableau `$this->attributes` ;
- sinon, elle regarde `$this->isRelation($key) || $this->relationLoaded($key)` et, si c'est vrai, elle appelle `getRelationValue($key)` (le chemin « relation »). Sinon elle passe par `throwMissingAttributeExceptionIfApplicable`.

Il y a aussi, entre les deux, un petit garde-fou : si le nom correspond à une méthode de la classe `Model` elle-même, on ne le traite pas comme une relation.

**Q13.**
- Pour `$game->title` : `hasAttribute('title')` est vrai (c'est une colonne), donc `getAttribute` appelle `getAttributeValue`, qui lit `$this->attributes['title']`. Pas de requête SQL : le jeu a déjà été chargé avec toutes ses colonnes.
- Pour `$game->category` : ce n'est pas une colonne (il y a `category_id`, pas `category`), donc `hasAttribute` est faux. `isRelation('category')` est vrai parce que ma classe a une méthode `category()`. On passe donc par `getRelationValue('category')`, qui finit par appeler `getRelationshipFromMethod`.

**Q14.** Chemin : `Concerns/HasAttributes.php` → `getRelationshipFromMethod`. Dans ma version de Laravel, la ligne n'est pas exactement `$relation = $this->$method();` mais :

```php
$relation = Relation::withConstraintsForNestedRelation(fn () => $this->$method());
```

C'est le même principe : `$this->$method()` appelle la méthode qui porte le nom demandé. Quand la vue lit `$game->category`, c'est donc **ma méthode `category()` de `Game`** qui est appelée (celle qui fait `return $this->belongsTo(Category::class);`).

**Q15.** Toujours dans `getRelationshipFromMethod`, si ma méthode ne renvoie pas un objet `Relation`, Laravel lance une **`LogicException`**. Si elle renvoie `null` (par exemple quand j'ai oublié le mot `return`), le message est :

> `App\Models\Game::category must return a relationship instance, but "null" was returned. Was the "return" keyword used?`

Autrement dit : il me suggère d'avoir oublié le `return`. Dans les autres cas, le message est plus court : `... must return a relationship instance.`

**Q16.** Dans Tinker, `relationLoaded('category')` renvoie **`false`** avant, et **`true`** après avoir lu `$g->category`. Ce qui a changé : la catégorie est maintenant rangée en mémoire dans le tableau `$this->relations` du jeu. C'est la ligne de `getRelationshipFromMethod` qui s'en occupe :

```php
return tap($relation->getResults(), function ($results) use ($method) {
    $this->setRelation($method, $results);
});
```

`getResults()` va chercher la catégorie en base, et `setRelation` la garde sur le modèle.

**Q17.** J'ai compté **2 requêtes** : `select * from games limit 1` (pour `Game::first()`), puis `select * from categories where categories.id = ? limit 1` (pour la première lecture de `category`). La deuxième lecture de `$g->category` n'ajoute aucune requête, parce que `getRelationValue` commence par tester `relationLoaded($key)` : la catégorie est déjà dans `$this->relations`, donc il la renvoie directement, sans retourner dans la base.

**Q18.** Pour la page d'accueil, il y a 1 requête pour `Game::all()`, puis 1 requête par jeu pour sa catégorie : avec 20 jeux, **21 requêtes** (1 + 20). Je l'ai mesuré sur ma base : j'ai 26 jeux, et Tinker compte **27 requêtes** (1 + 26). C'est le problème « N+1 » qu'on corrigera en séance 4. Ce qui est un peu bête : j'ai seulement 4 catégories différentes, mais chaque jeu va quand même rechercher la sienne, car la mémoire ne vaut que pour un jeu à la fois.

**Q19.** Quand la vue lit `$game->category`, PHP ne trouve pas de propriété `category` dans l'objet, donc il appelle la méthode magique `__get` (`Database/Eloquent/Model.php`), qui renvoie vers `getAttribute` (`Concerns/HasAttributes.php`). Comme `category` n'est pas une colonne mais une relation, `getAttribute` passe par `getRelationValue`, qui regarde d'abord si la catégorie est déjà en mémoire, puis appelle `getRelationshipFromMethod`. Cette méthode exécute ma fonction `category()` du modèle `Game`, qui renvoie un `belongsTo`, et `getResults()` lance la requête `select * from categories where id = ? limit 1`. Enfin, `setRelation` range le résultat dans `$this->relations`, ce qui fait que les lectures suivantes de `$game->category` ne refont pas de requête.

---

## Séance 4 — N+1

Mesures faites avec la Debugbar (onglet Queries) sur la page d'accueil `/`, avec les 26 jeux de ma base.

### Avant la correction (A3.3)

1. **Nombre de requêtes de la page d'accueil : 72.**
2. **La requête qui se répète** (33 fois) :

```sql
select * from `categories` where `categories`.`id` = ? limit 1
```

Chaque carte lit `$game->category->name`, et la catégorie du jeu n'est chargée qu'au moment où on la lit (lazy loading) : une requête par jeu. Ça fait 26 jeux du catalogue, plus 6 de la section « Mieux notés », plus 1 pour le jeu à la une, donc 33 requêtes pour seulement 4 catégories différentes.

### Après la correction (A4.3)

J'ai ajouté `->with('category')` sur la requête du catalogue et sur celle des « Mieux notés » (qui affichent aussi une catégorie par carte).

1. **Nombre de requêtes après correction : 42.**
2. **Gain : 30 requêtes en moins** (72 → 42). Les 33 requêtes sur `categories` ont disparu : il en reste 2 seulement, une pour le catalogue et une pour les « Mieux notés ».
3. **Ce que `with('category')` a changé dans le SQL :** au lieu d'une requête `where id = ?` par jeu, Laravel charge d'abord les jeux, puis va chercher toutes leurs catégories d'un coup avec une seule requête de la forme `select * from categories where id in (1, 2, 3, 4)`, avant que la vue ne s'affiche.

Remarque : il reste 33 requêtes qui se répètent, sur les plateformes (`$game->platforms` est lu dans chaque carte). C'est le même problème de N+1 sur une autre relation. L'énoncé ne demande que la correction sur `category`, donc je ne l'ai pas corrigé ici.

---

## Séance 4 — Sous le capot

Tous les chemins sont dans `vendor/laravel/framework/src/Illuminate/`.

### C1 — D'où vient `when()`

**Q1.** J'ai d'abord ouvert `Database/Eloquent/Builder.php` : `when` n'y est pas, mais en haut de la classe il y a `use BuildsQueries, ForwardsCalls, QueriesRelationships`. J'ai donc ouvert `Database/Concerns/BuildsQueries.php` : dedans, on trouve `use Conditionable;` (le trait vient de `Illuminate\Support\Traits\Conditionable`). Et c'est dans ce dernier que `when` est vraiment écrite, dans le fichier `Conditionable/Traits/Conditionable.php`.

La chaîne complète : `Database/Eloquent/Builder.php` (use `BuildsQueries`) → `Database/Concerns/BuildsQueries.php` (use `Conditionable`) → `Conditionable/Traits/Conditionable.php` → méthode `when`.

**Q2.** Chemin : `Conditionable/Traits/Conditionable.php` → méthode `when`. Quand la valeur est « falsy » (`null`, chaîne vide, `0`…), le `if ($value)` n'est pas pris, il n'y a pas de `default`, et la méthode arrive au `return $this;` final : elle renvoie la requête elle-même, sans rien lui ajouter. C'est pour ça que `->when(null, …)->orderByDesc(…)` continue sans erreur : `when` rend toujours un objet requête (soit modifié, soit tel quel), donc on peut enchaîner la suite. Je l'ai vérifié dans Tinker : `Game::when("", fn ($q) => $q->where("id", 1))->orderByDesc("rating")->toSql()` donne `select * from games order by rating desc`, sans aucun `where`.

**Q3.** Dans `when`, la ligne est `return $callback($this, $value) ?? $this;`. Ma closure `fn ($query, $id) => …` reçoit donc **deux arguments** : la requête en cours (`$this`, mon `$query`) et la valeur testée (`$value`, mon `$id`, par exemple la catégorie choisie). Si la closure ne renvoie rien (donc `null`), le `?? $this` prend le relais et `when` renvoie quand même la requête : la chaîne ne casse pas.

**Q4.** Ma prédiction pour `Game::where('featured', true)->when(null, fn ($q) => $q->where('rating', '>', 9))->toSql()` : comme la valeur est `null`, le `when` n'ajoute rien, donc seulement `select * from games where featured = ?`. Résultat réel dans Tinker :

```
select * from `games` where `featured` = ?
```

C'est bien ça. En passant une vraie valeur (`->when(9, fn ($q, $v) => $q->where('rating', '>', $v))`), le SQL devient `... where featured = ? and rating > ?`.

### C2 — Comment `paginate()` fabrique les pages

**Q5.** Chemin : `Database/Eloquent/Builder.php` → méthode `paginate`. Les trois appels :
- `Paginator::resolveCurrentPage($pageName)` : trouve le numéro de la page demandée. Il lit `?page=` dans l'URL (via `Pagination/PaginationState.php`, qui prend le paramètre de la requête, vérifie que c'est un entier ≥ 1, sinon renvoie 1).
- `$this->toBase()->getCountForPagination()` : compte le nombre total de jeux qui correspondent à la requête (un `select count(*)`), pour savoir combien il y aura de pages.
- `$this->forPage($page, $perPage)` : borne la requête aux seuls jeux de la page demandée (avec un `limit` et un `offset`), avant de faire le `get()`.

**Q6.** Dans Tinker, `Game::paginate(5)` fait **2 requêtes** :

```sql
select count(*) as `aggregate` from `games`
select * from `games` limit 5 offset 0
```

**Q7.** Chemin : `Database/Query/Builder.php` → méthode `forPage`. Elle fait `return $this->offset(($page - 1) * $perPage)->limit($perPage);`, donc elle produit les clauses `limit` et `offset`. Pour `?page=3` avec 5 jeux par page : `offset = (3 - 1) × 5 = 10` et `limit = 5`. Je l'ai vérifié : `Game::forPage(3, 5)->toSql()` donne `select * from games limit 5 offset 10`.

**Q8.** Dans Tinker, avec `$p = Game::paginate(5)` sur mes 26 jeux :
- `$p->total()` → **26**
- `$p->currentPage()` → **1**
- `$p->lastPage()` → **6** (26 jeux ÷ 5 par page, arrondi au supérieur)
- `$p->perPage()` → **5**

Et `get_class($p)` → **`Illuminate\Pagination\LengthAwarePaginator`** (« length aware » : il connaît la longueur totale, grâce au `count(*)`).

**Q9.** Quand le navigateur demande `?page=2`, le contrôleur appelle `paginate(9)`, dans `Database/Eloquent/Builder.php`. Cette méthode demande à `Paginator::resolveCurrentPage` (qui s'appuie sur `Pagination/PaginationState.php`) de lire `2` dans l'URL, puis lance `getCountForPagination` pour obtenir le total des jeux (`select count(*)`). Ensuite `forPage(2, 9)`, qui vient de `Database/Query/Builder.php`, ajoute `limit 9 offset 9` à la requête, et le `get()` ne ramène que les 9 jeux de cette page. Enfin `paginator(...)` range les résultats et le total dans un objet `LengthAwarePaginator` ; la vue boucle dessus comme sur une collection, et `$games->links()` en tire les liens de page.

## Séance 5 — Sous le capot

### C1 — Qui refuse la requête sans jeton ?

**Chemin suivi :** `Illuminate/Foundation/Http/Middleware/ValidateCsrfToken.php` → sa classe parente `PreventRequestForgery.php` → `handle()`, `isReading()`, `hasValidOrigin()`, `tokensMatch()`, `getTokenFromRequest()`.

En ouvrant `ValidateCsrfToken`, j'ai été surpris : la classe est vide et marquée `@deprecated`. Dans ma version de Laravel, tout le travail est dans la classe parente `PreventRequestForgery` (`VerifyCsrfToken` est elle aussi une coquille vide qui en hérite).

**Quelles conditions laissent passer une requête ?** `handle()` laisse passer la requête dès que **l'une** de ces conditions est vraie :
1. `isReading($request)` : le verbe est `GET`, `HEAD` ou `OPTIONS` ;
2. `runningUnitTests()` : on est en console en train de lancer des tests ;
3. `inExceptArray($request)` : l'URL fait partie des exceptions déclarées ;
4. `hasValidOrigin($request)` : l'en-tête `Sec-Fetch-Site` envoyé par le navigateur vaut `same-origin` (ou `same-site` si c'est autorisé) ;
5. `tokensMatch($request)` : le jeton envoyé est identique à celui de la session.

Si aucune n'est vraie, `handle()` lance `TokenMismatchException('CSRF token mismatch.')`, que Laravel transforme en **419 Page Expired**.

**Pourquoi un `GET` n'est-il jamais vérifié ?** Parce que `isReading()` est la première condition : un `GET` est censé seulement lire et ne rien modifier, donc il n'y a rien à protéger. C'est aussi pour ça qu'on ne supprime jamais avec un lien (qui fait un `GET`).

**D'où vient le jeton auquel `_token` est comparé ?** `tokensMatch()` compare le jeton de la requête, lu par `getTokenFromRequest()` (le champ `_token` du formulaire, ou à défaut les en-têtes `X-CSRF-TOKEN` / `X-XSRF-TOKEN`), avec `$request->session()->token()`. Dans `Session/Store.php`, `token()` lit simplement la clé `_token` de la session, et `start()` appelle `regenerateToken()` (qui fait `Str::random`) si cette clé n'existe pas encore. Le jeton est donc créé une fois par session, et `@csrf` le recopie dans le champ caché. La comparaison se fait avec `hash_equals`.

Petite remarque : avec `curl` (qui n'envoie pas `Sec-Fetch-Site`), j'ai bien obtenu le 419 sans jeton. Un navigateur moderne qui envoie `same-origin` peut passer par la condition 4, mais le jeton reste obligatoire pour tout le reste.

### C2 — Comment `_method=PUT` devient un PUT ?

**Chemin suivi :** `Illuminate/Http/Request.php` → `capture()` ; `Symfony/Component/HttpFoundation/Request.php` (`vendor/symfony/http-foundation/`) → `getMethod()` et `enableHttpMethodParameterOverride()`.

Dans `getMethod()`, Symfony part du vrai verbe (`REQUEST_METHOD`). Il ne regarde `_method` que si **toutes** ces conditions sont réunies :
- le vrai verbe est **`POST`** (sinon la méthode renvoie tout de suite le verbe d'origine) ;
- `$httpMethodParameterOverride` est à `true`, ce que fait `enableHttpMethodParameterOverride()` (par défaut c'est `false`). Laravel l'appelle lui-même dans `Illuminate\Http\Request::capture()` (et dans `Foundation/Http/Kernel.php`), donc chez nous c'est activé ;
- la valeur de `_method` n'est pas `GET`, `HEAD`, `CONNECT` ou `TRACE`, et ne contient que des lettres majuscules (sinon exception `SuspiciousOperationException`).

Alors `getMethod()` renvoie `PUT` (ou `DELETE`), et le routeur de Laravel traite la requête comme telle.

**Avec un `GET` portant `_method=DELETE` ?** Rien ne se passe : le vrai verbe n'est pas `POST`, donc `_method` est ignoré et la requête reste un `GET`. Je l'ai testé : `GET /games/1?_method=DELETE` renvoie **405 Method Not Allowed** (l'URL existe pour `DELETE`, pas pour `GET`) et le jeu n'est pas supprimé.

### C3 — Comment `{game}` devient un `Game` ?

**Chemin suivi :** `Illuminate/Routing/ImplicitRouteBinding.php` → `resolveForRoute()` ; `Illuminate/Database/Eloquent/Model.php` → `resolveRouteBinding()` et `resolveRouteBindingQuery()` ; `Illuminate/Foundation/Exceptions/Handler.php` → `prepareException()`.

**Comment Laravel sait-il que le paramètre est un modèle ?** `resolveForRoute()` parcourt `$route->signatureParameters(['subClass' => UrlRoutable::class])`, c'est-à-dire les paramètres de ma méthode de contrôleur dont le **type** est une classe qui implémente `UrlRoutable` (ce que tout modèle Eloquent fait). Mon `edit(Game $game)` en fait partie. Ensuite `getParameterName()` vérifie que le **nom** de la variable (`game`) correspond à un paramètre de l'URI (`{game}`) : c'est pour ça que les deux noms doivent être identiques. Si c'est le cas, `$container->make(Game::class)` crée un `Game` vide qui sert à lancer la recherche.

**Quelle méthode du modèle charge l'enregistrement ?** `$instance->resolveRouteBinding($valeur, $champ)`. Dans `Model.php`, elle fait `$this->resolveRouteBindingQuery($this, $value, $field)->first()`, et `resolveRouteBindingQuery()` ajoute `where($field ?? $this->getRouteKeyName(), $value)` : on cherche donc par la clé (`id` par défaut). Le résultat est remis dans la route avec `$route->setParameter(...)`, et c'est ce `Game` qui arrive dans mon contrôleur.

**Quelle exception produit la 404 ?** Si `first()` ne trouve rien, `resolveForRoute()` lance `ModelNotFoundException` (`throw (new ModelNotFoundException)->setModel(...)`). Ensuite, `Handler::prepareException()` (`Foundation/Exceptions/Handler.php`) la convertit en `NotFoundHttpException`, qui donne la page 404. Je l'ai vérifié : `/games/9999/edit` renvoie bien 404.

## Séance 6 — Sous le capot

### C1 — Qui me renvoie vers `/login` ?

**Chemin suivi :** `Illuminate/Auth/Middleware/Authenticate.php` → `handle()` → `authenticate()` → `unauthenticated()` ; puis `Illuminate/Foundation/Exceptions/Handler.php` → `unauthenticated()` ; et `Illuminate/Foundation/Configuration/ApplicationBuilder.php` → `withMiddleware()`.

**Quelle exception le middleware lance-t-il ?** `handle()` appelle `authenticate()`, qui regarde pour chaque garde si `$this->auth->guard($guard)->check()` est vrai. Si personne n'est connecté, `authenticate()` appelle `unauthenticated()`, qui lance une **`AuthenticationException`** (« Unauthenticated. »). Le middleware ne fait donc pas la redirection lui-même : il lance une exception.

**Où est-elle transformée en redirection ?** Dans `Foundation/Exceptions/Handler.php`, la méthode `unauthenticated($request, $exception)` attrape cette exception. Si la requête n'attend pas du JSON, elle fait `redirect()->guest($redirectTo)`. Dans `Routing/Redirector.php`, `guest()` mémorise l'URL demandée en session (c'est ce qui permet à `redirect()->intended()` de nous renvoyer sur `/games/create` après la connexion), puis redirige vers `$redirectTo`.

**Pourquoi la route de connexion doit-elle s'appeler `login` ?** L'adresse `$redirectTo` n'est écrite nulle part dans mon code : dans `ApplicationBuilder::withMiddleware()`, Laravel configure par défaut `->redirectGuestsTo(fn () => route('login'))`. Il cherche donc une route **nommée** `login`. Si elle s'appelait autrement, `route('login')` planterait. C'est pour cela que j'ai gardé le nom `login` en supprimant mon ancienne route : celle de Breeze porte le même nom.

**Que reçoit une requête qui attend du JSON ?** Dans `Handler::unauthenticated()`, si `shouldReturnJson(...)` est vrai, il n'y a pas de redirection : la réponse est `response()->json(['message' => 'Unauthenticated.'], 401)`. Je l'ai testé : `curl -H "Accept: application/json" localhost/games/create` renvoie `{"message":"Unauthenticated."}` avec le code **401**.

### C2 — Comment `Auth::attempt()` vérifie le mot de passe ?

**Chemin suivi :** `app/Http/Requests/Auth/LoginRequest.php` → `authenticate()` ; `Illuminate/Auth/SessionGuard.php` → `attempt()` → `hasValidCredentials()` → `login()` ; `Illuminate/Auth/EloquentUserProvider.php` → `retrieveByCredentials()` et `validateCredentials()`.

**Dans quel ordre ?** `LoginRequest::authenticate()` appelle `Auth::attempt($this->only('email', 'password'), $remember)`. Dans `SessionGuard::attempt()` :
1. **D'abord l'utilisateur est cherché** : `$this->provider->retrieveByCredentials($credentials)`. Dans `EloquentUserProvider`, cette méthode **retire** toutes les clés qui contiennent `password`, puis fait un `where` avec ce qui reste (donc `where email = ...`) et un `->first()`. Le mot de passe n'est jamais utilisé dans la requête SQL.
2. **Ensuite le mot de passe est vérifié**, par `hasValidCredentials($user, $credentials)`, qui vaut `! is_null($user) && $this->provider->validateCredentials(...)`. Si l'utilisateur n'existe pas, on ne vérifie rien.

**Quelle méthode compare la saisie à l'empreinte ?** `EloquentUserProvider::validateCredentials()` récupère le mot de passe saisi (`$credentials['password']`) et l'empreinte de l'utilisateur (`$user->getAuthPassword()`), puis fait **`$this->hasher->check($plain, $hashed)`**. C'est le `Hash::check` que j'avais utilisé dans Tinker.

**Que fait `attempt()` quand les identifiants sont bons ?** Elle appelle `rehashPasswordIfRequired()` (si l'algorithme de hachage a changé, l'empreinte est refaite), puis **`$this->login($user, $remember)`** : `login()` appelle `updateSession()`, qui range l'id de l'utilisateur dans la session (c'est ce qui permet ensuite à `Auth::user()` de me retrouver), et mémorise un hash du mot de passe. Si `remember` est coché, elle crée aussi le cookie « se souvenir de moi ». Elle renvoie `true`. Si les identifiants sont faux, elle déclenche l'événement d'échec et renvoie `false`, et `LoginRequest` lance alors l'erreur de validation sur `email`.

### C3 — Où la valeur liée quitte-t-elle le SQL ?

**Chemin suivi :** `Illuminate/Database/Connection.php` → `select()` → `prepare()` puis `bindValues()` (avec `prepareBindings()`).

**À quel moment le SQL est-il envoyé, et à quel moment les valeurs ?** Dans `select()` :
1. `$this->getPdoForSelect($useReadPdo)->prepare($query)` : le **texte SQL, avec ses `?`**, est envoyé en premier à la base, qui le compile. À ce stade, aucune valeur n'est connue.
2. `$this->bindValues($statement, $this->prepareBindings($bindings))` : les valeurs sont attachées **ensuite**, une par une, avec `$statement->bindValue($key + 1, $value, <type>)`. Le type est choisi par un `match` : entier → `PDO::PARAM_INT`, sinon texte → `PDO::PARAM_STR`.
3. `$statement->execute()` envoie alors les valeurs, puis `fetchAll()` récupère les lignes.

**Quelle classe PHP (pas Laravel) fait le travail ?** C'est **`PDO`** et sa classe **`PDOStatement`** (`prepare()`, `bindValue()`, `execute()`), l'extension PHP d'accès aux bases de données.

**Pourquoi une apostrophe dans la valeur ne peut-elle plus fermer la chaîne SQL ?** Parce que le SQL est déjà compilé (étape 1) quand la valeur arrive : la base sait que le `?` est un **emplacement de donnée**, et la valeur ne peut pas changer la structure de la requête. Un `'` dans la valeur reste un simple caractère du texte recherché. Laravel renforce cela dans `Database/Connectors/Connector.php` avec `PDO::ATTR_EMULATE_PREPARES => false` : la préparation est faite par la base elle-même, pas simulée par PHP en recollant des morceaux de texte. C'est ce que j'ai vu en A8 : la même URL d'attaque (`' UNION SELECT ... FROM users -- x`) renvoyait les comptes avec la concaténation, et `[]` avec le `?`.
