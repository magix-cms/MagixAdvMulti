<?php
declare(strict_types=1);

namespace Plugins\MagixAdvMulti;

use App\Backend\Db\ThemeDb;
use App\Component\Db\PluginDb;
use App\Component\Hook\HookManager;
use Magepattern\Component\Tool\SmartyTool;
use Plugins\MagixAdvMulti\src\IconScanner;

class Boot
{
    private array $targetModules = [
        'product'  => 'id_product',
        'pages'    => 'id_pages',
        'category' => 'id_cat',
        'news'     => 'id_news',
        'about'    => 'id_about'
    ];

    public function register(): void
    {
        // Les hooks frontend sont gérés nativement par le Layout Manager du CMS
        // via manifest.json et relayés vers FrontendController::renderWidget().
        // Ce Boot n'enregistre donc que les onglets côté Administration.
        if (!class_exists(\App\Backend\Controller\BaseController::class)) {
            return;
        }

        $pluginDb = new PluginDb();
        $activeTargets = $pluginDb->getPluginTargets('MagixAdvMulti');

        if (empty($activeTargets)) {
            return;
        }

        foreach ($this->targetModules as $module => $idKey) {
            if (empty($activeTargets[$module]) || (int)$activeTargets[$module] !== 1) {
                continue;
            }

            HookManager::register("{$module}_edit_tab", 'MagixAdvMulti', function (array $params): string {
                $smarty = SmartyTool::getInstance('admin');
                $file = ROOT_DIR . 'plugins' . DS . 'MagixAdvMulti' . DS . 'views' . DS . 'admin' . DS . 'hooks' . DS . 'tab_button.tpl';
                return $smarty->templateExists($file) ? $smarty->fetch($file) : '';
            });

            HookManager::register("{$module}_edit_content", 'MagixAdvMulti', function (array $params) use ($module, $idKey): string {
                $smarty = SmartyTool::getInstance('admin');
                $idModule = (int)($params[$idKey] ?? 0);

                if ($idModule <= 0) {
                    return '';
                }

                $icons = IconScanner::getAvailableIcons();

                try {
                    $themeDb = new ThemeDb();
                    $rawTheme = (string)$themeDb->getCurrentTheme();
                    $activeTheme = basename(preg_replace('/[^a-zA-Z0-9_-]/', '', $rawTheme)) ?: 'default';
                } catch (\Throwable $e) {
                    $activeTheme = 'default';
                }

                $smarty->assign([
                    'advmulti_module'    => $module,
                    'advmulti_id_module' => $idModule,
                    'available_icons'    => $icons,
                    'advmulti_theme'     => $activeTheme
                ]);

                $file = ROOT_DIR . 'plugins' . DS . 'MagixAdvMulti' . DS . 'views' . DS . 'admin' . DS . 'hooks' . DS . 'tab_content.tpl';
                return $smarty->templateExists($file) ? $smarty->fetch($file) : '';
            });
        }
    }
}