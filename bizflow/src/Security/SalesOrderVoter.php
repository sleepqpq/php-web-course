<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\SalesOrder;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;

final class SalesOrderVoter extends Voter
{
    public const VIEW = 'SALES_ORDER_VIEW';
    public const EDIT = 'SALES_ORDER_EDIT';
    public const CHANGE_STATUS = 'SALES_ORDER_CHANGE_STATUS';
    public const CHANGE_DISCOUNT = 'SALES_ORDER_CHANGE_DISCOUNT';
    public const DELETE = 'SALES_ORDER_DELETE';

    public function __construct(private readonly AccessDecisionManagerInterface $accessDecisionManager)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof SalesOrder && in_array($attribute, [self::VIEW, self::EDIT, self::CHANGE_STATUS, self::CHANGE_DISCOUNT, self::DELETE], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }
        if ($this->accessDecisionManager->decide($token, ['ROLE_ADMIN'])) {
            return true;
        }

        return match ($attribute) {
            self::VIEW => $this->accessDecisionManager->decide($token, ['ROLE_SALES']),
            self::EDIT => $this->accessDecisionManager->decide($token, ['ROLE_MANAGER'])
                || ($this->accessDecisionManager->decide($token, ['ROLE_SALES']) && $subject->getCreatedBy()?->getId() === $user->getId()),
            self::CHANGE_STATUS, self::CHANGE_DISCOUNT => $this->accessDecisionManager->decide($token, ['ROLE_MANAGER']),
            self::DELETE => false,
            default => false,
        };
    }
}
