<?php

namespace Acme\Demo\Pub\Controller;

use Acme\Demo\Service\Widget\CreateService;
use Acme\Other\Stale;
use XF\AddOn\AddOn;
use XF\ContinuationResult;
use XF\Db\AbstractStatement;
use XF\Db\Schema\Column;
use XF\Entity\Node;
use XF\Entity\User;
use XF\Entity\UserOption;
use XF\Job\JobResult;
use XF\Mvc\Entity\AbstractCollection;
use XF\Mvc\Entity\Entity;
use XF\Mvc\Entity\Structure;
use XF\Mvc\Reply\AbstractReply;
use XF\Mvc\Reply\Error;
use XF\Mvc\Reply\Message;
use XF\Mvc\Reply\Redirect;
use XF\Mvc\Reply\View;
use XF\Phrase;
use XF\Pub\Controller\AbstractController;
use XF\Service\User\MergeService;
use XF\SubTree;
use XF\Tree;

/**
 * Every member stubs/core.stub types, each used where only the stubbed type passes at level
 * max: XenForo declares none of these, so without the stub every line is a mixed being passed
 * where a type is expected. Analysed alone at level max; the lines marked ERROR are what
 * prove the run looked.
 */
class Typed extends AbstractController
{
    public function actionView(): View
    {
        $view = $this->view('Acme\Demo:Index', 'acme_index', ['x' => 1]);
        $this->takesArray($view->getParams());
        $this->takesArray($view->getJsonParams());

        return $view;
    }

    public function actionRedirect(): Redirect
    {
        $redirect = $this->redirect('/', 'done');
        $this->takesString($redirect->getUrl());
        $this->takesString($this->redirectPermanently('/')->getUrl());

        return $redirect;
    }

    public function actionError(): Error
    {
        return $this->error('x', 403);
    }

    public function actionMessage(): Message
    {
        return $this->message('x');
    }

    public function actionThrow(): never
    {
        throw $this->exception($this->error('x'));
    }

    public function actionFinder(): void
    {
        // The fluent methods return static, so the chain keeps the entity the finder was made for.
        $user = $this->finder('XF:User')->where('user_id', 1)->order('username')->with('Option')->limit(1)->fetchOne();
        if ($user !== null) {
            $user->canUseDemo();
        }

        $this->takesList($this->finder('XF:User')->fetch()->keys());

        // Iterating a collection, or the finder itself, yields the entity. getIterator() implements
        // an interface method PHPStan stubs, and for a stubbed class that stub outranks XenForo's
        // own docblock; without the stub restating it, the collection's $member is mixed.
        foreach ($this->finder('XF:User')->fetch() as $member) {
            $member->canUseDemo();
        }
        foreach ($this->finder('XF:User') as $member) {
            $member->canUseDemo();
        }
    }

    public function actionNode(): void
    {
        $nodes = $this->repository('XF:Node')->getFullNodeList();
        $this->takesNodes($nodes);
        $this->takesNodes($this->repository('XF:Node')->filterViewable($nodes));

        $node = $this->assertRecordExists('XF:Node', 1);
        $this->takesCrumbs($node->getBreadcrumbs(false));
        $this->takesArray($node->getNodeListExtras());
        $this->takesArray($this->repository('XF:Node')->mergeNodeListExtras($node->getNodeListExtras(), []));
    }

    public function actionTree(): void
    {
        // The tree is generic over its record: a node here, bound by createNodeTree().
        $tree = $this->repository('XF:Node')->createNodeTree($this->repository('XF:Node')->getFullNodeList());
        $this->takesTree($tree->filter());
        $this->takesNodeOrNull($tree->getData(1));
        $this->takesSubTreeOrNull($tree[1]);
        $this->takesSubTreeOrNull($tree->parent(1));
        $this->takesNodeMap($tree->getDescendants());

        foreach ($tree as $subTree) {
            $this->takesNode($subTree->record);
            $this->takesInt(count($subTree->children()));
        }
        foreach ($tree->children(1) as $subTree) {
            $this->takesNode($subTree->record);
        }
        foreach ($tree->getFlattened() as $row) {
            $this->takesNode($row['record']);
            $this->takesInt($row['depth']);
        }

        // A tree built by hand is bound by what it was given.
        $built = new Tree(['a' => ['parent_id' => 0, 'name' => 'x']]);
        foreach ($built as $subTree) {
            $this->takesString($subTree->record['name']);
        }
    }

    public function actionApp(): void
    {
        $this->takesString($this->app()->router()->buildLink('index'));
        $this->takesPhrase(\XF::phrase('x', ['a' => 1]));

        $db = $this->app()->db();
        $this->takesString($db->quote('x'));
        $this->takesInt($db->getQueryCount());
        $this->takesList($db->fetchAllColumn('SELECT 1'));
        $this->takesStatement($db->query('SELECT ?', 1));           // a scalar, as core passes one

        $this->takesEntityOrNull($this->app()->findByContentType('node', 1));
        $this->takesCollection($this->app()->findByContentType('node', [1, 2]));
        $this->takesAddOnOrNull($this->app()->addOnManager()->getById('Acme/Demo'));

        // The add-on object answers properties by magic: its own keys, then the installed
        // entity's columns. A key it does not have is reported, which a crate would not do.
        $addOn = $this->app()->addOnManager()->getById('Acme/Demo');
        if ($addOn !== null) {
            $this->takesString($addOn->title);
            $this->takesInt($addOn->json_version_id);
            $this->takesStringOrNull($addOn->legacy_addon_id);
            $this->takesAddOnEntityOrNull($addOn->addon);
            $typo = $addOn->titel;                                      // ERROR: a mistyped key
        }
    }

    public function actionEntity(): void
    {
        $user = $this->assertRecordExists('XF:User', 1);
        $this->takesBool($user->save());
    }

