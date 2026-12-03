<?php

namespace App\Support;

/** Translate system messages saved before the current language was selected. */
class SystemText
{
    public static function translate(?string $message): string
    {
        if ($message === null || $message === '') {
            return '';
        }

        $translator = app('translator');
        $locale = app()->getLocale();
        $catalog = $translator->getLoader()->load('en', '*', '*');
        $messages = $locale === 'en' ? $catalog : array_flip($catalog);
        if ($locale === 'en') {
            // Pesan yang tersimpan juga dapat memakai terjemahan Indonesia terbaru.
            foreach ($translator->getLoader()->load('id', '*', '*') as $source => $translation) {
                if (isset($catalog[$source])) {
                    $messages[$translation] = $catalog[$source];
                }
            }
        }

        if (isset($messages[$message])) {
            return __($messages[$message]);
        }

        foreach ($messages as $source => $target) {
            if ($source === $target || ! preg_match_all('/:([a-zA-Z_][a-zA-Z0-9_]*)/', $source, $parameters)
                || str_contains($source, '|')) {
                continue;
            }

            $parts = preg_split('/(:[a-zA-Z_][a-zA-Z0-9_]*)/', $source, -1, PREG_SPLIT_DELIM_CAPTURE);
            $pattern = implode('', array_map(fn ($part) => preg_match('/^:[a-zA-Z_][a-zA-Z0-9_]*$/', $part)
                ? '(.+?)' : preg_quote($part, '~'), $parts));

            if (preg_match('~^'.$pattern.'$~us', $message, $matches)) {
                $replacements = [];
                foreach ($parameters[0] as $i => $parameter) {
                    $value = $matches[$i + 1];
                    $replacements[$parameter] = Options::translateValue($messages[$value] ?? $value);
                }

                return strtr(__($target), $replacements);
            }
        }

        return Options::translateValue($message);
    }
}
