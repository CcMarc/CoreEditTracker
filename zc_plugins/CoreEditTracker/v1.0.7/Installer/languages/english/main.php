<?php
/**
 * Module: CoreEditTracker
 *
 * @requires    Zen Cart 2.1.0 or later, PHP 8.0+ with the zip extension
 * @author      Marcopolo
 * @copyright   2026
 * @license     GNU General Public License (GPL) - https://www.zen-cart.com/license/2_0.txt
 * @version     1.0.6
 * @updated     12-26-2026
 * @github      https://github.com/CcMarc/CoreEditTracker
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

define('CORE_EDIT_TRACKER_INSTALL_ZC_VERSION', 'Core Edit Tracker needs Zen Cart 2.1.0 or later.');
define('CORE_EDIT_TRACKER_INSTALL_OWN_FOLDER', 'Core Edit Tracker now keeps the release zip of this store in %1$s. The copy in %2$s was left there, because another store may use it. If none does, you can delete it.');
define('CORE_EDIT_TRACKER_INSTALL_NOT_COPIED', 'Core Edit Tracker could not copy the release zip of this store to %1$s. It still reads the one in %2$s. Check that the web server can write to the first folder, or pick another data folder on the Core Edit Tracker page.');
define('CORE_EDIT_TRACKER_UNINSTALL_COPY_LEFT', 'Core Edit Tracker left a copy of the release zip in %s, because another store may use it. If none does, you can delete it.');