    public function actionSchema(): void
    {
        $table = new \XF\Db\Schema\Create();
        $this->takesColumn($table->addColumn('title', 'varchar', 100)->nullable());
    }

    public function actionRequest(): void
    {
        $this->takesArray($this->request()->filter(['a' => 'str', 'b' => 'uint']));
    }

    public function actionInput(): void
    {
        // Request input typed from the filter string, as XF\InputFilterer casts it.
        $this->takesString($this->filter('note', 'str'));
        $this->takesInt($this->filter('id', 'uint'));
        $this->takesBool($this->filter('flag', 'bool'));
        $this->takesNumber($this->filter('amount', 'num'));
        $this->takesStringOrNull($this->filter('maybe', '?str'));
        $this->takesIntArray($this->filter('ids', 'array-uint'));
        $this->takesDateTime($this->filter('when', 'datetime,obj'));
        $this->takesString($this->request()->filter('q', 'string'));

        $input = $this->filter(['username' => 'str', 'is_admin' => 'bool', 'ids' => 'array-uint', 'extra' => ['x' => 'int']]);
        $this->takesString($input['username']);
        $this->takesBool($input['is_admin']);
        $this->takesIntArray($input['ids']);
        $this->takesInt($input['extra']['x']);

        $this->takesInt($this->filter('note', 'str'));                 // ERROR: str is a string

        $this->takesInt($this->view()->getParam('x'));                 // ERROR: a single parameter is mixed
    }

    public function actionReplies(): void
    {
        // Every undeclared action returns a reply, through parent:: as an extension calls it.
        $this->takesReply(parent::actionIndex());
        $this->takesReply($this->actionIndex());
        $this->takesView($this->actionView());                           // a declared type is kept
    }

    public function actionCore(): void
    {
        // Returns XenForo leaves undeclared on members an extension returns through parent::.
        $user = $this->assertRecordExists('XF:User', 1);
        $this->takesBool($user->canFollowUser($user));
        $this->takesBool($user->canViewFullProfile($error));
        $this->takesBool($user->canViewBasicProfile($error));
        $this->takesBool($user->hasAdminPermission('user'));
        $this->takesUserOption($user->getRelationOrDefault('Option'));       // by the relation's @property-read
        $this->takesUserOptionOrNull($user->getRelation('Option'));
        $this->takesBool($user->getRelationOrDefault('Option')->receive_admin_email);
        $this->takesErrors($user->getErrors());

        $merger = $this->app()->service(MergeService::class);
        $this->takesContinuation($merger->setSource($user)->setTarget($user)->merge());
        $this->takesContinuation(ContinuationResult::completed());

        // The trait, declared in the stub, types validate() on any service that uses it.
        $creator = $this->app()->service(CreateService::class);
        $this->takesBool($creator->validate($errors));
        $this->takesErrors($errors);

        $structure = new Structure();
        $structure->relations['Demo'] = ['entity' => 'Acme\Demo:Thing'];
        $this->takesArray($structure->relations);

        $db = $this->app()->db();
        $this->takesRowOrFalse($db->fetchRow('SELECT 1'));
        $this->takesRows($db->fetchAll('SELECT 1'));
        $this->takesPairs($db->fetchPairs('SELECT 1'));
    }

    public function jobDone(JobResult $result): void
    {
        // The job result answers one key by magic, and nothing else: not a crate.
        $this->takesBool($result->completed);
        $typo = $result->complete;                                      // ERROR: a mistyped job key
    }

    public function profile(User $user): void
    {
        // A column and a relation an extension adds, read and written through the core type; the
        // relation by name finds them too. Another add-on's extension counts the same.
        $this->takesString($user->acme_demo_note);
        $user->acme_demo_note = 'x';
        $this->takesUserOptionOrNull($user->AcmeOption);
        $this->takesUserOptionOrNull($user->getRelation('AcmeOption'));
        $this->takesUserOption($user->getRelationOrDefault('AcmeOption'));
        $this->takesInt($user->acme_other_count);
        $this->takesInt($user->acme_demo_note);                         // ERROR: the column is a string
        $user->AcmeOption = null;                                       // ERROR: a relation is read-only
    }

    public function actionPluck(): void
    {
        // pluckFrom() replaces each entity with a column, or with what the closure returns; the
        // column's type is the entity's own, an extension's column included.
        $this->takesIdMap($this->finder('XF:User')->pluckFrom('user_id')->fetch()->toArray());
        $this->takesStringOrNull($this->finder('XF:User')->pluckFrom('username')->fetchOne());
        $this->takesStringOrNull($this->finder('XF:User')->pluckFrom('acme_demo_note')->fetchOne());
        $this->takesStrings($this->finder('XF:User')->pluckFrom(fn (User $user): string => $user->username)->fetch()->toArray());
        $this->takesInt($this->finder('XF:User')->pluckFrom('username')->fetchOne());  // ERROR: plucked a string
    }

    public function actionBuild(): void
    {
        // A sibling's release build is not scanned, so a class only its copy declares is unknown.
        $stale = new Stale();                                           // ERROR: a build copy is not scanned
    }

