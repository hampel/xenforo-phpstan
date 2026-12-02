# Changelog

## 1.4.0 (2026-12-02)

- `XF\Http\Response` is typed, where XenForo declares no return on any of its methods. The
  eight that read with no argument and set with one return the value or the response by which
  it was: `contentType()` and `charset()` a string, `httpCode()` an int, `compressIfAble()` and
  `includeContentLength()` a bool, and `header()`, `redirect()` and `body()` whatever was set.
  The plain setters return the response, so `contentType('text/csv')->setDownloadFileName(...)`
  chains; `responseFile()` and `responseStream()` return what they construct, and
  `headerExists()` a bool. **At level 9, and only there, a value read through `header()`,
  `redirect()` or `body()` is now reported as `mixed`**: the method was undeclared, which
  level 9 leaves alone and level 10 already reported. `headers()` is left undeclared for that
  reason, after a measured adopter read it in three assertions
- `listContents()` on Flysystem's `FilesystemInterface` and `MountManager`, which `\XF::fs()`
  returns, is a list of entries with the keys every adapter gives, where Flysystem 1.x
  documents a bare `array`. `type` is a string and not two literals: the local adapter can
  answer `link`. This is the first member typed that is not XenForo's own. **An add-on reading
  a key only one adapter supplies, `visibility` for one, gets a new report**, as does one that
  narrowed an entry with an inline `@var`, which may now read as already narrowed
- Tests only: `crates.neon` is now exercised by the end-to-end run, which also checks that each
  class it names exists. Nothing in the package changed

## 1.3.2 (2026-12-01)

