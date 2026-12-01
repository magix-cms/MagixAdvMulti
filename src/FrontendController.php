<?php
declare(strict_types=1);

namespace Plugins\MagixAdvMulti\src;

use Plugins\MagixAdvMulti\db\AdvMultiFrontDb;
use Magepattern\Component\Tool\SmartyTool;
use App\Component\Db\PluginDb;

class FrontendController
{
    // Mini-cache statique (?array évite de relancer la requête si le tableau retourné est vide)
    private static ?array $targetsCache = null;

    public static function renderWidget(array $params = []): string
    {
        // 1. Initialisation du coupe-circuit
        if (self::$targetsCache === null) {
            $pluginDb = new PluginDb();
            self::$targetsCache = $pluginDb->getPluginTargets('MagixAdvMulti') ?: [];
        }

        if (empty(self::$targetsCache)) {
            return '';
        }

        $hookName = (string)($params['name'] ?? '');

        // 2. Correspondance Hook -> Module & clé d'identifiant
        $context = match (true) {
            str_starts_with($hookName, 'displayHome'),
            str_starts_with($hookName, 'displayFooter')   => ['home', 'id_home'],
            str_starts_with($hookName, 'displayProduct')  => ['product', 'id_product'],
            str_starts_with($hookName, 'displayPage')     => ['pages', 'id_pages'],
            str_starts_with($hookName, 'displayCategory') => ['category', 'id_cat'],
            str_starts_with($hookName, 'displayNews')     => ['news', 'id_news'],
            str_starts_with($hookName, 'displayAbout')    => ['about', 'id_about'],
            default                                       => null
        };

        if ($context === null) {
            return '';
        }

        [$module, $idKey] = $context;

        if (empty(self::$targetsCache[$module])) {
            return '';
        }

        return self::processRender($params, $module, $idKey, $hookName);
    }

    /**
     * Résout le template à charger en donnant la priorité aux surcharges du skin actif
     */
    private static function resolveTemplate($view, string $module, string $customTpl = ''): ?string
    {
        $mcSettings = $view->getTemplateVars('mc_settings');
        $rawSkin = is_array($mcSettings) ? (string)($mcSettings['theme']['value'] ?? 'default') : 'default';
        $activeSkin = basename(preg_replace('/[^a-zA-Z0-9_-]/', '', $rawSkin)) ?: 'default';

        $skinBaseDir    = ROOT_DIR . 'skin' . DS . $activeSkin . DS . 'plugins' . DS;
        $pluginFrontDir = ROOT_DIR . 'plugins' . DS . 'MagixAdvMulti' . DS . 'views' . DS . 'front' . DS;

        // Compatibilité Linux / macOS : accepte les deux casses dans skin/{theme}/plugins/
        $skinDirs = [
            $skinBaseDir . 'magixadvmulti' . DS,
            $skinBaseDir . 'MagixAdvMulti' . DS,
        ];

        $fileNames = [];

        // 1. Variante explicite passée en paramètre du hook (ex: tpl="compact" -> widget-compact.tpl)
        $cleanTpl = preg_replace('/[^a-zA-Z0-9_-]/', '', $customTpl);
        if ($cleanTpl !== '') {
            $fileNames[] = 'widget-' . $cleanTpl . '.tpl';
        }

        // 2. Surcharge dédiée au module dans le skin (ex: widget-home.tpl, widget-pages.tpl)
        $cleanModule = preg_replace('/[^a-zA-Z0-9_-]/', '', $module);
        if ($cleanModule !== '') {
            $fileNames[] = 'widget-' . $cleanModule . '.tpl';
        }

        // 3. Surcharge globale dans le skin
        $fileNames[] = 'widget.tpl';

        foreach ($fileNames as $fileName) {
            foreach ($skinDirs as $dir) {
                $file = $dir . $fileName;
                if (file_exists($file)) {
                    return $file;
                }
            }
        }

        // 4. Fallback natif du plugin
        $defaultFile = $pluginFrontDir . 'widget.tpl';
        return file_exists($defaultFile) ? $defaultFile : null;
    }

    private static function processRender(array $params, string $module, string $idKey, string $hookName): string
    {
        try {
            $view = SmartyTool::getInstance('front');

            $langData = $view->getTemplateVars('current_lang') ?: $view->getTemplateVars('lang') ?: ['id_lang' => 1];
            $idLang = (int)($langData['id_lang'] ?? 1);

            $id = (int)($params[$idKey] ?? 0);
            if ($module !== 'home' && $id <= 0) {
                return '';
            }

            $db = new AdvMultiFrontDb();
            $items = $db->getPublishedItems($module, $id, $idLang);

            if (empty($items)) {
                return '';
            }

            $template = self::resolveTemplate($view, $module, (string)($params['tpl'] ?? ''));
            if ($template === null) {
                return '';
            }

            return $view->fetch($template, [
                'magix_advmulti_data' => [
                    'items'  => $items,
                    'module' => $module,
                    'id'     => $id,
                    'hook'   => $hookName
                ]
            ]);
        } catch (\Throwable $e) {
            return '';
        }
    }
}