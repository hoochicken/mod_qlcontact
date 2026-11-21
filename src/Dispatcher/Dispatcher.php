<?php
/**
 * @package                                     <mod_qlcontact>
 *
 * @author                                      <HoochickenCompany> | <Me> <email>
 * @copyright                                   Copyright(R) year by  <HoochickenCompany> | <Me>
 * @license                                     GNU General Public License version 2 or later; see LICENSE.txt
 * @link                                        <mywebsite>
 * @since                                       1.0.0
 *
 */

namespace Hoochicken\Module\Qlcontact\Site\Dispatcher;

defined('_JEXEC') or die;

use Hoochicken\Module\Qlcontact\Site\Helper\DataLoader;
use Hoochicken\Module\Qlcontact\Site\Helper\Database;
use Hoochicken\Module\Qlcontact\Site\Helper\MessageCollection;
use Hoochicken\Module\Qlcontact\Site\Helper\ParametersBasic;
use Hoochicken\Module\Qlcontact\Site\Helper\ParametersCustom;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

class Dispatcher extends AbstractModuleDispatcher implements HelperFactoryAwareInterface
{
    use HelperFactoryAwareTrait;

    protected function getLayoutData()
    {
        $database = new Database(Factory::getContainer()->get(DatabaseInterface::class), new MessageCollection());

        $params = new Registry($this->module->params);
        $parametersBasic = new ParametersBasic($params, $this->module);
        $parametersCustom = new ParametersCustom($params, $this->module);

        $loaded = (new DataLoader($database))->load($parametersCustom);

        if ($parametersBasic->isDebug()) {
            echo '<pre class="qlcontact debug">';
            echo htmlspecialchars(print_r(array_map(fn($item) => $item->getMessage(), $database->getSqls()), true), ENT_QUOTES, 'UTF-8');
            echo htmlspecialchars(print_r($loaded, true), ENT_QUOTES, 'UTF-8');
            echo '</pre>';
        }

        // build display data
        $data = parent::getLayoutData();
        $data['parametersBasic'] = $parametersBasic;
        $data['parametersCustom'] = $parametersCustom;
        $data['subcategories'] = $loaded['subcategories'];
        $data['category'] = $loaded['category'];
        $data['contact'] = $loaded['contact'];
        $data['BASE_PATH'] = JPATH_BASE;
        $data['ROOT_URL'] = Uri::root(true);
        return $data;
    }
}
