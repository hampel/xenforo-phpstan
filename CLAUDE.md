# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this package is

`hampel/xenforo-phpstan` — a PHPStan extension for add-ons developed inside a XenForo 2 install.
It carries what is a property of XenForo and identical for every add-on: the configuration that
lets PHPStan scan the forum without analysing it, the legacy class names XenForo 2.3 aliases at
runtime, the `XFCP_` parent of every class extension, the methods those extensions add to core
classes, and the container shortcuts given the short `Vendor\AddOn:Name` identifier. `README.md`
is the consumer's view; this file is the maintainer's.

## Commands

```bash
composer install
composer check                                  # lint, analyse, test - what CI runs
composer test                                   # phpunit, including the end-to-end run
composer analyse                                # phpstan on this package, level 10
composer format                                 # pint, PSR-12
vendor/bin/phpunit --filter AnalysisTest        # the end-to-end run alone
bin/xenforo-phpstan generate --root=tests/Fixtures/forum --out=/tmp/x   # the generator by hand
bin/xenforo-phpstan generate --check --root=tests/Fixtures/forum --out=/tmp/x   # is it current
```

## Nothing here needs XenForo, and that is the design constraint

**XenForo's source is licensed and not on Packagist, so CI can never have a forum.** Everything
is tested against the stand-in under `tests/Fixtures/forum`: a `src/XF.php` with the four
members the generator uses — `start()`, `$versionId`, `getAliasForClass()`, `getClassForAlias()`
— a dozen XenForo-shaped classes, and two add-ons. `AnalysisTest` generates against it, writes
the `phpstan.neon` an add-on would, runs the real PHPStan from `vendor/bin`, and asserts that
exactly the deliberately wrong calls in the fixture controller are reported, each against the
type the package gave it. **That test is
the specification**: every kind of call the package exists to type is in that controller, and a
new capability gets a line there before it gets code.

The fixture's `XF.php` is also what lets this package's own PHPStan run see the `\XF` symbol
the generator calls — `phpstan.neon.dist` and `.github/phpstan-nodev.neon` both scan it, and
`.github/composer-require-checker.json` whitelists `XF` for the same reason.

**A real forum is still the only check that the numbers are right.** The alias mapping, the
suffix table, the shortcut formatters and the hint naming rule were all read from XenForo 2.3.13
and verified against real add-ons on the day they were written; when XenForo changes any of
them, the fixture will keep passing. Re-verify against a forum when touching the generator or
`Shortcut::classFor()`.

**A new XenForo release gets a read-only pass, and 2.3.14 had one on 2026-12-01.** Diff
`src/XF` against the previous release; re-count the plugin actions, the save processes and the
finder conditions; check that every member a stub names still exists and that no stubbed
method in a changed file returns something else; run the generator. Nothing moved in 2.3.14:
`src/XF/Finder` was identical, and the one change that touched a stub was XenForo adopting the
`Request::getFile()` return this package had corrected.

## Structure

```text
extension.neon          the fragment an add-on includes: parameters, schema, services
crates.neon             opt-in universalObjectCratesClasses, with its cost stated
stubs/                  PHPDoc stubs: return types XenForo leaves undeclared, and two corrections
bin/xenforo-phpstan     the generator's entry point
src/
  Classes.php           loads the generated map, lazily; refuses a stale one by versionId
  Generator/            Generator (boots XF, walks the forum, writes four files), Command (argv),
                        ClassExtension (one XML line), Stub (grouped declarations), Summary
  Reflection/           ClassExtensionMethodsExtension and ClassExtensionPropertiesExtension -
                        the methods, columns and relations class extensions add;
                        AddOnPropertiesExtension - the keys XF\AddOn\AddOn answers by magic
  Type/                 Shortcut (the identifier expansion), ShortcutTypes (the method table and
                        the type it yields), the instance and static return type extensions;
                        FilterTypes (filter string to type) and FilterReturnTypeExtension;
                        ActionReplyExtension (every undeclared action returns a reply);
                        RelationReturnTypeExtension (a relation by its @property-read, and
                        get(), an array read and the stored-value getters by its
                        @property);
                        PluckReturnTypeExtension (a plucked finder yields the column);
                        ContainerReturnTypeExtension (container() with no key is the container,
                        and a read by key is what the add-on declared), ContainerKeys (the
                        declared map, each value a PHPDoc type);
                        FuncReturnTypeExtension (a template function's escaped result is a string);
                        SaveProcessExtension (a core controller's *SaveProcess() returns the
                        form action); FinderConditionExtension (a core finder's own condition
                        returns the finder it was called on)
tests/Fixtures/forum/   the stand-in XenForo install
```