    public function actionLevelTen(): void
    {
        // Returns adopters met undeclared at level 10, each used as the method body says.
        $column = (new \XF\Db\Schema\Create())->addColumn('note', 'varchar', 50);
        $this->takesColumn($column->type('text')->length(100)->values(['a'])->addValues(['b'])->removeValues(['a'])->unsigned());
        $this->takesColumn($column->nullable()->setDefault('')->autoIncrement()->primaryKey()->comment('x')->after('id'));
        $this->takesColumn($column->renameTo('memo')->resetDefinition());

        // A permission's value: a flag is a bool, an integer permission is its int.
        $user = $this->assertRecordExists('XF:User', 1);
        $this->takesBoolOrInt($user->hasPermission('general', 'maxMentionedUsers'));
        $this->takesBoolOrInt($user->hasContentPermission('node', 1, 'view'));
        $this->takesBoolOrInt($user->hasNodePermission(1, 'view'));

        $addOn = $this->app()->addOnManager()->getById('Acme/Demo');
        if ($addOn !== null) {
            $this->takesArray($addOn->getJson());
        }

        $this->takesKeyedRows($this->app()->db()->fetchAllKeyed('SELECT 1', 'id'));

        // No user agent at all is getServer()'s fallback, false; a string column set from it is not.
        $this->takesStringOrFalse($this->request()->getUserAgent());

        $templater = $this->app()->templater();
        $this->takesString($templater->fnAvatar($templater, $escape, $user, 's'));
        $this->takesBool($escape);

        $this->takesBool($user->hasPermission('general', 'maxMentionedUsers'));  // ERROR: an integer permission is an int
        $this->takesString($this->request()->getUserAgent());                   // ERROR: no user agent is false
    }

    public function register(): \XF\Service\User\RegistrationService
    {
        // An extension's `return parent::_save()`: the registered user, which XenForo leaves
        // undeclared. A declared return on the override is what proves it at level max.
        return new class ($this->app()) extends \XF\Service\User\RegistrationService {
            protected function _save(): User
            {
                return parent::_save();
            }
        };
    }

    public function actionContainer(): void
    {
        // The container itself when no key is given; an entry is whatever the key holds.
        $this->takesContainer($this->app()->container());
        $this->takesContainer($this->app()->container(null));
        $this->app()->container()->set('acme.demo', 1);
        $this->takesInt($this->app()->container('acme.demo'));          // ERROR: an entry is mixed
    }

    public function actionOptions(): void
    {
        // XF\Options is XenForo's real class, an ArrayObject, scanned by name because every add-on's
        // option_hint.php declares an empty one too. The add-on's own options are typed from that
        // hint, listed as a stub; any other option is a magic property and stays undefined.
        $this->takesMixedArray($this->app()->options()->getArrayCopy());
        $this->takesStringOrNull($this->app()->options()->acmeDemoTitle);
        $title = $this->app()->options()->boardTitle;                   // ERROR: an option is magic
    }

    public function actionResidue(): void
    {
        // What one add-on had left at level 9 once its own methods were typed: core methods with
        // no declared return type, each read from its body.
        $this->takesStringOrFalse(\XF\Util\File::getTempFile());
        $this->takesString(\XF\Util\File::getTempDir());
        $this->takesString(\XF\Util\File::getNamedTempFile('banner.png'));
        $this->takesString(\XF\Util\File::createTempDir());
        $this->takesString($this->app()->applyExternalDataUrl('acme/banner.png'));
        $this->takesString($this->app()->applyExternalDataUrlPathed('acme/banner.png', 'canonical'));
        $this->takesString($this->request()->getBasePath());
        $this->takesString($this->request()->getFullBasePath());

        // A template function called directly: its result is escaped, so a string, unless told not to.
        $templater = $this->app()->templater();
        $this->takesString($templater->func('avatar', [$this->assertRecordExists('XF:User', 1), 's']));
        $this->takesString($templater->func('avatar', [], true));
        $this->takesString($templater->func('avatar', [], false));      // ERROR: unescaped, it is whatever the function returned
        $this->takesString(\XF\Util\File::getTempFile());             // ERROR: tempnam() can fail
    }

    public function optionRows(): \XF\Option\AbstractOption
    {
        // An option's row helpers are protected, so reached from a subclass; the declared list
        // type on its method is what proves each one at level max.
        return new class () extends \XF\Option\AbstractOption {
            /** @return list<string> */
            public static function rows(\XF\Entity\Option $option): array
            {
                return [
                    self::getTextboxRow($option, []),
                    self::getSelectRow($option, [], ['a' => 'A']),
                    self::getRadioRow($option, [], ['a' => 'A']),
                    self::getCheckboxRow($option, [], ['a' => 'A']),
                    self::getNumberBoxRow($option, []),
                ];
            }
        };
    }

    public function actionCorrections(): void
    {
        // Documented types XenForo's own code contradicts, each corrected in the stub to what the
        // body does. Without the correction every line here is a report at level 5.
        $users = $this->finder('XF:User')->fetch();
        $users = $users->filter(fn (User $user) => $user->username);                  // array_filter() keeps by truthiness
        $grouped = $users->groupBy(fn (User $user) => $user->username);               // a string key
        $this->noPermission(['first', 'second']);                                      // error() takes a list

        $user = $this->assertRecordExists('XF:User', 1);
        $this->repository(\XF\Repository\ActivityLogRepository::class)->log($user, 0, ['reaction_count' => 1]);
        $this->repository(\XF\Repository\AttachmentRepository::class)->addAttachmentsToContent($users->toArray(), 'post');

        $purchase = new \XF\Purchasable\Purchase();
        $purchase->purchasableId = $user->user_id ?? 0;                                // core assigns an entity id
    }

