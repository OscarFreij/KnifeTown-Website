<?php

//Import PHPMailer classes into the global namespace
//These must be at the top of your script, not inside a function
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\OAuth;
//Alias the League Google OAuth2 provider class
use League\OAuth2\Client\Provider\Google;

//Load Composer's autoloader
require_once __DIR__.'/../vendor/autoload.php';

class functions
{
    private $container;

    public const DAY_NAMES = [1 => 'Måndag', 2 => 'Tisdag', 3 => 'Onsdag', 4 => 'Torsdag', 5 => 'Fredag', 6 => 'Lördag', 7 => 'Söndag'];

    public function __construct(container $container)
    {
        $this->container = $container;
    }

    private function db(): db
    {
        return $this->container->db();
    }

    #region URLs / SEO

    /** Public page => clean URL slug. */
    public const ROUTES = ['home' => '', 'menu' => 'meny', 'about' => 'om-oss', 'findus' => 'hitta-oss', 'contact' => 'kontakt', 'privacy' => 'integritet'];
    public const SITE_URL = 'https://knifetownburgers.se';

    /** True when .htaccess (mod_rewrite) is active – it sets KTB_CLEAN_URLS=1. */
    public static function cleanUrls(): bool
    {
        foreach (['KTB_CLEAN_URLS', 'REDIRECT_KTB_CLEAN_URLS'] as $key)
        {
            if (($_SERVER[$key] ?? getenv($key)) === '1') return true;
        }
        return false;
    }

    /** Relative URL for a public page, e.g. url('menu') -> "/meny" (or "/?page=menu" without rewrites). */
    public static function url(string $page, string $hash = ''): string
    {
        $hash = $hash !== '' ? '#'.$hash : '';
        if ($page === 'home' || !isset(self::ROUTES[$page])) return '/'.$hash;
        return (self::cleanUrls() ? '/'.self::ROUTES[$page] : '/?page='.$page).$hash;
    }

    public static function absoluteUrl(string $page): string
    {
        return self::SITE_URL.self::url($page);
    }

    /** Dev/staging hosts must never be indexed. */
    public static function isProductionHost(): bool
    {
        $host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
        return in_array($host, ['knifetownburgers.se', 'www.knifetownburgers.se'], true);
    }

    /** Google Maps directions link for the restaurant. */
    public static function directionsUrl(string $address): string
    {
        return 'https://www.google.com/maps/dir/?api=1&destination='.urlencode('Knifetown Burgers, '.$address);
    }

    /** First number in a price string, for structured data ("135 / 160" -> "135"). */
    public static function priceNumber($value): ?string
    {
        return preg_match('/\d+(?:[.,]\d+)?/', (string)$value, $m) ? str_replace(',', '.', $m[0]) : null;
    }
    #endregion

    #region Output helpers

    /** Escape a value for HTML output. */
    public static function e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Content stored in the DB (menu names, descriptions) intentionally contains
     * simple markup like <br>. Allow only a small, safe subset of inline tags.
     */
    public static function rich($value): string
    {
        $clean = strip_tags((string)$value, '<br><b><strong><i><em><u><small>');
        // Drop any attributes on the allowed tags (e.g. onclick)
        return preg_replace('/<(br|b|strong|i|em|u|small)\b[^>]*>/i', '<$1>', $clean);
    }

    /** Same as rich(), but turns <br> into a separator (for one-line contexts). */
    public static function plain($value, string $separator = ' · '): string
    {
        $value = preg_replace('/<br\s*\/?>/i', "\n", (string)$value);
        $parts = array_filter(array_map('trim', explode("\n", strip_tags($value))), 'strlen');
        return self::e(implode($separator, $parts));
    }

    /** Splits "Lunchmeny<br>Alla dagar (10-15)" into ['Lunchmeny', 'Alla dagar (10-15)']. */
    public static function splitTitle($value): array
    {
        $parts = preg_split('/<br\s*\/?>/i', (string)$value, 2);
        return [trim(strip_tags($parts[0])), isset($parts[1]) ? trim(strip_tags($parts[1])) : ''];
    }

    /** Formats "135 / 160" -> "135 / 160 kr", "" -> "". */
    public static function price($value): string
    {
        $value = trim(strip_tags((string)$value));
        if ($value === '') return '';
        if (preg_match('/kr\.?$/i', $value)) return self::e($value);
        return self::e($value).' kr';
    }

    /** Menu item images are stored as base64(urlencoded(dataURL)). */
    public static function imageSrc($imageData): ?string
    {
        if ($imageData === null || $imageData === '') return null;
        $src = urldecode(base64_decode($imageData));
        if (!preg_match('#^data:image/(png|jpe?g|gif|webp|avif);base64,#i', $src)) return null;
        return $src;
    }
    #endregion

    #region Menu data (read)