## Decisions that look like style and are not

- **The generated files are per forum, under `internal_data/phpstan/` by default.** What they
  describe — which classes the forum aliases, which extensions every installed add-on registers
  — is a property of the install, and forty add-ons each regenerating their own copy after an
  upgrade is forty chances to forget. `xenforo.generated` overrides it.
- **The generator boots XenForo and asks it, rather than deriving the alias mapping from
  filenames.** A filename rule misses the six suffixes `getAliasableNamespaces()` abbreviates
  (`ControllerPlugin` → `Plugin`, `FindNew` → `Handler`) and invents names core never aliases.
  `\XF::start()` registers autoloaders and connects to nothing.
- **It walks `src/addons` as well as `src/XF`**, because XenForo aliases a renamed add-on class
  exactly as it aliases core; an add-on that has adopted the suffixed names depends on it.
- **An inactive extension is declared and not applied, and a missing extended class gets
  XenForo's fake base.** `Extension::extendClass()` skips an extension registered `active="0"`,
  and for a view, finder or repository requested by name that does not exist it aliases the fake
  base it was given; the generator mirrors both, from the XML attribute and from file existence
  by the same path rule it reads classes with, rather than `class_exists()`, which would load
  add-on code. Anywhere else a missing class gets no extension at runtime, and the hint is left
  naming it.
- **A path that names no class is not walked.** The generator derives a class name from each
  file's path, and XenForo's alias rule is a string rule that answers for any string, so PHP
  under `.claude/worktrees/some-branch/` became an alias in a namespace PHP cannot parse. PHPStan
  drops an unparsable scan file silently, and the whole alias stub with it. Dot directories are
  skipped by name and any other path is tested segment by segment against the identifier rule;
  the fragment excludes dot directories from the scan for the other half of the same problem, a
  worktree being a second copy of its add-on. Reported from a real install on 2026-11-13.
- **The class shape is read from the file, not from reflection.** Loading every aliased class to
  ask `isAbstract()` would execute third-party add-on code in the generator process; a regex on
  the declaration line answers the same question. A trait or enum cannot be subclassed and is
  skipped; an interface is declared as an interface.
- **A legacy name is declared as a subclass of the renamed class.** PHPStan has no alias, and a
  subclass satisfies every call through the legacy name. The cost, recorded in the README: a
  value typed to the renamed class is not a legacy-named one. So `ShortcutTypes` returns the
  legacy name when PHPStan knows it, because that is a subtype of both and the add-on's own
  return types use it.
- **The extension map is keyed by the class XenForo resolves the registered name to**, because
  `Extension::extendClass()` normalises through `getClassForAlias()`; an extension registered on
  `XF\Repository\User` applies to `UserRepository`. The methods extension walks the receiver's
  parents, so a call through either name finds it.
- **A shortcut returns the analysing add-on's own extension of the class, and the core class
  everywhere else.** An extension that overrides a core method with a wider signature is callable
  that way only through the extension type, and a `MethodsClassReflectionExtension` is never
  asked about a method the core class already has, so no reflection trick reaches it. Returning
  the extension to every add-on would be wrong - another add-on's code never sees a type from
  this one - so ownership is by file: the generator records each extension's add-on directory,
  and `Classes::extensionOwnedBy()` matches the analysed file against it, tests included. A
  `::class` argument takes the same check, because XenForo's own annotation would otherwise name
  the core class and lose the override; everywhere else it is left to that annotation.
  The one other `::class` case answered is an entity's name given to a finder shortcut, which
  `Manager::getFinder()` maps to the entity's finder and the annotation's class-string of a
  finder cannot describe; before 0.11.9 the ownership check ran on it first and typed the
  finder call as the add-on's entity extension. `Shortcut::finderForEntityClass()` is that
  mapping, and it runs ahead of the ownership check for the finder kind only.
