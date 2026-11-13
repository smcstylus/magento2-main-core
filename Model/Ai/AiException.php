<?php
/**
 * SMCstylus_MainCore – The one typed error of the AI layer.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Ai;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;

class AiException extends LocalizedException
{
    /** Tokens the provider reports for an answer that still failed (cut or failed stream), for the call log. */
    public ?int $tokensIn = null;
    public ?int $tokensOut = null;

    /**
     * @param string $errorCode disabled|provider_disabled|not_configured|not_connected|unknown_model|not_allowed
     *                          |timeout|http_<status>|bad_response|reconnect_required
     *                          |sign_in (ChatGPT sign-in) and OpenAI's own OAuth error codes (invalid_grant …)
     * @param int|null $retryAfter on http_429: seconds until the provider's limit resets (0 to 86400), null = unknown
     */
    public function __construct(
        public readonly string $errorCode,
        Phrase $message,
        ?\Exception $cause = null,
        public readonly ?int $retryAfter = null
    ) {
        parent::__construct($message, $cause);
    }
}
