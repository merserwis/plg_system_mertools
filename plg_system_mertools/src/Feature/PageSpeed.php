<?php

/**
 * @package     Merserwis.Plugin
 * @subpackage  System.mertools
 *
 * Page speed: the page cache for guests (a kept page sent in onAfterRoute, kept in onAfterRespond, emptied after
 * any change), lighter copies of pictures made after the response, the faster-first-view changes of the finished
 * page, the PageSpeed panel's requests and the clear-cache button in the administrator's top bar.
 */

namespace Merserwis\Plugin\System\MerTools\Feature;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Event\PageCache\IsExcludedEvent;
use Joomla\CMS\Event\PageCache\SetCachingEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Http\HttpFactory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Merserwis\Plugin\System\MerTools\Extension\MerTools;
use Merserwis\Plugin\System\MerTools\Tool\GoogleFonts;
use Merserwis\Plugin\System\MerTools\Tool\ImageFormats;
use Merserwis\Plugin\System\MerTools\Tool\ImageOptimizer;
use Merserwis\Plugin\System\MerTools\Tool\ImageSize;
use Merserwis\Plugin\System\MerTools\Tool\PageCache;
use Merserwis\Plugin\System\MerTools\Tool\Speed;
use Merserwis\Plugin\System\MerTools\Tool\Speedup;
use Merserwis\Plugin\System\MerTools\Tool\Tick;
use Merserwis\Plugin\System\MerTools\Tool\VimeoThumbs;
use Merserwis\Plugin\System\MerTools\Tool\Warmup;

final class PageSpeed extends Feature
{
    /** a page of this request that may be kept: key, address, start time; 'ok' once the page qualified */
    public ?array $pageToStore = null;

    /** What came of the last request of the warm-up: 'ok', 'HTTP <code>' or 'curl <number>: <message>' */
    private string $warmResult = '';

    /** marketing scripts delayed by default (address or code contains) */
    public const SCRIPT_PATTERNS = "googletagmanager.com\nfbq(\nconnect.facebook.net\nclarity.ms\nhotjar.com\nelfsightcdn.com\ncloudflareinsights.com";

    public function pageCacheOn(): bool
    {
        return (bool) (int) $this->plugin->params->get('speed_cache', 0);
    }

    public function dataCacheOn(): bool
    {
        return (bool) (int) $this->plugin->params->get('speed_cache_data', 1);
    }

    public function imageOptimizer(): ImageOptimizer
    {
        return (new ImageOptimizer(JPATH_ROOT, Uri::getInstance()->toString(['scheme', 'host', 'port']), Uri::root(true), MerTools::cacheBase()))
            ->formats($this->imageFormats());
    }

    /**
     * The newer formats switched on (JPEG XL, AVIF) that this server can make, format => way
     * (ImageFormats::encoders()). None on a server that cannot close the response before the work
     * (mod_php): making them takes seconds, a visitor would wait.
     */
    public function imageFormats(): array
    {
        $p    = $this->plugin->params;
        $want = array_filter(['jxl' => (int) $p->get('speed_jxl', 0), 'avif' => (int) $p->get('speed_avif', 0)]);
        if (!$want || !(int) $p->get('speed_images', 1) || !(int) $p->get('speed_webp', 1) || !self::canFinish()) {
            return [];
        }

        return array_intersect_key(ImageFormats::encoders(MerTools::cacheBase()), $want);
    }

    /** Can this server close the response and work on after it (PHP-FPM, LiteSpeed)? */
    public static function canFinish(): bool
    {
        return \function_exists('fastcgi_finish_request') || \function_exists('litespeed_finish_request');
    }

    /**
     * After the response: the copies of pictures that pages have queued, a few seconds of work, at
     * most every 15 s. Kept pages are emptied once new copies exist, so pages offer them (at most
     * every 10 minutes while the queue is long, and when it is done).
     */
    public function imageWork(): void
    {
        $p = $this->plugin->params;
        if (!(int) $p->get('speed_images', 1) || (!(int) $p->get('speed_webp', 1) && !(int) $p->get('speed_gif', 1)) || !ImageOptimizer::supported()) {
            return;
        }
        $base  = MerTools::cacheBase();
        $queue = $base . '/mertools-images-queue.json';
        if (!is_file($queue) || (int) @filesize($queue) < 5) {
            return;
        }
        $tick = Tick::claim($base . '/mertools-img-tick', 15);
        if (!$tick) {
            return;
        }
        $finished = $this->plugin->finishResponse();
        try {
            $images = $this->imageOptimizer();
            // while a visitor still waits (no fastcgi_finish_request): half a second, small pictures and WebP only;
            // after the response the newer formats too, with time for a slow encoder (a picture begun is finished)
            if ($finished) {
                @set_time_limit(60);
            }
            if ($images->work($finished ? 8.0 : 0.5, $finished ? ImageOptimizer::MAX_PIXELS : 4000000, $finished) > 0) {
                $stamp = $base . '/mertools-img-purged';
                if ($images->pending() === 0 || !is_file($stamp) || (int) @filemtime($stamp) < time() - 600) {
                    @touch($stamp);
                    $this->purgeKeptPages();
                }
            }
        } catch (\Throwable $e) {
            // tried again with the next page
        } finally {
            $tick->release();
        }
    }

    /**
     * Once a day after a response: the copies no picture uses any more (an older copy of a changed
     * picture, the copies of a removed one) removed a week after they were found so, see
     * ImageOptimizer::sweep(). A visitor never waits for it: on a server that cannot close the response
     * first (mod_php) it is done when an administrator opens the panel of the pictures ($admin).
     */
    public function imageSweep(bool $admin = false): void
    {
        $p = $this->plugin->params;
        if (!(int) $p->get('speed_images', 1) || (!(int) $p->get('speed_webp', 1) && !(int) $p->get('speed_gif', 1))
            || (!$admin && !\function_exists('fastcgi_finish_request') && !\function_exists('litespeed_finish_request'))) {
            return;
        }
        $tick = Tick::claim(MerTools::cacheBase() . '/mertools-img-sweep', 86400);
        if (!$tick) {
            return;
        }
        if (!$admin) {
            $this->plugin->finishResponse();
        }
        try {
            @set_time_limit(120);
            $this->imageOptimizer()->sweep();
        } catch (\Throwable $e) {
            // tried again the next day
        } finally {
            $tick->release();
        }
    }