- **`ShortcutTypes::typeFor()` is a dependency of another package, so its signature is a
  contract.** `hampel/xenforo-test-framework` (from its 5.36.0) ships a return type extension
  for its `makeEntity()` and `createEntity()` helpers that injects the `ShortcutTypes` service as
  `extension.neon` registers it, passes `Shortcut::ENTITY`, and relies on
  `typeFor(string $kind, bool $nullable, Type $argument, string $file): ?Type` answering `null`
  to mean "leave PHPStan's own type standing". Changing any of those three is a major here and a
  coordinated move there; say so to that package before tagging. It is a class, not an interface,
  by choice so far: one consumer, and the framework said it would take an interface the same way.
- **The properties extension steps aside for anything the receiver's lineage declares.** PHPStan
  consults tagged property extensions before its own reading of `@property` lines and its crate
  rule, and only on a class that allows dynamic properties, which an entity does through
  `__get()`. So an extension that restates a core column must not answer ahead of the core
  class's own declaration, and the fixture `Entity` carries `__get()`/`__set()` because without
  them PHPStan never asks. `pluckFrom()` reads the column through `Type::hasProperty()` for the
  same reason: that is the path on which an added column is typed.
- **The methods extension offers only what the extension class itself declares.** A method the
  core class already has never reaches a `MethodsClassReflectionExtension`; one inherited back
  through `XFCP_` must not be offered, and checking the declaring class against the receiver's
  lineage is also what stops the lookup recursing.
- **The `class-string` argument report is ignored by pattern, not fixed by a stub.** A stub
  saying `class-string<T>|string` does not work: PHPStan simplifies the union to `string` and
  loses `T`, and it validates stubs against classes it cannot see. The pattern names the exact
  shortcut methods and a string argument, with `reportUnmatched: false` so an add-on that
  passes `::class` everywhere is not penalised for it.
- **The stubs carry return types, and parameters only as XenForo declares them.** A return type
  is a fact about the method body, read from 2.3.13; a parameter type is a claim about every
  caller, and the first draft of `core.stub` typed `redirect()`'s URL as a string, which
  reported an add-on passing a route parameter - a new error from a stub meant to remove them.
  Parameters are `mixed` unless XenForo's own docblock says otherwise, and are declared at all
  because PHPStan checks a stub at the consumer's level, where an untyped parameter is itself a
  report. A method whose result depends on data, such as a database fetch, is not stubbed.
  Two parameters are typed beyond XenForo's declaration, each because a template binds nowhere
  else: `Tree::__construct()`'s `$data`, which the body iterates on its first line, so nothing
  that runs is refused, and `Manager::getBasicCollection()`'s `$entities`, which become the
  collection's entities and break its first method otherwise; the tree's callbacks stay plain
  `Closure`, since typing their parameters would report every callback declared narrower than
  `int|string` for the id. A correction against XenForo's own declaration is a category of its
  own: marked `Corrected:` in the stub, each held by a fixture class that carries XenForo's
  docblock, and proved by running the suite against the previous stub, which reports every such
  line. The first was `AbstractAdapter::query()`'s
  `$params`, documented `array` and passed as a scalar by core itself, which the documented type
  reported at level 5; the README lists the rest.
  The one return widened is `AbstractSetup`'s three step methods, documented `null|StepResult`
  and given `void` as well, because a single-step setup returns nothing and PHPStan reported
  every one as a missing return; a stub's own `array` parameter is reported by the stub validator
  at the consumer's level, so a stub types the value even where XenForo does not.
- **One stubbed member is not XenForo's, and it is typed by what every adapter gives.**
  Flysystem 1.x, bundled in `src/vendor` and returned by `\XF::fs()`, documents
  `listContents()` as a bare `array`; declined on 2026-11-27 as a vendored library and taken on
  2026-12-02, when a third adopter met it. The shape is the keys `Util::pathinfo()` adds to
  every entry plus the `type` and `path` the adapter contract requires, with the rest optional.
  `type` is a string: the local adapter returns `SplFileInfo::getType()`. A shape is sealed, so
  an adapter's own key is a report; the README says so. Re-read it if XenForo moves off 1.x,
  where `listContents()` returns something else entirely.
