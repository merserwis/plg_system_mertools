<?php

/**
 * @package     Merserwis.Plugin
 * @subpackage  System.mertools
 *
 * The currency of the Gridbox store (symbol, its position, separators, decimals), as Gridbox's own
 * StoreHelper takes it: the default currency of store.currencies.list. Only stores set up before
 * Gridbox had several currencies still have the single store.currency (merserwis.pl has the list only).
 * Gridbox 3 keeps the list in a table of its own (#__gridbox_store_currencies, copied from the settings
 * once) and its automatic rates in service currency_settings: load() gives the settings with them.
 */

namespace Merserwis\Plugin\System\MerTools\Tool;

\defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;

final class StoreCurrency
{
    public const DEFAULT = ['symbol' => '', 'position' => '', 'thousand' => ' ', 'separator' => ',', 'decimals' => 2];

    /**
     * The settings of Gridbox's store (#__gridbox_api, service "store") as an array; on Gridbox 3 with its
     * currencies (the published ones, in their order) and the automatic rates of its own place.
     */
    public static function load(DatabaseInterface $db): array
    {
        // once a request: the store's settings change only when Gridbox saves them
        static $loaded = null;

        return $loaded ??= self::read($db);
    }

    private static function read(DatabaseInterface $db): array
    {
        $store = json_decode((string) $db->setQuery('SELECT ' . $db->quoteName('key') . ' FROM ' . $db->quoteName('#__gridbox_api')
            . ' WHERE service = ' . $db->quote('store'))->loadResult(), true);
        try {
            $rows     = $db->setQuery('SELECT * FROM ' . $db->quoteName('#__gridbox_store_currencies') . ' WHERE published = 1 ORDER BY order_list, id')->loadAssocList();
            $settings = json_decode((string) $db->setQuery('SELECT ' . $db->quoteName('key') . ' FROM ' . $db->quoteName('#__gridbox_api')
                . ' WHERE service = ' . $db->quote('currency_settings'))->loadResult(), true);
        } catch (\Throwable $e) {
            // Gridbox 2: no such table
            $rows = $settings = null;
        }

        return self::overlay(\is_array($store) ? $store : [], (array) $rows, \is_array($settings) ? $settings : null);
    }

    /** The store's settings with Gridbox 3's currencies, when it has them (before its first copy: the settings' own). */
    public static function overlay(array $store, array $rows, ?array $settings): array
    {
        if ($rows) {
            $store['currencies']['list'] = array_values($rows);
            $store['currencies']['auto'] = !empty($settings['auto']);
        }

        return $store;
    }

    /** From the store settings Gridbox keeps (the JSON of #__gridbox_api, service "store", or load()). */
    public static function from(string|array $json): array
    {
        $store    = json_decode(\is_array($json) ? (string) json_encode($json) : $json);
        $currency = null;
        $list     = \is_object($store) && \is_object($store->currencies ?? null) && \is_array($store->currencies->list ?? null) ? $store->currencies->list : [];
        foreach ($list as $item) {
            if (\is_object($item) && !empty($item->default)) {
                $currency = $item;
                break;
            }
        }
        $currency = $currency ?? (\is_object($list[0] ?? null) ? $list[0] : null) ?? (\is_object($store->currency ?? null) ? $store->currency : null);

        return $currency ? array_merge(self::DEFAULT, array_intersect_key((array) $currency, self::DEFAULT)) : self::DEFAULT;
    }

    /**
     * The ISO code of the store's default currency (the one marked default in store.currencies.list,
     * else the first, else the single store.currency of older stores), or '' when the store has none.
     *
     * @param array $store the store settings decoded as an array
     */
    public static function code(array $store): string
    {
        $list = \is_array($store['currencies']['list'] ?? null) ? $store['currencies']['list'] : [];
        foreach ($list as $item) {
            if (\is_array($item) && !empty($item['default']) && \is_string($item['code'] ?? null) && $item['code'] !== '') {
                return strtoupper($item['code']);
            }
        }
        foreach ([$list[0]['code'] ?? null, $store['currency']['code'] ?? null] as $code) {
            if (\is_string($code) && $code !== '') {
                return strtoupper($code);
            }
        }

        return '';
    }

    /**
     * The ISO code of the currency a visitor is shown prices in, as Gridbox's StoreHelper::setCurrency
     * picks it on the site: the default; on a multilingual site (language associations on) the one of
     * the page's language; over both, the one chosen in the currency switcher (cookie gridbox-currency).
     *
     * @param array   $store    the store settings decoded as an array
     * @param string  $chosen   the code of the cookie gridbox-currency ('' none)
     * @param ?string $language the tag of the page's language when associations are on, else null
     */
    public static function activeCode(array $store, string $chosen, ?string $language): string
    {
        $active = self::code($store);
        $list   = \is_array($store['currencies']['list'] ?? null) ? $store['currencies']['list'] : [];
        foreach ([['language', (string) $language], ['code', $chosen]] as [$key, $value]) {
            if ($value === '') {
                continue;
            }
            foreach ($list as $item) {
                if (\is_array($item) && (string) ($item[$key] ?? '') === $value && \is_string($item['code'] ?? null) && $item['code'] !== '') {
                    $active = strtoupper($item['code']);
                    break;
                }
            }
        }

        return $active;
    }

    /**
     * The currency a visitor is shown prices in (activeCode()) when it is not the store's default one:
     * its format and the rate Gridbox converts the store's prices with (StoreHelper::setCurrency) — the
     * rate typed in the list, or with the automatic rates on the rate Gridbox fetched. Null when the
     * currency is not in the list or has no rate above 0.
     *
     * @param array $rates the rates Gridbox fetched (#__gridbox_api "exchangerates_data"), only when its
     *                     automatic rates are on and have a key ([] otherwise)
     *
     * @return array{code: string, rate: float, format: array}|null
     */
    public static function shown(array $store, string $chosen, ?string $language, array $rates = []): ?array
    {
        $code = self::activeCode($store, $chosen, $language);
        $list = \is_array($store['currencies']['list'] ?? null) ? $store['currencies']['list'] : [];
        foreach ($list as $item) {
            if (!\is_array($item) || strtoupper((string) ($item['code'] ?? '')) !== $code || $code === '') {
                continue;
            }
            $rate = !empty($store['currencies']['auto']) && is_numeric($rates[$item['code']] ?? null) ? (float) $rates[$item['code']] : (float) ($item['rate'] ?? 0);

            return $rate > 0 && is_finite($rate)
                ? ['code' => $code, 'rate' => $rate, 'format' => array_merge(self::DEFAULT, array_intersect_key($item, self::DEFAULT))] : null;
        }

        return null;
    }

    /** A price of the store in the shown currency, rounded as Gridbox rounds it (to the currency's decimals). */
    public static function convert(float $price, float $rate, array $format): float
    {
        return round($price * $rate, max(0, min(4, (int) ($format['decimals'] ?? 2))));
    }
}
