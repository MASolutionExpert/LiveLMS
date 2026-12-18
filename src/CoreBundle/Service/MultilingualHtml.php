<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Repository\LanguageRepository;
use LiveLMS\CoreBundle\Settings\SettingsManager;
use Symfony\Bundle\SecurityBundle\Security;

use const LIBXML_HTML_NODEFDTD;
use const LIBXML_HTML_NOIMPLIED;
use const LIBXML_NOERROR;
use const LIBXML_NOWARNING;

final readonly class MultilingualHtml
{
    public function __construct(
        private SettingsManager $settings,
        private Security $security,
        private LanguageRepository $languages,
    ) {}

    public function forCurrentUser(string $html): string
    {
        if (false === stripos($html, 'lang') || 'false' === $this->settings->getSetting('editor.translate_html', true)) {
            return $html;
        }

        $user = $this->security->getUser();
        $locale = $user instanceof User ? $user->getLocale() : '';
        $language = '' === $locale ? null : ($this->languages->findByIsoCode($locale)
            ?? $this->languages->findOneBy(['englishName' => $locale]));

        return self::select($html, $language?->getIsocode() ?: 'en');
    }

    // Preserve the editor's base-language priority and concatenate matching fragments in document order.
    public static function select(string $htmlString, string $isoCode): string
    {
        $normalizedIso = str_replace('-', '_', trim($isoCode));
        $baseIso = strtolower(explode('_', $normalizedIso)[0]);
        $localeParts = explode('_', $normalizedIso, 2);
        $normalizedIso = strtolower($localeParts[0]);
        if (isset($localeParts[1]) && '' !== trim($localeParts[1])) {
            $normalizedIso .= '_'.strtoupper($localeParts[1]);
        }

        $languageCandidates = array_values(array_unique(array_filter([
            $baseIso,
            $normalizedIso,
            str_replace('_', '-', $normalizedIso),
        ])));

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadHTML(
            '<?xml encoding="UTF-8"><div id="__livelms_multilingual_root">'.$htmlString.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NOERROR | LIBXML_NOWARNING
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded) {
            return $htmlString;
        }

        $xpath = new DOMXPath($document);
        $nodes = $xpath->query(
            '//*[@lang and (contains(concat(" ", normalize-space(@class), " "), " mce-translatehtml ") or self::span)]'
        );
        if (false === $nodes || 0 === $nodes->length) {
            return $htmlString;
        }

        $innerHtml = static function (DOMNode $node): string {
            $html = '';
            foreach ($node->childNodes as $childNode) {
                $html .= $node->ownerDocument?->saveHTML($childNode) ?: '';
            }

            return $html;
        };

        foreach ($languageCandidates as $candidate) {
            $parts = [];
            foreach ($nodes as $node) {
                if (!$node instanceof DOMElement) {
                    continue;
                }

                $nodeLanguage = strtolower(str_replace('_', '-', trim($node->getAttribute('lang'))));
                if ($nodeLanguage === strtolower(str_replace('_', '-', $candidate))) {
                    $parts[] = $innerHtml($node);
                }
            }

            if (!empty($parts)) {
                return implode('', $parts);
            }
        }

        $first = $nodes->item(0);

        return $first instanceof DOMNode ? $innerHtml($first) : $htmlString;
    }
}