- **Container keys are declared by the add-on, not read from its closures.** An entry's type
  is whatever a closure registered at runtime returns. Scanning for `return new X(...)` would be
  checked rather than claimed, but it means parsing add-on code and fails on the first closure
  that is not a bare `new`: the commonest one calls `extendClass()` and returns `new $class`. So
  `xenforo.container` and `xenforo.subContainers` are a map in the add-on's own configuration,
  resolved through PHPStan's `TypeStringResolver`, and an undeclared key answers null. A
  sub-container's keys are scoped by its class because they are unscoped at runtime: `log`
  is a key of several. Only two receivers are read as a sub-container's own container, the
  sub-container itself and `$this->container` written inside one; `$this->parent` and every
  other `XF\Container` are taken to be the application's. An array read reaches the extension
  as a call to `offsetGet()`, on 2.1.22 as on the current release, which is why one service is
  registered per class read that way; `get()` on the application and on a sub-container is the
  same read by name, missed in 0.11.0 and reported by an adopter the day it shipped.
- **The add-on object's properties are typed one by one, not crated.** `XF\AddOn\AddOn` answers
  nine keys itself and then the installed entity's columns, and every add-on that reports its
  version reads them. A crate would silence a mistyped key with the rest; the extension offers
  exactly the keys the class answers, with the getters' types and the entity's `@property`
  lines. It builds the reflection with PHPStan's `AnnotationPropertyReflection`, which is not
  `@api`; its constructor is the same from 2.1.22 to the current release, and the lowest CI
  job is what notices if that changes.
- **A stub return that is wider than what callers read from it is a regression, not an
  improvement.** 0.7.1 declared `getRelationOrDefault()` as returning `Entity`; the reason to call
  it is to read a column of the relation, and `Entity` has none without crates, so every such
  read became `property.notFound` from level 2 where `mixed` had been silent. An adopter at
  level 9 went from clean to 23 the same day. The test before stubbing a return: what does the
  caller do with it next, and does the type carry that. Relations are now typed by name from the
  receiver's `@property-read`, which XenForo and extensions both declare, and an unknown name
  stays undeclared.
- **Every undeclared controller action returns `AbstractReply`, by extension rather than by
  stub.** `XF\Mvc\Dispatcher` throws on anything else, so it is a fact about every action at
  once, and one stub per core action an add-on happens to extend would never be complete. The
  extension answers for a method named `action*` whose return type is implicit `mixed`, on
  instance and static calls, the static form being what `parent::actionIndex()` is to PHPStan;
  a declared return type, native or docblock, is left as it is.
- **A core controller plugin's action is typed the same way, and only a core one.** No dispatcher
  stands behind a plugin, so the claim is a reading and not a rule: all 52 undeclared `action*`
  methods under `XF\ControllerPlugin` in 2.3.13 return a reply on every path, and XFRM's
  `ResourceIcon::actionUpload()` returns nothing. The second registration of
  `ActionReplyExtension`, on `AbstractPlugin`, therefore answers only for a method whose
  declaring class is in that namespace; re-read the plugins when XenForo adds one.
- **A core finder's conditions are typed by a list in an extension, not by a stub.** All 62
  undeclared methods under `XF\Finder` that return `$this` in 2.3.13 are named in
  `FinderConditionExtension::METHODS`, by declaring class, and answered with the type they were
  called on. A stub was written first and the validator refused it: a finder class in a stub
  must restate `@extends Finder<Entity>`, a docblock replaces XenForo's, and each entity named
  must then be declared in a stub too, twenty of them. The list is a reading, as the plugin
  actions are; re-read `src/XF/Finder` when XenForo adds a finder.
- **A core save process is typed by what distinguishes the three that are not one.** 67 of the
  70 `*SaveProcess()` methods in 2.3.13's controllers build and return the form action; the
  other three take it as their first parameter and return nothing. `SaveProcessExtension`
  answers `FormAction` for a method a class under `XF\Admin\Controller`, `XF\Pub\Controller` or
  `XF\Api\Controller` declares with no return type, unless its first parameter is a
  `FormAction`. Declined as a rule on 2026-10-24 and taken on 2026-11-30, when a third adopter
  met it.
- **`findByIds()` answers a collection of the core entity, not the add-on's own extension.**
  Every other shortcut returns the analysing add-on's extension; XenForo declares the
  collection's template without variance, so a collection of the extension is not a collection
  of the core entity, and the fixture add-on's own `AbstractCollection<User>` parameter refused
  it. `typeFor()` is untouched; `collectionFor()` is separate.