    /** @return list<object> */
    public function correctedOverrides(): array
    {
        // Return types core's own subclasses contradict: a widget renders a renderer, the
        // attachment stats handler scales to a float, handlers title with a phrase. Each override
        // declares what it returns, which is what PHPStan reports as an incompatible declaration
        // without the correction. PHPStan reads no @extends on an anonymous class here, so the
        // activity handler's template case is ActivityLog\UserHandler, a named class.
        return [
            new class ($this->app()) extends \XF\Widget\AbstractWidget {
                /** @return \XF\Widget\WidgetRenderer */
                public function render()
                {
                    return $this->renderer('acme_demo');
                }
            },
            new class () extends \XF\Stats\AbstractHandler {
                /** @return float */
                public function adjustStatValue($statsType, $counter)
                {
                    return round($counter / 1048576, 2);
                }
            },
            new class () extends \XF\ModeratorLog\AbstractHandler {
                /** @return \XF\Phrase */
                public function getContentTitle(\XF\Entity\ModeratorLog $log)
                {
                    return \XF::phrase('acme_demo');
                }
            },
            new class () extends \XF\InlineMod\AbstractAction {
                /** @return \XF\Phrase */
                public function getTitle()
                {
                    return \XF::phrase('acme_demo');
                }
            },
            new class () extends \XF\ConnectedAccount\Provider\AbstractProvider {
                /** @return \XF\Phrase */
                public function getTitle()
                {
                    return \XF::phrase('acme_demo');
                }
            },
            new class ('acme_demo') extends \XF\ActivityLog\AbstractHandler {
                /** @return array<string, string|int> */
                public function metrics(): array
                {
                    return $this->getReplyMetricsSimple('xf_acme_demo', 'post_date', 'thread_id = ?', [1]);   // positional
                }
            },
        ];
    }

    public function collections(User $user, Node $node): void
    {
        // The manager's factories. A basic collection is of exactly what it was given, since the
        // collection's template is invariant; an empty one is a collection of nothing, which
        // passes wherever a typed collection is expected.
        $em = $this->app()->em();
        $this->takesUsers($em->getBasicCollection([$user]));
        $this->takesNodes($em->getBasicCollection([1 => $node]));
        $this->takesUsers($em->getEmptyCollection());
        $this->takesNodes($em->getEmptyCollection());

        // An entity instantiated by class name is one, unless an option asked for null instead.
        $this->takesNode($em->instantiateEntity(Node::class));
        $this->takesNode($em->instantiateEntity(Node::class, ['node_id' => 1]));
        $this->takesNodeOrNull($em->instantiateEntity(Node::class, [], [], \XF\Mvc\Entity\Manager::INSTANTIATE_PROXIED));
        $this->takesNode($em->instantiateEntity(Node::class, [], [], \XF\Mvc\Entity\Manager::INSTANTIATE_ALLOW_INVALID));  // ERROR: an invalid entity is null when allowed
    }

    /**
     * @param array<string, mixed> $tag
     * @param array<string, mixed> $options
     */
    public function bbCode(\XF\BbCode\Renderer\Html $renderer, \XF\Str\Formatter $formatter, array $tag, array $options): void
    {
        // The BB code traverser's render methods concatenate strings, so every renderer returns
        // one; the HTML renderer's filter returns the filtered string; a link's class and target
        // come as one shape.
        $this->takesString($renderer->renderSubTree([], $options));
        $this->takesString($renderer->renderSubTreePlain([]));
        $this->takesString($renderer->renderUnparsedTag($tag, $options));
        $this->takesString($renderer->filterString('text', $options));
        $link = $formatter->getLinkClassTarget('https://example.com/');
        $this->takesString($link['class']);
        $this->takesBool($link['trusted']);
        $this->takesInt($link['type']);   // ERROR: the link type is one of two strings
    }

    public function masterPhrases(
        \XF\Entity\StyleProperty $property,
        \XF\Entity\StylePropertyGroup $group,
        \XF\Entity\AbstractPrefixGroup $prefixGroup,
        \XF\Entity\Widget $widget
    ): void {
        // A prefix group's and a widget's master phrase is the phrase entity, created when the
        // relation is empty, so never null; XenForo declares neither.
        $this->takesPhraseEntity($prefixGroup->getMasterPhrase());
        $this->takesPhraseEntity($widget->getMasterPhrase());

        // A style property's master phrase is the phrase entity, which is given its text and
        // saved; XenForo's docblock names the renderable phrase, which has neither.
        $this->takesPhraseEntityOrNull($property->getMasterPhrase(true));
        $this->takesPhraseEntityOrNull($group->getMasterPhrase(false));
        $phrase = $property->getMasterPhrase(true);
        if ($phrase !== null) {
            $this->takesString($phrase->phrase_text);
        }
    }

    public function reader(\XF\Http\Reader $reader, string $path): void
    {
        // The third argument is where the body is written: a path, as core's own services
        // pass, or an open stream. XenForo's docblock says null, which reported both.
        $response = $reader->get('https://example.com', ['bytes' => 1024], $path, [], $error);
        $reader->getUntrusted('https://example.com', [], $path);
        $reader->request('get', 'https://example.com', [], fopen('php://temp', 'w+') ?: null);
        $reader->requestUntrusted('get', 'https://example.com', [], null, [], $untrusted);

        // And the error reference comes back holding the failure, where the documented null
        // made every check of it read as always false.
        if ($response === null && $error !== null) {
            $this->takesStringOrPhrase($error);
        }
        $this->takesStringOrPhrase($untrusted);   // ERROR: null when the request succeeded
    }

    public function containerKeys(\XF\App $app): void
    {
        // A container entry is a closure registered at runtime, so nothing declares what a
        // key holds; the add-on's configuration does, and every way of reading it agrees.
        $this->takesApi($app->container('acme.api'));
        $this->takesApi($app['acme.api']);
        $this->takesApi($app->container()['acme.api']);
        $this->takesApi(\XF::app()->container('acme.api'));
        $this->takesApi($app->get('acme.api'));
        $this->takesApi(\XF::app()->get('acme.api'));
        $this->takesBool($app->container('acme.api')->client()->ping());

        // The sub-container's own keys, read from outside it.
        $this->takesBool($app['acme.api']['client']->ping());
        $this->takesInt($app['acme.api']['retries']);
        $this->takesInt($app->get('acme.api')->get('retries'));

        // A value may be any type a docblock could state.
        $this->takesStrings($app->container('acme.hosts'));

        // And a key nobody declared is left as it was.
        $this->takesInt($app->container('acme.unknown'));   // ERROR: mixed, an undeclared key
    }

