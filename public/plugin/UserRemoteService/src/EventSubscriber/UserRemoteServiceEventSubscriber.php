<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

use LiveLMS\CoreBundle\Event\Events;
use LiveLMS\CoreBundle\Event\SidebarMenuBuildEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Adds the remote services the user may open to the left sidebar menu.
 */
final class UserRemoteServiceEventSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            Events::SIDEBAR_MENU_BUILD => 'onSidebarMenuBuild',
        ];
    }

    public function onSidebarMenuBuild(SidebarMenuBuildEvent $event): void
    {
        // getSidebarMenuItems() checks that the plugin is enabled on this URL and configured.
        foreach (UserRemoteServicePlugin::create()->getSidebarMenuItems($event->getUser()) as $item) {
            $event->addItem($item);
        }
    }
}