- **A filter result is typed from the filter string alone, because the filterer casts.**
  `XF\InputFilterer::filter()` returns the named type whatever the input was, so the result does
  not depend on data; `num` is `float|int` because the body does `strval($value) + 0`. The
  mapping was read from 2.3.13 and the names are XenForo's constants; an unknown name answers
  null rather than guessing, since the filterer throws on one.
- **The template sets `tmpDir`, not the fragment.** PHPStan's default result cache is one
  directory per machine, so add-ons analysed in turn discard each other's and concurrent runs
  write one file; an adopter reported it on 2026-11-29 with an unserialize failure whose cause
  was never proved. A relative `tmpDir` in the add-on's own file resolves beside that file,
  measured on a copy of the fixture, where the second run restored the cache and nothing under
  it was analysed: the dot-directory exclusion already covers it. The fragment was not tried as
  the place for it; the directory is the add-on's to ignore and to strip from a build.
- **The fourth generated file came without a new format.** The set is per forum and read by
  every add-on there, each on whatever release of this package it has locked. A format bump would
  have made the day one add-on regenerated a flag day for the rest, whose loaders refuse a
  format they do not know; an extra file is ignored by a release that does not name it, and its
  generator, run later, leaves the file where it is. The cost is the other direction only: a
  0.12 add-on on a set nobody has regenerated meets PHPStan's own "Scanned file ... does not
  exist", and `generate --check` says the same with the command to run.
- **A stale generated set is refused, not tolerated.** It fails as a flood of undefined-method
  errors naming renamed classes, which reads as the add-on being broken. `Classes` compares the
  recorded `versionId` with the forum's `src/XF.php` on first use and throws with the command to
  run; PHPStan surfaces that as one internal error with the message intact.
- **No console component, no dependencies beyond PHPStan.** The generator is one command with
  two options and a flag; a dependency here lands in every add-on's dev install.
- **`--check` reuses the loader's refusals rather than restating them.** `Classes::load()` is
  the test PHPStan applies on first use, and its messages already name both version ids and the
  command to run; `--check` constructs the loader against the set and prints what it throws. A
  second implementation of the staleness test would be a second place for it to drift.
- **`--check` then compares the set with the one the generator would write, and stores no
  fingerprint to do it.** A hash of the class extension files recorded in `classes.php` was the
  first design. The set is per forum and shared by add-ons on different releases, and some chain
  `generate` in front of every analysis: an older generator would write the map without the
  hash, a newer one would see a difference and rewrite all of it, and each rewrite is a full
  analysis for everybody. So `Generator::differences()` builds the set in memory, as
  `generate()` does, and compares it with the files, their date apart; it needs nothing a set
  from any release lacks, and it sees a renamed class and a changed parent as well as an
  extension. The loader does not make the comparison: it would mean booting the forum in every
  PHPStan worker, and one add-on's new extension would stop every other add-on's run until the
  shared set was regenerated. A set written by another release of this package can differ for
  that reason alone, and the answer is the same: run `generate`.

## Traps met while building it

- **`"\XF"` in a double-quoted PHP string is a hex escape**, 0x0F. Test strings naming XenForo
  classes are single-quoted.
- **PHPStan writes advice to stderr** in some environments; the end-to-end test keeps stderr
  apart from the JSON it parses.
- **A service used by another service must be registered**, even with autowiring. `ShortcutTypes`
  is in `extension.neon` for that reason; omitting it fails only at container build, in the
  consumer's run.
- **A path written through a parameter the fragment defines itself is not absolutised** by
  PHPStan's loader — only `%rootDir%`, `%currentWorkingDirectory%` and `%env.*%` are known at
  load time. The default root therefore goes through `%currentWorkingDirectory%`, and
  `FileExcluder` normalises the `..` segments before matching.
- **An error message's wording differs across the PHPStan range, and the lowest corner is the
  only check.** PHPStan 2.1.22 reports an unresolved template type on a static call as
  `in call to method static method XF::repository()`; the current release says
  `in call to static method`. The ignore pattern in `extension.neon` accepts both, and the
  level-6 end-to-end test is what catches a regression, but only when run against 2.1.22: it
  passed locally on the current PHPStan and failed on the `--prefer-lowest` job on 2026-10-22.
  Before tagging, run the suite once on the lowest set, as the `lowest` CI job does.
