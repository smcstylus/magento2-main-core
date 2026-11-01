<?php
/**
 * SMCstylus_MainCore – Generic alert mailer.
 *
 * Sends one transactional email (any module's template) to a list of
 * recipients. Invalid addresses are dropped and logged; an empty list
 * or a transport failure returns false and never throws.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */
declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Mail;

use Magento\Framework\App\Area;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Translate\Inline\StateInterface;
use SMCstylus\MainCore\Logger\LoggerManager;

class AlertMailer
{
    /** @var TransportBuilder */
    private TransportBuilder $transportBuilder;
    /** @var StateInterface */
    private StateInterface $inlineTranslation;
    /** @var LoggerManager */
    private LoggerManager $loggerManager;

    /**
     * @param TransportBuilder $transportBuilder
     * @param StateInterface $inlineTranslation
     * @param LoggerManager $loggerManager
     */
    public function __construct(
        TransportBuilder $transportBuilder,
        StateInterface $inlineTranslation,
        LoggerManager $loggerManager
    ) {
        $this->transportBuilder = $transportBuilder;
        $this->inlineTranslation = $inlineTranslation;
        $this->loggerManager = $loggerManager;
    }

    /**
     * @param string $templateId Email template identifier
     * @param string[] $recipients Addresses; invalid ones are skipped
     * @param array<string, mixed> $vars Template variables
     * @param string $senderIdentity Store email identity (general, support, ...)
     */
    public function send(string $templateId, array $recipients, array $vars, string $senderIdentity = 'general'): bool
    {
        $to = [];
        $bad = [];
        foreach ($recipients as $address) {
            $address = trim((string)$address);
            filter_var($address, FILTER_VALIDATE_EMAIL) ? $to[] = $address : $bad[] = $address;
        }
        $logger = $this->loggerManager->getForModule('SMCstylus_MainCore');
        if ($bad) {
            $logger->error('Invalid alert recipient(s) skipped: ' . implode(', ', $bad));
        }
        if (!$to) {
            return false;
        }
        $this->inlineTranslation->suspend();
        try {
            $builder = $this->transportBuilder
                ->setTemplateIdentifier($templateId)
                ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => 0])
                ->setTemplateVars($vars)
                ->setFromByScope($senderIdentity, 0);
            foreach ($to as $address) {
                $builder->addTo($address);
            }
            $builder->getTransport()->sendMessage();
            return true;
        } catch (\Throwable $e) {
            $logger->error('Alert email not sent: ' . $e->getMessage());
            return false;
        } finally {
            $this->inlineTranslation->resume();
        }
    }
}
