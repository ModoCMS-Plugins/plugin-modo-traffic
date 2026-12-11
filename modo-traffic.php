<?php
/**
 * Plugin Name: Modo Traffic
 * Description: Czytelne raporty ruchu z wbudowanej tabeli visits — strony, przeglądarki, systemy i urządzenia. Bez nowego trackera i bez zewnętrznych usług.
 * Version: 1.0.1
 * Author: multicolor-rgb
 * Author URI: https://ko-fi.com/multicolorplugins
 * Plugin URI: https://github.com/ModoCMS-Plugins/plugin-modo-traffic
 * Text Domain: modo-traffic
 * Credits: TrafficLens by risingisland (functional inspiration).
 *
 * @package ModoTraffic
 */

declare(strict_types=1);

if (!defined('MODO_TRAFFIC_VERSION')) {
    define('MODO_TRAFFIC_VERSION', '1.0.1');
    define('MODO_TRAFFIC_ID', 'modo-traffic');
    define('MODO_TRAFFIC_DIR', __DIR__);
}

if (!class_exists('ModoTraffic_I18n')) {
    final class ModoTraffic_I18n
    {
        /** @var array<string,array<string,string>> */
        private static array $dictionaries = [];
        /** @var array<string,bool> */
        private static array $loaded = [];

        public static function locale(): string
        {
            if (defined('IN_ADMIN') && IN_ADMIN === true && class_exists('\Core\I18n')) {
                return (string) \Core\I18n::getAdminLocale();
            }
            if (class_exists('\Core\I18n')) {
                return (string) \Core\I18n::getLocale();
            }
            return 'en';
        }

        /** @return array<string,string> */
        private static function dictionary(string $locale): array
        {
            $locale = strtolower((string) preg_replace('/[^a-z0-9_-]/i', '', $locale));
            if ($locale === '') {
                $locale = 'en';
            }
            if (isset(self::$loaded[$locale])) {
                return self::$dictionaries[$locale] ?? [];
            }
            $data = [];
            $directories = [MODO_TRAFFIC_DIR . '/assets/lang/', MODO_TRAFFIC_DIR . '/lang/'];
            $candidates = [$locale];
            if (strlen($locale) > 2) {
                $candidates[] = substr($locale, 0, 2);
            }
            $candidates[] = 'en';
            foreach ($candidates as $candidate) {
                foreach ($directories as $directory) {
                    $file = $directory . $candidate . '.php';
                    if (!is_file($file)) {
                        continue;
                    }
                    $tmp = include $file;
                    if (is_array($tmp)) {
                        $data += $tmp;
                    }
                    break;
                }
            }
            self::$loaded[$locale] = true;
            self::$dictionaries[$locale] = $data;
            return $data;
        }

        /** @param array<int,string|int|float> $args */
        public static function t(string $key, array $args = []): string
        {
            $dictionary = self::dictionary(self::locale());
            $value = isset($dictionary[$key]) && is_string($dictionary[$key]) && $dictionary[$key] !== ''
                ? $dictionary[$key]
                : $key;
            if ($args !== []) {
                try {
                    $value = vsprintf($value, $args);
                } catch (\Throwable $e) {
                    $value = $key;
                }
            }
            return $value;
        }

        /** @param array<int,string|int|float> $args */
        public static function e(string $key, array $args = []): void
        {
            echo htmlspecialchars(self::t($key, $args), ENT_QUOTES, 'UTF-8');
        }
    }
}

