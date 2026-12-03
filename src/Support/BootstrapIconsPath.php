<?php

namespace Orchid\Support;

use Composer\InstalledVersions;

class BootstrapIconsPath
{
    /**
     * Get the folder path of the Bootstrap Icons.
     */
    public static function getFolder(): string
    {
        $icons = InstalledVersions::getInstallPath('twbs/bootstrap-icons').'/icons';

        return realpath($icons) ?: $icons;
    }
}
