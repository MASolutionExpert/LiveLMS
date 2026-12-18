<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Helpers;

use ReflectionMethod;

final class LegacyPluginFactory
{
    /**
     * @return class-string|null
     */
    public static function resolve(string $title): ?string
    {
        // Legacy entry points can differ from their directory, including Composer classmap casing.
        $candidates = match (strtolower($title)) {
            'cstudio' => ['teachdoc_hub'],
            'pens' => ['PENSPlugin'],
            'test2pdf' => ['Test2pdfPlugin'],
            default => [$title.'Plugin', $title],
        };

        foreach ($candidates as $class) {
            if (!class_exists($class) || !method_exists($class, 'create')) {
                continue;
            }

            // The bare name can belong to a library with a different factory contract.
            $method = new ReflectionMethod($class, 'create');
            if ($method->isPublic() && $method->isStatic() && !$method->isAbstract() && 0 === $method->getNumberOfRequiredParameters()) {
                return $class;
            }
        }

        return null;
    }
}