if (!class_exists('ModoTraffic')) {
    final class ModoTraffic
    {
        public const ID = MODO_TRAFFIC_ID;
        public const VERSION = MODO_TRAFFIC_VERSION;
        public const PREFIX = 'mtf_';
        private static bool $booted = false;

        /** @var array<string,string>|null */
        private static ?array $settingsCache = null;

        /** @var array<string,string> */
        private static array $defaults = [
            'period' => '30',
            'widget' => '1',
        ];

        public static function init(): void
        {
            if (self::$booted) {
                return;
            }
            self::$booted = true;

            if (function_exists('register_plugin')) {
                register_plugin(
                    self::ID,
                    'Modo Traffic',
                    self::VERSION,
                    'multicolor-rgb',
                    'https://ko-fi.com/multicolorplugins',
                    self::t('Traffic reports from Modo visits: pages, browsers, operating systems and devices.'),
                    'settings',
                    'ModoTraffic_Admin::render'
                );
            }
            if (defined('IN_ADMIN') && IN_ADMIN === true
                && function_exists('createSideMenu')
                && class_exists('\Core\Auth')
                && \Core\Auth::can('manage_settings')) {
                createSideMenu(
                    self::ID,
                    self::t('Modo Traffic'),
                    self::ID,
                    '<svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7 15l4-4 3 3 5-7"/></svg>'
                );
            }

            if (defined('IN_ADMIN') && IN_ADMIN === true) {
                ModoTraffic_Admin::init();
            }
        }

        /** @return array<string,string> */
        public static function settings(): array
        {
            if (self::$settingsCache !== null) {
                return self::$settingsCache;
            }
            $settings = self::$defaults;
            try {
                $db = \Core\Database::getConnection();
                foreach ($db->query("SELECT key, value FROM settings WHERE key GLOB 'mtf_*'")->fetchAll() ?: [] as $row) {
                    $key = (string) ($row['key'] ?? '');
                    if (str_starts_with($key, self::PREFIX)) {
                        $settings[substr($key, strlen(self::PREFIX))] = (string) ($row['value'] ?? '');
                    }
                }
            } catch (\Throwable $e) {
                // Defaults.
            }
            self::$settingsCache = $settings;
            return $settings;
        }

        public static function opt(string $key, ?string $default = null): string
        {
            $settings = self::settings();
            return (string) ($settings[$key] ?? $default ?? self::$defaults[$key] ?? '');
        }

        public static function setOption(string $key, string $value): void
        {
            try {
                $db = \Core\Database::getConnection();
                $stmt = $db->prepare("INSERT INTO settings (key, value) VALUES (:k, :v) ON CONFLICT(key) DO UPDATE SET value = :v2");
                $stmt->execute([':k' => self::PREFIX . $key, ':v' => $value, ':v2' => $value]);
                if (self::$settingsCache !== null) {
                    self::$settingsCache[$key] = $value;
                }
            } catch (\Throwable $e) {
                // Silent.
            }
        }

        public static function assetUrl(string $file): string
        {
            $base = class_exists('\Core\Router') ? rtrim(\Core\Router::getBaseSubdirectory(), '/') : '';
            return $base . '/plugins/' . self::ID . '/assets/' . ltrim($file, '/') . '?v=' . rawurlencode(self::VERSION);
        }

        public static function adminUrl(string $query = ''): string
        {
            $base = class_exists('\Core\Router') ? rtrim(\Core\Router::getBaseSubdirectory(), '/') : '';
            $url = $base . '/admin/plugins.php?id=' . urlencode(self::ID);
            return $query !== '' ? $url . '&' . ltrim($query, '&') : $url;
        }

        public static function t(string $key, array $args = []): string
        {
            return ModoTraffic_I18n::t($key, $args);
        }

        public static function e(string $key, array $args = []): void
        {
            ModoTraffic_I18n::e($key, $args);
        }

        public static function period(): int
        {
            $days = (int) ($_GET['mtf_period'] ?? self::opt('period', '30'));
            return in_array($days, [7, 30, 90, 365], true) ? $days : 30;
        }
    }
}