    public function warmupOn(): bool
    {
        return $this->pageCacheOn() && (int) $this->plugin->params->get('speed_warm', 1) === 1;
    }

    /** Where the address of the site is kept when an administrator saves the settings (see siteBase()) */
    private static function siteFile(): string
    {
        return MerTools::cacheBase() . '/mertools-site.txt';
    }

    /** The settings were saved in the administrator: the site's address as the administrator reaches it. */
    public function rememberSite(): void
    {
        if (!$this->plugin->app()->isClient('administrator')) {
            return;
        }
        $base = Warmup::siteBase(Uri::root());
        if ($base !== null && @file_get_contents(self::siteFile()) !== $base) {
            @file_put_contents(self::siteFile(), $base, LOCK_EX);
        }
    }

    /** The address of the site for the warm-up (Warmup::siteBase()): never the Host header of a request. */
    public function warmupBase(): ?string
    {
        $gridbox = '';
        try {
            $db      = Factory::getContainer()->get(DatabaseInterface::class);
            $gridbox = (string) $db->setQuery($db->getQuery(true)->select($db->quoteName('sitemap_domain'))
                ->from($db->quoteName('#__gridbox_website')))->loadResult();
        } catch (\Throwable $e) {
            // no Gridbox, or an older one
        }

        return Warmup::siteBase((string) $this->plugin->app()->get('live_site', ''), $gridbox, (string) @file_get_contents(self::siteFile()));
    }

    /**
     * After the response, at most once a minute: pages of the sitemap that have no kept copy are asked
     * for as a guest, a few at a time, so that the first visitor finds them kept. Only where the response
     * is already closed (no visitor waits), never from a request of the warm-up itself, and only from a
     * request to the site's own address (warmupBase(); a request with another Host header starts nothing,
     * and the addresses fetched are always the site's). The list of addresses comes from the sitemap (read
     * again every 6 hours); an address is left alone for a TTL after it was asked for, whatever the answer
     * (a page that cannot be kept is not asked for again and again).
     */
    public function warmUp(): void
    {
        if (!$this->warmupOn() || !\function_exists('curl_init') || !$this->plugin->app()->isClient('site')) {
            return;
        }
        $agent = (string) $this->plugin->app()->getInput()->server->getString('HTTP_USER_AGENT', '');
        if (str_starts_with($agent, Warmup::AGENT)) {
            return;
        }
        $base = MerTools::cacheBase();
        $gate = $base . '/mertools-warm-tick';
        if (is_file($gate) && (int) @filemtime($gate) > time() - Warmup::INTERVAL) {
            return;
        }
        $site = $this->warmupBase();
        if ($site === null || strcasecmp((string) Uri::getInstance()->getHost(), (string) parse_url($site, PHP_URL_HOST)) !== 0) {
            return;
        }
        // one round at a time: the lock on the gate file is held for the whole round, a request that
        // finds it taken leaves (the date check alone would let two requests at the same moment both start)
        $first = !is_file($gate);
        $lock  = @fopen($gate, 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            return;
        }
        $now = time();
        clearstatcache(true, $gate);
        // the date checked again under the lock (another round may have just ended), unless this request
        // made the file: then its date is now, and the first round would wait a minute for nothing;
        // not where a visitor would wait for it
        if ((!$first && (int) @filemtime($gate) > $now - Warmup::INTERVAL) || !$this->plugin->finishResponse()) {
            fclose($lock);

            return;
        }
        @touch($gate);
        @set_time_limit(60);
        ignore_user_abort(true);
        try {
            $warm = new Warmup($base . '/mertools-warm.json');
            // one clock for the whole round, every request, redirect and second way included: the time
            // limit of PHP does not count the waiting for an answer on most servers
            $end = microtime(true) + 25.0;
            if ($warm->listDue($now)) {
                $urls = $this->warmupList($site, $warm, $now, $end + 15.0);
                // an empty answer (the sitemap is not there, a block) is tried again in a round, not in 6 hours
                $warm->setUrls($urls, $urls ? $now : $now - Warmup::LIST_TTL + 300);
                $warm->save();

                return;
            }
            $cache  = $this->pageCache();
            $ttl    = $this->cacheTtl();
            $fresh  = fn (string $url): bool => $cache->fresh($cache->key('page', $url), $ttl, microtime(true));
            $batch  = max(1, min(20, (int) $this->plugin->params->get('speed_warm_batch', 5)));
            $purged = $cache->purgedAt();
            foreach (Warmup::next($warm->urls(), $fresh, $warm->skips($now, $purged), $now, $batch) as $url) {
                if (microtime(true) > $end) {
                    break;
                }
                $warm->tried($url, $now, $ttl, $purged);
                // a page begun just before the end may take its usual 15 s, not more
                $this->warmupFetch($url, 15, 0, $site, $warm, $end + 15.0);
                $warm->note('page', $now, $url, $this->warmResult);
            }
            $warm->save();
        } catch (\Throwable $e) {
            // tried again in a minute
        } finally {
            fclose($lock);
        }
    }

    /**
     * The addresses of the sitemap of the site: from MerTools' own maps (no request needed, see
     * Sitemaps::currentLocs()), else over HTTP (an index is followed, up to 30 files of the site, each
     * once, until $deadline or until there are enough addresses).
     */
    private function warmupList(string $site, Warmup $warm, int $now, float $deadline): array
    {
        // up to date: built again here when a change made them old
        $urls  = $this->plugin->sitemaps()->currentLocs() ?? [];
        $from  = 'files';
        if (!$urls) {
            $from  = 'http';
            $files = [$site . '/sitemap.xml'];
            for ($i = 0; $i < \count($files) && $i < 30 && \count($urls) < Warmup::MAX_URLS && microtime(true) < $deadline; $i++) {
                $xml = $this->warmupFetch($files[$i], 20, 8388608, $site, $warm, $deadline);
                if ($xml === null) {
                    continue;
                }
                $found = Warmup::locs($xml);
                unset($xml);
                if ($found['index']) {
                    $files = array_values(array_unique(array_merge($files, array_filter($found['locs'], fn (string $loc) => Warmup::sameSite($loc, $site)))));
                } else {
                    $urls = array_merge($urls, $found['locs']);
                }
            }
        }
        $lines = array_filter(array_map('trim', preg_split('/\R/', (string) $this->plugin->params->get('speed_cache_exclude', '')) ?: []));
        $list  = Warmup::order($urls, $site, $lines);
        $warm->note('list', $now, $from === 'files' ? 'MerTools sitemap' : $site . '/sitemap.xml',
            $list ? 'ok: ' . \count($list) : ($from === 'files' ? 'no addresses' : $this->warmResult));

        return $list;
    }