    public function usersAndMail(\XF\Repository\UserRepository $repo, \XF\Mail\Mailer $mailer): void
    {
        // Users looked up by name are a collection of users, and the names that matched nobody
        // are strings; XenForo documents a bare collection and a bare array.
        $this->takesUsers($repo->getUsersByNames(['one', 'two'], $notFound));
        $this->takesStrings($notFound);

        // The transport built from the mail option is one the mailer accepts back, which the
        // interface XenForo documents is not.
        $mailer->setDefaultTransport(\XF\Mail\Mailer::getTransportFromOption('smtp', []));
    }

    public function tagsAndProxy(\XF\Repository\TagRepository $tags, \XF\Str\Formatter $formatter): void
    {
        // A normalised tag is a string, and a proxied URL is one or null; XenForo declares
        // neither.
        $this->takesString($tags->normalizeTag(' Example '));
        $this->takesStringOrNull($formatter->getProxiedUrlIfActive('image', 'https://example.com/a.png'));
        $this->takesStringOrNull($formatter->getProxiedUrlIfActiveExtended('link', 'https://example.com/'));
    }

    public function moreMasterPhrases(
        \XF\Entity\CronEntry $cron,
        \XF\Entity\Trophy $trophy,
        \XF\Entity\BbCode $bbCode,
        \XF\Entity\Option $option,
        \XF\Entity\WidgetPosition $position
    ): void {
        // The same getter on the rest of core's entities, in each of its three signatures, and
        // on a class the stub already declared: the phrase entity, never null.
        $this->takesPhraseEntity($cron->getMasterPhrase());
        $this->takesPhraseEntity($trophy->getMasterPhrase(true));
        $this->takesPhraseEntity($bbCode->getMasterPhrase());
        $this->takesPhraseEntity($bbCode->getMasterPhrase('desc'));
        $this->takesPhraseEntity($option->getMasterPhrase(false));
        $this->takesString($option->option_id);

        // And the entities that keep a title and a description phrase apart.
        $this->takesPhraseEntity($position->getMasterTitlePhrase());
        $this->takesPhraseEntity($position->getMasterDescriptionPhrase());
    }

    public function cacheAndTemplateData(\XF\Mvc\Reply\View $view, \XF\AddOn\AddOn $addOn): \XF\Template\Templater
    {
        // The printable version, which XenForo documents as a string and an int at once.
        $this->takesString(\XF::$version);

        // Returns XenForo leaves undeclared, each one type on every path.
        $this->takesCacheSet($this->app()->simpleCache()->getSet('Acme/Demo'));
        $this->takesString($addOn->getAddOnDirectory());
        $this->takesString($view->getTemplateName());
        $this->takesArray($this->app()->getGlobalTemplateData());
        $this->takesArray($this->app()->getGlobalTemplateData($view));

        // A templater extension reads the default parameters directly; the property is
        // undeclared, and a declared return is what proves it at level max.
        return new class () extends \XF\Template\Templater {
            /**
             * @return array<string, mixed>
             */
            public function defaults(): array
            {
                return $this->defaultParams;
            }
        };
    }

    public function apiReplies(\XF\Api\Controller\AbstractController $api): void
    {
        // The helpers every API action returns through, undeclared in XenForo: the reply on
        // every path, and the result it was built from.
        $this->takesApiResult($api->apiResult(['user_id' => 1]));
        $this->takesApiResult($api->apiSuccess());
        $this->takesApiResult($api->apiBoolResult(false, ['reason' => 'x']));
        $this->takesError($api->apiError('Not found', 'not_found'));
        $this->takesResult($api->apiResult([])->getApiResult());
    }

    public function structureAndForms(\XF\Mvc\Entity\Structure $structure): \XF\Pub\Controller\AccountController
    {
        // An entity extension adds a getter, a default relation, an option and a behaviour to
        // the structure it was handed; XenForo leaves all of them undeclared.
        $structure->getters['acme_demo_flag'] = true;
        $structure->defaultWith[] = 'Profile';
        $structure->options['acme_demo'] = 1;
        $structure->behaviors['Acme\Demo:Flaggable'] = ['stateField' => 'flag_state'];
        $structure->columnAliases['acme_old'] = 'acme_new';
        $structure->withAliases['full'] = ['Profile'];

        // The remote address, and the deprecated converters, documented bool|string where no
        // path returns true.
        $this->takesString($this->request()->getIp());
        $this->takesStringOrFalse(\XF\Util\Ip::convertIpStringToBinary('127.0.0.1'));
        $this->takesStringOrFalse(\XF\Util\Ip::convertIpBinaryToString('x'));

        // A macro's output.
        $templater = $this->app()->templater();
        $this->takesString($templater->callMacro('public:macros', 'row', [], []));
        $this->takesString($templater->callAdsMacro('container_header', [], []));

        // The form action, from the controller and from the two account save processes an
        // extension adds to; the declared return on each override is what proves it.
        $this->takesFormAction($this->formAction());

        return new class () extends \XF\Pub\Controller\AccountController {
            protected function accountDetailsSaveProcess(User $visitor): \XF\Mvc\FormAction
            {
                return parent::accountDetailsSaveProcess($visitor);
            }

            protected function preferencesSaveProcess(User $visitor): \XF\Mvc\FormAction
            {
                return parent::preferencesSaveProcess($visitor);
            }
        };
    }

    public function spamProvider(): \XF\Spam\Checker\AbstractProvider
    {
        // A spam provider reads the application from the property as well as the accessor.
        return new class () extends \XF\Spam\Checker\AbstractProvider {
            public function application(): \XF\App
            {
                return $this->app;
            }
        };
    }

