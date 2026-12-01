<?php
declare(strict_types=1);

namespace Plugins\MagixAdvMulti\src;

use App\Backend\Controller\BaseController;
use App\Backend\Db\RevisionsDb;
use App\Backend\Db\ThemeDb;
use App\Component\Cache\CacheManager;
use Magepattern\Component\HTTP\Request;
use Magepattern\Component\Tool\FormTool;
use Magepattern\Component\Tool\SmartyTool;
use Plugins\MagixAdvMulti\db\AdvMultiAdminDb;

class BackendController extends BaseController
{
    private const ALLOWED_MODULES = ['home', 'product', 'pages', 'category', 'news', 'about'];

    public function run(): void
    {
        SmartyTool::addTemplateDir('admin', ROOT_DIR . 'plugins' . DS . 'MagixAdvMulti' . DS . 'views' . DS . 'admin');

        $action = (string)($_GET['action'] ?? 'index');

        match ($action) {
            'loadList' => $this->loadList(),
            'save'     => $this->save(),
            'delete'   => $this->delete(),
            'reorder'  => $this->reorder(),
            default    => $this->index()
        };
    }

    private function index(): void
    {
        $db = new AdvMultiAdminDb();
        $icons = IconScanner::getAvailableIcons();

        try {
            $themeDb = new ThemeDb();
            $rawTheme = (string)$themeDb->getCurrentTheme();
            $activeTheme = basename(preg_replace('/[^a-zA-Z0-9_-]/', '', $rawTheme)) ?: 'default';
        } catch (\Throwable $e) {
            $activeTheme = 'default';
        }

        $this->view->assign([
            'advmulti_module'    => 'home',
            'advmulti_id_module' => 0,
            'available_icons'    => $icons,
            'advmulti_theme'     => $activeTheme,
            'langs'              => $db->fetchLanguages(),
            'hashtoken'          => $this->session->getToken()
        ]);

        $this->view->display('config.tpl');
    }

    private function loadList(): void
    {
        if (ob_get_length()) {
            ob_clean();
        }

        $module = FormTool::simpleClean((string)($_GET['module'] ?? ''));
        $idModule = (int)($_GET['id_module'] ?? 0);
        $idLang = (int)($this->defaultLang['id_lang'] ?? 1);

        if ($module === '' || !in_array($module, self::ALLOWED_MODULES, true)) {
            echo '<div class="alert alert-warning">Paramètres manquants pour charger les points forts.</div>';
            return;
        }

        $db = new AdvMultiAdminDb();
        $items = $db->getItemsByModule($module, $idModule, $idLang);

        foreach ($items as &$item) {
            $fullData = $db->getItemById((int)$item['id_advmulti']);
            $item['content'] = is_array($fullData) ? ($fullData['content'] ?? []) : [];

            $icon = (string)($item['icon_advmulti'] ?? '');
            $baseClass = 'ico';

            if (str_starts_with($icon, 'bi-')) {
                $baseClass = 'bi';
            } elseif (str_starts_with($icon, 'fa-') || str_starts_with($icon, 'fas-')) {
                $baseClass = 'fa';
            }

            $item['icon_full_class'] = $icon !== '' ? trim($baseClass . ' ' . $icon) : '';
        }
        unset($item);

        $columns = [
            'icon_full_class'    => ['title' => 'Icône', 'type' => 'icon', 'class' => 'text-center text-primary fs-5', 'width' => '80px'],
            'title_advmulti'     => ['title' => 'Titre', 'type' => 'text', 'class' => 'fw-bold text-dark'],
            'published_advmulti' => ['title' => 'Statut', 'type' => 'status', 'class' => 'text-center', 'width' => '120px']
        ];

        $this->view->assign([
            'advmulti_items' => $items,
            'ajax_columns'   => $columns,
            'module'         => $module,
            'id_module'      => $idModule,
            'hashtoken'      => $this->session->getToken(),
            'langs'          => $db->fetchLanguages()
        ]);

        $this->view->display('ajax/manager.tpl');
    }