    /**
     * A guest's GET of an address of the site: the body of a 200 (up to $max bytes; $max 0: the body is
     * not kept, a page is only asked for), else null. A redirect (a sitemap; never a page) is followed
     * only to an address of the site, checked before it is asked for, at most 3 times; the download stops
     * at $max bytes, not after it.
     *
     * Two ways to the site: 'direct' — this server itself, at the address it answers on (SERVER_ADDR),
     * with the site's name (a server often cannot reach its own public name: a firewall, the DNS, a proxy
     * such as Cloudflare in front); 'public' — the public name as anybody resolves it. The way that worked
     * last is tried first, the other one when it fails to connect or is refused.
     *
     * Each request waits at most $timeout seconds, and all of them (redirects, the second way) end by
     * $deadline (microtime).
     */
    private function warmupFetch(string $url, int $timeout, int $max, string $site, Warmup $warm, float $deadline): ?string
    {
        $routes = $warm->route() === 'public' ? ['public', 'direct'] : ['direct', 'public'];
        $tried  = [];
        foreach ($routes as $route) {
            $resolve = $route === 'direct' ? $this->warmupResolve($site) : null;
            if ($route === 'direct' && $resolve === null) {
                continue;
            }
            $answer = $this->warmupGet($url, $timeout, $max, $site, $resolve, $deadline);
            $tried[] = $route . ' ' . $this->warmResult;
            if ($answer['reached']) {
                $warm->setRoute($route);
                // the way that failed first stays readable ("direct curl 7: …; public ok")
                if (\count($tried) > 1) {
                    $this->warmResult = implode('; ', $tried);
                }

                return $answer['body'];
            }
        }
        $this->warmResult = implode('; ', $tried);

        return null;
    }

    /** The CURLOPT_RESOLVE line that sends the site's name to this server, or null (no address known) */
    private function warmupResolve(string $site): ?string
    {
        $addr = (string) $this->plugin->app()->getInput()->server->getString('SERVER_ADDR', '');
        if (filter_var($addr, FILTER_VALIDATE_IP) === false) {
            return null;
        }
        $host = (string) parse_url($site, PHP_URL_HOST);
        $port = (int) (parse_url($site, PHP_URL_PORT) ?: (strtolower((string) parse_url($site, PHP_URL_SCHEME)) === 'http' ? 80 : 443));

        return Warmup::resolveLine($host, $port, $addr);
    }

    /**
     * One way (see warmupFetch()). 'reached': the site answered as it should (2xx, 3xx or 404); a failed
     * connection, a refusal (403, 5xx…) means: try the other way.
     *
     * @return array{reached: bool, body: ?string}
     */
    private function warmupGet(string $url, int $timeout, int $max, string $site, ?string $resolve, float $deadline): array
    {
        for ($hop = 0; $hop <= 3; $hop++) {
            if (!Warmup::sameSite($url, $site)) {
                $this->warmResult = 'redirect outside the site';

                return ['reached' => true, 'body' => null];
            }
            $left = (int) floor($deadline - microtime(true));
            if ($left < 1) {
                // not an answer of the site: the way that worked is not changed by it
                $this->warmResult = 'out of time';

                return ['reached' => false, 'body' => null];
            }
            $body = '';
            $over = false;
            $ch   = curl_init($url);
            $opts = [
                CURLOPT_TIMEOUT        => min($timeout, $left), CURLOPT_CONNECTTIMEOUT => min(5, $left), CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_USERAGENT      => Warmup::AGENT . '/' . MerTools::VERSION, CURLOPT_ENCODING => '', CURLOPT_HTTPHEADER => ['Accept: text/html,application/xml'],
                CURLOPT_WRITEFUNCTION  => static function ($ch, string $chunk) use (&$body, &$over, $max): int {
                    if ($max > 0) {
                        if (\strlen($body) + \strlen($chunk) > $max) {
                            $over = true;

                            // a length other than the chunk's ends the transfer
                            return 0;
                        }
                        $body .= $chunk;
                    }

                    return \strlen($chunk);
                },
            ];
            if ($resolve !== null) {
                // this server itself: its certificate may be one only the proxy in front trusts (Cloudflare's
                // origin certificate); the address is the server's own, not one from the network
                $opts[CURLOPT_RESOLVE]        = [$resolve];
                $opts[CURLOPT_SSL_VERIFYPEER] = false;
                $opts[CURLOPT_SSL_VERIFYHOST] = 0;
            }
            curl_setopt_array($ch, $opts);
            $done  = curl_exec($ch) !== false;
            $code  = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $next  = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
            $error = $done || $over ? '' : 'curl ' . curl_errno($ch) . ': ' . curl_error($ch);
            unset($ch);
            if ($error !== '') {
                $this->warmResult = $error;

                return ['reached' => false, 'body' => null];
            }
            if ($max > 0 && $code >= 300 && $code < 400 && $next !== '') {
                $url = $next;
                continue;
            }
            $this->warmResult = $code === 200 && !$over ? 'ok' : ($over ? 'too large' : 'HTTP ' . $code);

            return ['reached' => Warmup::reached($code), 'body' => $code === 200 && !$over && $max > 0 ? $body : null];
        }
        $this->warmResult = 'too many redirects';

        return ['reached' => true, 'body' => null];
    }