    public function pluginActions(): void
    {
        // A core controller plugin's undeclared action returns a reply, through parent:: as an
        // extension of the plugin calls it and through the plugin as a controller does.
        $plugin = new class ($this) extends \XF\ControllerPlugin\AbstractCategoryTree {
            /** @param array<mixed> $options */
            public function actionList(array $options = []): \XF\Mvc\Reply\AbstractReply
            {
                return parent::actionList($options);
            }

            public function delegated(\XF\ControllerPlugin\AbstractCategoryTree $tree): \XF\Mvc\Reply\AbstractReply
            {
                return $tree->actionList();
            }
        };
        $this->takesReply($plugin->actionList());

        // An add-on's own plugin promises nothing, so its undeclared action stays as it was.
        $own = new \Acme\Demo\ControllerPlugin\Own($this);
        $this->takesReply($own->actionOwn());   // ERROR: mixed, an add-on's own plugin action
    }

    public function formHelpers(\XF\Template\Templater $templater): void
    {
        // The templater's form helpers return markup, which an option renderer returns in turn.
        $this->takesString($templater->formRow('', []));
        $this->takesString($templater->formTextBox([]));
        $this->takesString($templater->formTextBoxRow([], []));
        $this->takesString($templater->formSelectRow([], [], []));
    }

    public function findersByEntityClass(): void
    {
        // XenForo 2.3 hands back a finder for an entity's class name as it does for the
        // identifier, which its class-string of a finder cannot say: the entity's own finder
        // where it has one, even within the add-on that extends the entity.
        $this->finder(\XF\Entity\User::class)->isValidUser();
        $this->takesUsers($this->finder(\XF\Entity\User::class)->fetch());
        $this->app()->finder(\XF\Entity\User::class)->isValidUser();

        // An entity with no finder class gets the generic finder of that entity.
        $this->takesNode($this->finder(\XF\Entity\Node::class)->where('node_id', 1)->fetchOne());   // ERROR: no row is null
        foreach ($this->finder(\XF\Entity\Node::class) as $node) {
            $this->takesNode($node);
        }
    }

    public function finderSqlAndRanges(\XF\Mvc\Entity\Structure $structure): void
    {
        // A finder's SQL fragments, for a condition written by hand, and the entity's table.
        $finder = $this->finder('XF:User');
        $this->takesString($finder->columnSqlName('username'));
        $this->takesString($finder->quote('value'));
        $this->takesString($structure->table);

        // A parsed range, documented array|bool: false or the one six-key array.
        $range = \XF\Util\Ip::parseIpRangeString('192.168.*');
        if ($range !== false) {
            $this->takesString($range['printable']);
            $this->takesString($range['startRange']);
            $this->takesBool($range['isRange']);
        }
    }

    public function entityGet(\XF\Entity\User $user): void
    {
        // get() is what __get() calls, so a column or relation read through it is the property's
        // type, one a class extension adds included.
        $this->takesString($user->get('username'));
        $this->takesUserOptionOrNull($user->get('Option'));
        $this->takesString($user->get('acme_demo_note'));
        $this->takesInt($user->get('acme_other_count'));

        // A name the entity does not declare stays as XenForo left it.
        $this->takesString($user->get('nope'));   // ERROR: mixed, no such property

        // An array read is the same call.
        $this->takesString($user['username']);
        $this->takesUserOptionOrNull($user['Option']);
        $this->takesString($user->offsetGet('acme_demo_note'));

        // getValue() reads the column past its getter: the underscored line XenForo writes for
        // the raw value where there is one, the plain line where there is not.
        $this->takesString($user->getValue('username'));
        $this->takesString($user->getValue('custom_title'));
        $this->takesStringOrPhrase($user->get('custom_title'));
        $this->takesString($user->get('custom_title_'));
        $this->takesInt($user['custom_title']);   // ERROR: the getter's type, a string or a phrase
    }

    /**
     * getExistingValue() and getPreviousValue() read the same column as getValue(), from the
     * stored and the previous values, so they are typed as it is.
     */
    public function storedValues(User $user): void
    {
        $this->takesString($user->getExistingValue('username'));
        $this->takesString($user->getPreviousValue('username'));
        $this->takesString($user->getExistingValue('custom_title'));
        $this->takesString($user->getPreviousValue('custom_title'));
        $this->takesString($user->getExistingValue('nope'));   // ERROR: undeclared, so mixed
    }

    /**
     * A class name held in a column or a variable is a string, and extendClass() is where it
     * goes; XenForo documents the parameter as a class-string.
     */
    public function extendingAClassByName(User $user, string $class): void
    {
        \XF::extendClass($class);
        \XF::extendClass($user['username']);
        $this->app()->extendClass($user->get('username'));
    }

    /**
     * error() and noPermission() take what XenForo documents, a string or anything Stringable,
     * under a phpVersion floor below 8.0 as well, where PHPStan does not know the interface.
     */
    public function errorsAndPhrases(\XF\Phrase $phrase): void
    {
        $this->error($phrase);
        $this->error([$phrase, 'second']);
        $this->noPermission($phrase);
    }

    /**
     * The values a survey of adopters at level max found still undeclared: the configuration,
     * the directory separator, an entity as an array, the installed add-on, the two escapers,
     * a link hash, the language's phrase and date, and the request method.
     */
    public function surveyed(User $user, \XF\AddOn\AddOn $addOn, \XF\Language $language): void
    {
        $this->takesArray($this->app()->config());
        $this->takesArray(\XF::config());
        $this->takesString(\XF::$DS);
        $this->takesArray($user->toArray());
        $this->takesAddOnEntityOrNull($addOn->getInstalledAddOn());
        $this->takesString($this->app()->db()->escapeLike('a_b', '?%'));
        $this->takesString($this->finder('XF:User')->escapeLike('a_b', '%?%'));
        $this->takesString($this->buildLinkHash('post-1'));
        $this->takesPhrase($language->phrase('x'));
        $this->takesString($language->dateTime(0));
        $this->takesString($this->request()->getRequestMethod());
        $this->takesString($this->request->getRequestMethod());
        $this->takesString($this->app()->config('cookie'));   // ERROR: one key is whatever config.php holds
    }

