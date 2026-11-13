<?php
/**
 * SMCstylus_MainCore – What every provider driver offers.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Ai\Driver;

interface DriverInterface
{
    /**
     * @param array{bearer?:string,api_key?:string} $auth
     * @return list<array{id:string,label:string,free:bool}>
     */
    public function listModels(string $provider, string $baseUrl, array $auth): array;

    /**
     * @param array{bearer?:string,api_key?:string} $auth
     * @param array{system?:string,temperature?:float|int,max_tokens?:int,images?:list<string>} $options images (https URLs
     *        or data:image/...;base64 URIs) reach a driver only when its provider is marked vision in Providers
     * @return array{text:string,tokens_in:?int,tokens_out:?int,vision?:bool} vision: at least one image was sent
     */
    public function generate(
        string $provider,
        string $baseUrl,
        array $auth,
        string $model,
        string $prompt,
        array $options
    ): array;
}