    /**
     * A request of the warm-up is not a visit: Gridbox counted it in the hits of the page (it does on
     * every view, with no way to say no), the count is taken back.
     */
    public function uncountWarmup(): void
    {
        $app   = $this->plugin->app();
        $input = $app->getInput();
        if (!$app->isClient('site') || !str_starts_with((string) $input->server->getString('HTTP_USER_AGENT', ''), Warmup::AGENT)
            || $input->getCmd('option') !== 'com_gridbox' || $input->getCmd('view') !== 'page' || (int) http_response_code() !== 200) {
            return;
        }
        $id = $input->getInt('id', 0);
        if ($id <= 0) {
            return;
        }
        try {
            $db = Factory::getContainer()->get(DatabaseInterface::class);
            $db->setQuery('UPDATE ' . $db->quoteName('#__gridbox_pages') . ' SET ' . $db->quoteName('hits') . ' = ' . $db->quoteName('hits')
                . ' - 1 WHERE ' . $db->quoteName('id') . ' = ' . $id . ' AND ' . $db->quoteName('hits') . ' > 0')->execute();
        } catch (\Throwable $e) {
        }
    }

    /** Pages kept by MerTools and by Joomla's page cache are emptied (they would offer old pictures). */
    public function purgeKeptPages(): void
    {
        if ($this->pageCacheOn() || $this->dataCacheOn()) {
            $this->pageCache()->purge();
        }
        MerTools::cleanPageCache();
    }

    public function pageCache(): PageCache
    {
        return new PageCache(MerTools::cacheBase() . '/' . PageCache::DIR);
    }

    public function cacheTtl(): int
    {
        return max(5, min(1440, (int) $this->plugin->params->get('speed_cache_ttl', 240))) * 60;
    }

    /** The site's default language (Joomla's own choice for a visitor nothing else decides for). */
    private function defaultLanguage(): string
    {
        return (string) ComponentHelper::getParams('com_languages')->get('site', $this->plugin->app()->get('language', 'en-GB'));
    }

    /**
     * Does a plugin keep this page out of a page cache, as it would out of Joomla's own (a "pagecache"
     * plugin, or a tool of the page such as Joomla's accessibility checker)? The same questions Joomla's
     * page cache asks: onPageCacheSetCaching (false: no cache for this request) and, before a page is
     * kept ($keep), onPageCacheIsExcluded (true: not this page).
     */
    private function cacheRefused(bool $keep): bool
    {
        try {
            $dispatcher = $this->plugin->app()->getDispatcher();
            PluginHelper::importPlugin('pagecache', null, true, $dispatcher);
            $caching = $dispatcher->dispatch('onPageCacheSetCaching', new SetCachingEvent('onPageCacheSetCaching'))->getArgument('result', []);
            if (\in_array(false, (array) $caching, true)) {
                return true;
            }

            return $keep && \in_array(true, (array) $dispatcher->dispatch('onPageCacheIsExcluded', new IsExcludedEvent('onPageCacheIsExcluded'))
                ->getArgument('result', []), true);
        } catch (\Throwable $e) {
            // unsure: not kept, not served
            return true;
        }
    }

    /**
     * A request that changes what pages show (a save in Joomla or in the Gridbox editor, an order, a
     * comment): the kept pages go once it has finished — Gridbox ends its requests with exit, so after
     * the response, at shutdown, and only then (emptied earlier, a guest could keep the old page again).
     */
    public function purgeOnChange(): void
    {
        if (!$this->pageCacheOn() && !$this->dataCacheOn()) {
            return;
        }
        $app    = $this->plugin->app();
        $input  = $app->getInput();
        $user   = $app->getIdentity();
        $guest  = !$user || $user->guest;
        $method = strtoupper((string) $input->getMethod());
        if (!PageCache::changes($method, $guest, (string) $input->getCmd('option', ''), (string) $input->getString('task', ''))) {
            return;
        }
        $cache  = $this->pageCache();
        $finish = fn () => $this->plugin->finishResponse();
        register_shutdown_function(static function () use ($cache, $guest, $method, $finish): void {
            try {
                // anybody can send the address of an order or payment step: for a guest it counts only
                // when Gridbox answered as it does to a real one (a POST answered 2xx/3xx, or a 302/303
                // redirect on — a 301 is the SEF plugin's, a 404 nothing done)
                $soon = false;
                if ($guest) {
                    $code = (int) http_response_code();
                    $real = $method === 'POST' ? ($code >= 200 && $code < 400) : ($code === 302 || $code === 303);
                    if (!$real) {
                        return;
                    }
                    // a second order within 20 s still counts (the stock it changed must not wait for the
                    // end of the TTL): only the removal of the files waits, a loop of such requests must
                    // not make the server delete files all the time (they go with the next one or the
                    // hourly tidy-up, they are never served again)
                    $soon = $cache->purgedAt() > microtime(true) - 20;
                }
                // the time first (nothing older is served from now on); the files after the visitor has
                // the answer
                $cache->purge(false);
                if ($soon) {
                    return;
                }
                $finish();
                $cache->removePurged();
            } catch (\Throwable $e) {
            }
        });
    }

