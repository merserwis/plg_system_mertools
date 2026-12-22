<?php

/**
 * @package     Merserwis.Plugin
 * @subpackage  System.mertools
 *
 * The panel of the encryption of customers' data: the password set and the recovery key shown once,
 * then what is encrypted, the button that does it now, a new password, and everything put back. The
 * work is done by media/js/mertools-vault.js through the mertools_action requests (Feature\Vault).
 */

namespace Merserwis\Plugin\System\MerTools\Field;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Merserwis\Plugin\System\MerTools\Tool\VaultBox;

final class MtvaultField extends FormField
{
    protected $type = 'Mtvault';

    protected function getInput()
    {
        $wa = Factory::getApplication()->getDocument()->getWebAssetManager();
        $wa->registerAndUseScript('plg_system_mertools.vault', 'plg_system_mertools/mertools-vault.js', [], ['defer' => true]);

        $texts = [];
        foreach (['LOADING', 'ERROR', 'WORKING', 'SETUP_INTRO', 'EFFECTS', 'HINT', 'HINT_LINK', 'NEW', 'REPEAT', 'DIFFERENT', 'CREATE', 'RECOVERY', 'RECOVERY_DESC', 'SAVED', 'START', 'START_ASK', 'ON', 'OFF_HALF',
            'ORDERS', 'FORMS', 'WAITING', 'STATUSES', 'LAST', 'LAST_NONE', 'LAST_ERRORS', 'RUN', 'RUN_DONE', 'RUN_MORE', 'RUN_ASK', 'CHANGE', 'CURRENT', 'CHANGED', 'OFF', 'OFF_DESC', 'OFF_ASK',
            'OFF_DONE', 'OFF_ERRORS', 'BACK_ON', 'BACKUPS'] as $key) {
            $texts[$key] = Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_' . $key);
        }
        $data = htmlspecialchars(json_encode(['token' => Session::getFormToken(), 'min' => VaultBox::MIN_PASSWORD, 'texts' => $texts]), ENT_QUOTES, 'UTF-8');

        return '<div class="mt-vault" data-mt-vault="' . $data . '"></div>';
    }
}
