<?php

declare(strict_types=1);

namespace Linqelio\Laravel\Data\Enums;

/**
 * Why Telegram did not show a chat's member list to the channel's account.
 */
enum ChatRosterHiddenReason: string
{
    /** The chat hides its members from this account. */
    case Hidden = 'hidden';

    /** More than 2000 members. */
    case TooLarge = 'too_large';
}