    /** Guests: a kept page or Gridbox data answer is sent at once; otherwise noted to be kept. */
    public function servePageCache(): void
    {
        $app   = $this->plugin->app();
        $input = $app->getInput();
        $user  = $app->getIdentity();
        if (($user && !$user->guest) || (!$this->pageCacheOn() && !$this->dataCacheOn())) {
            return;
        }
        // a visitor with a cart, a wishlist, an own currency…: their pages and Gridbox's answers (prices in
        // that currency) are their own, never kept and never served from what others got
        $lines = fn (string $s) => array_filter(array_map('trim', preg_split('/\R/', $s) ?: []));
        if (PageCache::hasCookie($_COOKIE, array_merge(PageCache::SKIP_COOKIES, $lines((string) $this->plugin->params->get('speed_cache_cookies', ''))))) {
            return;
        }
        $method = strtoupper((string) $input->getMethod());
        $kind   = PageCache::dataRequest((string) $input->getCmd('option', ''), (string) $input->getString('task', ''), (string) $input->getString('module', ''));
        if ($kind !== null) {
            // Gridbox asks for its texts by POST too; nothing is posted that changes the answer
            if ($this->dataCacheOn() && ($method === 'GET' || $method === 'HEAD' || ($method === 'POST' && $kind === 'language'))) {
                $this->gridboxData($kind);
            }

            return;
        }
        if (!$this->pageCacheOn() || !\in_array($method, ['GET', 'HEAD'], true) || $app->getMessageQueue()
            || $input->getCmd('format', 'html') !== 'html' || $input->getCmd('tmpl', '') !== '' || $this->plugin->inBuilder()) {
            return;
        }
        // the Markdown version of a page (AI Markdown) and addresses with parameters (search, filters)
        $server = $input->server;
        if (stripos((string) $server->getString('HTTP_ACCEPT', ''), 'text/markdown') !== false || $input->get('output', '', 'cmd') !== ''
            || $input->get('markdown', '', 'cmd') !== '' || PageCache::cleanQuery((string) $server->getRaw('QUERY_STRING', '')) !== '') {
            return;
        }
        $uri  = Uri::getInstance();
        $path = (string) $uri->getPath();
        foreach ($lines((string) $this->plugin->params->get('speed_cache_exclude', '')) as $part) {
            if (stripos($path, $part) !== false) {
                return;
            }
        }
        // right after an order: the thank-you page shows this visitor's order (once, from the session)
        try {
            $session = $app->getSession();
            foreach (PageCache::SKIP_SESSION as $name) {
                if ($session->has($name)) {
                    return;
                }
            }
        } catch (\Throwable $e) {
            return;
        }
        if ($this->cacheRefused(false)) {
            return;
        }

        $url   = $uri->toString(['scheme', 'host', 'port', 'path']);
        $cache = $this->pageCache();
        $key   = $cache->key('page', PageCache::pageAddress($url, (string) $app->getLanguage()->getTag(), $this->defaultLanguage()));
        $entry = null;
        try {
            $entry = $cache->read($key, $this->cacheTtl(), microtime(true));
        } catch (\Throwable $e) {
        }
        $viewed = $input->cookie->get('gridbox_viewed_products', [], 'array');
        if ($entry) {
            // "Recently viewed products" of this visitor would differ from the kept one
            if (!empty($entry['meta']['viewed']) && PageCache::viewedOthers($viewed, (int) $entry['meta']['viewed'])) {
                return;
            }
            $this->sendPage($entry);
        }
        $this->pageToStore = ['key' => $key, 'url' => $url, 'started' => (float) $server->getFloat('REQUEST_TIME_FLOAT', microtime(true))];
    }

    /** Send a kept page with this visitor's token and nonce, as Joomla would have sent it, and stop. */
    private function sendPage(array $entry): void
    {
        $app  = $this->plugin->app();
        $meta = $entry['meta'];
        $html = PageCache::forServe($entry['body'], (string) $app->getFormToken(), $app->get('csp_nonce'));

        // what Gridbox does on a page view: the "recently viewed" cookie and the hit counter
        if (!empty($meta['viewed'])) {
            $options = ['expires' => time() + 604800, 'path' => $app->get('cookie_path', '/') ?: '/', 'domain' => (string) $app->get('cookie_domain', ''),
                'secure' => $app->isSSLConnection(), 'httponly' => true, 'samesite' => 'Lax'];
            setcookie('gridbox_viewed_products[0]', (string) (int) $meta['viewed'], $options);
        }
        // (not for the warm-up of the page cache: not a visit)
        if (!empty($meta['page']) && !str_starts_with((string) $app->getInput()->server->getString('HTTP_USER_AGENT', ''), Warmup::AGENT)) {
            try {
                $db = Factory::getContainer()->get(DatabaseInterface::class);
                $db->setQuery('UPDATE ' . $db->quoteName('#__gridbox_pages') . ' SET ' . $db->quoteName('hits') . ' = ' . $db->quoteName('hits')
                    . ' + 1 WHERE ' . $db->quoteName('id') . ' = ' . (int) $meta['page'])->execute();
            } catch (\Throwable $e) {
            }
        }

        $app->setHeader('Content-Type', (string) ($meta['type'] ?? 'text/html; charset=utf-8'), true);
        foreach ((array) ($meta['headers'] ?? []) as $header) {
            if (\is_array($header) && \count($header) === 2) {
                $app->setHeader((string) $header[0], (string) $header[1]);
            }
        }
        $app->setHeader('Expires', 'Wed, 17 Aug 2005 00:00:00 GMT', true);
        $app->setHeader('Last-Modified', gmdate('D, d M Y H:i:s', (int) $meta['time']) . ' GMT', true);
        $app->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, post-check=0, pre-check=0', true);
        $app->setHeader('Pragma', 'no-cache', true);
        $app->setHeader('X-MerTools-Cache', 'HIT', true);
        // a kept page does not pass through onAfterRender: the headers of the hygiene tab are set here
        $this->plugin->hygiene()->headers(true);
        // the no-store above stays (Joomla would add a bare no-cache to an uncachable answer)
        $app->allowCache(true);
        $app->setBody($html);
        echo $app->toString((bool) $app->get('gzip'));
        // a kept page ends the request here, onAfterRespond never comes: the warm-up has its turn now, and the
        // encryption of customers' data, which must not wait for a page that is not kept
        $this->warmUp();
        $this->plugin->vault()->tick();
        $app->close();
    }

    /**
     * Gridbox's page items or texts: the kept answer at once, else Gridbox answers (and ends with exit)
     * and its answer is kept on the way out, if complete.
     */
    private function gridboxData(string $kind): void
    {
        $app     = $this->plugin->app();
        $server  = $app->getInput()->server;
        $address = Uri::getInstance()->toString(['scheme', 'host', 'port', 'path']) . '?' . (string) $server->getRaw('QUERY_STRING', '')
            . '|' . $app->getLanguage()->getTag();
        $cache   = $this->pageCache();
        $key     = $cache->key('data', $address);
        try {
            $entry = $cache->read($key, $this->cacheTtl(), microtime(true));
        } catch (\Throwable $e) {
            $entry = null;
        }
        if ($entry) {
            header('Content-Type: text/javascript; charset=UTF-8');
            header('X-MerTools-Cache: HIT');
            echo $entry['body'];
            $app->close();
        }

        $started = (float) $server->getFloat('REQUEST_TIME_FLOAT', microtime(true));
        $session = (string) $app->getSession()->getName();
        $ttl     = $this->cacheTtl();
        $max     = max(100, min(100000, (int) $this->plugin->params->get('speed_cache_max', 5000)));
        $buffer  = '';
        ob_start(static function (string $chunk, int $phase) use (&$buffer, $cache, $key, $kind, $started, $session, $ttl, $max): string {
            $buffer .= $chunk;
            if ($phase & PHP_OUTPUT_HANDLER_FINAL) {
                try {
                    // an answer that set a cookie (other than the session) may belong to this visitor
                    if (http_response_code() === 200 && PageCache::validData($kind, $buffer) && PageCache::cookieCheck(headers_list(), $session) === 0
                        && $cache->write($key, ['kind' => 'data', 'time' => microtime(true)], $buffer, $started) && random_int(1, 32) === 1) {
                        // the address of these answers carries a free part (the time of the last change): a
                        // flood of made-up addresses must not fill the disk before the hourly tidy-up
                        $cache->prune($ttl, $max, microtime(true));
                    }
                } catch (\Throwable $e) {
                }
            }

            return $chunk;
        });
    }