    /**
     * filter('name', [...]) is the value under that name through filterArray(), a shape, and
     * the array is accepted where XenForo documents a string.
     */
    public function filterByNameAndArray(): void
    {
        $search = $this->filter('search', ['text' => 'str', 'prefix' => 'bool', 'ids' => 'array-uint']);
        $this->takesString($search['text']);
        $this->takesBool($search['prefix']);
        $this->takesIntArray($search['ids']);
        $this->takesString($this->request()->filter('search', ['text' => 'str'])['text']);
        $this->takesInt($search['text']);   // ERROR: str is a string
    }

    /**
     * One upload asked for is the upload, or null or false where there is none; XenForo's
     * docblock offers a list as well, which only the second argument gives.
     */
    public function uploads(): void
    {
        $upload = $this->request->getFile('upload');
        if ($upload) {
            $this->takesUpload($upload);
        }
        $this->takesUploadOrNull($this->request->getFile('upload', false, false) ?: null);
        $this->takesUploads($this->request->getFile('uploads', true));
        $this->takesUpload($this->request->getFile('upload'));   // ERROR: null or false with no file
    }

    private function takesUpload(\XF\Http\Upload $value): void
    {
    }

    private function takesUploadOrNull(?\XF\Http\Upload $value): void
    {
    }

    /** @param array<int|string, \XF\Http\Upload> $value */
    private function takesUploads(array $value): void
    {
    }

    /**
     * A form action's steps chain, a reroute is a reroute, and a URL segment is a string.
     */
    public function formsAndReroutes(User $user, \XF\Mvc\RouteMatch $match): void
    {
        $form = $this->formAction();
        $step = static fn (): bool => true;
        $this->takesBool($form->basicEntitySave($user, ['username' => 'x'])->run());
        $this->takesFormAction($form->setup($step)->validate($step)->apply($step)->complete($step));
        $this->takesFormAction($form->setupEntityInput($user, [])->validateEntity($user)->saveEntity($user)->applyInTransaction()->logError('x'));
        $this->takesBool($form->isUsingTransaction());
        $this->takesReroute($this->rerouteController(self::class, 'edit', []));
        $this->takesReroute($this->reroute($match));
        $this->takesReroute($this->reroutePath('members/'));
        $this->takesString($this->app()->router('public')->prepareStringForUrl($user->username));
    }

    /**
     * What an entity's structure says of itself, and a finder expression is not the finder.
     */
    public function structureIdentityAndExpressions(\XF\Mvc\Entity\Structure $structure): void
    {
        $this->takesString($structure->shortName);
        $this->takesStringOrNull($structure->contentType);
        $this->takesStringOrStrings($structure->primaryKey);
        $structure->primaryKey = ['thread_id', 'field_id'];

        $finder = $this->finder('XF:User');
        $this->takesExpression($finder->expression('LENGTH(%s)', 'username'));
        $this->takesExpression($finder->columnUtf8('username'));
        $this->takesExpression($finder->caseInsensitive('username'));
        $finder->where($finder->columnUtf8('username'), 'x')->fetchOne();
    }

    /** @param string|array<int, string> $value */
    private function takesStringOrStrings(string|array $value): void
    {
    }

    private function takesExpression(\XF\Mvc\Entity\FinderExpression $value): void
    {
    }

    /**
     * Entities by id through the manager, a core finder's own condition in a chain, and the
     * form action a core save process builds, which an extension adds its steps to.
     */
    public function idsFindersAndSaveProcesses(): \XF\Pub\Controller\AccountController
    {
        $users = $this->app()->em()->findByIds('XF:User', [1, 2]);
        $this->takesUsers($users);
        foreach ($users as $user) {
            $this->takesString($user->username);
        }

        $this->takesUsers($this->finder('XF:User')->isValidUser()->where('user_id', 1)->fetch());
        $this->takesEntityOrNull($this->finder('XF:User')->isValidUser(true)->order('username')->fetchOne());

        return new class () extends \XF\Pub\Controller\AccountController {
            protected function emailSaveProcess(User $visitor): \XF\Mvc\FormAction
            {
                $form = parent::emailSaveProcess($visitor);
                $this->customFieldsSaveProcess($form, 'contact');
                $this->customFieldsSaveProcess($form, 'personal')->run();     // ERROR: handed the form, it returns nothing

                return $form->setup(static fn (): bool => true);
            }
        };
    }

    /**
     * A rendered BB code string, and the forum's directories and paths.
     */
    public function renderedAndPaths(\XF\BbCode\Renderer\Html $renderer, \XF\BbCode\Parser $parser, \XF\BbCode\RuleSet $rules): void
    {
        $this->takesString($renderer->render('[b]x[/b]', $parser, $rules));
        $this->takesString($renderer->renderAst(['x'], $rules));
        $this->takesString(\XF::getRootDirectory());
        $this->takesString(\XF::getSourceDirectory());
        $this->takesString(\XF::getAddOnDirectory());
        $this->takesString(\XF\Util\File::getCodeCachePath());
        $this->takesString(\XF\Util\File::canonicalizePath('internal_data/x'));
        $this->takesString(\XF\Util\File::stripRootPathPrefix('/srv/forum/src/XF.php'));
    }