- **A class may be declared in one stub file only**, so every correction to `AbstractDdl` is in
  `db-schema.stub` although `addColumn()` belongs with the return types. **A stub class with a
  docblock replaces the real class's docblock**, so a generic class restated in a stub repeats its
  `@template` and `@implements` lines in full or loses them; a stub class with no docblock
  keeps the real one, which is how `User` and `Node` keep XenForo's `@property` lines (measured
  on a forum on 2026-10-23: `$node->title` is a string either way). **A stub supplies docblocks
  and never members**: a method declared in a stub on a class that does not have it is not
  added, silently. A trait declared in a stub types its methods on every class that really uses
  it, parents and traits of a stub-declared class survive, and a probe that reports a method
  undefined is reporting the forum, not the stub. On 2026-10-23 an hour went on a "lost trait"
  that was a service which never used it; the first probe should have been the real class.
  **A stub needs bracketed namespaces** to declare a global class such as `XF` beside
  namespaced ones; PHP refuses to mix the forms.
- **A class declared in a stub keeps its real method docblocks, except on a method that
  implements an interface PHPStan stubs itself.** `getIterator()`, from `IteratorAggregate`, is
  resolved from PHPStan's stub of the interface instead, so 0.3.0 made every `foreach` over a
  collection yield `mixed` while `first()`, `filter()` and `fetchOne()` kept their types. Found by
  an adopter on 2026-10-22, the day of the release; the fixture now carries the real
  `getIterator()` declarations and a loop in `Typed.php`. Restate such a method in the stub.
- **PHPStan validates a stub against the classes in stubs and the autoloader, not the scanned
  forum.** A stub may name a class, as a parent or in a return type, only if that class is also
  in a stub: `Node` extends `Entity`, which the stub declares, because `AbstractCollection<Node>`
  has to satisfy the bound; `NodeRepository` names no parent, because the real `Repository` is
  unknown to the validator and naming it is reported as an unknown class in the consumer's run;
  `AddOn` is declared empty so that `Manager::getById()` may return it. The end-to-end test
  reports the violation as `core.stub:<line> ... has invalid return type`, which is how the
  `AddOn` case was found on 2026-10-23.
- **A new PHPStan symbol in `src/` fails the `Declared dependencies` job twice.** The
  require-checker cannot open the phar, so every PHPStan class the package touches is named in
  `.github/composer-require-checker.json`; and the dev-free PHPStan run has its own config, so an
  ignore added to `phpstan.neon.dist` is not in force there. The 0.6.0 tag went out red on that
  job on 2026-10-23 for both reasons, with the other four jobs green, after a local pre-tag check
  that ran `composer check` and the lowest suite but neither half of that job. Run both before
  tagging anything that adds a PHPStan import; the require-checker is a one-line scratch install.
- **Where PHPStan applies a universal object crate moved between 2.1.22 and the current release,
  and the fixture stopped including `crates.neon` because of it.** On 2.1.22 the crate is answered
  inside the first, built-in property extension, so on a crated entity no tagged extension is ever
  asked and an added column is `mixed`; the current release asks the tagged extensions first. The
  fixture included `crates.neon` until 0.9.0, which made every entity a crate there and hid this
  until the lowest job ran on 2026-10-24: the current corner typed the added column, the lowest
  one reported `mixed given` on the same line. The fixture entities now declare their columns as
  XenForo's do; the README states the two measured behaviours rather than a version boundary
  nobody has measured. `crates.neon` has a test of its own from 2026-12-01, which includes it
  beside the fragment: each class it names must exist in the fixture, since PHPStan accepts a
  crate class that does not exist and says nothing, one undefined read of each must go quiet,
  and nothing may be reported that was not reported without it. That last assertion is all
  the test says about the rest, because what else a crate removes differs between the corners.