    private function save(): void
    {
        if (ob_get_length()) {
            ob_clean();
        }

        if (!Request::isMethod('POST')) {
            $this->jsonResponse(false, 'Méthode non autorisée.');
        }

        $token = Request::isPost('hashtoken') ? (string)$_POST['hashtoken'] : '';
        if (!$this->session->validateToken($token)) {
            $this->jsonResponse(false, 'Session expirée ou jeton invalide.');
        }

        $idAdv    = (int)($_POST['id_advmulti'] ?? 0);
        $itemType = FormTool::simpleClean((string)($_POST['module_advmulti'] ?? 'home'));
        $itemId   = max(0, (int)($_POST['id_module'] ?? 0));
        $icon     = FormTool::simpleClean((string)($_POST['icon_advmulti'] ?? ''));

        if ($itemType === '' || !in_array($itemType, self::ALLOWED_MODULES, true)) {
            $this->jsonResponse(false, 'Les références du module sont invalides.');
        }

        $db = new AdvMultiAdminDb();
        $revDb = new RevisionsDb();

        try {
            $isAdd = ($idAdv === 0);

            if ($isAdd) {
                $newId = $db->insertStructure([
                    'module_advmulti' => $itemType,
                    'id_module'       => $itemId,
                    'icon_advmulti'   => $icon
                ]);

                if (!$newId) {
                    $this->jsonResponse(false, 'Erreur lors de la création de la structure.');
                }
                $finalId = $newId;
            } else {
                $finalId = $idAdv;
                $db->updateStructure($idAdv, ['icon_advmulti' => $icon]);
            }

            if (isset($_POST['title_advmulti']) && is_array($_POST['title_advmulti'])) {
                foreach ($_POST['title_advmulti'] as $idLang => $title) {
                    $cleanTitle = FormTool::simpleClean((string)$title);

                    if ($cleanTitle !== '') {
                        $desc = (string)($_POST['desc_advmulti'][$idLang] ?? '');

                        $db->saveContent($finalId, (int)$idLang, [
                            'title_advmulti'     => $cleanTitle,
                            'desc_advmulti'      => $desc,
                            'url_advmulti'       => FormTool::simpleClean((string)($_POST['url_advmulti'][$idLang] ?? '')),
                            'blank_advmulti'     => ((int)($_POST['blank_advmulti'][$idLang] ?? 0) === 1) ? 1 : 0,
                            'published_advmulti' => ((int)($_POST['published_advmulti'][$idLang] ?? 0) === 1) ? 1 : 0
                        ]);

                        if ($desc !== '') {
                            $revDb->saveRevision('magixadvmulti', $finalId, (int)$idLang, 'desc_advmulti', $desc);
                        }
                    }
                }
            }

            CacheManager::clearFrontend('magixadvmulti');

            $this->jsonResponse(true, 'Point fort enregistré avec succès.', [
                'type' => $isAdd ? 'add' : 'update'
            ]);
        } catch (\Throwable $e) {
            $this->jsonResponse(false, 'Erreur serveur : ' . $e->getMessage());
        }
    }

    private function delete(): void
    {
        if (ob_get_length()) {
            ob_clean();
        }

        if (!Request::isMethod('POST')) {
            $this->jsonResponse(false, 'Méthode non autorisée.');
        }

        $token = Request::isPost('hashtoken') ? (string)$_POST['hashtoken'] : '';
        if (!$this->session->validateToken($token)) {
            $this->jsonResponse(false, 'Session expirée.');
        }

        $idAdv = (int)($_POST['id_advmulti'] ?? 0);
        if ($idAdv > 0) {
            $db = new AdvMultiAdminDb();
            if ($db->deleteItem($idAdv)) {
                CacheManager::clearFrontend('magixadvmulti');
                $this->jsonResponse(true, 'Supprimé avec succès.');
            }
        }

        $this->jsonResponse(false, 'Impossible de supprimer.');
    }

    private function reorder(): void
    {
        if (ob_get_length()) {
            ob_clean();
        }

        if (!Request::isMethod('POST')) {
            $this->jsonResponse(false, 'Méthode non autorisée.');
        }

        $token = Request::isPost('hashtoken') ? (string)$_POST['hashtoken'] : '';
        if (!$this->session->validateToken($token)) {
            $this->jsonResponse(false, 'Session expirée.');
        }

        $orderedIds = $_POST['ids'] ?? [];
        if (!empty($orderedIds) && is_array($orderedIds)) {
            $db = new AdvMultiAdminDb();
            if ($db->updateOrder($orderedIds)) {
                CacheManager::clearFrontend('magixadvmulti');
                $this->jsonResponse(true, 'Ordre mis à jour.');
            }
        }

        $this->jsonResponse(false, 'Erreur lors du tri.');
    }
}