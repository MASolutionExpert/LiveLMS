<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Installer;

use LiveLMS\CoreBundle\DataFixtures\LanguageFixtures;
use Symfony\Component\HttpFoundation\Request;

use const CASE_LOWER;

final class InstallerLocaleResolver
{
    public function resolve(Request $request): string
    {
        static $languageIndex = [
            'ar' => 'arabic',
            'ast' => 'asturian',
            'bg' => 'bulgarian',
            'bs' => 'bosnian',
            'ca' => 'catalan',
            'zh' => 'simpl_chinese',
            'zh-tw' => 'trad_chinese',
            'cs' => 'czech',
            'da' => 'danish',
            'prs' => 'dari',
            'de' => 'german',
            'el' => 'greek',
            'en' => 'english',
            'es' => 'spanish',
            'eo' => 'esperanto',
            'eu' => 'basque',
            'fa' => 'persian',
            'fr' => 'french',
            'fur' => 'friulian',
            'gl' => 'galician',
            'ka' => 'georgian',
            'hr' => 'croatian',
            'he' => 'hebrew',
            'hi' => 'hindi',
            'id' => 'indonesian',
            'it' => 'italian',
            'ko' => 'korean',
            'lv' => 'latvian',
            'lt' => 'lithuanian',
            'mk' => 'macedonian',
            'hu' => 'hungarian',
            'ms' => 'malay',
            'nl' => 'dutch',
            'ja' => 'japanese',
            'no' => 'norwegian',
            'oc' => 'occitan',
            'ps' => 'pashto',
            'pl' => 'polish',
            'pt' => 'portuguese',
            'pt-br' => 'brazilian',
            'ro' => 'romanian',
            'qu' => 'quechua_cusco',
            'ru' => 'russian',
            'sk' => 'slovak',
            'sl' => 'slovenian',
            'sr' => 'serbian',
            'fi' => 'finnish',
            'sv' => 'swedish',
            'th' => 'thai',
            'tr' => 'turkish',
            'uk' => 'ukrainian',
            'vi' => 'vietnamese',
            'sw' => 'swahili',
            'yo' => 'yoruba',
        ];

        $systemAvailableLanguages = array_column(LanguageFixtures::getLanguages(), 'isocode', 'english_name');

        $locales = array_change_key_case(array_flip($systemAvailableLanguages), CASE_LOWER);
        foreach ($request->getLanguages() as $preferred) {
            $locale = strtolower(str_replace('-', '_', $preferred));
            if (isset($locales[$locale])) {
                return $systemAvailableLanguages[$locales[$locale]];
            }

            $base = explode('_', $locale, 2)[0];
            $language = $languageIndex[$base] ?? null;
            if (null !== $language && isset($systemAvailableLanguages[$language])) {
                return $systemAvailableLanguages[$language];
            }
        }

        return 'en_US';
    }
}