    /**
     * After the page has been sent: keep it, if it qualified and nothing in the answer speaks against it.
     *
     * @param int      $code    the response code, as sent
     * @param string[] $headers headers_list(), as sent
     */
    public function storePage(int $code, array $headers): void
    {
        $store             = $this->pageToStore;
        $this->pageToStore = null;
        if (!$store || empty($store['ok']) || $code !== 200) {
            return;
        }
        $app    = $this->plugin->app();
        $viewed = PageCache::cookieCheck($headers, (string) $app->getSession()->getName());
        $body   = (string) ($store['body'] ?? '');
        if ($viewed === null || !PageCache::storable($body) || !PageCache::shared($headers) || $this->cacheRefused(true)) {
            return;
        }
        $input = $app->getInput();
        $page  = $input->getCmd('option') === 'com_gridbox' && $input->getCmd('view') === 'page' ? $input->getInt('id', 0) : 0;
        $meta  = ['kind' => 'page', 'time' => microtime(true), 'url' => $store['url'], 'type' => PageCache::contentType($headers),
            'headers' => PageCache::replayHeaders($headers), 'viewed' => $viewed, 'page' => $page];
        try {
            $this->pageCache()->write($store['key'], $meta, PageCache::forStore($body, (string) $app->getFormToken(), $app->get('csp_nonce')), $store['started']);
        } catch (\Throwable $e) {
        }
    }

    /** Once an hour (after a page was sent): expired entries go, and the oldest above the limit. */
    public function prunePageCache(): void
    {
        $tick = Tick::claim(MerTools::cacheBase() . '/mertools-pcache-tick', 3600);
        if (!$tick) {
            return;
        }
        try {
            $this->pageCache()->prune($this->cacheTtl(), max(100, min(100000, (int) $this->plugin->params->get('speed_cache_max', 5000))), microtime(true));
        } catch (\Throwable $e) {
        } finally {
            $tick->release();
        }
    }

    /**
     * The top-bar button: the pages kept by MerTools, then every group of Joomla's cache, as
     * System → Clear Cache does it (Joomla's own model, so plugins that listen to onAfterPurge
     * hear of it too). Returns the figures for the message.
     */
    public function clearAllCaches(): array
    {
        $pages = 0;
        try {
            $kept  = $this->pageCache();
            $stats = $kept->stats(86400 * 366, microtime(true));
            $pages = (int) $stats['pages'] + (int) $stats['data'];
            $kept->purge();
        } catch (\Throwable $e) {
            // nothing kept yet
        }
        $model = $this->plugin->app()->bootComponent('com_cache')->getMVCFactory()
            ->createModel('Cache', 'Administrator', ['ignore_request' => true]);
        $groups = [];
        $size   = 0;
        foreach ((array) $model->getCache()->getAll() as $item) {
            $groups[] = (string) $item->group;
            $size    += (int) ($item->size ?? 0);
        }
        $errors = $groups ? $model->cleanlist($groups) : [];
        $done   = \count($groups) - \count($errors);
        $text   = Text::sprintf('PLG_SYSTEM_MERTOOLS_HEADER_CLEARED', $done, HTMLHelper::_('number.bytes', $size));
        if ($pages > 0) {
            $text .= ' ' . Text::sprintf('PLG_SYSTEM_MERTOOLS_HEADER_CLEARED_PAGES', $pages);
        }
        if ($errors) {
            $text .= ' ' . Text::sprintf('PLG_SYSTEM_MERTOOLS_HEADER_NOT_CLEARED', implode(', ', $errors));
        }

        return ['groups' => $done, 'size' => $size, 'pages' => $pages, 'errors' => $errors, 'message' => $text];
    }

    /**
     * The clear-cache button in the top bar of the administrator: a module of the "status" position
     * added to the list (its content ready, so no module is booted), first in the bar. Being a
     * module, Atum also puts it in its "more" menu when the bar is too narrow.
     */
    public function headerButton($event): void
    {
        $app = $this->plugin->app();
        if (!$app->isClient('administrator') || !(int) $this->plugin->params->get('admin_cache_button', 1)
            || $app->getInput()->getCmd('tmpl', '') === 'component') {
            return;
        }
        $user = $app->getIdentity();
        $document = $app->getDocument();
        if (!$user || $user->guest || !$user->authorise('core.manage', 'com_cache') || !$document || $document->getType() !== 'html') {
            return;
        }
        $this->plugin->loadLanguage();
        try {
            $document->addScriptOptions('plg_system_mertools.header', [
                'url'   => Uri::base(true) . '/index.php?mertools_action=cache_clear_all',
                'token' => Session::getFormToken(),
                'error' => Text::_('PLG_SYSTEM_MERTOOLS_HEADER_ERROR'),
            ]);
            $document->getWebAssetManager()->registerAndUseScript('plg_system_mertools.header', 'plg_system_mertools/mertools-header.js', [], ['defer' => true]);
        } catch (\Throwable $e) {
            return;
        }
        $title  = htmlspecialchars(Text::_('PLG_SYSTEM_MERTOOLS_HEADER_TITLE'), ENT_QUOTES, 'UTF-8');
        $label  = htmlspecialchars(Text::_('PLG_SYSTEM_MERTOOLS_HEADER_LABEL'), ENT_QUOTES, 'UTF-8');
        $module = (object) [
            'id'              => -84101,
            'title'           => 'MerTools',
            'module'          => 'mod_mertools_header',
            'position'        => 'status',
            'content'         => '<button type="button" class="header-item-content" data-mertools-clear-cache title="' . $title . '">'
                . '<div class="header-item-icon"><span class="icon-trash" aria-hidden="true"></span></div>'
                . '<div class="header-item-text">' . $label . '</div></button>',
            'contentRendered' => true,
            'showtitle'       => 0,
            'params'          => '{}',
            'menuid'          => 0,
        ];
        $modules = $event->getArgument('modules', []);
        $modules = \is_array($modules) ? array_values($modules) : [];
        $at      = \count($modules);
        foreach ($modules as $i => $existing) {
            if (strtolower((string) ($existing->position ?? '')) === 'status') {
                $at = $i;
                break;
            }
        }
        array_splice($modules, $at, 0, [$module]);
        $event->setArgument('modules', $modules);
    }