if (!class_exists('ModoTraffic_Repo')) {
    final class ModoTraffic_Repo
    {
        public static function db(): ?\PDO
        {
            try {
                return \Core\Database::getConnection();
            } catch (\Throwable $e) {
                return null;
            }
        }

        /** @return array{views:int,unique:int,today:int} */
        public static function summary(int $days): array
        {
            $out = ['views' => 0, 'unique' => 0, 'today' => 0];
            $db = self::db();
            if (!$db) {
                return $out;
            }
            try {
                $stmt = $db->prepare("SELECT COUNT(*) AS views, COUNT(DISTINCT ip_hash) AS unique_visitors
                    FROM visits WHERE date(visited_at) >= date('now', :age)");
                $stmt->execute([':age' => '-' . max(1, $days) . ' days']);
                $row = $stmt->fetch();
                if ($row) {
                    $out['views'] = (int) $row['views'];
                    $out['unique'] = (int) $row['unique_visitors'];
                }
                $out['today'] = (int) $db->query("SELECT COUNT(*) FROM visits WHERE date(visited_at) = date('now')")->fetchColumn();
            } catch (\Throwable $e) {
                // Empty report.
            }
            return $out;
        }

        /** @return array<int,array{path:string,views:int,unique:int}> */
        public static function pages(int $days, int $limit = 20): array
        {
            $db = self::db();
            if (!$db) {
                return [];
            }
            try {
                $stmt = $db->prepare("SELECT path, COUNT(*) AS views, COUNT(DISTINCT ip_hash) AS unique_visitors
                    FROM visits WHERE date(visited_at) >= date('now', :age)
                    GROUP BY path ORDER BY views DESC LIMIT " . max(1, min(100, $limit)));
                $stmt->execute([':age' => '-' . max(1, $days) . ' days']);
                return $stmt->fetchAll() ?: [];
            } catch (\Throwable $e) {
                return [];
            }
        }

        /** @return array<string,int> */
        public static function technology(int $days, string $kind): array
        {
            $db = self::db();
            if (!$db) {
                return [];
            }
            try {
                $stmt = $db->prepare("SELECT user_agent, COUNT(*) AS views
                    FROM visits WHERE date(visited_at) >= date('now', :age) AND user_agent IS NOT NULL AND user_agent <> ''
                    GROUP BY user_agent");
                $stmt->execute([':age' => '-' . max(1, $days) . ' days']);
                $rows = $stmt->fetchAll() ?: [];
            } catch (\Throwable $e) {
                return [];
            }

            $out = [];
            foreach ($rows as $row) {
                $label = $kind === 'browser'
                    ? self::browser((string) $row['user_agent'])
                    : ($kind === 'os' ? self::os((string) $row['user_agent']) : self::device((string) $row['user_agent']));
                $out[$label] = ($out[$label] ?? 0) + (int) $row['views'];
            }
            arsort($out);
            return $out;
        }

        /** @return array<string,int> */
        public static function daily(int $days): array
        {
            $db = self::db();
            if (!$db) {
                return [];
            }
            try {
                $stmt = $db->prepare("SELECT substr(visited_at, 1, 10) AS day, COUNT(*) AS views
                    FROM visits WHERE date(visited_at) >= date('now', :age)
                    GROUP BY substr(visited_at, 1, 10) ORDER BY day ASC");
                $stmt->execute([':age' => '-' . max(1, $days) . ' days']);
                $out = [];
                foreach ($stmt->fetchAll() ?: [] as $row) {
                    $out[(string) $row['day']] = (int) $row['views'];
                }
                return $out;
            } catch (\Throwable $e) {
                return [];
            }
        }

        public static function browser(string $ua): string
        {
            if (preg_match('/Edg|Edge/i', $ua)) {
                return 'Edge';
            }
            if (preg_match('/OPR|Opera|OPiOS/i', $ua)) {
                return 'Opera';
            }
            if (preg_match('/Firefox|FxiOS/i', $ua)) {
                return 'Firefox';
            }
            if (preg_match('/Chrome|CriOS|Chromium/i', $ua)) {
                return 'Chrome';
            }
            if (preg_match('/Safari/i', $ua)) {
                return 'Safari';
            }
            return 'Other';
        }

        public static function os(string $ua): string
        {
            if (preg_match('/Android/i', $ua)) {
                return 'Android';
            }
            if (preg_match('/iPhone|iPad|iPod/i', $ua)) {
                return 'iOS';
            }
            if (preg_match('/Windows/i', $ua)) {
                return 'Windows';
            }
            if (preg_match('/Mac OS X|Macintosh/i', $ua)) {
                return 'macOS';
            }
            if (preg_match('/Linux/i', $ua)) {
                return 'Linux';
            }
            return 'Other';
        }

        public static function device(string $ua): string
        {
            if (preg_match('/iPad|Tablet/i', $ua)) {
                return 'Tablet';
            }
            if (preg_match('/Mobile|Android|iPhone|iPod|Windows Phone/i', $ua)) {
                return 'Mobile';
            }
            return 'Desktop';
        }
    }
}

if (!class_exists('ModoTraffic_Admin')) {
    final class ModoTraffic_Admin
    {
        public static function init(): void
        {
            self::handleActions();
            if (class_exists('\Core\Hooks')) {
                \Core\Hooks::addAction('admin_head', [self::class, 'headAssets']);
                \Core\Hooks::addAction('admin_dashboard_widgets', [self::class, 'dashboardWidget']);
            }
        }

        private static function handleActions(): void
        {
            if (!class_exists('\Core\Auth') || !\Core\Auth::can('manage_settings')) {
                return;
            }
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !isset($_POST['mtf_save'])) {
                return;
            }
            if (($_GET['id'] ?? '') !== ModoTraffic::ID) {
                return;
            }
            if (!\Core\Security::verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
                self::redirect('mtf_view=settings&mtf_notice=csrf');
            }
            ModoTraffic::setOption('period', (string) max(1, min(365, (int) ($_POST['period'] ?? 30))));
            ModoTraffic::setOption('widget', isset($_POST['widget']) ? '1' : '0');
            if (class_exists('\Core\Audit')) {
                \Core\Audit::log('modo_traffic.settings', ModoTraffic::ID);
            }
            self::redirect('mtf_view=settings&mtf_notice=saved');
        }

        public static function headAssets(): void
        {
            if (($_GET['id'] ?? '') !== ModoTraffic::ID) {
                return;
            }
            echo '<link rel="stylesheet" href="' . self::esc(ModoTraffic::assetUrl('admin.css')) . '">' . PHP_EOL;
        }

        public static function render(): void
        {
            if (!class_exists('\Core\Auth') || !\Core\Auth::can('manage_settings')) {
                echo '<div class="card"><p>' . self::esc(ModoTraffic::t('You do not have permission to manage traffic reports.')) . '</p></div>';
                return;
            }
            $view = (string) ($_GET['mtf_view'] ?? 'overview');
            if (!in_array($view, ['overview', 'pages', 'technology', 'settings', 'help'], true)) {
                $view = 'overview';
            }
            $days = ModoTraffic::period();
            $notice = (string) ($_GET['mtf_notice'] ?? '');

            echo '<div class="mtf-admin">';
            echo '<div class="page-header"><div><h1 class="page-title">' . self::esc(ModoTraffic::t('Modo Traffic')) . '</h1>';
            echo '<p style="color:var(--text-muted);font-size:13px;margin:4px 0 0;">' . self::esc(ModoTraffic::t('Traffic reports from the built-in visits table.')) . '</p></div></div>';
            echo '<div class="mtf-toolbar"><nav class="mtf-tabs">';
            foreach (['overview' => 'Overview', 'pages' => 'Pages', 'technology' => 'Technology', 'settings' => 'Settings', 'help' => 'Help'] as $key => $label) {
                $active = $view === $key ? ' is-active' : '';
                echo '<a class="mtf-tab' . $active . '" href="' . self::esc(ModoTraffic::adminUrl('mtf_view=' . $key . '&mtf_period=' . $days)) . '">' . self::esc(ModoTraffic::t($label)) . '</a>';
            }
            echo '</nav><form method="get" action="plugins.php" class="mtf-period"><input type="hidden" name="id" value="' . self::esc(ModoTraffic::ID) . '"><input type="hidden" name="mtf_view" value="' . self::esc($view) . '"><select class="form-control" name="mtf_period" onchange="this.form.submit()">';
            foreach ([7, 30, 90, 365] as $option) {
                echo '<option value="' . $option . '"' . ($days === $option ? ' selected' : '') . '>' . $option . ' ' . self::esc(ModoTraffic::t('days')) . '</option>';
            }
            echo '</select></form></div>';

            if ($notice === 'saved') {
                echo '<div class="mtf-notice mtf-notice--success">' . self::esc(ModoTraffic::t('Settings saved.')) . '</div>';
            } elseif ($notice === 'csrf') {
                echo '<div class="mtf-notice mtf-notice--error">' . self::esc(ModoTraffic::t('Invalid security token.')) . '</div>';
            }

            if ($view === 'settings') {
                self::renderSettings();
            } elseif ($view === 'help') {
                self::renderHelp();
            } elseif ($view === 'pages') {
                self::renderPages($days);
            } elseif ($view === 'technology') {
                self::renderTechnology($days);
            } else {
                self::renderOverview($days);
            }
            echo '</div>';
        }

        private static function renderOverview(int $days): void
        {
            $summary = ModoTraffic_Repo::summary($days);
            $pages = ModoTraffic_Repo::pages($days, 5);
            $browsers = ModoTraffic_Repo::technology($days, 'browser');
            $daily = ModoTraffic_Repo::daily($days);
            $max = max(1, ...array_values($daily ?: [1]));

            echo '<div class="mtf-cards">';
            echo '<div class="card mtf-stat"><span class="mtf-stat__value">' . (int) $summary['views'] . '</span><span class="mtf-stat__label">' . self::esc(ModoTraffic::t('Views')) . '</span></div>';
            echo '<div class="card mtf-stat"><span class="mtf-stat__value">' . (int) $summary['unique'] . '</span><span class="mtf-stat__label">' . self::esc(ModoTraffic::t('Unique visitors')) . '</span></div>';
            echo '<div class="card mtf-stat"><span class="mtf-stat__value">' . (int) $summary['today'] . '</span><span class="mtf-stat__label">' . self::esc(ModoTraffic::t('Today')) . '</span></div>';
            echo '</div>';

            echo '<div class="mtf-grid mtf-grid--2">';
            echo '<div class="card mtf-card"><h2>' . self::esc(ModoTraffic::t('Last %d days')) . '</h2>';
            if ($daily === []) {
                echo '<p class="mtf-muted">' . self::esc(ModoTraffic::t('No visits in this period.')) . '</p>';
            } else {
                echo '<div class="mtf-bars">';
                foreach ($daily as $day => $views) {
                    echo '<div class="mtf-bar-row"><span class="mtf-bar-label">' . self::esc((string) $day) . '</span><span class="mtf-bar"><span style="width:' . (($views / $max) * 100) . '%"></span></span><span class="mtf-bar-value">' . (int) $views . '</span></div>';
                }
                echo '</div>';
            }
            echo '</div>';

            echo '<div class="card mtf-card"><h2>' . self::esc(ModoTraffic::t('Top pages')) . '</h2>';
            self::tablePages($pages);
            echo '</div>';
            echo '</div>';

            echo '<div class="card mtf-card"><h2>' . self::esc(ModoTraffic::t('Browsers')) . '</h2>';
            self::tableTech($browsers);
            echo '</div>';
        }

        private static function renderPages(int $days): void
        {
            $pages = ModoTraffic_Repo::pages($days, 100);
            echo '<div class="card mtf-card"><h2>' . sprintf(self::esc(ModoTraffic::t('Pages in the last %d days')), $days) . '</h2>';
            self::tablePages($pages, true);
            echo '</div>';
        }

        private static function renderTechnology(int $days): void
        {
            foreach (['browser' => 'Browsers', 'os' => 'Operating systems', 'device' => 'Devices'] as $kind => $label) {
                echo '<div class="card mtf-card"><h2>' . self::esc(ModoTraffic::t($label)) . '</h2>';
                self::tableTech(ModoTraffic_Repo::technology($days, $kind));
                echo '</div>';
            }
        }

        /** @param array<int,array<string,mixed>> $pages */
        private static function tablePages(array $pages, bool $full = false): void
        {
            if ($pages === []) {
                echo '<p class="mtf-muted">' . self::esc(ModoTraffic::t('No visits in this period.')) . '</p>';
                return;
            }
            echo '<div class="mtf-table-wrap"><table class="mtf-table"><thead><tr><th>' . self::esc(ModoTraffic::t('Page')) . '</th><th>' . self::esc(ModoTraffic::t('Views')) . '</th><th>' . self::esc(ModoTraffic::t('Unique')) . '</th></tr></thead><tbody>';
            foreach ($pages as $page) {
                echo '<tr><td><code>' . self::esc((string) $page['path']) . '</code></td><td>' . (int) $page['views'] . '</td><td>' . (int) $page['unique_visitors'] . '</td></tr>';
            }
            echo '</tbody></table></div>';
            if (!$full) {
                echo '<a class="mtf-link" href="' . self::esc(ModoTraffic::adminUrl('mtf_view=pages&mtf_period=' . ModoTraffic::period())) . '">' . self::esc(ModoTraffic::t('All pages')) . ' &rarr;</a>';
            }
        }

        /** @param array<string,int> $rows */
        private static function tableTech(array $rows): void
        {
            if ($rows === []) {
                echo '<p class="mtf-muted">' . self::esc(ModoTraffic::t('No visits in this period.')) . '</p>';
                return;
            }
            $total = max(1, array_sum($rows));
            echo '<div class="mtf-table-wrap"><table class="mtf-table"><thead><tr><th>' . self::esc(ModoTraffic::t('Name')) . '</th><th>' . self::esc(ModoTraffic::t('Views')) . '</th><th>' . self::esc(ModoTraffic::t('Share')) . '</th></tr></thead><tbody>';
            foreach ($rows as $name => $views) {
                echo '<tr><td>' . self::esc((string) $name) . '</td><td>' . (int) $views . '</td><td>' . number_format(($views / $total) * 100, 1, '.', '') . '%</td></tr>';
            }
            echo '</tbody></table></div>';
        }

        private static function renderSettings(): void
        {
            ?>
            <form method="post" action="<?= self::esc(ModoTraffic::adminUrl('mtf_view=settings')) ?>" class="card mtf-settings">
                <input type="hidden" name="csrf_token" value="<?= self::esc(\Core\Security::generateCsrfToken()) ?>">
                <input type="hidden" name="mtf_save" value="1">
                <h2><?php ModoTraffic::e('Settings'); ?></h2>
                <div class="form-group"><label class="form-label" for="mtf-period"><?php ModoTraffic::e('Default period (days)'); ?></label>
                    <input class="form-control" type="number" min="1" max="365" id="mtf-period" name="period" value="<?= self::esc(ModoTraffic::opt('period')) ?>"></div>
                <label class="mtf-check"><input type="checkbox" name="widget" value="1"<?= ModoTraffic::opt('widget') === '1' ? ' checked' : '' ?>> <span><?php ModoTraffic::e('Show a traffic widget on the dashboard'); ?></span></label>
                <button type="submit" class="btn btn-primary"><?php ModoTraffic::e('Save settings'); ?></button>
            </form>
            <?php
        }

        private static function renderHelp(): void
        {
            ?>
            <div class="card mtf-help">
                <h2><?php ModoTraffic::e('Data source'); ?></h2>
                <p><?php ModoTraffic::e('Reports read the core visits table. The plugin does not add a new tracker, does not set cookies and does not send data to external services.'); ?></p>
                <h2><?php ModoTraffic::e('What is available'); ?></h2>
                <ul class="mtf-list">
                    <li><?php ModoTraffic::e('views and unique visitors (IP hash from the core tracker),'); ?></li>
                    <li><?php ModoTraffic::e('top pages with views and unique visitors,'); ?></li>
                    <li><?php ModoTraffic::e('browsers, operating systems and device types parsed from the User-Agent.'); ?></li>
                </ul>
                <h2><?php ModoTraffic::e('Limitations'); ?></h2>
                <p><?php ModoTraffic::e('The core visits table does not store referrers or countries, so those reports are not available. Bot and admin traffic is already excluded by the core Analytics class. Modo hashes the visitor IP per day, so period unique counts are daily hashes and may count the same visitor on multiple days.'); ?></p>
            </div>
            <?php
        }

        public static function dashboardWidget(): void
        {
            if (!class_exists('\Core\Auth') || !\Core\Auth::can('manage_pages') || ModoTraffic::opt('widget', '1') !== '1') {
                return;
            }
            $days = ModoTraffic::period();
            $summary = ModoTraffic_Repo::summary($days);
            $pages = ModoTraffic_Repo::pages($days, 3);
            echo '<div class="card mtf-dashboard"><div class="mtf-dashboard__head"><h3>' . self::esc(ModoTraffic::t('Traffic')) . '</h3>';
            echo '<a class="mtf-link" href="' . self::esc(ModoTraffic::adminUrl('mtf_view=overview&mtf_period=' . $days)) . '">' . self::esc(ModoTraffic::t('Details')) . ' &rarr;</a></div>';
            echo '<div class="mtf-dashboard__stats"><span><strong>' . (int) $summary['views'] . '</strong> ' . self::esc(ModoTraffic::t('views')) . '</span><span><strong>' . (int) $summary['unique'] . '</strong> ' . self::esc(ModoTraffic::t('unique')) . '</span></div>';
            if ($pages !== []) {
                echo '<ul class="mtf-dashboard__list">';
                foreach ($pages as $page) {
                    echo '<li><code>' . self::esc((string) $page['path']) . '</code> <span>' . (int) $page['views'] . '</span></li>';
                }
                echo '</ul>';
            }
            echo '</div>';
        }

        private static function redirect(string $query): void
        {
            if (!headers_sent()) {
                header('Location: ' . ModoTraffic::adminUrl($query), true, 303);
            }
            exit;
        }

        private static function esc(string $value): string
        {
            return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        }
    }
}

ModoTraffic::init();