    /**
     * Returns all enabled menus with their categories and enabled items, ready for rendering:
     * [ ['id','name','title','subtitle','categories' => [ ['id','relationId','name','items' => [...] ] ] ] ]
     */
    public function getPublicMenus(): array
    {
        $menus = $this->db()->select('SELECT `id`, `name`, `loadOrder` FROM `menus` WHERE `enabled` = 1 ORDER BY `loadOrder` ASC, `id` ASC');
        if (count($menus) === 0) return [];

        $ids = array_map(fn($m) => (int)$m['id'], $menus);
        $in = implode(',', $ids);

        $relations = $this->db()->select(
            "SELECT r.`id`, r.`menuId`, r.`categoryId`, c.`name`
             FROM `menuCategoryRelations` r JOIN `menuCategory` c ON c.`id` = r.`categoryId`
             WHERE r.`menuId` IN ($in) ORDER BY r.`loadOrder` ASC, r.`id` ASC");

        $items = [];
        if (count($relations) > 0)
        {
            $relIn = implode(',', array_map(fn($r) => (int)$r['id'], $relations));
            $rows = $this->db()->select(
                "SELECT ir.`categoryRelationRecordId` AS relId, i.`id`, i.`name`, i.`description`, i.`price`, i.`imageData`
                 FROM `menuCategoryItemRelations` ir JOIN `menuItems` i ON i.`id` = ir.`itemId`
                 WHERE ir.`enabled` = 1 AND ir.`categoryRelationRecordId` IN ($relIn)
                 ORDER BY ir.`loadOrder` ASC, ir.`id` ASC");
            foreach ($rows as $row)
            {
                $items[(int)$row['relId']][] = $row;
            }
        }

        $byMenu = [];
        foreach ($relations as $rel)
        {
            $relItems = $items[(int)$rel['id']] ?? [];
            if (count($relItems) === 0) continue;
            $byMenu[(int)$rel['menuId']][] = [
                'id' => (int)$rel['categoryId'],
                'relationId' => (int)$rel['id'],
                'name' => $rel['name'],
                'items' => $relItems,
            ];
        }

        $result = [];
        foreach ($menus as $menu)
        {
            [$title, $subtitle] = self::splitTitle($menu['name']);
            $result[] = [
                'id' => (int)$menu['id'],
                'name' => $menu['name'],
                'title' => $title,
                'subtitle' => $subtitle,
                'categories' => $byMenu[(int)$menu['id']] ?? [],
            ];
        }
        return $result;
    }

    /** Signature items for the home page: first category of the first enabled menu. */
    public function getFeaturedItems(int $limit = 3): array
    {
        foreach ($this->getPublicMenus() as $menu)
        {
            foreach ($menu['categories'] as $category)
            {
                return array_slice($category['items'], 0, $limit);
            }
        }
        return [];
    }

    /** All menus (enabled or not) for the editor. */
    public function getEditorMenus(): array
    {
        return $this->db()->select('SELECT `id`, `name`, `loadOrder`, `enabled` FROM `menus` ORDER BY `loadOrder` ASC, `id` ASC');
    }

    public function getMenu(int $id): ?array
    {
        $rows = $this->db()->select('SELECT `id`, `name`, `loadOrder`, `enabled` FROM `menus` WHERE `id` = ?', [$id]);
        return $rows[0] ?? null;
    }

    public function getMenuName($id)
    {
        $menu = $this->getMenu((int)$id);
        return $menu ? $menu['name'] : false;
    }

    /** Categories with a usage count, for the editor. */
    public function getEditorCategories(): array
    {
        return $this->db()->select(
            'SELECT c.`id`, c.`name`, COUNT(r.`id`) AS usageCount
             FROM `menuCategory` c LEFT JOIN `menuCategoryRelations` r ON r.`categoryId` = c.`id`
             GROUP BY c.`id`, c.`name` ORDER BY c.`name` ASC');
    }

    /** Items with a usage count, for the editor. */
    public function getEditorItems(): array
    {
        return $this->db()->select(
            'SELECT i.`id`, i.`name`, i.`description`, i.`price`, i.`imageData`, COUNT(ir.`id`) AS usageCount
             FROM `menuItems` i LEFT JOIN `menuCategoryItemRelations` ir ON ir.`itemId` = i.`id`
             GROUP BY i.`id` ORDER BY i.`name` ASC, i.`id` ASC');
    }

    /** Full structure of one menu for the menu builder (includes disabled item relations). */
    public function getMenuBuilderData(int $menuId): array
    {
        $relations = $this->db()->select(
            'SELECT r.`id`, r.`categoryId`, r.`loadOrder`, c.`name`
             FROM `menuCategoryRelations` r JOIN `menuCategory` c ON c.`id` = r.`categoryId`
             WHERE r.`menuId` = ? ORDER BY r.`loadOrder` ASC, r.`id` ASC', [$menuId]);

        foreach ($relations as &$relation)
        {
            $relation['items'] = $this->db()->select(
                'SELECT ir.`id`, ir.`itemId`, ir.`loadOrder`, ir.`enabled`, i.`name`, i.`price`, i.`description`
                 FROM `menuCategoryItemRelations` ir JOIN `menuItems` i ON i.`id` = ir.`itemId`
                 WHERE ir.`categoryRelationRecordId` = ? ORDER BY ir.`loadOrder` ASC, ir.`id` ASC', [(int)$relation['id']]);
        }
        return $relations;
    }
    #endregion

    #region Menu data (write) – called from editorCallback.php

    public function createMenu(array $data)
    {
        foreach ($data as $element)
        {
            $ok = $this->db()->run('INSERT INTO `menus`(`name`, `loadOrder`, `enabled`) VALUES (?, ?, ?)',
                [(string)$element->name, (int)($element->loadOrder ?? 0), (int)!empty($element->enabled)]);
            if (!$ok) return false;
        }
        return true;
    }

    public function setMenus(array $data)
    {
        foreach ($data as $element)
        {
            $ok = $this->db()->run('UPDATE `menus` SET `name` = ?, `loadOrder` = ?, `enabled` = ? WHERE `id` = ?',
                [(string)$element->name, (int)$element->loadOrder, (int)!empty($element->enabled), (int)$element->id]);
            if (!$ok) return false;
        }
        return true;
    }

    public function removeMenu($id)
    {
        return $this->db()->run('DELETE FROM `menus` WHERE `id` = ?', [(int)$id]);
    }

    public function createCategory(array $data)
    {
        foreach ($data as $element)
        {
            if (!$this->db()->run('INSERT INTO `menuCategory`(`name`) VALUES (?)', [(string)$element->name])) return false;
        }
        return true;
    }

    public function setCategories(array $data)
    {
        foreach ($data as $element)
        {
            if (!$this->db()->run('UPDATE `menuCategory` SET `name` = ? WHERE `id` = ?', [(string)$element->name, (int)$element->id])) return false;
        }
        return true;
    }

    public function removeCategory($id)
    {
        return $this->db()->run('DELETE FROM `menuCategory` WHERE `id` = ?', [(int)$id]);
    }

    public function createMenuItem(array $data)
    {
        foreach ($data as $element)
        {
            $image = (string)($element->imageData ?? '');
            $ok = $this->db()->run('INSERT INTO `menuItems` (`name`, `description`, `imageData`, `price`) VALUES (?, ?, ?, ?)',
                [(string)$element->name, (string)$element->description, $image === '' ? null : $image, (string)$element->price]);
            if (!$ok) return false;
        }
        return true;
    }

    /**
     * imageData: "" keeps the current image, "-" removes it, anything else replaces it.
     */
    public function setMenuItems(array $data)
    {
        foreach ($data as $element)
        {
            $image = (string)($element->imageData ?? '');
            $params = [(string)$element->name, (string)$element->description, (string)$element->price];

            if ($image === '')
            {
                $sql = 'UPDATE `menuItems` SET `name` = ?, `description` = ?, `price` = ? WHERE `id` = ?';
            }
            else
            {
                $sql = 'UPDATE `menuItems` SET `name` = ?, `description` = ?, `price` = ?, `imageData` = ? WHERE `id` = ?';
                $params[] = $image === '-' ? null : $image;
            }
            $params[] = (int)$element->id;

            if (!$this->db()->run($sql, $params)) return false;
        }
        return true;
    }

    public function removeMenuItem($id)
    {
        return $this->db()->run('DELETE FROM `menuItems` WHERE `id` = ?', [(int)$id]);
    }

    /**
     * First element: the category relation {id, loadOrder}. Following elements: item relations {id, loadOrder, enabled}.
     */
    public function setMenuCategoryItemRelationRecords(array $data)
    {
        if (count($data) === 0) return false;

        $category = $data[0];
        if (!$this->db()->run('UPDATE `menuCategoryRelations` SET `loadOrder` = ? WHERE `id` = ?', [(int)$category->loadOrder, (int)$category->id])) return false;

        for ($i = 1; $i < count($data); $i++)
        {
            $element = $data[$i];
            $ok = $this->db()->run('UPDATE `menuCategoryItemRelations` SET `loadOrder` = ?, `enabled` = ? WHERE `id` = ?',
                [(int)$element->loadOrder, (int)!empty($element->enabled), (int)$element->id]);
            if (!$ok) return false;
        }
        return true;
    }

    public function addMenuCategoryItemRelationRecords(array $data)
    {
        $element = $data[0];
        $relationId = (int)$element->menuCategoryItemRelations;
        $next = $this->db()->select('SELECT COALESCE(MAX(`loadOrder`), -1) + 1 AS n FROM `menuCategoryItemRelations` WHERE `categoryRelationRecordId` = ?', [$relationId]);
        return $this->db()->run('INSERT INTO `menuCategoryItemRelations`(`categoryRelationRecordId`, `itemId`, `loadOrder`) VALUES (?, ?, ?)',
            [$relationId, (int)$element->itemId, (int)$next[0]['n']]);
    }

    public function removeMenuCategoryItemRelationRecords($id)
    {
        return $this->db()->run('DELETE FROM `menuCategoryItemRelations` WHERE `id` = ?', [(int)$id]);
    }

    public function addMenuCategoryRelationRecords(array $data)
    {
        $element = $data[0];
        $menuId = (int)$element->menuId;
        $next = $this->db()->select('SELECT COALESCE(MAX(`loadOrder`), -1) + 1 AS n FROM `menuCategoryRelations` WHERE `menuId` = ?', [$menuId]);
        return $this->db()->run('INSERT INTO `menuCategoryRelations`(`menuId`, `categoryId`, `loadOrder`) VALUES (?, ?, ?)',
            [$menuId, (int)$element->categoryId, (int)$next[0]['n']]);
    }

    public function removeMenuCategoryRelationRecords($id)
    {
        return $this->db()->run('DELETE FROM `menuCategoryRelations` WHERE `id` = ?', [(int)$id]);
    }
    #endregion

    #region Opening Hours

    /** Formats "10:00:00" -> "10:00". */
    public static function hm($time): string
    {
        return $time === null ? '' : substr((string)$time, 0, 5);
    }

    private ?array $standardHoursCache = null;

    /** Standard week, keyed by ISO day (1 = Monday ... 7 = Sunday). */
    public function getStandardHours(): array
    {
        if ($this->standardHoursCache === null)
        {
            $this->standardHoursCache = [];
            foreach ($this->db()->select('SELECT * FROM `openingHours` WHERE `specialDate` IS NULL ORDER BY `day` ASC') as $row)
            {
                $this->standardHoursCache[(int)$row['day']] = $row;
            }
        }
        return $this->standardHoursCache;
    }

    /** Special day record for a given date (Y-m-d), if any. */
    public function getSpecialForDate(string $date): ?array
    {
        $rows = $this->db()->select('SELECT * FROM `openingHours` WHERE `specialDate` = ? ORDER BY `id` DESC LIMIT 1', [$date]);
        return $rows[0] ?? null;
    }

    /**
     * Hours for a specific date, taking special days into account.
     * Returns ['open' => DateTime, 'close' => DateTime, 'name' => ?string] or ['closed' => true, 'name' => ?string].
     */
    public function getHoursForDate(DateTimeImmutable $date): array
    {
        $special = $this->getSpecialForDate($date->format('Y-m-d'));
        $row = $special ?? ($this->getStandardHours()[(int)$date->format('N')] ?? null);
        $name = $special ? $special['specialName'] : null;

        if (!$row || $row['openTime'] === null || $row['closeTime'] === null)
        {
            return ['closed' => true, 'name' => $name];
        }

        $open = new DateTimeImmutable($date->format('Y-m-d').' '.$row['openTime']);
        $close = new DateTimeImmutable($date->format('Y-m-d').' '.$row['closeTime']);
        if ($close <= $open)
        {
            $close = $close->modify('+1 day'); // closes after midnight
        }
        return ['closed' => false, 'open' => $open, 'close' => $close, 'name' => $name];
    }

    /**
     * Current status for the "open now" pill.
     * ['state' => 'open'|'soon'|'closed', 'label' => string, 'detail' => string]
     */
    public function getOpeningStatus(): array
    {
        $now = new DateTimeImmutable('now');
        $today = $now->setTime(0, 0);

        // Still open from yesterday (after-midnight closing)?
        $yesterday = $this->getHoursForDate($today->modify('-1 day'));
        if (!$yesterday['closed'] && $now < $yesterday['close'] && $now >= $yesterday['open'])
        {
            return ['state' => 'open', 'label' => 'Öppet nu', 'detail' => 'till '.$yesterday['close']->format('H:i')];
        }

        $hours = $this->getHoursForDate($today);
        if (!$hours['closed'])
        {
            if ($now >= $hours['open'] && $now < $hours['close'])
            {
                $minutesLeft = (int)(($hours['close']->getTimestamp() - $now->getTimestamp()) / 60);
                return [
                    'state' => $minutesLeft <= 45 ? 'soon' : 'open',
                    'label' => $minutesLeft <= 45 ? 'Stänger snart' : 'Öppet nu',
                    'detail' => 'till '.$hours['close']->format('H:i'),
                ];
            }
            if ($now < $hours['open'])
            {
                return ['state' => 'closed', 'label' => 'Stängt', 'detail' => 'öppnar '.$hours['open']->format('H:i')];
            }
        }

        // Find next opening within a week
        for ($i = 1; $i <= 7; $i++)
        {
            $day = $today->modify("+$i day");
            $next = $this->getHoursForDate($day);
            if (!$next['closed'])
            {
                $when = $i === 1 ? 'imorgon' : mb_strtolower(self::DAY_NAMES[(int)$day->format('N')]);
                return ['state' => 'closed', 'label' => 'Stängt', 'detail' => "öppnar $when ".$next['open']->format('H:i')];
            }
        }
        return ['state' => 'closed', 'label' => 'Stängt', 'detail' => ''];
    }

    /**
     * Standard week for display, Monday first.
     * [ ['day' => 1, 'name' => 'Måndag', 'hours' => '10:00 – 20:00' | 'Stängt', 'today' => bool] ]
     */
    public function getWeekHours(): array
    {
        $todayN = (int)date('N');
        $todayIsSpecial = $this->getSpecialForDate(date('Y-m-d')) !== null;
        $result = [];
        foreach (self::DAY_NAMES as $day => $name)
        {
            $row = $this->getStandardHours()[$day] ?? null;
            $closed = !$row || $row['openTime'] === null || $row['closeTime'] === null;
            $result[] = [
                'day' => $day,
                'name' => $name,
                'hours' => $closed ? 'Stängt' : self::hm($row['openTime']).' – '.self::hm($row['closeTime']),
                'closed' => $closed,
                'today' => $day === $todayN && !$todayIsSpecial,
            ];
        }
        return $result;
    }

    /** Special days that should currently be shown on the site. */
    public function getVisibleSpecialHours(): array
    {
        $rows = $this->db()->select(
            'SELECT * FROM `openingHours` WHERE `specialDate` IS NOT NULL
             AND (`specialViewStart` IS NULL OR `specialViewStart` <= CURDATE())
             AND COALESCE(`specialViewStop`, `specialDate`) >= CURDATE()
             ORDER BY `specialDate` ASC');
        $today = date('Y-m-d');
        return array_map(function ($row) use ($today) {
            $closed = $row['openTime'] === null || $row['closeTime'] === null;
            return [
                'name' => $row['specialName'],
                'date' => $row['specialDate'],
                'hours' => $closed ? 'Stängt' : self::hm($row['openTime']).' – '.self::hm($row['closeTime']),
                'closed' => $closed,
                'today' => $row['specialDate'] === $today,
            ];
        }, $rows);
    }

    public function getOpeningStatesStandardData()
    {
        return $this->db()->select('SELECT * FROM `openingHours` WHERE `specialDate` IS NULL ORDER BY `day` ASC');
    }

    public function getOpeningStatesSpecialData()
    {
        return $this->db()->select('SELECT * FROM `openingHours` WHERE `specialDate` IS NOT NULL ORDER BY `specialDate` DESC');
    }

    private static function nullIfEmpty($value)
    {
        $value = trim((string)($value ?? ''));
        return $value === '' ? null : $value;
    }

    public function setOpeningStatesStandard(array $data)
    {
        foreach ($data as $element)
        {
            $open = self::nullIfEmpty($element->startTime ?? null);
            $close = self::nullIfEmpty($element->stopTime ?? null);
            if ($open === null || $close === null) { $open = $close = null; }

            if (!$this->db()->run('UPDATE `openingHours` SET `openTime` = ?, `closeTime` = ? WHERE `id` = ? AND `specialDate` IS NULL',
                [$open, $close, (int)$element->id])) return false;
        }
        return true;
    }

    public function setOpeningStatesSpecial(array $data)
    {
        foreach ($data as $element)
        {
            $open = self::nullIfEmpty($element->startTime ?? null);
            $close = self::nullIfEmpty($element->stopTime ?? null);
            if ($open === null || $close === null) { $open = $close = null; }

            $ok = $this->db()->run(
                'UPDATE `openingHours` SET `openTime` = ?, `closeTime` = ?, `specialName` = ?, `specialDate` = ?, `specialViewStart` = ?, `specialViewStop` = ?
                 WHERE `id` = ? AND `specialDate` IS NOT NULL',
                [$open, $close, (string)$element->name, self::nullIfEmpty($element->specialDate), self::nullIfEmpty($element->specialViewStart),
                 self::nullIfEmpty($element->specialViewStop), (int)$element->id]);
            if (!$ok) return false;
        }
        return true;
    }

    public function createOpeningStatesSpecial(array $data)
    {
        foreach ($data as $element)
        {
            $date = self::nullIfEmpty($element->specialDate);
            if ($date === null) return false;

            $open = self::nullIfEmpty($element->startTime ?? null);
            $close = self::nullIfEmpty($element->stopTime ?? null);
            if ($open === null || $close === null) { $open = $close = null; }

            $ok = $this->db()->run(
                'INSERT INTO `openingHours`(`openTime`, `closeTime`, `specialDate`, `specialName`, `specialViewStart`, `specialViewStop`) VALUES (?, ?, ?, ?, ?, ?)',
                [$open, $close, $date, (string)$element->name, self::nullIfEmpty($element->specialViewStart) ?? $date, self::nullIfEmpty($element->specialViewStop) ?? $date]);
            if (!$ok) return false;
        }
        return true;
    }

    public function removeOpeningStatesSpecial(int $id)
    {
        return $this->db()->run('DELETE FROM `openingHours` WHERE `id` = ? AND `specialDate` IS NOT NULL', [$id]);
    }
    #endregion

    #region Custom Page Content

    /**
     * All editable texts on the site. New keys are created in `pageContent`
     * automatically the first time they are saved from the editor – no migration needed.
     * type: text (one line), textarea (plain, multi-line), html (raw HTML), url
     */
    public static function contentRegistry(): array
    {
        return [
            'announcement' => [
                'group' => 'Allmänt', 'label' => 'Meddelande-banner', 'type' => 'text',
                'help' => 'Visas som en banner högst upp på alla sidor. Lämna tomt för att dölja.',
                'default' => '',
            ],
            'orderUrl' => [
                'group' => 'Allmänt', 'label' => 'Länk för onlinebeställning', 'type' => 'url',
                'help' => 'Används av alla "Beställ online"-knappar.',
                'default' => 'https://qopla.com/restaurant/knifetown-burgers-/qQALLpRyEO/order',
            ],
            'address' => [
                'group' => 'Allmänt', 'label' => 'Adress', 'type' => 'text',
                'help' => 'Visas i sidfoten, på startsidan och under "Hitta oss".',
                'default' => 'Kungsängsvägen 19B, 753 23 Uppsala',
            ],
            'homeHeroKicker' => [
                'group' => 'Startsida', 'label' => 'Liten rubrik ovanför', 'type' => 'text',
                'help' => '', 'default' => 'Burgarrestaurang i Uppsala',
            ],
            'homeHeroTitle' => [
                'group' => 'Startsida', 'label' => 'Huvudrubrik', 'type' => 'text',
                'help' => 'Ord inom *stjärnor* får accentfärg.', 'default' => 'Burgare med *kniv­skarp* smak.',
            ],
            'homeHeroText' => [
                'group' => 'Startsida', 'label' => 'Ingress', 'type' => 'textarea',
                'help' => '', 'default' => 'Svenskt nötkött, smält cheddar och dippar som gör skillnad. 5/5 hos Burger Dudes och med på deras lista över Sveriges bästa burgare varje år sedan 2021.',
            ],
            'homeAboutTitle' => [
                'group' => 'Startsida', 'label' => 'Rubrik – "Om oss"-sektionen', 'type' => 'text',
                'help' => '', 'default' => 'Från en matvagn i Knivsta.',
            ],
            'homeAboutText' => [
                'group' => 'Startsida', 'label' => 'Text – "Om oss"-sektionen', 'type' => 'textarea',
                'help' => '', 'default' => "Namnet Knifetown kommer från Knivsta, där allt började med en liten matvagn. Idag hittar du oss i egen restaurang på Kungsängsvägen i Uppsala – med samma fokus som från dag ett: riktigt bra burgare.",
            ],
            'contentAbout' => [
                'group' => 'Om oss', 'label' => 'Innehåll på "Om oss"-sidan', 'type' => 'html',
                'help' => 'HTML. Rubriker (h2/h3), listor, länkar och bilder stylas automatiskt.',
                'default' => '',
            ],
            'quoteFooter' => [
                'group' => 'Sidfot', 'label' => 'Citat/slogan i sidfoten', 'type' => 'text',
                'help' => 'Lämna tomt för att dölja.', 'default' => '',
            ],
        ];
    }

    private ?array $contentCache = null;

    /** Returns the stored content for a key, or the registry default. */
    public function getContent(string $itemName): string
    {
        if ($this->contentCache === null)
        {
            $this->contentCache = [];
            foreach ($this->db()->select('SELECT `itemName`, `content` FROM `pageContent`') as $row)
            {
                $this->contentCache[$row['itemName']] = $row['content'];
            }
        }
        if (array_key_exists($itemName, $this->contentCache))
        {
            return trim($this->contentCache[$itemName]);
        }
        return self::contentRegistry()[$itemName]['default'] ?? '';
    }

    /** Legacy helper – echoes raw content. */
    public function getCustomPageContent(string $itemName)
    {
        echo $this->getContent($itemName);
    }

    public function setCustomPageContent(string $itemName, string $data)
    {
        if (!array_key_exists($itemName, self::contentRegistry())) return false;

        $this->contentCache = null;
        $exists = $this->db()->select('SELECT `id` FROM `pageContent` WHERE `itemName` = ? LIMIT 1', [$itemName]);
        if (count($exists) > 0)
        {
            return $this->db()->run('UPDATE `pageContent` SET `content` = ? WHERE `itemName` = ?', [$data, $itemName]);
        }
        return $this->db()->run('INSERT INTO `pageContent` (`itemName`, `content`) VALUES (?, ?)', [$itemName, $data]);
    }
    #endregion

    #region Last-modified tracking (sitemap <lastmod>)

    /**
     * Editor data each public page shows as main content, besides its own template file.
     * Areas: 'menu', 'hours', or 'content:<registry key>'. Footer/navbar/banner data is
     * deliberately left out – Google only wants lastmod bumped for significant changes.
     */
    public const PAGE_DATA_DEPENDENCIES = [
        'home'    => ['menu', 'hours', 'content:address', 'content:homeHeroKicker', 'content:homeHeroTitle',
                      'content:homeHeroText', 'content:homeAboutTitle', 'content:homeAboutText'],
        'menu'    => ['menu'],
        'findus'  => ['hours', 'content:address'],
        'about'   => ['content:contentAbout', 'content:homeAboutText'],
        'contact' => [],
        'privacy' => ['content:address'],
    ];

    /** Fingerprint of the public-facing data in an area, so no-op saves don't bump lastmod. */
    private function dataFingerprint(string $area): ?string
    {
        if ($area === 'menu') return md5(serialize($this->getPublicMenus()));
        if ($area === 'hours') return md5(serialize($this->db()->select('SELECT * FROM `openingHours` ORDER BY `id` ASC')));
        if (str_starts_with($area, 'content:')) return md5($this->getContent(substr($area, 8)));
        return null;
    }

    /** @return array{hash: string, time: int}|null */
    private function getLastModifiedRecord(string $area): ?array
    {
        $rows = $this->db()->select('SELECT `content` FROM `pageContent` WHERE `itemName` = ? LIMIT 1', ['lastmod:'.$area]);
        if (count($rows) === 0) return null;
        $record = json_decode((string)$rows[0]['content'], true);
        return is_array($record) && isset($record['hash'], $record['time']) ? $record : null;
    }

    /** Called after editor saves: records the current time for each area whose public data actually changed. */
    public function refreshLastModified(array $areas): void
    {
        $this->contentCache = null;
        foreach (array_unique($areas) as $area)
        {
            $hash = $this->dataFingerprint($area);
            if ($hash === null) continue;

            $stored = $this->getLastModifiedRecord($area);
            if ($stored !== null && $stored['hash'] === $hash) continue;

            $json = json_encode(['hash' => $hash, 'time' => time()]);
            if ($stored === null)
            {
                $this->db()->run('INSERT INTO `pageContent` (`itemName`, `content`) VALUES (?, ?)', ['lastmod:'.$area, $json]);
            }
            else
            {
                $this->db()->run('UPDATE `pageContent` SET `content` = ? WHERE `itemName` = ?', [$json, 'lastmod:'.$area]);
            }
        }
    }

    /** Unix time a page last changed: its template file or any editor data it depends on. */
    public function getPageLastModified(string $page, string $templateFile): int
    {
        $time = @filemtime($templateFile) ?: 0;
        foreach (self::PAGE_DATA_DEPENDENCIES[$page] ?? [] as $area)
        {
            $record = $this->getLastModifiedRecord($area);
            if ($record !== null) $time = max($time, (int)$record['time']);
        }
        return $time ?: time();
    }
    #endregion

    #region Formatting helpers

    /** "Burgare med *knivskarp* smak." -> escaped HTML with <em> accent. */
    public static function accentTitle(string $value): string
    {
        return preg_replace('/\*(.+?)\*/u', '<em>$1</em>', self::e($value));
    }
    #endregion

    #region Contact Form & Mail

    /** Returns true if the e-mail was sent. */
    public function sendFormEmail(Array $data): bool
    {
        $credArray = $this->container->credentials()->getMailCredentials();
        $from = trim((string)$data['email']);
        $phone = trim((string)($data['phone'] ?? ''));
        $type = (int)$data['type'];

        if (!filter_var($from, FILTER_VALIDATE_EMAIL) || trim((string)$data['msg']) === '' || !in_array($type, [1, 2], true))
        {
            return false;
        }

        $receiver = $type === 2 ? $credArray['technicalEmailReceivers'] : $credArray['emailReceivers'];
        $subject = $type === 2 ? "Tekniskt fel på knifetownburgers.se" : "Meddelande från knifetownburgers.se :-)";

        $eFrom = self::e($from);
        $ePhone = self::e($phone);
        $eMsg = nl2br(self::e($data['msg']));
        $msg = "<html><body>
            <p>Kontaktinformation: <a href='mailto:$eFrom'>$eFrom</a>".($phone !== '' ? " :: <a href='tel:$ePhone'>$ePhone</a>" : '')."</p>
            <p>$eMsg</p>
            </body></html>";

        $mail = new PHPMailer(true);

        try
        {
            $mail->SMTPDebug  = SMTP::DEBUG_OFF;
            $mail->isSMTP();
            $mail->CharSet    = "UTF-8";
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->AuthType   = 'XOAUTH2';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port       = 465;

            $email = $credArray['oauthUserEmail'];
            $clientId = $credArray['oauthClientId'];
            $clientSecret = $credArray['oauthClientSecret'];
            $refreshToken = $credArray['oauthRefreshToken'];

            $provider = new Google(['clientId' => $clientId, 'clientSecret' => $clientSecret]);

            $mail->setOAuth(new OAuth([
                'provider' => $provider,
                'clientId' => $clientId,
                'clientSecret' => $clientSecret,
                'refreshToken' => $refreshToken,
                'userName' => $email,
            ]));

            $mail->setFrom($email, "Knifetownburgers ".substr($email, 0, strpos($email, '.')));
            $mail->addAddress($receiver);
            $mail->addReplyTo($from);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $msg;
            $mail->AltBody = "Från: $from".($phone !== '' ? " / $phone" : '')."\n\n".$data['msg'];

            $mail->send();
            error_log("Successfully sent email to $receiver");
            return true;
        }
        catch (Exception $e)
        {
            error_log("sendFormEmail got an error -> Error: {$mail->ErrorInfo}");
            return false;
        }
    }
    #endregion

    #region User Functions
    private function checkLogin(string $username, string $password)
    {
        $result = $this->db()->select('SELECT `password`, `enabled` FROM `users` WHERE `username` = ?', [$username]);

        if (count($result) > 0)
        {
            if ($result[0]['enabled'] == 1)
            {
                return password_verify($password, $result[0]['password']);
            }
            error_log("User ".$username." tried to login but is disabled");
        }
        else
        {
            error_log("Unknown user tried to login: ".$username);
        }
        return false;
    }

    public function changePassword(string $username, string $passwordOld, string $passwordNew)
    {
        if (!$this->checkLogin($username, $passwordOld)) return false;
        return $this->db()->run('UPDATE `users` SET `password` = ? WHERE `username` = ? AND `enabled` = 1',
            [password_hash($passwordNew, PASSWORD_DEFAULT), $username]);
    }

    private function changePasswordForce(string $username, string $passwordNew)
    {
        //Warning. Access check needs to be done outside of this function!
        return $this->db()->run('UPDATE `users` SET `password` = ? WHERE `username` = ?',
            [password_hash($passwordNew, PASSWORD_DEFAULT), $username]);
    }

    /** Superadmin password reset. Access check needs to be done outside of this function! */
    public function changePasswordAsAdmin(string $username, string $passwordNew)
    {
        if ($passwordNew === '' || !$this->checkUserExists($username)) return false;
        return $this->changePasswordForce($username, $passwordNew);
    }

    public function createAccount(string $username, string $password)
    {
        $username = trim($username);
        if ($username === '' || $password === '' || mb_strlen($username) > 16) return false;

        if ($this->checkUserExists($username))
        {
            error_log("Can not create user. User exists!");
            return false;
        }
        return $this->db()->run('INSERT INTO `users` (`username`, `password`) VALUES (?, ?)',
            [$username, password_hash($password, PASSWORD_DEFAULT)]);
    }

    public function deleteAccount(string $username)
    {
        if (!$this->checkUserExists($username)) return false;
        // Never let a user delete their own account
        if (isset($_SESSION['username']) && $_SESSION['username'] === $username) return false;
        return $this->db()->run('DELETE FROM `users` WHERE `username` = ?', [$username]);
    }

    private function getUserData(string $username)
    {
        return $this->db()->select('SELECT `id`, `superAdmin`, `enabled` FROM `users` WHERE `username` = ?', [$username]);
    }

    public function getAllUsers()
    {
        //Warning. Access check needs to be done outside of this function!
        return $this->db()->select('SELECT `id`, `username`, `superAdmin`, `enabled` FROM `users` ORDER BY `username` ASC');
    }

    private function checkUserExists(string $username)
    {
        return count($this->db()->select('SELECT `id` FROM `users` WHERE `username` = ?', [$username])) > 0;
    }

    public function toggleUserEnabled(string $username)
    {
        //Warning. Access check needs to be done outside of this function!
        $result = $this->getUserData($username);
        if (count($result) === 0) return false;
        return $this->db()->run('UPDATE `users` SET `enabled` = ? WHERE `username` = ?', [$result[0]['enabled'] == 0 ? 1 : 0, $username]);
    }

    public function updateUsers(array $data)
    {
        //Warning. Access check needs to be done outside of this function!
        foreach ($data as $element)
        {
            if (($element->password ?? '') !== '')
            {
                $this->changePasswordForce($element->username, $element->password);
            }

            // Don't let the logged in user lock themselves out
            $isSelf = isset($_SESSION['username']) && $_SESSION['username'] === $element->username;
            $enabled = $isSelf ? 1 : (int)!empty($element->enabled);
            $superAdmin = $isSelf ? 1 : (int)!empty($element->superAdmin);

            if (!$this->db()->run('UPDATE `users` SET `enabled` = ?, `superAdmin` = ? WHERE `username` = ?',
                [$enabled, $superAdmin, $element->username])) return false;
        }
        return true;
    }

    public function login(string $username, string $password)
    {
        if ($this->checkLogin($username, $password))
        {
            $result = $this->getUserData($username);

            if (session_status() != PHP_SESSION_ACTIVE) {
                session_start();
            }
            session_regenerate_id(true);
            $_SESSION['id'] = $result[0]['id'];
            $_SESSION['username'] = $username;
            $_SESSION['superAdmin'] = $result[0]['superAdmin'];
            error_log("UserLogin Successfull: ".$username);
            return true;
        }

        error_log("UserLogin Failed: ".$username);
        return false;
    }

    public function logout()
    {
        if (session_status() != PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION = [];
        session_destroy();
        header("Location: /?page=edit", true, 302);
        exit;
    }
    #endregion

}
?>
