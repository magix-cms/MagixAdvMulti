<?php
declare(strict_types=1);

namespace Plugins\MagixAdvMulti\src;

use App\Backend\Db\ThemeDb;
use Magepattern\Component\Debug\Logger;

class IconScanner
{
    /**
     * Scanne le fichier d'icônes compilé du thème actif (avec repli sur default)
     */
    public static function getAvailableIcons(): array
    {
        $icons = [];

        // 1. Récupération et assainissement du thème courant
        try {
            $themeDb = new ThemeDb();
            $rawTheme = (string)$themeDb->getCurrentTheme();
            $activeTheme = basename(preg_replace('/[^a-zA-Z0-9_-]/', '', $rawTheme)) ?: 'default';
        } catch (\Throwable $e) {
            $activeTheme = 'default';
        }

        // 2. Résolution du fichier icons.css (thème actif puis repli sur default)
        $iconFile = ROOT_DIR . 'skin' . DS . $activeTheme . DS . 'css' . DS . 'icons.css';
        if (!file_exists($iconFile) && $activeTheme !== 'default') {
            $defaultIconFile = ROOT_DIR . 'skin' . DS . 'default' . DS . 'css' . DS . 'icons.css';
            if (file_exists($defaultIconFile)) {
                $iconFile = $defaultIconFile;
            }
        }

        // 3. Scan du fichier s'il existe
        if (file_exists($iconFile)) {
            $content = file_get_contents($iconFile);

            if ($content !== false && preg_match_all('/\.((?:bi|ico|icon)-[\w\-]+)::?before/', $content, $matches)) {
                foreach ($matches[1] as $iconClass) {
                    $icons[] = $iconClass;
                }
            }
        } else {
            Logger::getInstance()->log(
                "MagixAdvMulti: Le fichier {$iconFile} est introuvable.",
                'warning',
                'magixadvmulti',
                Logger::LOG_YEAR,
                Logger::LOG_LEVEL_ERROR
            );
        }

        // 4. Nettoyage et tri
        if (!empty($icons)) {
            $icons = array_values(array_unique($icons));
            sort($icons);
        }

        return $icons;
    }
}