<?php declare(strict_types=1);

namespace ZandersProductGrid\Core\System\Currency;

use Shopware\Core\Framework\Context;
use Shopware\Core\System\Currency\CurrencyFormatter;
use Shopware\Core\System\Locale\LanguageLocaleCodeProvider;

/**
 * Strips the "US" prefix from USD formatted prices (e.g. "US$100.00" -> "$100.00")
 * when the active locale (such as en-GB) renders USD with a country prefix.
 */
class UsdCurrencyFormatter extends CurrencyFormatter
{
    public function __construct(
        private readonly CurrencyFormatter $decorated,
        LanguageLocaleCodeProvider $languageLocaleProvider
    ) {
        parent::__construct($languageLocaleProvider);
    }

    public function formatCurrencyByLanguage(
        float $price,
        string $currency,
        string $languageId,
        Context $context,
        ?int $decimals = null
    ): string {
        $formatted = $this->decorated->formatCurrencyByLanguage($price, $currency, $languageId, $context, $decimals);

        if ($currency === 'USD') {
            return str_replace('US$', '$', $formatted);
        }

        return $formatted;
    }

    public function reset(): void
    {
        $this->decorated->reset();
    }
}

