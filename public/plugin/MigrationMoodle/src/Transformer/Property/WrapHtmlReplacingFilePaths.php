<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property;

use LiveLMS\CoreBundle\Framework\Container;

/**
 * Class WrapHtmlReplacingFilePaths.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property
 */
class WrapHtmlReplacingFilePaths extends ReplaceFilePaths
{
    /**
     * @throws \Exception
     *
     * @return string
     */
    public function transform(array $data)
    {
        $content = parent::transform($data);

        if (empty($content)) {
            return '';
        }

        $style = api_get_css_asset('bootstrap/dist/css/bootstrap.min.css');
        $style .= api_get_css_asset('fontawesome/css/font-awesome.min.css');
        $style .= Container::getThemeHelper()->getThemeAssetLinkTag('document.css');

        $content = "<!DOCTYPE html><head>$style</head><body>$content</body>";

        return $content;
    }
}