- On Windows `generate` wrote an alias stub with no aliases, from 0.11.1, so every legacy class
  name was undefined in every add-on analysed against that forum. The rule that skips a path
  naming no class accepted only `/` between segments, and PHP joins them with `\` there.
  Reported as issue #3
- On Windows a shortcut did not return the analysing add-on's own class extension: the file was
  matched against the add-on's directory with `/` only. Found by reading while fixing the
  above, and not run on Windows

## 1.3.1 (2026-12-01)

- `generate --check` no longer reports a set as out of date because it was generated through
  another path to the same forum, as one mounted in a container is when checked from its host.
  1.3.0 compared the path recorded in each file's header; nothing reads it. `generate` leaves
  such a set as it is for the same reason, where it rewrote it before

## 1.3.0 (2026-12-01)

- `generate --check` notices a class extension added, removed or switched off since the set was
  generated, and a class renamed, and names each one. It applied only the test PHPStan applies,
  which is the XenForo version, so a set that was missing a new extension read as current. It
  now builds the set in memory as well and compares it with the files, writing nothing; the set
  needs nothing new in it, so one written by any release can be checked, and nothing has to be
  regenerated. A set that another release of this package wrote may differ for that reason
  alone, and is reported the same way

## 1.2.1 (2026-11-30)

- A BB code renderer's `render()` and `renderAst()` return a string
- `XF::getRootDirectory()`, `getSourceDirectory()` and `getAddOnDirectory()` return a string,
  as do `Util\File::canonicalizePath()`, `getCodeCachePath()` and `stripRootPathPrefix()`
  An `is_string()` check written to narrow one of these now reports as already narrowed
- Changelog: the 1.2.0 entry said an add-on's own ignore for a `findByIds()` report becomes
  unmatched; it stays silently redundant, and the entry now says so

## 1.2.0 (2026-11-30)

- `$em->findByIds('XF:Thread', $ids)` is typed as a collection of the entity named, and its
  identifier is no longer reported against the `class-string` annotation at level 5 or as an
  unresolved template type at level 6. It was missing from the shortcuts the package covers.
  An add-on's own ignore for either report is now redundant and is not reported as unmatched:
  it matches the same error the package's pattern does, so PHPStan counts it as used, and
  removing it is the only way to see that. Reported by an adopter
- The conditions XenForo's own finders add, `isValidUser()`, `inForum()`, `skipIgnored()` and
  59 more, return the finder they were called on, so a chain keeps its entity at level 7 and
  above
- A core controller's `*SaveProcess()` returns a `FormAction`, through `$this->` and
  `parent::`, so `$form = parent::userSaveProcess($user)` in a controller extension is typed.
  The three that are handed the form and return nothing are left alone
- README: an entity's class given to a finder shortcut is XenForo 2.3's behaviour; an add-on
  with a 2.2 floor keeps the identifier form

## 1.1.0 (2026-11-30)

- An entity structure's `$shortName` is a string, its `$contentType` a string or null, and its
  `$primaryKey` one column or the list of a compound key
- The finder's `columnUtf8()` and `caseInsensitive()` return a `FinderExpression`, and
  `expression()` is corrected to the same: XenForo documents it as returning the finder, so a
  method called on the result was accepted where the body returns an expression that has none

## 1.0.0 (2026-11-30)

`composer require --dev hampel/xenforo-phpstan:^1.0`. Nothing in the package's behaviour
changed from 0.12.0, so a forum whose set was generated by 0.12.0 needs nothing more.

- The first stable release. A `^1.0` constraint takes every later 1.x release with
  `composer update`, where a `^0.x` constraint stopped at its own minor and each one had to be
  named
- README: the members the stubs type, and the documented types they correct, are tables grouped
  by class in place of two long paragraphs
- Tutorial: one sentence still said `generate` writes three files

## 0.12.0 (2026-11-30)

`composer require --dev hampel/xenforo-phpstan:^0.12`, then `vendor/bin/xenforo-phpstan generate`
once per forum. Until it has run, PHPStan stops with `Scanned file
.../internal_data/phpstan/xf-options.php does not exist`, and `generate --check` says so first.

- PHPStan runs against a XenForo 2.3.0 forum. The fragment named the forum's
  `src/XF/Options.php` to PHPStan, which 2.3.0 does not have, and a scan file that does not
  exist stops the run before anything is analysed. `generate` now writes a fourth file,
  `xf-options.php`: the forum's own class, byte for byte, or a file that declares nothing where
  the forum has none, and the fragment names that
- The generated set keeps its format, so add-ons on an earlier release that share the forum go
  on reading it after one on 0.12 has regenerated

## 0.11.16 (2026-11-30)

- A `FormAction`'s steps return the action, so a chain such as
  `$form->basicEntitySave($entity, $input)->run()` is typed: `setup()`, `setupEntityInput()`,
  `validate()`, `validateEntity()`, `apply()`, `saveEntity()`, `complete()`,
  `basicEntitySave()`, `basicValidateServiceSave()`, `applyInTransaction()` and `logError()`
  are `$this`, `run()` and `isUsingTransaction()` a bool
- The controller's `reroute()`, `rerouteController()` and `reroutePath()` return a `Reroute`,
  and `Router::prepareStringForUrl()` a string. Reported by an adopter at level max

## 0.11.15 (2026-11-30)

- `filter('name', [...])`, an array of filters given for one name, is an array shape as
  `filter([...])` has been since 0.7.0, on the controller and the request
- `Controller::filter()`'s `$type` is corrected to take that array: XenForo documents a string,
  and the request the call is passed to hands an array to `filterArray()`
- Typed where XenForo leaves them undeclared: `XF::$DS`, `config()` with no key on `XF` and
  `XF\App` (one key's value stays `mixed`), `Entity::toArray()`, `AddOn::getInstalledAddOn()`,
  `escapeLike()` on the adapter and the finder, the controller's `$request` and
  `buildLinkHash()`, `Language::phrase()` and `dateTime()`, and `Request::getRequestMethod()`
- `Request::getFile()` is corrected from XenForo's upload-or-list: one upload asked for is the
  upload, null or false, and `$multiple` gives the list. Typing the controller's `$request`
  brought XenForo's docblock into force, which reported a single upload passed on as a list

## 0.11.14 (2026-11-30)

- `$entity->getExistingValue('column')` and `getPreviousValue('column')` are typed as
  `getValue()` has been since 0.11.12: each reads the same column, from the stored or the
  previous values, with the same fallback to the column's default and then null

## 0.11.13 (2026-11-30)

- `extendClass()` given a string is no longer reported against XenForo's `class-string`
  annotation, as the container shortcuts have not been since 0.1.0. An entity's array read typed
  as a string in 0.11.12 made `\XF::extendClass($entry['cron_class'])` a report where `mixed`
  had been accepted
- The stub declares `Stringable`, which `Controller::error()` and `noPermission()` name as
  XenForo does. Under a `phpVersion` floor below 8.0 PHPStan does not know the interface and
  reported the stub itself; an add-on never saw that only because the stub sits under its
  excluded `vendor/`

## 0.11.12 (2026-11-30)

- An array read of an entity, `$entity['column']`, is typed as `get()` has been since 0.11.11:
  `offsetGet()` is the same call
- `$entity->getValue('column')` is typed from the entity's `@property` line: the underscored
  one XenForo writes for the stored value of a column that has a getter, the plain one
  otherwise

## 0.11.11 (2026-11-29)

- `$entity->get('column')` is typed from the entity's `@property` line for that name, as a
  relation by name has been since 0.8.1, a column or relation a class extension adds included.
  It is what `__get()` calls, so it is the property read by another spelling; a name the entity
  does not declare, or one held in a variable, stays `mixed`

## 0.11.10 (2026-11-29)

- The finder's `columnSqlName()` and `quote()` return a string and `Structure::$table` is one, so
  a condition written as SQL by hand is no longer `mixed` at level 10
- `Util\Ip::parseIpRangeString()` is corrected from the documented `array|bool` to false or the
  one array it builds, with its six keys typed, so a check for false leaves a shape whose
  `printable`, `startRange` and the rest can be read
- README: the configuration template sets `tmpDir: .phpstan.cache`. Without it every add-on on a
  machine shares PHPStan's one default result cache, so each run after switching add-ons is cold
  and two runs at once write the same file. **An adopter adds the line itself**, with the
  `.gitignore` entry and the `build.json` removal the README shows; the tutorial's template
  carries the same line

## 0.11.9 (2026-11-29)

- A finder shortcut given an entity's class name, which XenForo 2.3 accepts, returns that
  entity's finder: its finder class where it has one, the generic `Finder` of that entity where
  it has none. It was a bare `Finder` yielding plain entities, and **within the add-on that
  extends the entity it was typed as the entity extension**, so every finder method on it was
  reported as undefined; that part was a defect of the own-extension rule since 0.2.2

## 0.11.8 (2026-11-29)

- An undeclared `action*` method of one of XenForo's own controller plugins returns a reply, as a
  controller's has since 0.8.0, so an extension of the warning or delete plugin returning
  `parent::actionWarn()` is no longer `mixed`. Only a method declared under `XF\ControllerPlugin`
  is typed: nothing enforces a reply from a plugin, and another add-on's may return anything
- The templater's 34 form helpers that declare no return, `formRow()`, `formTextBoxRow()`,
  `formSelectRow()` and the rest, return a string, so an option renderer returning one is no
  longer reported at level 10
- README: with no `phpVersion` set the floor comes from `composer.json`'s `php` requirement, where
  it said the running PHP; a `sed` that makes an add-on's own options non-null in the generated
  options stub; an extension of an add-on that is not installed is excluded; an option
  renderer's `inputName` is not a string; a floor config inherits `ignoreErrors` as well, and
  which inherited ignores are then reported as unmatched; a view's parameters as a residual
  above level 8

## 0.11.7 (2026-11-27)

- `Structure`'s `$getters`, `$defaultWith`, `$options`, `$behaviors`, `$columnAliases` and
  `$withAliases` are arrays, as `$columns` and `$relations` have been since 0.7.1, so an entity
  extension adding a getter to the structure it was handed is no longer an offset on `mixed` at
  level 10
- `Controller::formAction()` returns a `FormAction`, and so do the account controller's
  `accountDetailsSaveProcess()` and `preferencesSaveProcess()`, which an extension calls through
  `parent::` to add to the form
- `Request::getIp()`, `Templater::callMacro()` and `callAdsMacro()` return a string, and a spam
  provider's `$app` is the application; XenForo declares none of them
- corrected: `Util\Ip::convertIpStringToBinary()` and `convertIpBinaryToString()` return
  `string|false`, where XenForo documents `bool|string` and no path returns true
- README: a docblock between an attribute and its method is not read, Mockery's higher-order
  expectations need the mocked class in the mock's type, and the chained `generate` is safe on a
  shared forum

Each was reported by an adopter at level max.

## 0.11.6 (2026-11-24)

- the API controller's `apiResult()`, `apiSuccess()` and `apiBoolResult()` return an `ApiResult`
  and `apiError()` an `Error`, and `ApiResult::getApiResult()` returns the result it was built
  from; XenForo declares none of them, so at level 9 every API action with a declared return
  type was reported as returning `mixed`. Reported by an adopter at level max

## 0.11.5 (2026-11-24)

- `SimpleCache::getSet()` returns a `SimpleCacheSet`, `AddOn::getAddOnDirectory()` and
  `View::getTemplateName()` a string, and `App::getGlobalTemplateData()` an array keyed by name;
  XenForo declares none of them. `Templater::$defaultParams`, which a templater extension reads
  directly, is an array keyed by name. Reported by an adopter at level max
- corrected: `XF::$version` is a string and `XF::$versionId` an int. XenForo documents the pair
  with one block carrying both `@var` lines, which read as neither

## 0.11.4 (2026-11-23)

- `getMasterPhrase()` returns the phrase entity on the nineteen core entities that left it
  undeclared, from a cron entry and an option to a trophy and a reaction: each body returns the
  relation or a new phrase when it is empty, so never null. A prefix group and a widget had it
  from 0.10.8
- `getMasterTitlePhrase()` and `getMasterDescriptionPhrase()` return the phrase entity on a
  widget definition, a widget position, an advertising position and an activity summary
  definition, for the same reason

## 0.11.3 (2026-11-23)

- `TagRepository::normalizeTag()` returns a string, and `Str\Formatter::getProxiedUrlIfActive()`
  and `getProxiedUrlIfActiveExtended()` a string or null; XenForo declares neither. Asked for by
  an adopter at level 10
- `UserRepository::getUsersByNames()` returns a collection of users, and the names it did not
  find are strings; XenForo documents a bare `ArrayCollection` and a bare array
- corrected: `Mailer::getTransportFromOption()` returns an `AbstractTransport`, as every branch
  of it does and as the mailer's constructor, `setDefaultTransport()` and `send()` require;
  XenForo documents the interface, which none of them accepts

## 0.11.2 (2026-11-22)

- a declared container key is typed through `$app->get('key')` and `$subContainer->get('key')`
  as well, which read the same entry as the array form and were left `mixed` in 0.11.0. Reported
  by an adopter
- README: a declared container type that contains a comma is quoted, and a `@phpstan-type` alias
  is not known in one
- README: with no `phpVersion` set PHPStan analyses for the PHP it runs on, and PHP 8.5 reports
  an `int|null` array key

## 0.11.1 (2026-11-22)

- `generate` wrote a `legacy-aliases.stub.php` PHP cannot parse when an add-on held PHP under a
  dot directory or any directory whose name is not an identifier, such as a git worktree checked
  out inside it: the alias took its namespace from the path. PHPStan drops a scan file it cannot
  parse without reporting it, so every legacy class name went undefined in every add-on analysed
  against that forum. Dot directories are now skipped, as is any path with a segment that is not
  an identifier, and dot directories under an add-on are left out of the scan as well, where a
  worktree declared every class of its add-on twice. Run `generate` again on a forum that was
  affected (#2)

## 0.11.0 (2026-11-22)

- an add-on's own container keys are typed where it declares them: `xenforo.container` maps a key
  of the application's container to a PHPDoc type, and `xenforo.subContainers` does the same per
  sub-container class. `$app->container('key')`, `$app['key']`, `$container['key']`,
  `$this->container['key']` inside a sub-container and `$subContainer['key']` are all answered;
  an undeclared key stays `mixed`. On one add-on at level 9 this cleared 37 of 120 reports and
  added none. Nothing changes for an add-on that declares no keys. Suggested by an adopter
- below 1.0 a caret holds the minor: `composer require --dev hampel/xenforo-phpstan:^0.11`

## 0.10.9 (2026-11-22)

- `XF\Http\Reader::get()`, `request()`, `getUntrusted()` and `requestUntrusted()` corrected:
  `$saveTo` is `string|resource|null`, the path or stream the body is written to, and `$error`
  comes back as `string|XF\Phrase|null`. XenForo documents both as null, so an add-on downloading
  to a file was reported from level 5, and a check of the error after the call read as always
  false. Reported by an adopter

## 0.10.8 (2026-11-10)

- `getMasterPhrase()` on `AbstractPrefixGroup` and `Widget` typed as the `XF\Entity\Phrase` it
  returns, never null; XenForo declares neither, so above level 8 the phrase was `mixed`
- `getMasterPhrase()` on `StyleProperty` and `StylePropertyGroup` corrected to the
  `XF\Entity\Phrase` entity it returns; XenForo's docblock resolves to the renderable `XF\Phrase`
  through an import, so the phrase's text and `save()` were reported as undefined from level 2

## 0.10.7 (2026-11-09)

- `generate` compared a set from an earlier minute as changed and rewrote it, because the date
  was stripped from the header before comparing but not from the exported `'generated'` entry in
  `classes.php`; 0.10.6's "writes nothing when current" held only within the minute it was
  written. Reported by a reader the same day

## 0.10.6 (2026-11-09)

- `generate` writes nothing when the set already there differs from what it would write only by
  its date, and says so, so it can run in front of every analysis without invalidating PHPStan's
  result cache, which records the hash of every stub file
- README: run `generate` before every analysis rather than remembering to; it costs a fraction of
  a second

## 0.10.5 (2026-10-25)

- the BB code traverser's `renderSubTree()`, `renderSubTreePlain()` and `renderUnparsedTag()`
  typed string on every renderer, `Html::filterString()` string, and
  `Str\Formatter::getLinkClassTarget()` the shape it returns, so a custom BB code callback can
  reach level 10 without narrowing each core call itself
- README: a custom BB code callback's renderer is always `Html`, with the parsed tag's shape; the
  crate for an add-on with no options of its own; what level 8 finds

## 0.10.4 (2026-10-25)

- the entity manager's collection factories typed: `getBasicCollection()` is a collection of what
  it was given and `getEmptyCollection()` a collection of nothing, so either can be returned where
  a typed collection is declared, which XenForo's bare `ArrayCollection` could not
- `Manager::instantiateEntity()` corrected: XenForo's `int-mask` of the proxied flag includes the
  default of 0, so every plain call read as nullable; it is null only under a non-zero option
- README: a stub validator report can be neither ignored nor excluded, so the options stub's bare
  arrays are rewritten before use; an add-on's own finder is typed only by its own `@extends` line

## 0.10.3 (2026-10-25)

- thirteen documented types corrected where XenForo's own code contradicts the docblock, each held
  by a fixture class carrying that docblock and reported against the previous stub:
  `AbstractCollection::filter()` and `groupBy()` callables, `Controller::noPermission()` taking a
  list, `AbstractWidget::render()` returning a renderer, `Purchase::$purchasableId` as an entity
  id, `ActivityLogRepository::log()` taking one map,
  `AttachmentRepository::addAttachmentsToContent()` taking an array, the activity log handler's
  positional `getReplyMetricsSimple()` parameters and its `getReactionMetrics()` taking a child,
  `Stats\AbstractHandler::adjustStatValue()` returning a float, and three handler titles returned
  as phrases
- the generator mirrors two registration-time decisions: an extension registered `active="0"` is
  declared and not applied, and an extension of a view, finder or repository the forum does not
  have gets the fake base XenForo substitutes, so an optional integration's chain resolves
- README: core options typed through XenForo's own `xf-dev:generate-options-stub`, in one stub
  with the add-on's hint

## 0.10.2 (2026-10-24)

- return types one adopter met undeclared at level 9 once its own methods were typed, read from
  2.3.13: `File::getTempFile()` as `string|false` (it is `tempnam()`, unchecked), with
  `getTempDir()`, `getNamedTempFile()` and `createTempDir()` as strings;
  `App::applyExternalDataUrl()` and `applyExternalDataUrlPathed()`; `Request::getBasePath()` and
  `getFullBasePath()`; and `AbstractOption`'s five row helpers as the templater's markup
- `Templater::func()`, a template function called directly, is a string unless `$escape` is
  passed false, by an extension: the body escapes the result on every other path
- README: the level-9 residue once an add-on's own methods are typed, docblock typing on a class
  other add-ons extend, and the floor config being a second full analysis

## 0.10.1 (2026-10-24)

- `XF\Options` is XenForo's real class. Every add-on's `_output/option_hint.php` declares an empty
  `XF\Options` of its own, and the one PHPStan's directory scan settled on had no `ArrayObject`
  methods and, under a `phpVersion` below 8.1, carried the analysed add-on's options by accident;
  the fragment now scans `src/XF/Options.php` by name. An add-on that wants its own options typed
  lists `_output/option_hint.php` under `stubFiles`, which works at every floor; the README says so

## 0.10.0 (2026-10-24)

- `$app->container()` with no key, or a null one, is `XF\Container`. XenForo documents the method
  as `Container|mixed`, which is `mixed` to PHPStan; a keyed call is left as it is, since what an
  entry holds is a fact about the install. A new service, hence the minor
- **Upgrading:** `composer require --dev hampel/xenforo-phpstan:^0.10`; a `^0.9` constraint does
  not reach this release

## 0.9.1 (2026-10-24)

- return types two adopters met undeclared at level 10, read from 2.3.13: the schema `Column`'s
  fourteen fluent setters as `static`, `User::hasPermission()`, `hasContentPermission()` and
  `hasNodePermission()` as `bool|int` (the permission's value: an integer permission returns its
  int), `AddOn::getJson()`, `AbstractAdapter::fetchAllKeyed()`, `RegistrationService::_save()`
  as the registered user, `Request::getUserAgent()` as `string|false` (no agent at all is
  `getServer()`'s fallback, which cost one adopter a broken registration path), and
  `Templater::fnAvatar()` as a string that sets `$escape` false

## 0.9.0 (2026-10-24)

- a column or relation a class extension adds to a core entity, declared `@property` or
  `@property-read` on the extension as `xf-dev:entity-class-properties` writes it, is offered
  through the core type with its declared type and writability, as the extension's methods
  already were. Three adopters had the same `property.notFound` from level 2 on `\XF::visitor()`
  and finder results; `getRelation()` by name finds those relations through the core type too
- `pluckFrom()` is typed over the plucked value - the entity's type for the column, the closure's
  return for a closure - so `fetch()->toArray()` after it is no longer an array of entities
- **Upgrading:** `composer require --dev hampel/xenforo-phpstan:^0.9`; a `^0.8` constraint does not
  reach this release

## 0.8.2 (2026-10-24)

- every add-on's `_build/` is left out of the scan, beside its `vendor/`: a release build copies
  the add-on under `_build/upload/`, which declares each of its classes twice while it exists,
  and a file deleted while PHPStan read it aborted an adopter's run. `generate` skips it too
- `AbstractSetup::install()`, `upgrade()` and `uninstall()` may return nothing. XenForo documents
  `null|StepResult`, against which a setup with a single step, falling out of the method as most
  do, was a missing return in every add-on that has one
- `JobResult::$completed`, the one key its `__get()` answers, is `bool`
- README: PHPStan's `phpVersion` floor is 7.1, below XenForo 2.2's 7.0; a class declared twice
  inside a `\XF::$versionId` branch gives a `method.childReturnType` PHPStan refuses to ignore,
  and the answer is two files; the Installation paragraph names no current minor

## 0.8.1 (2026-10-23)

- `getRelation()` and `getRelationOrDefault()` are typed from the receiver's `@property-read` for
  the relation name, so `$user->getRelationOrDefault('Auth')->scheme_class` resolves. 0.7.1 had
  declared `getRelationOrDefault()` as returning `Entity`, which made every column read on the
  result `property.notFound` from level 2, where `mixed` had been quiet; that return is withdrawn

## 0.8.0 (2026-10-23)

- every undeclared controller `action*` method returns `AbstractReply`, through `$this->` and
  `parent::` alike, so a controller extension's `return parent::actionIndex()` is typed. A new
  service, hence the minor; an action an add-on declares as returning something narrower keeps
  its own type
- **Upgrading:** `composer require --dev hampel/xenforo-phpstan:^0.8`; a `^0.7` constraint does not
  reach this release

## 0.7.1 (2026-10-23)

- more returns XenForo leaves undeclared, each one an extension returns through `parent::`:
  `User::canFollowUser()`, `canViewFullProfile()`, `canViewBasicProfile()` and
  `hasAdminPermission()` are bool; `Entity::getRelationOrDefault()` is an entity and
  `getErrors()` the phrases by field; `ValidateAndSavableTrait::validate()` is bool and types
  what it writes to `$errors`; `MergeService::setSource()` and `setTarget()` are fluent and
  `merge()` a `ContinuationResult`, whose `completed()` is itself; the adapter's `fetchRow()`,
  `fetchAll()` and `fetchPairs()` are the shapes they build; `Structure::$columns` and
  `$relations` are arrays of arrays

## 0.7.0 (2026-10-23)

- `filter()` on a controller and on the request is typed from the filter string, as
  `XF\InputFilterer` casts the value: named filters, `?` for nullable, `array-<type>`,
  `datetime,obj`, and an array of filters as an array shape. A new service, hence the minor; a
  check written for a `mixed` result may now read as always true
- **Upgrading:** `composer require --dev hampel/xenforo-phpstan:^0.7`; a `^0.6` constraint does not
  reach this release

## 0.6.0 (2026-10-23)

- the properties `XF\AddOn\AddOn` answers by magic are typed: its nine own keys from their
  getters, and the installed `XF\Entity\AddOn`'s columns from the entity's docblock, so
  `$addOn->title` and `$addOn->version_string` resolve and a mistyped key is still reported. A
  new service, hence the minor
- **Upgrading:** `composer require --dev hampel/xenforo-phpstan:^0.6`; a `^0.5` constraint does not
  reach this release

## 0.5.1 (2026-10-23)

- `AbstractAdapter::query()` accepts a scalar for `$params`, as core passes one and the statement
  wraps it; XenForo's own `@param array` reported `$db->query($sql, $id)` at level 5

## 0.5.0 (2026-10-23)

- `generate --check` reports whether the generated set is one PHPStan will accept for the forum,
  without writing: exit 0 and the generated date when current, exit 1 and the reason when
  missing, stale or from an older release. The set is shared by every add-on on a forum, and
  until now the only way to ask was to regenerate it or to run PHPStan and see it refused
- **Upgrading:** below 1.0 a caret constraint pins the minor, so `^0.4` does not reach this
  release and `composer update` reports nothing to do. Move with
  `composer require --dev hampel/xenforo-phpstan:^0.5`

## 0.4.2 (2026-10-23)

- `AddOn\Manager::getById()` returns `AddOn|null`
- README: above level 8 the residual is mostly the add-on's own untyped methods, and an add-on
  with no entity of its own usually needs no crates

## 0.4.1 (2026-10-23)

- `NodeRepository::mergeNodeListExtras()` returns the string-keyed extras array its body
  builds

## 0.4.0 (2026-10-22)

- `XF\Tree` and `XF\SubTree` are generic over their record, and
  `NodeRepository::createNodeTree()` returns `Tree<Node>`: a subtree's `record`, `children()`,
  `parent()`, iteration, offsets, `getData()`, `getFlattened()`, `getDescendants()` and
  `filter()` carry the record type. A bare `Tree` or `SubTree` in an add-on's own docblock is
  now a missing-generics report at level 6 and above, which is why this is a minor version

## 0.3.2 (2026-10-22)

- `NodeRepository::filterViewable()` returns the collection it was given, keeping its entity
  type, and `Node::getNodeListExtras()` returns a string-keyed array

## 0.3.1 (2026-10-22)

- iterating an `AbstractCollection`, or a `Finder`, yields the entity again. 0.3.0 declared both
  classes in `stubs/core.stub`, and for a class declared in a stub PHPStan resolves
  `getIterator()` from its own `IteratorAggregate` stub rather than from XenForo's docblock, so
  every `foreach` over a `fetch()` saw `mixed`; both `getIterator()` methods are now restated
- `NodeRepository::getFullNodeList()` returns `AbstractCollection<Node>` and
  `Node::getBreadcrumbs()` the list of crumb arrays the method body builds

## 0.3.0 (2026-10-22)

- `stubs/core.stub`: return types for the methods XenForo 2.3 leaves undeclared and every add-on
  calls - the controller's `view()`, `redirect()`, `error()`, `message()` and `exception()`,
  the reply classes' parameter getters, the finder's fluent methods as `static` so a chain keeps
  its entity type, `Router::buildLink()`, `\XF::phrase()`, the database adapter's `quote()`,
  `fetchAllColumn()` and `getQueryCount()`, `Entity::save()`, `AbstractCollection::keys()`,
  `Request::filter()` and `App::findByContentType()`; and `AbstractDdl::addColumn()` in the
  schema stub. An add-on
  analysed at level 7 or above no longer meets `mixed` at each of them

## 0.2.2 (2026-10-22)

- within the add-on that extends a class, a shortcut given `::class` returns that extension, as
  it already did for the short identifier; 0.2.0 left a class-name argument to XenForo's own
  annotation, which names the core class and loses an overridden signature

## 0.2.1 (2026-10-22)

- the level-6 template-type ignore also matches the message PHPStan 2.1.22 writes for a static
  call, `in call to method static method XF::...`, which the pattern released in 0.2.0 missed

## 0.2.0 (2026-10-22)

- within the add-on that extends a class, a container shortcut returns that extension rather than
  the core class, so a method the extension overrides with a different signature is called
  correctly; `xenforo-phpstan generate` records the add-on each extension belongs to, and a file
  it wrote before this release is refused with the command to run
- the shortcut argument is no longer reported as an unresolved template type at level 6
- a PHPDoc stub for `XF\Db\Schema\AbstractDdl`: `addKey()`, `addUniqueKey()` and `addFullTextKey()`
  accept a string index name

## 0.1.0 (2026-10-21)

- `extension.neon`: the configuration an add-on includes to be analysed against the forum it
  sits in - the forum scanned rather than analysed, other add-ons scanned without their vendored
  dependencies, the forum root defaulting to four directories above the add-on
- `crates.neon`: opt-in object-crate treatment for entities, options and route parameters
- `xenforo-phpstan generate`: the legacy class names the forum aliases, the `XFCP_` parent of
  every class extension in the install, and the map the extensions read, written per forum
- a methods reflection extension for methods class extensions add to core classes, covering
  every add-on installed in the forum
- return type extensions for the container shortcuts given the short `Vendor\AddOn:Name`
  identifier, and the `class-string` argument report they would otherwise raise at level 5
- a stale generated set is refused by XenForo version, naming the command to run