    /**
     * The response's methods, eight of them a getter and a setter in one, and a listing of the
     * forum's file system.
     */
    public function responsesAndListings(\XF\Http\Response $response, \League\Flysystem\FilesystemInterface $filesystem): void
    {
        $this->takesString($response->contentType());
        $this->takesString($response->contentType('text/csv')->setDownloadFileName('x.csv')->contentType());
        $this->takesInt($response->httpCode());
        $this->takesInt($response->httpCode(404)->httpCode());
        $this->takesBool($response->compressIfAble());
        $this->takesBool($response->compressIfAble(false)->headerExists('X-Demo'));
        $this->takesBool($response->header('X-Demo', '1')->body('x')->headerExists('X-Demo'));
        $this->takesResponseStream($response->responseStream(null));
        $this->takesResponseFile($response->responseFile('x.csv'));
        $this->takesString($response->header('X-Demo'));        // ERROR: a header read is whatever was set, or false

        foreach (\XF::fs()->listContents('data://demo') as $item) {
            $this->takesString($item['path']);
            $this->takesString($item['type']);
            $this->takesString($item['filesystem']);
            $this->takesInt($item['size'] ?? 0);
            $this->takesString($item['extension'] ?? '');
        }

        foreach ($filesystem->listContents() as $item) {
            $this->takesString($item['basename']);
            $this->takesMixed($item['visibility']);               // ERROR: one adapter's key, not every listing's
        }
    }

    private function takesMixed(mixed $value): void
    {
    }

    private function takesResponseStream(\XF\Http\ResponseStream $value): void
    {
    }

    private function takesResponseFile(\XF\Http\ResponseFile $value): void
    {
    }

    private function takesReroute(\XF\Mvc\Reply\Reroute $value): void
    {
    }

    private function takesFormAction(\XF\Mvc\FormAction $value): void
    {
    }

    private function takesApiResult(\XF\Api\Mvc\Reply\ApiResult $value): void
    {
    }

    private function takesError(\XF\Mvc\Reply\Error $value): void
    {
    }

    private function takesResult(\XF\Entity\ResultInterface $value): void
    {
    }

    private function takesCacheSet(\XF\SimpleCacheSet $value): void
    {
    }

    private function takesApi(\Acme\Demo\SubContainer\Api $value): void
    {
    }

    private function takesStringOrPhrase(string|Phrase $value): void
    {
    }

    private function takesPhraseEntity(\XF\Entity\Phrase $value): void
    {
    }

    private function takesPhraseEntityOrNull(?\XF\Entity\Phrase $value): void
    {
    }

    /** @param array<string, mixed> $value */
    private function takesArray(array $value): void
    {
    }

    /** @param list<mixed> $value */
    private function takesList(array $value): void
    {
    }

    private function takesString(string $value): void
    {
    }

    private function takesInt(int $value): void
    {
    }

    private function takesBool(bool $value): void
    {
    }

    private function takesPhrase(Phrase $value): void
    {
    }

    private function takesColumn(Column $value): void
    {
    }

    private function takesEntityOrNull(?Entity $value): void
    {
    }

    private function takesAddOnOrNull(?AddOn $value): void
    {
    }

    private function takesAddOnEntityOrNull(?\XF\Entity\AddOn $value): void
    {
    }

    private function takesStringOrNull(?string $value): void
    {
    }

    private function takesNumber(float|int $value): void
    {
    }

    /** @param array<int> $value */
    private function takesIntArray(array $value): void
    {
    }

    /** @param array<int|string, int|null> $value */
    private function takesIdMap(array $value): void
    {
    }

    /** @param array<int|string, string> $value */
    private function takesStrings(array $value): void
    {
    }

    private function takesDateTime(\DateTime $value): void
    {
    }

    private function takesUserOption(UserOption $value): void
    {
    }

    private function takesUserOptionOrNull(?UserOption $value): void
    {
    }

    private function takesReply(AbstractReply $value): void
    {
    }

    private function takesView(View $value): void
    {
    }

    /** @param array<string|int, Phrase|string> $value */
    private function takesErrors(array $value): void
    {
    }

    private function takesContinuation(ContinuationResult $value): void
    {
    }

    /** @param array<string, mixed>|false $value */
    private function takesRowOrFalse(array|false $value): void
    {
    }

    /** @param list<array<string, mixed>> $value */
    private function takesRows(array $value): void
    {
    }

    /** @param array<int|string, mixed> $value */
    private function takesPairs(array $value): void
    {
    }

    private function takesStatement(AbstractStatement $value): void
    {
    }

    private function takesBoolOrInt(bool|int $value): void
    {
    }

    private function takesContainer(\XF\Container $value): void
    {
    }

    /** @param array<mixed> $value */
    private function takesMixedArray(array $value): void
    {
    }

    private function takesStringOrFalse(string|false $value): void
    {
    }

    /** @param array<int|string, array<string, mixed>> $value */
    private function takesKeyedRows(array $value): void
    {
    }

    /** @param AbstractCollection<Entity> $value */
    private function takesCollection(AbstractCollection $value): void
    {
    }

    /** @param AbstractCollection<Node> $value */
    private function takesNodes(AbstractCollection $value): void
    {
    }

    /** @param AbstractCollection<User> $value */
    private function takesUsers(AbstractCollection $value): void
    {
    }

    /** @param list<array{value: string, href: string, node_id: int}> $value */
    private function takesCrumbs(array $value): void
    {
    }

    private function takesNode(Node $value): void
    {
    }

    private function takesNodeOrNull(?Node $value): void
    {
    }

    /** @param array<int|string, Node> $value */
    private function takesNodeMap(array $value): void
    {
    }

    /** @param Tree<Node> $value */
    private function takesTree(Tree $value): void
    {
    }

    /** @param SubTree<Node>|null $value */
    private function takesSubTreeOrNull(?SubTree $value): void
    {
    }
}