- **`XF\Options` is declared once per add-on, and the directory scan does not pick XenForo's.**
  Every `_output/option_hint.php` declares an empty `XF\Options` carrying that add-on's options as
  `@property` lines. On a forum with 26 of them the class in force had no `ArrayObject` methods,
  and under a `phpVersion` below 80100, where PHPStan's symbol scan changes mode, it was the
  analysed add-on's own hint; which declaration wins, and why the floor moves it, was measured on
  2026-10-24 and not derived. `scanFiles` names the real class, which PHPStan consults before any
  directory, as the generator's copy of the forum's file since 0.12.0: XenForo 2.3.0 has no
  `src/XF/Options.php`, a missing scan file is fatal and NEON has no optional form for one, so
  from 0.10.1 every run on a 2.3.0 forum stopped before analysing anything, reported from a
  sandbox on 2026-11-30. The copy is byte for byte and carries no header, so an unchanged
  forum leaves it unchanged. The fixture cannot reproduce the wrong winner - its one hint loses
  to core either way - so the forum is the check for that line; the fixture proves the real
  class is in force and that the hint works as a stub. **PHPStan reads `@property` lines, from a docblock or a
  stub, only on a class that allows dynamic properties**: `__get()` or `#[\AllowDynamicProperties]`.
  XenForo's `Options` has the attribute, the fixture's did not, and the stub recipe did nothing in
  the fixture until it did.
- **PHPStan reads no `@extends` docblock on an anonymous class inside an array literal.** The
  template stays at its bound, so a `@param T` accepts anything of the bound and a correction to
  it cannot be proved there; the control run on 2026-10-25 reported twelve of thirteen fixture
  lines, and the template case moved to a named class, `ActivityLog\UserHandler`.
- **A probe that names a file in `paths` never sees a stub validator report.** PHPStan drops
  errors from files outside the analysed set when `paths` holds only files, and every probe here
  names one file; a real add-on config names directories. So five `missingType.iterableValue`
  reports on a generated options stub reproduced for an adopter on 2026-10-25 and in none of this
  session's probes until `paths` was given a directory. A probe for anything about a stub names a
  directory. The end-to-end test does. **And a stub validator report can be neither ignored nor
  excluded**: an `ignoreErrors` entry matching one is answered with `cannot be ignored, use
  excludePaths instead`, as a new error, and an `excludePaths` entry under `analyse` or
  `analyseAndScan` leaves it reported, measured on 2026-10-25. The only remedy is the stub's text,
  which is why the README's options recipe carries a `sed` and the fixture hint the widened line.
- **A stub that names a class newer than the consumer's PHP floor must declare it, and an
  adopter's clean run does not show that it does.** `Controller::error()` names `Stringable` as
  XenForo does; under a `phpVersion` below 8.0 the validator does not know it and reports
  `core.stub ... invalid type Stringable`. Every adopter's `vendor/` is excluded, the stub
  lives there, and the report went unseen from 0.3.0 until 2026-11-30, when a measurement that
  included this tree's fragment from outside any add-on showed it on five add-ons with a 7.x
  floor; the same installed package copied out of `vendor/` reported the same lines. The stub
  now declares the interface, and a test runs the fixture under a 7.4 floor.
- **A stub cannot document arguments a method reads with `func_get_args()`.** XenForo's
  `Finder::expression()` declares one parameter and documents `@param mixed ...$arguments`; the
  same tag in the stub is reported by the validator as `references unknown parameter`. The stub
  leaves it out and loses nothing: variadic-ness comes from the real method, and a call with
  three arguments is accepted on the forum, measured on 2026-11-30.
- **An exclusion pattern needs a trailing `/*`.** PHPStan matches patterns per file with
  `fnmatch()`, so `*/vendor` matches the directory entry and nothing in it.

## Version support

PHP 8.3, 8.4 and 8.5, PHPStan `^2.1.22`. PHPStan runs at level 10 with `phpVersion` spanning the
range; CI tests the floor with `--prefer-lowest`, which is also what proves the extension loads
and the end-to-end test passes on the oldest PHPStan the constraint allows.

**One CI job runs the suite on Windows**, at the floor PHP with current dependencies. The
generator derives class names from file paths and the loader matches an analysed file against
an add-on's directory; both compared with `/` only, and from 0.11.1 to 1.3.1 `generate` wrote
an empty alias stub on Windows with every job green, until a user reported it. Nothing here can
run Windows locally, so that job is the only check: a test helper that builds a path states it
as `realpath()` does, and the end-to-end test starts PHPStan with `proc_open()` and an argument
list, not a shell line.

## Git

Commit freely; never push.