    /** The page speed panel: list, keep a measurement (summary from the browser), baseline, delete. */
    public function handleSpeedAction(string $action): void
    {
        $input = $this->plugin->app()->getInput();
        $speed = new Speed(Factory::getContainer()->get(DatabaseInterface::class));
        try {
            if ($action === 'speed_save') {
                $data = json_decode((string) $input->post->get('data', '', 'raw'), true);
                $m    = \is_array($data) ? Speed::clean($data) : null;
                if (!$m) {
                    $this->plugin->sendJson(['success' => false, 'message' => Text::_('PLG_SYSTEM_MERTOOLS_SPEED_BAD_RESULT')]);
                }
                $defaults = ['url_collapse_slashes' => 1, 'notfound_redirect' => 0, 'layout_clip_x' => 1, 'shop_option_links' => 1,
                    'cart_enabled' => 1, 'tel_enabled' => 1, 'dark_enabled' => 0, 'speed_show' => 1, 'speed_images' => 1, 'speed_mainphoto' => 1, 'speed_slideimg' => 1,
                    'speed_video' => 1, 'speed_video_phone' => 'none', 'speed_video_cover' => 1, 'speed_youtube' => 1, 'speed_vimeo' => 1, 'speed_fonts' => 1, 'speed_scripts' => 0, 'speed_cache' => 0, 'speed_cache_data' => 1,
                    'speed_icons' => 1, 'speed_webp' => 1, 'speed_avif' => 0, 'speed_jxl' => 0, 'speed_gif' => 1, 'speed_popups' => 1, 'layout_post_rows' => 1, 'tabs_accordion' => 1, 'db_indexes' => 1, 'layout_menu_fit' => 0];
                $speed->save($m, MerTools::VERSION, Speed::enabledTools($this->plugin->params->toArray(), $defaults), time());
            } elseif ($action === 'speed_baseline') {
                $speed->setBaseline($input->post->getInt('id', 0));
            } elseif ($action === 'speed_delete') {
                $speed->delete($input->post->getInt('id', 0));
            }
            $this->plugin->sendJson(['success' => true, 'rows' => $speed->all()]);
        } catch (\Throwable $e) {
            $this->plugin->sendJson(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /** The page inside Gridbox's editor: its background videos fill their sections as on the site. */
    public function editorVideoCover(): void
    {
        $app   = $this->plugin->app();
        $input = $app->getInput();
        if ($input->getCmd('option') === 'com_gridbox' && $input->getCmd('view') === 'gridbox' && (int) $this->plugin->params->get('speed_video_cover', 1)) {
            $app->setBody(Speedup::videoCover((string) $app->getBody(), (string) $app->get('csp_nonce', ''), true));
        }
    }

    /** The faster-first-view tools that are switched on, applied to the finished page. */
    public function speedup(string $html): string
    {
        $p          = $this->plugin->params;
        $bgVariants = [];
        try {
            $app   = $this->plugin->app();
            $site  = Uri::getInstance()->toString(['scheme', 'host', 'port']);
            // the nonce of Joomla's Content Security Policy, when it uses them: on every script and style added here
            $nonce = (string) $app->get('csp_nonce', '');
            if ((int) $p->get('speed_fonts', 1)) {
                $fonts = new GoogleFonts(JPATH_ROOT, Uri::root(true), static function (string $url, string $agent, int $timeout): ?string {
                    try {
                        $r = HttpFactory::getHttp()->get($url, ['User-Agent' => $agent], $timeout);

                        return $r->getStatusCode() === 200 ? (string) $r->getBody() : null;
                    } catch (\Throwable) {
                        return null;
                    }
                }, microtime(true) + 10.0);
                $html  = $fonts->page($html);
                if ($fonts->pending) {
                    $this->pageToStore = null;
                }
            }
            if ((int) $p->get('speed_show', 1)) {
                $html = Speedup::showAtOnce($html);
            }
            if ((int) $p->get('speed_icons', 1)) {
                $html = Speedup::iconStyles($html, $nonce);
            }
            if ((int) $p->get('speed_images', 1)) {
                $sizes  = new ImageSize(JPATH_ROOT, $site, Uri::root(true), MerTools::cacheBase() . '/mertools-image-sizes.json');
                $webp   = (int) $p->get('speed_webp', 1) === 1;
                $gif    = (int) $p->get('speed_gif', 1) === 1;
                $copies = null;
                $images = ($webp || $gif) && ImageOptimizer::supported() ? $this->imageOptimizer() : null;
                // pictures get public copies only from pages a guest sees: one shown only behind a login is never copied
                $user   = $app->getIdentity();
                $guest  = !$user || $user->guest;
                if ($images) {
                    // only what is switched on is looked up (and queued)
                    // $newer: the picture can be in a <picture>, so it asks for the newer formats too
                    $copies = function (string $url, bool $newer = true) use ($images, $webp, $gif, $guest): ?array {
                        $isGif = (bool) preg_match('#\.gif(?:[?\#]|$)#i', $url);
                        if ($isGif ? !$gif : !$webp) {
                            return null;
                        }

                        return $images->lookup($url, $guest, $newer);
                    };
                }
                $html = Speedup::images($html, $site, fn (string $url) => $sizes->get($url), $copies, true, $gif, $nonce);
                $html = Speedup::headerBackgrounds($html);
                if ($copies && $webp) {
                    $html = Speedup::backgrounds($html, $site, $copies, $bgVariants, $nonce);
                }
                $sizes->save();
                $images?->save();
            }
            if ((int) $p->get('speed_mainphoto', 1)) {
                [$html, $photo] = Speedup::mainPhoto($html);
                if ($photo) {
                    $html = Speedup::preloadImage($html, $photo, $bgVariants[$photo] ?? []);
                }
            }
            if ((int) $p->get('speed_slideimg', 1) && stripos($html, 'ba-item-product-slideshow') !== false) {
                $this->plugin->loadLanguage();
                $html = Speedup::slideImages($html, Speedup::productName($html), Text::_('PLG_SYSTEM_MERTOOLS_SLIDE_IMG_ALT_MORE'), $bgVariants, $nonce);
            }
            if ((int) $p->get('speed_video', 1)) {
                $image = trim((string) $p->get('speed_video_phone_image', ''));
                if ($image !== '') {
                    $image = HTMLHelper::cleanImageURL($image)->url;
                    $image = preg_match('#^(https?:)?//#i', $image) ? $image : Uri::root(true) . '/' . ltrim($image, '/');
                }
                $html = Speedup::delayVideoBackground($html, (int) $p->get('speed_video_delay', 3), (string) $p->get('speed_video_phone', 'none'),
                    (int) $p->get('speed_video_phone_width', 768), $image, (string) $p->get('speed_video_phone_color', '#1a1a1a'), $nonce);
            }
            if ((int) $p->get('speed_video_cover', 1)) {
                $html = Speedup::videoCover($html, $nonce);
            }
            if ((int) $p->get('speed_youtube', 1) && stripos($html, '/embed/') !== false) {
                $this->plugin->loadLanguage();
                $html = Speedup::youtubeFacade($html, Text::_('PLG_SYSTEM_MERTOOLS_SPEED_YOUTUBE_PLAY'), $nonce);
            }
            if ((int) $p->get('speed_youtube', 1)) {
                $html = Speedup::youtubeLazyPlay($html, $nonce);
            }
            if ((int) $p->get('speed_vimeo', 1) && stripos($html, 'player.vimeo.com/video/') !== false) {
                $this->plugin->loadLanguage();
                $thumbs = new VimeoThumbs(MerTools::cacheBase() . '/mertools-vimeo.json', static function (string $url): ?string {
                    try {
                        $r = HttpFactory::getHttp()->get($url, ['User-Agent' => 'MerTools'], 3);

                        return $r->getStatusCode() === 200 ? (string) $r->getBody() : null;
                    } catch (\Throwable) {
                        return null;
                    }
                }, time());
                $html = Speedup::videoFacade($html, Text::_('PLG_SYSTEM_MERTOOLS_SPEED_VIMEO_PLAY'), $nonce, false, [$thumbs, 'get']);
                $thumbs->save();
            }
            if ((int) $p->get('speed_popups', 1)) {
                $html = Speedup::delayPopups($html, $nonce);
            }
            if ((int) $p->get('speed_scripts', 0)) {
                $lines = fn (string $s) => preg_split('/\R/', $s) ?: [];
                $html  = Speedup::delayScripts($html, $lines((string) $p->get('speed_scripts_list', self::SCRIPT_PATTERNS)),
                    $lines((string) $p->get('speed_scripts_keep', 'cookieconsent' . "\n" . 'cookie-consent')), (int) $p->get('speed_scripts_timeout', 0), $nonce);
            }
        } catch (\Throwable $e) {
            // a page is never broken by a speed-up: shown as Gridbox made it
        }

        return $html;
    }

    /**
     * The newer formats for the panel: format => ['on' => switched on, 'via' => the way this server
     * makes it ('' none; "-opaque": not for pictures with transparency), 'finish' => the work can run
     * after the response].
     */
    private function newerFormats(): array
    {
        $p   = $this->plugin->params;
        $via = ImageFormats::encoders(MerTools::cacheBase());
        $out = [];
        foreach (array_keys(ImageFormats::TYPES) as $format) {
            $out[$format] = ['on' => (bool) (int) $p->get('speed_' . $format, 0), 'via' => $via[$format] ?? '', 'finish' => self::canFinish()];
        }

        return $out;
    }

    /** The panels of lighter pictures (figures, make now, remove) and of kept pages (figures, empty). */
    public function handleAction(string $action): void
    {
        if (str_starts_with($action, 'img_')) {
            try {
                $this->imageSweep(true);
                if ($action === 'img_stats') {
                    // the panel opened: what this server can make is tried again
                    ImageFormats::encoders(MerTools::cacheBase(), true);
                }
                $images = $this->imageOptimizer();
                if ($action === 'img_run') {
                    if (!ImageOptimizer::supported()) {
                        $this->plugin->sendJson(['success' => false, 'message' => Text::_('PLG_SYSTEM_MERTOOLS_IMG_UI_NO_GD')]);
                    }
                    @set_time_limit(60);
                    if ($images->work(20.0) > 0) {
                        $this->purgeKeptPages();
                    }
                } elseif ($action === 'img_clear') {
                    $images->clear();
                    // kept pages point at the removed copies
                    $this->purgeKeptPages();
                    $images = $this->imageOptimizer();
                }
                $this->plugin->sendJson(['success' => true, 'stats' => $images->stats() + ['supported' => ImageOptimizer::supported(), 'newer' => $this->newerFormats()]]);
            } catch (\Throwable $e) {
                $this->plugin->sendJson(['success' => false, 'message' => $e->getMessage()]);
            }
        }
        if (str_starts_with($action, 'pcache_')) {
            try {
                $cache = $this->pageCache();
                if ($action === 'pcache_clear') {
                    $cache->purge();
                }
                $warm = $this->warmupOn() ? (new Warmup(MerTools::cacheBase() . '/mertools-warm.json'))->status() : null;
                $this->plugin->sendJson(['success' => true, 'stats' => $cache->stats($this->cacheTtl(), microtime(true)) + ['warm' => $warm]]);
            } catch (\Throwable $e) {
                $this->plugin->sendJson(['success' => false, 'message' => $e->getMessage()]);
            }
        }
    }
}
