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
