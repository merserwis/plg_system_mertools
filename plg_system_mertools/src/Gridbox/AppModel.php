<?php

/**
 * @package     Merserwis.Plugin
 * @subpackage  System.mertools
 *
 * Gridbox 3's list of an app (products, posts…) or of its single pages, with MerTools' order: see OrdersList.
 * Gridbox 2 has no such model (its lists are AppsModel and PagesModel), so this class is never loaded there.
 */

namespace Merserwis\Plugin\System\MerTools\Gridbox;

\defined('_JEXEC') or die;

class AppModel extends \Balbooa\Component\Gridbox\Administrator\Model\AppModel
{
    use OrdersList;

    /** Gridbox's name and component: its states, paths and context (com_gridbox.app.<type>) are found by them, not by this class */
    protected $name = 'app';

    protected $option = 'com_gridbox';
}
